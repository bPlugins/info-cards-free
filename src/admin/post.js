import { __ } from '@wordpress/i18n';

import './post.scss';

// "ShortCodes" list table: a click on a shortcode copies it (markup printed by InfoCards_Plugin::manage_custom_column).
document.addEventListener('click', e => {
	const input = e.target?.closest?.('.infoCardsAdminShortcode input');

	if (!input) {
		return;
	}

	const tooltip = input.parentElement.querySelector('.infoCardsTooltip');
	const done = () => {
		if (tooltip) {
			tooltip.textContent = __('Copied Successfully!', 'info-cards');
			setTimeout(() => {
				tooltip.textContent = __('Copy To Clipboard', 'info-cards');
			}, 1500);
		}
	};

	input.select();
	input.setSelectionRange(0, 99999); // For mobile devices

	if (window.navigator?.clipboard?.writeText && window.isSecureContext) {
		window.navigator.clipboard.writeText(input.value).then(done, () => {
			document.execCommand('copy');
			done();
		});
	} else {
		document.execCommand('copy');
		done();
	}
});
