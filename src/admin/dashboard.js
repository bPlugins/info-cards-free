import { createRoot } from 'react-dom/client';

import DealPage from '../../../bpl-tools/Admin/DealPage';

import './dashboard.scss';
import App from './Components/App';
import { dashboardInfo, dealPageInfo } from './utils/data';

// Reads the JSON printed on the container, renders into it, then removes the attribute
const mount = (id, render) => {
	const el = document.getElementById(id);

	// Freemius opt-in/licence screens render on these pages in place of the container
	if (!el) {
		return;
	}

	let info = {};
	try {
		const raw = el.dataset.info;
		if (raw && raw !== 'undefined' && raw !== '') {
			info = JSON.parse(raw);
		}
	} catch (e) {
		// eslint-disable-next-line no-console
		console.warn('Info Cards: Invalid data JSON', e);
	}

	createRoot(el).render(render(info));

	el.removeAttribute('data-info');
};

document.addEventListener('DOMContentLoaded', () => {
	mount('bpInfoCardsBlock', info => <App {...dashboardInfo(info)} />);

	// The sale page, shown under its own submenu while a sale runs
	mount('icbDeal', info => <DealPage {...dealPageInfo(info)} />);
});
