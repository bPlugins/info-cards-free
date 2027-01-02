		import {
		getBackgroundCSS,
		getColorsCSS,
		getMultiShadowCSS,
		getTypoCSS,
		} from "../../../../../../bpl-tools/utils/getCSS";
		import { getBoxValue } from "../../../../../../bpl-tools/utils/functions";
		import { sanitizeCSSValue } from "../../../../../../bpl-tools/utils/common";

		// A comment that is left open would swallow the rest of the block's CSS ("red//**" becomes "red/*" when it is
		// cleaned). None of the CSS here has a comment, so none may start. Addresses may contain "/*" and stay.
		const CSS = ({ children }) => <style>{children.flat().join('').replace(/url\([^)]*\)|"[^"]*"|\/+\*+/g, part => part.startsWith('/') ? '' : part)}</style>;

		const Style = ({ attributes, id }) => {
		const {
			cards,
			background,
			btnPadding,
			padding,
			titleColor,
			titleTypo,
			descColor,
			descTypo,
			btnTypo,
			contentAlign,
			btnRadius,
			contentPadding,
			cardPadding,
			cardShadow,
			cardRadius,
			imgHeight,
			columnGap,
			rowGap,
			btnAlign,
			btnColors,
			btnHovColors,
		} = attributes;




		const mainSl = `#${id}`;

		//  first 1-5 (default ta dhore 6 ta )  theme ar jonno 
		const cardsSl = `#${id} .infocards-cards`;


		// Values printed as they are into the CSS: anything that could end the rule ({ } ; < >) or load
		// something (url(), src(), @import) is removed. Every real length, alignment and colour is unchanged.
		const clean = value => {
			const css = sanitizeCSSValue(value);
			return /src\s*\(/i.test(css) ? '' : css;
		};
		// style.scss has the grids of 1 to 6 columns, the most the editor offers. A higher number (typed in the
		// code editor) gets its grid here.
		const grids = [['desktop', '(min-width: 1025px)'], ['tablet', '(max-width: 1024px)'], ['mobile', '(max-width: 640px)']]
			.map(([device, media]) => [Number(attributes.columns?.[device]), media])
			.filter(([count]) => Number.isInteger(count) && 1 <= count && 12 >= count);
		const manyColumns = grids.some(([count]) => 6 < count)
			? grids.map(([count, media]) => `@media only screen and ${media} { ${cardsSl} { grid-template-columns: repeat(${count}, 1fr); } }`).join('')
			: '';
		const cleanBox = box => clean(getBoxValue(box && 'object' === typeof box ? box : {}));

		// Shadow parts are strings (or numbers); a part that is not a CSS value takes the control's default.
		const shadowDefaults = { hOffset: '0px', vOffset: '0px', blur: '0px', spreed: '0px', color: '#e7f0fe' };
		const cleanShadow = shadow => (Array.isArray(shadow) ? shadow : []).map(item => Object.keys(shadowDefaults).reduce(
			(parts, key) => undefined === parts[key] || '' === parts[key] ? parts : { ...parts, [key]: clean(parts[key]) || shadowDefaults[key] },
			{ ...item }
		));

		return (
			<CSS>
			{`
				${getTypoCSS("", titleTypo)?.googleFontLink}
				${getTypoCSS("", descTypo)?.googleFontLink}
				${getTypoCSS("", btnTypo)?.googleFontLink}
				
				

				${
				getTypoCSS(
					`${cardsSl} .first4Theme .content h2, ${cardsSl} .theme5 .content .details h2`,
					titleTypo
				)?.styles
				}
				${
				getTypoCSS(
					`${cardsSl} .first4Theme .content p, ${cardsSl} .theme5 .content .details p`,
					descTypo
				)?.styles
				}
				${
				getTypoCSS(
					`${cardsSl} .theme5 .content .details .actionBtn button, ${cardsSl} .first4Theme .content .btnWrapper a`,
					btnTypo
				)?.styles
				}

				${manyColumns}
				${cardsSl}{
					${getBackgroundCSS(background)}
					column-gap: ${clean(columnGap)};
					row-gap: ${clean(rowGap)};
					padding: ${cleanBox(padding)};
				}
				${cardsSl} .first4Theme, ${cardsSl} .theme5 .content{
					border-radius: ${clean(cardRadius)};
					padding: ${cleanBox(cardPadding)};
					box-shadow: ${getMultiShadowCSS(cleanShadow(cardShadow))};
				}
				${cardsSl} .first4Theme img{
					height: ${clean(imgHeight)}
				}
				${cardsSl} .first4Theme .content, ${cardsSl} .theme5 .content {
					padding: ${cleanBox(contentPadding)};
					text-align: ${clean(contentAlign)};
				}
				${cardsSl} .first4Theme .content h2, ${cardsSl} .theme5 .content .details h2{
					color: ${clean(titleColor)};
					text-align: ${clean(contentAlign)};
				}
				${cardsSl} .first4Theme .content p, ${cardsSl} .theme5 .content .details  p{
					text-align: ${clean(contentAlign)};
					color: ${clean(descColor)};
				}
				${cardsSl} .first4Theme .content .btnWrapper, ${cardsSl} .theme5 .content .details .actionBtn{
					justify-content: ${clean(btnAlign)}
				}
				${cardsSl}  .first4Theme .content a, ${cardsSl} .theme5 .content .details .actionBtn button{

					${getColorsCSS(btnColors)};
					border-radius: ${clean(btnRadius)};
					padding: ${cleanBox(btnPadding)}
				}
				${cardsSl}  .first4Theme .content a:hover, ${cardsSl} .theme5 .content .details .actionBtn button:hover {
					${getColorsCSS(btnHovColors)}
				}
			`}
			{cards.map((card, index) => {
				const { background } = card;
				return `
				${cardsSl} .first4Theme.card-${index}, ${cardsSl} .theme5.card-${index} .content{
					${getBackgroundCSS(background, true, true, false)}
				}






				



			`;
			})}
			</CSS>
		);
		};

		export default Style;
