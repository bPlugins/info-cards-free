/**
 * Classes of bpl-tools (and of the date picker it styles) that this plugin never prints. Their CSS is left
 * out of the build by strip-unused-css-loader.js. Entries are regular expressions of a whole class name;
 * a trailing * stands for any ending.
 *
 * Names with variant-*, size-* or fcPlan* are put together at runtime, so the build cannot see them in the
 * scripts. List one only after a check that no component of this plugin passes that value.
 */
module.exports = [
	// Components: sale text, "now editing" outline, rating help, media area, date picker.
	'onSale',
	'bPlNowEditing',
	'rateUs',
	'bPlMediaArea*',
	'CalendarDay*',
	'DayPickerNavigation*',
	// Components: block icon colour, help panel, item title, other popovers, tab, toolbar and button styles.
	'bPlBlockIcon',
	'helpTooltip',
	'helpItem',
	'bplItemTitle',
	'bPlCustomPopover*',
	'bPlColorPopover',
	'bPlAutoTab',
	'mini',
	'bPlToolbar',
	'outline',
	// Button: this plugin shows only the primary variant, without the white look.
	'variant-(?:secondary|danger)',
	'variant-primary\\.white',
	// Dashboard, Demos page: the button group next to the search field.
	'toolbar \\.actions',
	// Core controls that no panel of this block shows.
	'components-datetime*',
	'components-checkbox-control*',
	'components-radio-control*',
	'components-notice*',
	'components-form-token-field*',
	'components-toggle-group-control*',
	// Spacing utilities. In use: mt5, mt10, mt15, mt20 and mb5.
	'flex[1-6]',
	'gap\\d+',
	'mt(?:0|3|30|35)',
	'mb(?:0|3|10|15|20|30|35)',
	'm[lr]\\d+',
	// Dashboard: video modal; the danger zone and confirm dialog of the bpl-tools Settings page.
	'bPlVideoModal*',
	'dangerZone',
	'dangerBadge',
	'confirm[A-Z]*',
	// Dashboard: the other parts of that Settings page, old containers, loading states, licence switcher.
	'settingsStatus*',
	'settingsCardBody',
	'settingsWarn',
	'settingsConfirmModal',
	'cleanupLabel',
	'cleanupList',
	'cleanupDot',
	'linkButton',
	'bPlDashboardContainer',
	'bPlDashboardButtons',
	'bPlDashboardDemosGallery',
	'bPlDashboardPricingLoading',
	'pricingLoadingSpinner',
	'pricingLicense*',
	'pricingCycle*',
	'pricingSave',
	'fcCycle*',
	'fcSave',
	'videoBtn',
	'fromLeft',
	'pricingMultiPlanFeatures',
	'pricingFeatureCheck',
	'bPlDashboardFeatureCompareLoading',
	'fcSpinner',
];
