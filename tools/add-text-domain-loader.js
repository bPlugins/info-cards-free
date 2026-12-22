/**
 * Webpack loader (see webpack.config.js) for the shared bpl-tools source files.
 *
 * bpl-tools is shared by several bPlugins products, so its strings call __( 'Text' ) without a text
 * domain. WordPress.org asks that every string in the package uses the plugin's own domain, and
 * strings without one can never be translated. This loader adds 'info-cards' to each call that has no
 * domain: __( 'Text' ) → __( 'Text', 'info-cards' ), _x( text, context ), _n( single, plural, n ) and
 * _nx( single, plural, n, context ) likewise. Calls that already pass a domain are left alone.
 * The English text is unchanged, so nothing on screen changes. bpl-tools itself is not edited.
 */
const DOMAIN = "'info-cards'";

// Number of arguments each function takes before the domain.
const ARGS = { __: 1, _x: 2, _n: 3, _nx: 4 };

const CALL = /(^|[^\w$.])(__|_x|_nx|_n)\(/g;

/**
 * From the index right after "(", walks to the matching ")" and returns the index of that ")"
 * and the number of top-level arguments. Strings, template literals and comments are skipped.
 */
function scanArgs( src, start ) {
	let depth = 0;
	let args = 0;
	let sawToken = false;
	for ( let i = start; i < src.length; i++ ) {
		const c = src[ i ];
		if ( c === '"' || c === "'" || c === '`' ) {
			const q = c;
			for ( i++; i < src.length && src[ i ] !== q; i++ ) {
				if ( src[ i ] === '\\' ) {
					i++;
				} else if ( q === '`' && src[ i ] === '$' && src[ i + 1 ] === '{' ) {
					// Skip a ${ … } expression inside a template literal.
					let d = 0;
					for ( i++; i < src.length; i++ ) {
						if ( src[ i ] === '{' ) d++;
						else if ( src[ i ] === '}' && --d === 0 ) break;
					}
				}
			}
			sawToken = true;
			continue;
		}
		if ( c === '/' && src[ i + 1 ] === '/' ) {
			i = src.indexOf( '\n', i );
			if ( i < 0 ) return null;
			continue;
		}
		if ( c === '/' && src[ i + 1 ] === '*' ) {
			i = src.indexOf( '*/', i + 2 ) + 1;
			if ( i <= 0 ) return null;
			continue;
		}
		if ( c === '(' || c === '[' || c === '{' ) {
			depth++;
			sawToken = true;
		} else if ( c === ')' || c === ']' || c === '}' ) {
			if ( depth === 0 ) {
				return { end: i, args: sawToken ? args + 1 : 0 };
			}
			depth--;
		} else if ( c === ',' && depth === 0 ) {
			args++;
		} else if ( ! /\s/.test( c ) ) {
			sawToken = true;
		}
	}
	return null;
}

module.exports = function addTextDomain( source ) {
	let out = '';
	let last = 0;
	let match;
	CALL.lastIndex = 0;
	while ( ( match = CALL.exec( source ) ) ) {
		const fn = match[ 2 ];
		const open = match.index + match[ 0 ].length;
		const scan = scanArgs( source, open );
		if ( ! scan ) continue;
		// A trailing comma before ")" does not start another argument.
		const inner = source.slice( open, scan.end );
		const trailingComma = /,\s*$/.test( inner );
		const args = trailingComma ? scan.args - 1 : scan.args;
		if ( args === ARGS[ fn ] ) {
			const insertAt = trailingComma ? open + inner.search( /,\s*$/ ) : scan.end;
			out += source.slice( last, insertAt ) + ', ' + DOMAIN;
			last = insertAt;
		}
	}
	return out + source.slice( last );
};
