/**
 * Classes of bpl-tools (and of the date picker it styles) that this plugin never prints. Their CSS is left
 * out of the build by strip-unused-css-loader.js. A trailing * stands for any ending.
 */
module.exports = [
	// Components: sale text, "now editing" outline, rating help, media area, date picker.
	'onSale',
	'bPlNowEditing',
	'rateUs',
	'bPlMediaArea*',
	'CalendarDay*',
	'DayPickerNavigation*',
	// Dashboard: video modal; the danger zone and confirm dialog of the bpl-tools Settings page.
	'bPlVideoModal*',
	'dangerZone',
	'dangerBadge',
	'confirm[A-Z]*',
];
