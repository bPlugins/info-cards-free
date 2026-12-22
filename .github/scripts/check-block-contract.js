#!/usr/bin/env node
/**
 * Old-user protection: the block is dynamic and saves only non-default attributes,
 * so renaming/removing an attribute, changing its type, or changing a default
 * silently changes every existing block on users' sites.
 *
 * Fails when, compared with .github/baseline/block-contract.json:
 *  - block name / apiVersion / supports changed
 *  - an existing attribute was removed, its type changed, or its default changed
 * Adding NEW attributes is allowed.
 *
 * The baseline is release 3.0.6, except the pictures of productsInfo and grabCardInfo: remote addresses
 * there, empty since 3.0.7. Only Pro themes read them (WordPress.org guideline 8).
 *
 * Checks both src/blocks/info-cards/block.json and build/blocks/info-cards/block.json.
 */
const fs = require('fs');
const path = require('path');
const { isDeepStrictEqual } = require('util');

const root = path.resolve(__dirname, '..', '..');
const read = (p) => JSON.parse(fs.readFileSync(path.join(root, p), 'utf8'));

const baseline = read('.github/baseline/block-contract.json');
const errors = [];

for (const file of ['src/blocks/info-cards/block.json', 'build/blocks/info-cards/block.json']) {
	const cur = read(file);

	for (const key of ['name', 'apiVersion', 'supports']) {
		if (!isDeepStrictEqual(cur[key], baseline[key])) {
			errors.push(`${file}: "${key}" changed (was ${JSON.stringify(baseline[key])}, now ${JSON.stringify(cur[key])})`);
		}
	}

	for (const [attr, def] of Object.entries(baseline.attributes)) {
		const now = cur.attributes?.[attr];
		if (!now) {
			errors.push(`${file}: attribute "${attr}" was removed or renamed`);
			continue;
		}
		if (now.type !== def.type) {
			errors.push(`${file}: attribute "${attr}" type changed (${def.type} -> ${now.type})`);
		}
		if (!isDeepStrictEqual(now.default, def.default)) {
			errors.push(`${file}: attribute "${attr}" default changed`);
		}
	}

	const added = Object.keys(cur.attributes || {}).filter((a) => !(a in baseline.attributes));
	if (added.length) {
		console.log(`${file}: new attributes (allowed): ${added.join(', ')}`);
	}
}

if (errors.length) {
	console.error('Block contract check FAILED. Existing users\' saved blocks would change:\n');
	errors.forEach((e) => console.error(`  ✖ ${e}`));
	console.error('\nIf this change is explicitly authorized by the owner, update .github/baseline/block-contract.json in the same commit.');
	process.exit(1);
}

console.log(`Block contract OK: ${Object.keys(baseline.attributes).length} locked attributes unchanged in src/ and build/.`);
