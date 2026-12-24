import { __ } from '@wordpress/i18n';

import '../../../../bpl-tools/Admin/Welcome/style.scss';
import OverviewBase from '../../../../bpl-tools/Admin/Welcome/Overview/Base';
import GettingStarted from '../../../../bpl-tools/Admin/Welcome/GettingStarted';
import Changelog from '../../../../bpl-tools/Admin/Welcome/Changelog';
import Info from '../../../../bpl-tools/Admin/Welcome/Info';
import { arrowRightIcon } from '../../../../bpl-tools/Admin/utils/icons';

/**
 * Welcome page: bpl-tools Admin/Welcome/Free, without the crown on "Upgrade to Pro".
 */
const Welcome = (props) => {
	const { gettingStarted, pages, changelogsLimit, changelogsReadMoreLabel } = props;

	return <div className='bPlDashboardWelcome'>
		<div className='heroRow'>
			<OverviewBase
				{...props}
				planBadge={<span className='planBadge isFree'>{__('Free Plan', 'info-cards')}</span>}
				upgradeLink={<a className='ghostBtn' href='#pricing'>
					{__('Upgrade to Pro', 'info-cards')}
					{arrowRightIcon}
				</a>}
			/>

			<GettingStarted {...gettingStarted} pages={pages} />
		</div>

		<div className='contentRow'>
			<Changelog {...props} limit={changelogsLimit} loadMoreLabel={changelogsReadMoreLabel} />

			<Info {...props} />
		</div>
	</div>;
};
export default Welcome;
