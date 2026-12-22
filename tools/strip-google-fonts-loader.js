/**
 * Webpack loader (see webpack.config.js). It runs on the CSS that sass-loader compiled and
 * removes `@import` rules that point at https://fonts.googleapis.com from it (Sass prints
 * them as `@import"https://..."`). Older bpl-tools versions put one in bpl-tools/Admin/style.scss
 * (pulled into src/admin/dashboard.scss by Sass), which asks Google Fonts for the
 * dashboard's Lato and Roboto. Those fonts are bundled locally instead
 * (assets/css/fonts.css), so the dashboard makes no request to Google.
 *
 * @param {string} source    Compiled CSS.
 * @param {Object} sourceMap Source map from sass-loader, passed on untouched.
 * @param {Object} meta      Loader meta data, passed on untouched.
 */
module.exports = function stripGoogleFonts( source, sourceMap, meta ) {
	this.callback(
		null,
		source.replace( /@import\s*(?:url\(\s*['"]?|['"])https:\/\/fonts\.googleapis\.com\/[^'")]*['"]?\s*\)?\s*;?/g, '' ),
		sourceMap,
		meta
	);
};
