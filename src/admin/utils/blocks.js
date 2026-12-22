/**
 * Blocks of this plugin, for the dashboard "Blocks" page.
 *
 *   name     {string}  the build/blocks/<name> folder (stored in the icbBlocks option: never rename)
 *   title    {string}  label
 *   icon     {JSX}     icon
 *   required {boolean} cannot be turned off
 */
import { infoCardsIcon } from '../../utils/icons';

export default [
	{
		name: 'info-cards',
		title: 'Info Cards',
		icon: infoCardsIcon,
		required: true,
	},
];
