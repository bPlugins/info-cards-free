#!/usr/bin/env node
/**
 * Release integrity checks (no build required):
 *  - src/blocks/info-cards/block.json and build/blocks/info-cards/block.json are semantically identical
 *  - src/blocks/info-cards/render.php and build/blocks/info-cards/render.php are identical (line endings ignored)
 *  - every build file that block.json / info-cards.php load exists
 *  - plugin header Version == INFOCARDS_VERSION == readme.txt Stable tag
 *  - readme.txt has a changelog entry for the Stable tag
 */
const fs = require('fs');
const path = require('path');
const { isDeepStrictEqual } = require('util');

const root = path.resolve(__dirname, '..', '..');
const read = (p) => fs.readFileSync(path.join(root, p), 'utf8');
const exists = (p) => fs.existsSync(path.join(root, p));
const errors = [];

// block.json sync
if (!isDeepStrictEqual(JSON.parse(read('src/blocks/info-cards/block.json')), JSON.parse(read('build/blocks/info-cards/block.json')))) {
	errors.push('src/blocks/info-cards/block.json and build/blocks/info-cards/block.json differ: rebuild, or src was changed without building');
}

// render.php sync
const norm = (s) => s.replace(/\r\n/g, '\n').trimEnd();
if (norm(read('src/blocks/info-cards/render.php')) !== norm(read('build/blocks/info-cards/render.php'))) {
	errors.push('src/blocks/info-cards/render.php and build/blocks/info-cards/render.php differ: rebuild with --webpack-copy-php');
}

// build files that PHP / block.json load
const required = [
	'build/blocks/info-cards/index.js', 'build/blocks/info-cards/index.css', 'build/blocks/info-cards/index.asset.php',
	'build/blocks/info-cards/view.js', 'build/blocks/info-cards/view.css', 'build/blocks/info-cards/view.asset.php',
	'build/blocks/info-cards/render.php', 'build/blocks/info-cards/block.json',
	'build/admin-dashboard.js', 'build/admin-dashboard.css', 'build/admin-dashboard.asset.php',
	'build/admin-post.js', 'build/admin-post.css', 'build/admin-post.asset.php',
	'assets/css/fonts.css', 'assets/css/analytics.css', 'assets/js/analytics-tracker.js', 'assets/js/analytics-admin.js',
	'uninstall.php', 'includes/class-infocards-plugin.php', 'includes/class-infocards-settings.php', 'includes/class-infocards-analytics.php',
];
required.filter((f) => !exists(f)).forEach((f) => errors.push(`missing ${f}`));

// version consistency
const main = read('info-cards.php');
const readme = read('readme.txt');
const header = main.match(/^\s*\*\s*Version:\s*([^\s]+)/m)?.[1];
const constant = main.match(/define\(\s*'INFOCARDS_VERSION'\s*,\s*'([^']+)'\s*\)/)?.[1];
const stable = readme.match(/^Stable tag:\s*([^\s]+)/m)?.[1];

if (!header || !constant || !stable) {
	errors.push(`could not read versions (header=${header}, INFOCARDS_VERSION=${constant}, Stable tag=${stable})`);
} else if (header !== constant || header !== stable) {
	errors.push(`version mismatch: header=${header}, INFOCARDS_VERSION=${constant}, readme Stable tag=${stable}`);
} else if (!new RegExp(`^=\\s*${stable.replace(/\./g, '\\.')}\\b`, 'm').test(readme)) {
	errors.push(`readme.txt has no changelog entry "= ${stable} ..."`);
}

if (errors.length) {
	console.error('Integrity check FAILED:\n');
	errors.forEach((e) => console.error(`  ✖ ${e}`));
	process.exit(1);
}
console.log(`Integrity OK (version ${header}; block.json + render.php in sync; build files present).`);
