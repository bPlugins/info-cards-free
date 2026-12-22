#!/usr/bin/env node
/**
 * WordPress.org guard: the shipped files must not call other servers on their own, embed iframes,
 * install plugins, or bring back Freemius / the sale banner. Fails CI when one of these returns
 * (for example after a bpl-tools update or a dev `npm start` build being committed).
 *
 * Allowed: plain links that open in a new tab (checkout, docs, demos), and the Google Fonts URL
 * template inside bpl-tools getTypoCSS(), which is only used when "Load Google Fonts" is on.
 */
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '../..');
const errors = [];

const walk = (dir) => fs.existsSync(dir) ? fs.readdirSync(dir, { withFileTypes: true }).flatMap((e) => e.isDirectory() ? walk(path.join(dir, e.name)) : [path.join(dir, e.name)]) : [];

const rules = [
	{ files: /\.(js|css)$/, re: /api\.bplugins\.com/, why: 'fetch from api.bplugins.com (bundle the data instead)' },
	{ files: /\.(js|css)$/, re: /templates\.bplugins\.com|ps\.w\.org|api\.wordpress\.org|i\.ibb\.co|ibb\.co\.com|vecteezy\.com|flaticon\.com|unsplash\.com|freepik\.com|cdn\.jsdelivr\.net|cdnjs\.cloudflare\.com|unpkg\.com/, why: 'remote image/data host (bundle it)' },
	{ files: /\.(js|css)$/, re: /wp\/v2\/plugins/, why: 'plugin install/activate through the REST API' },
	{ files: /\.css$/, re: /@import\s*(url\()?\s*['"]?https?:/, why: 'remote CSS @import' },
	{ files: /\.js$/, re: /createElement\(\s*["']iframe["']\s*\)|<iframe/, why: 'iframe embed' },
	{ files: /\.map$/, re: /./, why: 'source map from a dev build (run npm run build)' },
	{ files: /\.php$/, re: /freemius|fs_lite|info_cards_fs\s*\(\s*\)\s*->|PromoBanner|bfcm|Admin\\Deal/i, why: 'Freemius SDK or sale banner code' },
];

const files = [
	...walk(path.join(root, 'assets')),
	...walk(path.join(root, 'build')),
	...walk(path.join(root, 'includes')),
	path.join(root, 'info-cards.php'),
	path.join(root, 'uninstall.php'),
];

for (const file of files) {
	const rel = path.relative(root, file).split(path.sep).join('/');
	const text = /\.(js|css|php|map)$/.test(file) ? fs.readFileSync(file, 'utf8') : '';
	for (const rule of rules) {
		if (rule.files.test(file) && !(rule.except && rule.except.test(rel)) && rule.re.test(text)) {
			errors.push(`${rel}: ${rule.why}`);
		}
	}
}

if (errors.length) {
	errors.forEach((e) => console.log(`::error::${e}`));
	process.exit(1);
}

console.log(`No external calls, iframes, source maps or Freemius code in ${files.length} shipped files.`);
