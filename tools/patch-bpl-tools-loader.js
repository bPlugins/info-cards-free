/**
 * Webpack loader (see webpack.config.js): leaves out parts of bpl-tools that this plugin does not show, so
 * they are not in the build. bpl-tools is shared by several bPlugins products and is not edited.
 *
 * If bpl-tools changes and a part is not found any more, the build fails, so nothing comes back unnoticed.
 */
const icon = (name) => new RegExp(`(export const ${name} = )<svg[\\s\\S]*?</svg>;`);

const PATCHES = {
	// Dashboard icons: no crown and no padlock (nothing in this plugin is locked). "Secure checkout" gets a shield.
	'Admin/utils/icons.js': [
		[icon('crownIcon'), '$1null;'],
		[icon('upgradeProIcon'), '$1null;'],
		[icon('lockIcon'), `$1<svg viewBox='0 0 24 24' fill='none' stroke='currentColor' strokeWidth={2} strokeLinecap='round' strokeLinejoin='round'>
	<path d='M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6l8-3zM9 12l2 2 4-4' />
</svg>;`],
	],
	// The same crown in the general icon file. Its icons have no ";" at the end, so icon() does not fit here.
	'utils/icons.js': [[/(export const crownIcon = )<svg[\s\S]*?<\/svg>/, '$1null']],
	// Every plan is a lifetime plan: no billing cycle switch and no "Save N%".
	'Admin/Pricing/Base.js': [
		[/\{cycles\.length > 1 && <div className='pricingCycleWrap'>/, "{false && <div className='pricingCycleWrap'>"],
		[/const annualSavingsLabel = annualSavingsPct > 0 \? sprintf\([\s\S]*?\) : '';/, "const annualSavingsLabel = '';"],
	],
	'Admin/FeatureCompare/Base.js': [[/\{cycles\.length > 1 && <div className='fcCycleWrap'>/, "{false && <div className='fcCycleWrap'>"]],
	// The Welcome page has no tutorial videos.
	'Admin/Welcome/GettingStarted/index.js': [[/\{videoLink && <a/, '{false && <a']],
	// The sanitizer for SVG files is not used here; without the mark the bundler has to keep it.
	'utils/common.js': [[/= new SVGSanitizer\(\)/, '= /*#__PURE__*/ new SVGSanitizer()']],
};

module.exports = function patchBplTools(source) {
	const file = this.resourcePath.replace(/\\/g, '/');
	const name = Object.keys(PATCHES).find((path) => file.endsWith(`/bpl-tools/${path}`));

	return (PATCHES[name] || []).reduce((code, [search, replacement]) => {
		if (!search.test(code)) {
			throw new Error(`patch-bpl-tools-loader: ${search} was not found in ${file}. Check bpl-tools.`);
		}

		return code.replace(search, replacement);
	}, source);
};
