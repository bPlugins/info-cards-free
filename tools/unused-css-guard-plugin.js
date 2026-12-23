/**
 * Fails the build when a built script contains a class from unused-css-classes.js: its CSS was removed by
 * strip-unused-css-loader.js, so the element would have no style.
 * Production builds only: `npm start` keeps unused bpl-tools code, so it would report classes nothing renders.
 */
const UNUSED = require('./unused-css-classes');

class UnusedCssGuardPlugin {
	apply(compiler) {
		if (compiler.options.mode !== 'production') {
			return;
		}

		const { Compilation, WebpackError } = compiler.webpack;

		compiler.hooks.thisCompilation.tap('UnusedCssGuardPlugin', (compilation) => {
			compilation.hooks.processAssets.tap(
				{ name: 'UnusedCssGuardPlugin', stage: Compilation.PROCESS_ASSETS_STAGE_REPORT },
				(assets) => {
					Object.keys(assets).filter((file) => /\.js$/.test(file)).forEach((file) => {
						const source = assets[file].source().toString();

						UNUSED.filter((name) => new RegExp(`['"\`\\s]${name.replace(/\*$/, '[\\w-]*')}['"\`\\s]`).test(source)).forEach((name) => {
							compilation.errors.push(new WebpackError(`${file} uses the class "${name}", whose CSS is removed. Take it out of tools/unused-css-classes.js.`));
						});
					});
				}
			);
		});
	}
}

module.exports = UnusedCssGuardPlugin;
