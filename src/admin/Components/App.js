import { HashRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import { __ } from '@wordpress/i18n';

// Free variants (bpl-tools v3.1.2): no Pro plan badge, Pro ad panel or isPremium branches in the bundle.
import Blocks from '../../../../bpl-tools/Admin/Blocks/Free';
import Demos from '../../../../bpl-tools/Admin/Demos';
// The Base components take the product data as a prop: the bundled copy (utils/product-17727.js) is used,
// so the Pricing and Feature Comparison pages make no request to api.bplugins.com.
import PricingBase from '../../../../bpl-tools/Admin/Pricing/Base';
import FeatureCompareBase from '../../../../bpl-tools/Admin/FeatureCompare/Base';

import Layout from './Layout';
import Welcome from './Welcome';
import GoogleFontsSetting from './GoogleFontsSetting';
import useBlocksSettings from '../hooks/useBlocksSettings';
import blocks from '../utils/blocks';
import { demoInfo, pricingInfo, welcomeInfo } from '../utils/data';
import product from '../utils/product-17727';

// Old bookmarks (#/our-plugins) fall through to "*" and open the Welcome page.
const App = (props) => {
	const { adminUrl, action, nonce } = props;
	const { data, internalStatus, saveToBackend } = useBlocksSettings(action, nonce);

	return <Router>
		<Routes>
			<Route path='/' element={<Layout {...props} />}>
				<Route index element={<Welcome {...props} {...welcomeInfo(adminUrl)} />} />

				<Route path='welcome' element={<Welcome {...props} {...welcomeInfo(adminUrl)} />} />

				<Route path='blocks' element={<Blocks {...props} pageTitle={__('All Blocks', 'info-cards')} allBlocks={blocks} disabledBlocks={data} status={internalStatus} onChange={saveToBackend} />} />

				<Route path='demos' element={<Demos demoInfo={demoInfo} {...props} />} />

				<Route path='pricing' element={<PricingBase pricingInfo={pricingInfo} options={{}} {...props} product={product} />} />

				<Route path='feature-comparison' element={<FeatureCompareBase plans={['free', 'pro']} {...props} product={product} ctaBanner={{ description: __('Info Cards Pro adds 7 more themes, 8 more card blocks and custom date ranges in the analytics, with a 14-day money-back guarantee.', 'info-cards') }} />} />

				<Route path='settings' element={<GoogleFontsSetting {...props} />} />

				<Route path='*' element={<Navigate to='/welcome' replace />} />
			</Route>
		</Routes>
	</Router>;
};
export default App;
