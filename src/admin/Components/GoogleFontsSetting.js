import { useState, useEffect } from 'react';
import { __ } from '@wordpress/i18n';

import useWPAjax from '../../../../bpl-tools/hooks/useWPAjax';
import { checkCircleIcon, closeIcon } from '../../../../bpl-tools/Admin/utils/icons';
import '../../../../bpl-tools/Admin/Settings/style.scss';

/**
 * Settings page: the "Load Google Fonts" setting (same look as the bpl-tools Settings page).
 *
 * Off on a new site: a Google font chosen in a block's Typography loads from Google only after an
 * administrator turns this on. A site that used the plugin before this setting existed starts with it on
 * (includes/class-infocards-settings.php), so its blocks look and work the same after the update.
 * Saved by the AJAX action infocards_save_google_fonts.
 */
const GoogleFontsSetting = ({ version, googleFonts = false, googleFontsNonce = '' }) => {
	const [enabled, setEnabled] = useState(true === googleFonts);
	const [notice, setNotice] = useState('');

	const { data, saveData, isLoading, error } = useWPAjax('infocards_save_google_fonts', { nonce: googleFontsNonce }, false) || {};

	useEffect(() => {
		if (data) {
			setEnabled(true === data.enabled);
			setNotice(data.message || '');
			const t = setTimeout(() => setNotice(''), 4000);
			return () => clearTimeout(t);
		}
	}, [data]);

	useEffect(() => {
		if (error) {
			setNotice(__('Failed to save setting.', 'info-cards'));
		}
	}, [error]);

	const toggle = () => {
		if (isLoading || !saveData) {
			return;
		}
		setNotice('');
		saveData({ enabled: String(!enabled) });
	};

	return <div className='bPlDashboardSettings infoCardsSettings'>
		<header className='settingsHero'>
			<span className='settingsEyebrow'>{__('Settings', 'info-cards')}</span>
			<h1>{__('Manage plugin preferences', 'info-cards')}</h1>
			<p>{__('Control how Info Cards behaves on your site.', 'info-cards')}</p>
		</header>

		<section className='settingsCard'>
			<header className='settingsCardHead'>
				<div>
					<h2>{__('Load Google Fonts', 'info-cards')}</h2>
					<p>{__('When this is on, a Google font chosen in an Info Cards block\'s Typography is loaded from Google Fonts (fonts.googleapis.com and fonts.gstatic.com) on the pages that show the block and in the editor. Each visitor\'s browser then sends its IP address and the requested font to Google. When it is off, nothing is loaded from Google and the text uses the font only if the theme or the visitor\'s device has it.', 'info-cards')}</p>
				</div>
			</header>

			<footer className='settingsCardFoot'>
				<div className='toggleRow'>
					<label className='settingsToggle'>
						<input
							type='checkbox'
							checked={enabled}
							onChange={toggle}
							disabled={isLoading}
							aria-label={__('Load Google Fonts', 'info-cards')}
						/>
						<span className='toggleSlider' />
					</label>

					<div className='toggleLabel'>
						<strong>{enabled ? __('Google Fonts are ON', 'info-cards') : __('Google Fonts are OFF', 'info-cards')}</strong>
						<span>{enabled ? __('Chosen fonts load from Google', 'info-cards') : __('Nothing is loaded from Google', 'info-cards')}</span>
					</div>
				</div>

				{isLoading && <span className='settingsSaving'>{__('Saving…', 'info-cards')}</span>}
				{version && <span className='settingsVer'>v{version}</span>}
			</footer>
		</section>

		{notice && <div className='settingsToast success' role='status'>
			{checkCircleIcon}
			<span>{notice}</span>
			<button onClick={() => setNotice('')} aria-label={__('Dismiss', 'info-cards')}>
				{closeIcon}
			</button>
		</div>}
	</div>;
};

export default GoogleFontsSetting;
