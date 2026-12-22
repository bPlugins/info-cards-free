import { Outlet, Link, useLocation } from 'react-router-dom';

import { __ } from '@wordpress/i18n';

import Header from '../../../../bpl-tools/Admin/Header/Free';

const navigation = [
	{ name: __( 'Welcome', 'info-cards' ),            href: '/welcome' },
	{ name: __( 'Blocks', 'info-cards' ),             href: '/blocks' },
	{ name: __( 'Demos', 'info-cards' ),              href: '/demos' },
	{ name: __( 'Pricing', 'info-cards' ),            href: '/pricing' },
	{ name: __( 'Feature Comparison', 'info-cards' ), href: '/feature-comparison' },
	{ name: __( 'Settings', 'info-cards' ),           href: '/settings' },
];

const Layout = (props) => {

	const location = useLocation();

	return <div className='bPlDashboard'>
		<Header {...props}>
			<nav className='bPlDashboardNav'>
				{navigation?.map((item, index) => <Link
						key={index}
						to={item.href}
						className={`navLink ${location.pathname === item.href ? 'active' : ''}`}
					>
						{item.name}
					</Link>)}
			</nav>
		</Header>

		<main className='bPlDashboardMain'>
			<Outlet />
		</main>
	</div>
}
export default Layout;
