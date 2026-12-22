/**
 * Adds a direct-access guard to the generated build/**\/*.asset.php files.
 *
 * WordPress includes these files with ABSPATH defined; opened directly they would only return an
 * array, but the WordPress.org guidelines ask for the guard in every PHP file of the package.
 * The returned array is unchanged.
 */
class AssetPhpGuardPlugin {
	apply(compiler) {
		const { Compilation, sources } = compiler.webpack;

		compiler.hooks.thisCompilation.tap('AssetPhpGuardPlugin', (compilation) => {
			compilation.hooks.processAssets.tap(
				{ name: 'AssetPhpGuardPlugin', stage: Compilation.PROCESS_ASSETS_STAGE_REPORT },
				(assets) => {
					Object.keys(assets)
						.filter((file) => /\.asset\.php$/.test(file))
						.forEach((file) => {
							const src = assets[file].source().toString();
							if (src.startsWith('<?php return ')) {
								compilation.updateAsset(file, new sources.RawSource(src.replace('<?php return ', "<?php if ( ! defined( 'ABSPATH' ) ) { exit; } return ")));
							}
						});
				}
			);
		});
	}
}

module.exports = AssetPhpGuardPlugin;
