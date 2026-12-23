/**
 * Webpack loader (see webpack.config.js). It runs on the CSS that sass-loader compiled and removes the
 * rules of bpl-tools components that this plugin does not use (sale text, date picker, video modal…).
 * bpl-tools is shared by several bPlugins products and is not edited.
 *
 * Only selectors that contain one of the classes in UNUSED go; the other selectors of the same rule stay.
 * webpack.config.js fails the build when one of these classes appears in a built script, so a rule can
 * not be removed while something uses it.
 */
const postcss = require( 'postcss' );

const UNUSED = require( './unused-css-classes' );

const names = UNUSED.map( ( name ) => name.replace( /\*$/, '[\\w-]*' ) );

const pattern = new RegExp( `\\.(?:${ names.join( '|' ) })(?![\\w-])` );

// Splits a selector list at its top-level commas.
const { list } = postcss;

module.exports = function stripUnusedCss( source, sourceMap, meta ) {
	const root = postcss.parse( source );

	root.walkRules( ( rule ) => {
		const selectors = list.comma( rule.selector );
		const kept = selectors.filter( ( selector ) => ! pattern.test( selector ) );

		if ( ! kept.length ) {
			rule.remove();
		} else if ( kept.length < selectors.length ) {
			rule.selector = kept.join( ',' );
		}
	} );

	// Media queries that are empty now.
	root.walkAtRules( /^(media|supports)$/, ( atRule ) => {
		if ( atRule.nodes && ! atRule.nodes.length ) {
			atRule.remove();
		}
	} );

	this.callback( null, root.toString(), sourceMap, meta );
};
