import escapeHTML from '../../escapeHTML';
import { sanitizeImg, sanitizeUrl } from '../../utils/sanitizeUrl';

const First4Theme = ({ attributes, card, index }) => {
    const { theme, isImg, imgPos, isTab } = attributes;
    const { img, title, desc, btnLabal, btnUrl, isBtn, cardUrl } = card;

    const imgSrc = sanitizeImg(img);
    const imgEl = isImg && imgSrc && <img src={imgSrc} alt={title} />;

    return (
        <a {...(cardUrl ? { href: sanitizeUrl(cardUrl) } : {})}
            {...(isTab ? { target: "_blank", rel: "noopener noreferrer" } : {})}
            className={`infocards-card card card-${index} ${theme} first4Theme`}
            key={index} >
            {'first' === imgPos && imgEl}

            <div className="infocards-content content">
                {title && <h2 dangerouslySetInnerHTML={{ __html: escapeHTML(title) }} />}
                {desc && <p dangerouslySetInnerHTML={{ __html: escapeHTML(desc) }} />}
                {(btnLabal && isBtn) && (
                    <div className="infocards-btnWrapper btnWrapper">
                        <a href={sanitizeUrl(btnUrl)} dangerouslySetInnerHTML={{ __html: escapeHTML(btnLabal) }} />
                    </div>)}
            </div>

            {'last' === imgPos && imgEl}
        </a>
    );
};

export default First4Theme;
