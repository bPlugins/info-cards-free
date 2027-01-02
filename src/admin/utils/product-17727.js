import { __ } from '@wordpress/i18n';

// Plans of the Pricing and Feature Comparison pages, bundled so that they load nothing.
export default {
	id: '17727',
	slug: 'info-cards',
	title: __('Info Cards', 'info-cards'),
	plans: [
		{
			id: '29467',
			name: 'free',
			title: __('Free', 'info-cards'),
			features: [
				{ title: __('Fully Customizable Cards', 'info-cards') },
				{ title: __('Custom Color Controls', 'info-cards') },
				{ title: __('6 Built-In Themes', 'info-cards') },
				{ title: __('Column & Gap Settings', 'info-cards') },
				{ title: __('Image Support in Cards', 'info-cards') },
				{ title: __('Button & Card Links', 'info-cards') },
				{ title: __('Typography Controls', 'info-cards') },
				{ title: __('Responsive Card Layout', 'info-cards') },
				{ title: __('Shortcode to Use Info Cards Anywhere', 'info-cards') },
				{ title: __('Gradient Backgrounds', 'info-cards') },
				{ title: __('Card Radius, Padding & Shadow', 'info-cards') },
				{ title: __('Click Analytics with CSV Export', 'info-cards') },
			],
		},
		{
			id: '29468',
			name: 'pro',
			title: __('Pro', 'info-cards'),
			pricing: [
				{
					licenses: 1,
					lifetime: 29.99,
				},
				{
					licenses: 3,
					lifetime: 59.99,
				},
				{
					licenses: null,
					lifetime: 199,
				},
			],
			features: [
				{ title: __('Fully Customizable Cards', 'info-cards') },
				{ title: __('Custom Color Controls', 'info-cards') },
				{ title: __('6 Built-In Themes', 'info-cards') },
				{ title: __('Column & Gap Settings', 'info-cards') },
				{ title: __('Image Support in Cards', 'info-cards') },
				{ title: __('Button & Card Links', 'info-cards') },
				{ title: __('Typography Controls', 'info-cards') },
				{ title: __('Responsive Card Layout', 'info-cards') },
				{ title: __('Shortcode to Use Info Cards Anywhere', 'info-cards') },
				{ title: __('Gradient Backgrounds', 'info-cards') },
				{ title: __('Card Radius, Padding & Shadow', 'info-cards') },
				{ title: __('Click Analytics with CSV Export', 'info-cards') },
				{ title: __('7 More Ready-Made Themes', 'info-cards') },
				{ title: __('8 More Card Blocks', 'info-cards') },
				{ title: __('Advanced Layout Templates', 'info-cards') },
				{ title: __('Hover & Animation Effects of the Pro Themes', 'info-cards') },
				{ title: __('Custom Analytics Date Ranges', 'info-cards') },
			],
		},
	],
};
