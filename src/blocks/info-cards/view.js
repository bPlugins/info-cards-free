import { createRoot } from "react-dom/client";
import "./style.scss";

import Style from './Components/Common/Style';
import { getCardContentFront } from "./Components/Frontend/getContent";
import { setGoogleFonts } from '../../../../bpl-tools/utils/googleFonts';

// The id becomes the CSS selector of a block, so it must be this block's alone: a copy of the markup typed into a
// post can carry the id of any element (the main area of the theme), and its styles would reach other blocks.
// Ids of render.php (icbCards-N) stay, because CSS of users may name them. Any other id, and an id that the page
// has twice, is replaced by one that nobody can type in advance.
const OWN_ID = /^icbCards-[\w-]+$/;

const giveOwnIds = (allCards) => {
  const taken = new Set();

  allCards.forEach((cardsEl, index) => {
    const isShared = () => taken.has(cardsEl.id) || [...document.querySelectorAll(`[id="${cardsEl.id}"]`)].some(
      (el) => el !== cardsEl && !el.matches(".wp-block-icb-cards")
    );

    if (!OWN_ID.test(cardsEl.id) || isShared()) {
      cardsEl.id = `icbCards-x${index}-${Math.random().toString(36).slice(2)}`;
    }

    taken.add(cardsEl.id);
  });
};

const showCards = () => {
  const allCards = document.querySelectorAll(".wp-block-icb-cards");

  giveOwnIds(allCards);

  // The "Load Google Fonts" setting. It is printed next to this script (class-infocards-plugin.php) and not
  // read from the blocks: anyone who may write a post could type a block's markup. Missing means off.
  setGoogleFonts(true === window.infoCardsView?.googleFonts);

  allCards.forEach((cardsEl) => {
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
};

// An optimiser that delays scripts may run this file after the event.
if ("loading" === document.readyState) {
  window.addEventListener("DOMContentLoaded", showCards, { once: true });
} else {
  showCards();
}
