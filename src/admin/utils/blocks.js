/**
 * Blocks of this plugin, for the dashboard "Blocks" page.
 *
 *   name     {string}  the build/blocks/<name> folder (stored in the icbBlocks option: never rename)
 *   title    {string}  label
 *   icon     {JSX}     icon
 *   required {boolean} cannot be turned off
 */
import { __ } from '@wordpress/i18n';
import { infoCardsIcon } from '../../utils/icons';

export default [
	{
		name: 'info-cards',
		title: __('Info Cards', 'info-cards'),
		icon: infoCardsIcon,
		required: true,
	},
];
