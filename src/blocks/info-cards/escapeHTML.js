/**
 * Sanitises the HTML of the card titles, descriptions and button labels before it is rendered.
 *
 * Kept: the tags b, strong, i, em, span, a and br with their style, href, target, rel and class attributes
 * (and harmless ones such as download). Every other opening tag is shown as text (&lt;tag …&gt;); closing
 * tags are left as they are. Text without unsafe code comes out as it did before version 3.0.7.
 *
 * Removed: event handlers (onclick=…), any other attribute that is not listed below, links that run code
 * (javascript:, vbscript:, data:) and the style declarations that can run code in old browsers.
 *
 * Tags are read the way a browser reads them (HTML standard, "Tokenization"), so a tag cannot look
 * different here than in the page.
 */
const allowedTags = ['b', 'strong', 'i', 'em', 'span', 'a', 'br'];
const allowedAttrs = ['style', 'href', 'target', 'rel', 'class'];
// Kept only when written without quotes or without a value, as before.
const harmlessAttrs = ['download', 'title', 'id', 'name', 'lang', 'dir', 'hreflang', 'role', 'tabindex', 'type', 'hidden', 'itemprop'];

const namedEntities = { colon: ':', tab: '\t', newline: '\n', lpar: '(', rpar: ')', sol: '/', bsol: '\\', period: '.', semi: ';', commat: '@', quot: '"', apos: "'", lt: '<', gt: '>', amp: '&' };

const fromCode = (code) => (code > 0 && code <= 0x10FFFF ? String.fromCodePoint(code) : '\uFFFD');

// Decodes the character references a browser would decode in an attribute value (enough to spot a
// hidden "javascript:"), so the checks below see what the browser sees. One pass, as in a browser.
const decodeEntities = (value) => value.replace(
	/&(?:#x([0-9a-f]+)|#([0-9]+)|(colon|tab|newline|lpar|rpar|sol|bsol|period|semi|commat|quot|apos|lt|gt|amp)(?=;));?/gi,
	(m, hex, dec, name) => {
		if (name) {
			return namedEntities[name.toLowerCase()];
		}
		return fromCode(hex ? parseInt(hex, 16) : parseInt(dec, 10));
	}
);

const isSafeHref = (value) => {
	// Browsers ignore control characters and spaces around and inside the scheme.
	// eslint-disable-next-line no-control-regex
	const url = decodeEntities(value).replace(/[\u0000-\u0020\u007F-\u00A0]+/g, '');

	// javascript:void(0) does nothing: popup plugins use it for links that are opened by their own script.
	return !/^(?:javascript|vbscript|data):/i.test(url) || /^javascript:(?:void\(0\))?;?$/i.test(url);
};

// CSS escapes (\65 xpression) and comments, as the browser reads them.
const decodeCSS = (css) => css
	.replace(/\/\*[\s\S]*?\*\//g, '')
	.replace(/\\([0-9a-f]{1,6})\s?/gi, (m, hex) => fromCode(parseInt(hex, 16)))
	.replace(/\\/g, '');

const isUnsafeCSS = (css) => /expression\s*\(|(?:javascript|vbscript)\s*:|-moz-binding|(?:^|[;{\s])behavior\s*:|@import/i.test(decodeCSS(css));

// Splits a style at the ; between declarations (not inside quotes or brackets).
const splitDeclarations = (css) => css.match(/(?:"[^"]*"|'[^']*'|\([^)]*\)|[^;])+/g) || [];

const encodeAttr = (value) => value.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

// The source of an attribute if it may stay (a style without its unsafe declarations), else ''.
const cleanAttr = ({ source, name, value, quoted }) => {
	const kept = source.replace(/</g, '&lt;').replace(/>/g, '&gt;');

	if (allowedAttrs.includes(name)) {
		if ('href' === name) {
			return isSafeHref(value) ? kept : '';
		}

		if ('style' === name) {
			const style = decodeEntities(value);

			if (isUnsafeCSS(style)) {
				const safe = splitDeclarations(style).filter((declaration) => !isUnsafeCSS(declaration)).join(';');

				return safe.trim() && !isUnsafeCSS(safe) ? `style="${encodeAttr(safe)}"` : '';
			}
		}

		return kept;
	}

	return !quoted && (harmlessAttrs.includes(name) || /^(?:data|aria)-[a-z0-9-]+$/.test(name)) ? kept : '';
};

// Reads the tag that starts at html[start] ("<" and a letter). Returns its name, its attributes, the text
// between them and where it ends; null when it never ends (a browser drops it).
const readTag = (html, start) => {
	const isSpace = (char) => ' ' === char || '\n' === char || '\t' === char || '\f' === char || '\r' === char;
	const { length } = html;
	let pos = start + 1;

	while (pos < length && !isSpace(html[pos]) && '/' !== html[pos] && '>' !== html[pos]) {
		pos++;
	}

	const tagName = html.slice(start + 1, pos);
	const parts = [];

	while (pos < length) {
		if ('>' === html[pos]) {
			return { tagName, parts, end: pos + 1 };
		}

		if (isSpace(html[pos]) || '/' === html[pos]) {
			parts.push(html[pos++]);
			continue;
		}

		// Name. A "=" in the first place belongs to the name.
		const from = pos++;
		while (pos < length && !isSpace(html[pos]) && !'/>='.includes(html[pos])) {
			pos++;
		}
		const name = html.slice(from, pos).toLowerCase();

		// Value, if a "=" follows (spaces allowed around it).
		let next = pos;
		while (next < length && isSpace(html[next])) {
			next++;
		}

		let value = '';
		let quoted = false;

		if ('=' === html[next]) {
			pos = next + 1;
			while (pos < length && isSpace(html[pos])) {
				pos++;
			}

			if ('"' === html[pos] || "'" === html[pos]) {
				const close = html.indexOf(html[pos], pos + 1);
				if (-1 === close) {
					return null;
				}
				value = html.slice(pos + 1, close);
				quoted = true;
				pos = close + 1;
			} else {
				const valueFrom = pos;
				while (pos < length && !isSpace(html[pos]) && '>' !== html[pos]) {
					pos++;
				}
				value = html.slice(valueFrom, pos);
			}
		}

		parts.push({ source: html.slice(from, pos), name, value, quoted });
	}

	return null;
};

const escapeHTML = (input = '') => {
	if (!input) {
		return '';
	}

	const html = String(input);
	let output = '';
	let pos = 0;

	while (pos < html.length) {
		const offset = html.slice(pos).search(/<[a-z]/i);

		if (-1 === offset) {
			return output + html.slice(pos);
		}

		const start = pos + offset;
		output += html.slice(pos, start);

		const tag = readTag(html, start);

		if (!tag) {
			// The tag never ends (a quote is not closed). A browser drops an allowed tag together with the
			// rest of the text; any other tag was always shown as text up to the next ">".
			const name = html.slice(start + 1).match(/^[^\s/>]*/)[0].toLowerCase();
			const close = html.indexOf('>', start);

			if (allowedTags.includes(name) || -1 === close) {
				return output;
			}

			output += html.slice(start, close + 1).replace(/</g, '&lt;').replace(/>/g, '&gt;');
			pos = close + 1;
			continue;
		}

		if (allowedTags.includes(tag.tagName.toLowerCase())) {
			output += `<${tag.tagName}${tag.parts.map((part) => ('string' === typeof part ? part : cleanAttr(part))).join('')}>`;
		} else {
			output += html.slice(start, tag.end).replace(/</g, '&lt;').replace(/>/g, '&gt;');
		}

		pos = tag.end;
	}

	return output;
};

export default escapeHTML;
