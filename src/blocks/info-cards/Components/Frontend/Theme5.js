import escapeHTML from '../../escapeHTML';
import { sanitizeImg, sanitizeUrl } from '../../utils/sanitizeUrl';

// The button of this theme is a <button>, which has no link of its own. It stays one, because its look and the CSS
// of users depend on it, and opens its address here. Without an address, or with the "#" of a new card, the click
// does what it always did: it opens the link of the card, if there is one.
const openLink = (event, btnUrl) => {
    const url = sanitizeUrl(btnUrl);

    if (!url || '#' === url || 'about:blank' === url) {
        return;
    }

    event.preventDefault();

    if (event.ctrlKey || event.metaKey || event.shiftKey) {
        window.open(url, '_blank', 'noopener');
    } else {
        window.location.assign(url);
    }
};

const Theme5 = ({ attributes, card, index }) => {
    const { theme, isImg, imgPos, isTab } = attributes;

    const { img, title, desc, btnLabal, btnUrl, isBtn, cardUrl } = card;
    const imgSrc = sanitizeImg(img);
    const imgEl = isImg && imgSrc && <img src={imgSrc} alt={title} />

    return <a {...(cardUrl ? { href: sanitizeUrl(cardUrl) } : {})} {...(isTab ? { target: "_blank", rel: "noopener noreferrer" } : {})} className="infocards-theme5Cards theme5-cards">
        <div className={`infocards-card theme5 card-${index} ${theme}`} key={index} >
            <div className="infocards-imgBox imgBox">
                {'first' === imgPos && imgEl}
            </div>
            <div className="infocards-content content">
                <div className="infocards-details details">
                    {title && <h2 dangerouslySetInnerHTML={{ __html: escapeHTML(title) }} />}
                    {desc && <p dangerouslySetInnerHTML={{ __html: escapeHTML(desc) }} />}
                    {(btnLabal && isBtn) && <div className="infocards-actionBtn actionBtn">


                        <button href={sanitizeUrl(btnUrl)} onClick={(event) => openLink(event, btnUrl)} dangerouslySetInnerHTML={{ __html: escapeHTML(btnLabal) }} />
                    </div>
                    }
                </div>
            </div>

        </div>
        {'last' === imgPos && imgEl}
    </a>
}
export default Theme5;