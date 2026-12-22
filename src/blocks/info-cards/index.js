// First: the "Load Google Fonts" setting, before any block CSS is built.
import '../../utils/googleFonts';

import { registerBlockType } from '@wordpress/blocks';
import './editor.scss';
import metadata from './block.json';
import { cardIcon } from './utils/icons';
import Edit from './Components/Backend/Edit';
import exampleImage from '../../images/example-card.jpg';

// Inserter preview: block.json holds the example without a picture (it cannot name a bundled file).
const example = {
	...metadata.example,
	attributes: {
		...metadata.example.attributes,
		cards: metadata.example.attributes.cards.map(card => ({ ...card, img: exampleImage }))
	}
};

registerBlockType(metadata, {
	edit: Edit,
	icon: cardIcon,
	example,
	save: () => null
});
