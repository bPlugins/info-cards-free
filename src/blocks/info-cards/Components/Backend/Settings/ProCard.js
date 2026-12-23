import { __ } from "@wordpress/i18n";

import Button from "../../../../../../../bpl-tools/Components/Button/Button";

import "./ProCard.scss";

/**
 * Says what the separate Info Cards Pro plugin adds.
 *
 * @props pricingUrl (required): address of the Pricing page (String)
 */
const ProCard = ({ pricingUrl }) => (
  <div className="infoCardsProCard">
    <div className="infoCardsProCardBadge">{__("Recommended", "info-cards")}</div>

    <h4>{__("Info Cards Pro", "info-cards")}</h4>
    <p>{__("Info Cards Pro adds 7 more themes and 8 more card blocks.", "info-cards")}</p>

    <Button variant="primary" href={pricingUrl} target="_blank" rel="noopener noreferrer">
      {__("See Pro", "info-cards")}
    </Button>
  </div>
);

export default ProCard;
