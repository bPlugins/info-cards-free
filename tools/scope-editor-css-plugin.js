/**
 * Limits the global bpl-tools rules in the block's editor stylesheet to this plugin's own block and panels.
 *
 * build/blocks/info-cards/index.css loads on every block editor screen. bpl-tools' Components/style.scss
 * brings a few rules that would also reach the controls of other blocks and plugins. bpl-tools
 * is shared by several bPlugins products and is not edited; the emitted file is changed instead:
 *
 * - `.mt5`, `.mt10`… : only in this plugin's inspector tabs and popovers.
 * - `.components-button.has-icon .dashicon` margin: there and in the block itself (card image upload).
 * - max-width of `.editor-styles-wrapper`: only in a post that has this block, whose editor canvas looks as
 *   before. Other posts get WordPress' own width.
 * - max-width of `[data-align=full]`: only this block, and the wrapper that classic themes put around it.
 *
 * Every limit is inside :where(), so the specificity, and with it the result in the block, is unchanged.
 *
 * The dashboard stylesheet (admin-dashboard.css) uses names that every bPlugins plugin has. They get this
 * plugin's own: the keyframes and the --bpl-dashboard-* variables are renamed, together with every use, and
 * .dashboardBlocks counts only inside this plugin's dashboard.
 *
 * It also drops @keyframes that no rule of the same file uses any more (index.css and admin-dashboard.css).
 */
const postcss = require('postcss');

const BLOCK = '.wp-block-icb-cards';
const PANELS = '.bPlTabPanel,.bPlDropdownPopover';

// Each global rule: which selectors, and the limited selector.
const GLOBAL_RULES = [
	{
		name: 'spacing utilities',
		test: /^\.(gap|m[tblr])\d+$/,
		limit: (selector) => `:where(${PANELS}) ${selector}`,
	},
	{
		name: 'button dashicon',
		test: /^\.components-button\.has-icon \.dashicon$/,
		limit: (selector) => `:where(${PANELS},${BLOCK}) ${selector}`,
	},
	{
		name: 'canvas width',
		test: /^\.edit-post-visual-editor \.editor-styles-wrapper$/,
		limit: (selector) => `${selector}:where(:has(${BLOCK}))`,
	},
	{
		name: 'full width blocks',
		test: /^\.(block-editor-block-list__block|wp-block)\[data-align=["']?full["']?\]$/,
		limit: (selector) => `:where(.editor-styles-wrapper) ${selector}:where(${BLOCK},:has(>${BLOCK}))`,
	},
];

// Dashboard: keyframes of bpl-tools and their name in this plugin.
const KEYFRAMES = {
	bPlOverviewPulse: 'infocardsOverviewPulse',
	bplSettingsToastIn: 'infocardsSettingsToastIn',
	bPlToastSlideInUp: 'infocardsToastSlideInUp',
};
const DASHBOARD = '#bpInfoCardsBlock';

const EDITOR_CSS = /(^|\/)blocks\/info-cards\/index\.css$/;
const DASHBOARD_CSS = /(^|\/)admin-dashboard\.css$/;

const isKeyframes = (node) => 'atrule' === node?.type && /keyframes$/i.test(node.name);

/** Limits the global rules. Returns the names of the rules that were not found. */
const scopeRules = (root) => {
	const missing = new Set(GLOBAL_RULES.map(({ name }) => name));

	root.walkRules((rule) => {
		if (isKeyframes(rule.parent)) {
			return;
		}

		let changed = false;
		const selectors = rule.selectors.map((selector) => {
			const found = GLOBAL_RULES.find(({ test }) => test.test(selector));
			if (!found) {
				return selector;
			}
			changed = true;
			missing.delete(found.name);
			return found.limit(selector);
		});

		if (changed) {
			rule.selectors = selectors;
		}
	});

	return [...missing];
};

const dropUnusedKeyframes = (root) => {
	const used = new Set();
	root.walkDecls(/^(-webkit-)?animation(-name)?$/i, ({ value }) => {
		(value.match(/[\w-]+/g) || []).forEach((word) => used.add(word));
	});

	root.walkAtRules(/keyframes$/i, (atRule) => {
		if (!used.has(atRule.params.replace(/["']/g, ''))) {
			atRule.remove();
		}
	});
};

/** Gives the dashboard's shared names this plugin's own. Returns the names that were not found. */
const ownDashboardNames = (root) => {
	const missing = new Set([...Object.keys(KEYFRAMES), '--bpl-dashboard-*', '.dashboardBlocks']);
	const keyframes = new RegExp(`(?<![\\w-])(?:${Object.keys(KEYFRAMES).join('|')})(?![\\w-])`, 'g');
	const variable = /--bpl-dashboard-/g;
	const ownVariable = (text) => text.replace(variable, () => {
		missing.delete('--bpl-dashboard-*');
		return '--infocards-dashboard-';
	});

	root.walkAtRules(/keyframes$/i, (atRule) => {
		if (KEYFRAMES[atRule.params]) {
			missing.delete(atRule.params);
			atRule.params = KEYFRAMES[atRule.params];
		}
	});

	root.walkDecls((decl) => {
		decl.prop = ownVariable(decl.prop);
		decl.value = ownVariable(decl.value);
		if (/^(-webkit-)?animation(-name)?$/i.test(decl.prop)) {
			decl.value = decl.value.replace(keyframes, (name) => KEYFRAMES[name]);
		}
	});

	root.walkRules((rule) => {
		if (!isKeyframes(rule.parent) && rule.selector.includes('.dashboardBlocks')) {
			missing.delete('.dashboardBlocks');
			rule.selectors = rule.selectors.map((selector) => selector.startsWith('.dashboardBlocks') ? `:where(${DASHBOARD}) ${selector}` : selector);
		}
	});

	return [...missing];
};

class ScopeEditorCssPlugin {
	apply(compiler) {
		const { Compilation, WebpackError, sources } = compiler.webpack;

		compiler.hooks.thisCompilation.tap('ScopeEditorCssPlugin', (compilation) => {
			compilation.hooks.processAssets.tap(
				{ name: 'ScopeEditorCssPlugin', stage: Compilation.PROCESS_ASSETS_STAGE_OPTIMIZE_INLINE },
				(assets) => {
					Object.keys(assets).filter((file) => EDITOR_CSS.test(file) || DASHBOARD_CSS.test(file)).forEach((file) => {
						const css = assets[file].source().toString();
						const root = postcss.parse(css);

						if (EDITOR_CSS.test(file)) {
							// Not found: bpl-tools changed the selector, and the rule would be global again unnoticed.
							scopeRules(root).forEach((name) => {
								compilation.errors.push(new WebpackError(`${file}: the bpl-tools rule "${name}" was not found. Check tools/scope-editor-css-plugin.js.`));
							});
						}
						dropUnusedKeyframes(root);

						if (DASHBOARD_CSS.test(file)) {
							ownDashboardNames(root).forEach((name) => {
								compilation.errors.push(new WebpackError(`${file}: the bpl-tools name "${name}" was not found. Check tools/scope-editor-css-plugin.js.`));
							});
						}

						const next = root.toString();
						if (next !== css) {
							compilation.updateAsset(file, new sources.RawSource(next));
						}
					});
				}
			);
		});
	}
}

module.exports = ScopeEditorCssPlugin;
