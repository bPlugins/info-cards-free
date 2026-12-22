/**
 * Google Fonts follow the "Load Google Fonts" setting (Info Cards > Help And Demo > Settings), which is
 * off unless an administrator turned it on (WordPress.org guideline 7: no request to another server
 * without consent). A site that used the plugin before the setting existed starts with it on
 * (includes/class-infocards-settings.php), so its cards look and work the same after the update.
 *
 * Editor only: includes/class-infocards-plugin.php prints window.infoCardsGoogleFonts ({ enabled, settingsUrl })
 * before the editor script. The front end reads data-google-fonts from the block instead (view.js).
 * While off, bpl-tools prints no fonts.googleapis.com @import; the chosen font-family is still applied.
 *
 * Imported first by src/blocks/info-cards/index.js.
 */
import { setGoogleFonts } from '../../../bpl-tools/utils/googleFonts';

const { enabled = false, settingsUrl = '' } = ( 'undefined' !== typeof window && window.infoCardsGoogleFonts ) || {};

setGoogleFonts( {
	enabled: true === enabled,
	settingsUrl: 'string' === typeof settingsUrl ? settingsUrl : '',
} );
