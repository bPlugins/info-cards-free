import { createRoot } from "react-dom/client";
import "./style.scss";

import Style from './Components/Common/Style';
import { getCardContentFront } from "./Components/Frontend/getContent";
import { setGoogleFonts } from '../../../../bpl-tools/utils/googleFonts';

window.addEventListener("DOMContentLoaded", () => {
  const allCards = document.querySelectorAll(".wp-block-icb-cards");

  // The "Load Google Fonts" setting, printed by render.php on every block. Markup without it was rendered
  // by a version before 3.0.7 and comes from a page cache: that version always loaded the chosen fonts.
  setGoogleFonts([...allCards].some((cardsEl) => "0" !== cardsEl.dataset.googleFonts));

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
