import { __ } from "@wordpress/i18n";
import { RichText } from "@wordpress/block-editor";
import { MediaPlaceholder } from "../../../../../../bpl-tools/Components";
import { sanitizeUrl } from "../../utils/sanitizeUrl";

const Theme5 = ({ attributes, card, index, updateCard }) => {
  const { theme, isImg, imgPos } = attributes;

  const { img, title, desc, btnLabal, btnUrl, isBtn } = card;
  const imgEl = isImg && (
    <>
      {img ? (
        <img src={img} alt={title} />
      ) : (
        <MediaPlaceholder
          label={__(" Card Image:", "info-cards")}
          value={{ url: img }}
          onChange={(val) => updateCard(index, "img", val?.url)}
        />
      )}
    </>
  );
  return (
    <div className="infocards-theme5Cards theme5-cards">
      {" "}
      <div className={`infocards-card theme5 card-${index} ${theme}`} key={index}>
        <div className="infocards-imgBox imgBox">{"first" === imgPos && imgEl}</div>
        <div className="infocards-content content">
          <div className="infocards-details details">
            <RichText
              tagName="h2"
              value={title}
              onChange={(content) => updateCard(index, "title", content)}
              placeholder={__("Enter Title", "info-cards")}
              inlineToolbar
              allowedFormats={["core/bold", "core/italic"]}
            />

            <RichText
              tagName="p"
              value={desc}
              onChange={(content) => updateCard(index, "desc", content)}
              placeholder={__("Enter Description", "info-cards")}
              inlineToolbar
              allowedFormats={["core/bold", "core/italic"]}
            />

            {isBtn && (
              <div className="infocards-actionBtn actionBtn">
                <RichText
                  tagName="button"
                  href={sanitizeUrl(btnUrl)}
                  value={btnLabal}
                  onChange={(content) => updateCard(index, "btnLabal", content)}
                  placeholder={__("Button", "info-cards")}
                  inlineToolbar
                  allowedFormats={["core/bold", "core/italic"]}
                />
              </div>
            )}
          </div>
        </div>
        {/* cardRadius */}
        {"last" === imgPos && imgEl}
      </div>
    </div>
  );
};
export default Theme5;
