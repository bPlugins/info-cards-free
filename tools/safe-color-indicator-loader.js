/**
 * Webpack loader (see webpack.config.js) for bpl-tools Components/ColorsControl/ColorsControl.js.
 *
 * ColorsControl shows the saved colours of a setting (Style › Button › Colors) in two core
 * ColorIndicator swatches. ColorIndicator prints the value into style="background: …", and the
 * `background` shorthand also accepts images, so a saved value such as url(…) would make the editor
 * load that address when the panel opens. This loader passes both values through bpl-tools'
 * sanitizeCSSValue() first: every real colour and gradient is shown exactly as before, a value that
 * would load something shows no colour. Only the swatches change; the saved attribute is not touched.
 *
 * bpl-tools is shared by several bPlugins products and is not edited; this plugin's build is fixed
 * instead. If ColorsControl changes so the two swatches are no longer found, the build fails, so the
 * fix can never be lost silently.
 */
const INDICATOR = /colorValue=\{(getShown\([^{}]*\))\}/g;
const EXPECTED = 2;
const IMPORT = "import { sanitizeCSSValue as infoCardsSanitizeCSSValue } from '../../utils/common';\n";

module.exports = function safeColorIndicatorLoader( source ) {
	let count = 0;
	const result = source.replace( INDICATOR, ( match, value ) => {
		count++;
		return `colorValue={infoCardsSanitizeCSSValue(${ value })}`;
	} );

	if ( EXPECTED !== count ) {
		throw new Error( `safe-color-indicator-loader: expected ${ EXPECTED } ColorIndicator values in ${ this.resourcePath }, found ${ count }. Check bpl-tools ColorsControl.` );
	}

	return IMPORT + result;
};
