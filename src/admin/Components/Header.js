import { __ } from '@wordpress/i18n';

import HeaderBase from '../../../../bpl-tools/Admin/Header/Base';
import Button from '../../../../bpl-tools/Components/Button/Button';

const arrowIcon = <svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' stroke='currentColor' style={{ fill: 'none' }} strokeLinecap='round' strokeLinejoin='round' aria-hidden='true'>
	<path d='M3 9L9 3M4 3H9V8' />
</svg>;

/**
 * Dashboard header: the bpl-tools free header with an arrow, not a padlock, on the "Upgrade Pro" button
 * (nothing in this plugin is locked).
 */
const Header = (props) => <HeaderBase {...props} buttons={<Button className='upgrade' href='#pricing'>
	{arrowIcon}
	{__('Upgrade Pro', 'info-cards')}
</Button>} />;
export default Header;
