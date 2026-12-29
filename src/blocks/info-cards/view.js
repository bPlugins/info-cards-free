import { createRoot } from "react-dom/client";
import "./style.scss";

import Style from './Components/Common/Style';
import { getCardContentFront } from "./Components/Frontend/getContent";
import { setGoogleFonts } from '../../../../bpl-tools/utils/googleFonts';

const SAFE_ID = /^[A-Za-z][\w-]*$/;

window.addEventListener("DOMContentLoaded", () => {
  const allCards = document.querySelectorAll(".wp-block-icb-cards");

  // The "Load Google Fonts" setting. It is printed next to this script (class-infocards-plugin.php) and not
  // read from the blocks: anyone who may write a post could type a block's markup. Missing means off.
  setGoogleFonts(true === window.infoCardsView?.googleFonts);

  allCards.forEach((cardsEl, index) => {
    // One broken block must not stop the other blocks on the page.
    let attributes;
    try {
      attributes = JSON.parse(cardsEl.dataset.attributes);
    } catch (e) {
      // eslint-disable-next-line no-console
      console.warn("Info Cards: invalid block data", e);
      return;
    }

    if (!attributes || "object" !== typeof attributes) {
      return;
    }

    // render.php always prints both. A wrapper without them stays empty, as it did when React stopped on it.
    if (!Array.isArray(attributes.cards) || null == attributes.columns) {
      cardsEl.textContent = "";
      return;
    }

    // The id becomes a CSS selector. render.php prints icbCards-N; any other markup gets a safe one.
    if (!SAFE_ID.test(cardsEl.id)) {
      cardsEl.id = `icbCards-x${index}`;
    }

    const root = createRoot(cardsEl);
    root.render(
      <>
        <Style attributes={attributes} id={cardsEl.id} />

        

          {
           getCardContentFront(attributes)
        }
      </>
    );
  });
});
