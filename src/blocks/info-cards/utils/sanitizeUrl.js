/**
 * Links and picture addresses of the cards. render.php has already cleaned the links of a real block; this
 * check also covers markup that did not come from render.php (a copy typed into a Custom HTML block).
 *
 * A good address is returned as it is, so links stay the same character by character.
 */

// wp_allowed_protocols() without a filter. The front end gets the site's own list (class-infocards-plugin.php),
// because a plugin or theme can add protocols and render.php keeps those too.
const PROTOCOLS = ['http', 'https', 'ftp', 'ftps', 'mailto', 'news', 'irc', 'irc6', 'ircs', 'gopher', 'nntp', 'feed', 'telnet', 'mms', 'rtsp', 'sms', 'svn', 'tel', 'fax', 'xmpp', 'webcal', 'urn'];

// Never allowed, whatever the list says.
const SCRIPT_URL = /^(?:javascript|vbscript|data|blob|filesystem):/i;

const allowedProtocols = () => {
    const list = 'undefined' !== typeof window && window.infoCardsView ? window.infoCardsView.protocols : null;

    return Array.isArray(list) ? list : PROTOCOLS;
};

// What a browser reads: it ignores control characters and spaces around the address and line breaks in it.
// eslint-disable-next-line no-control-regex
const compact = url => url.replace(/&#0*58;?/g, ':').replace(/&#x0*3a;?/gi, ':').replace(/&colon;/gi, ':').replace(/[\u0000-\u0020\u007F-\u00A0\u2028\u2029\uFEFF]/g, '');

const protocolOf = url => (/^([^/?#:]*):/.exec(url) || [])[1];

export const sanitizeUrl = (url) => {
    if (!url) return url;
    url = String(url).trim();

    const seen = compact(url);

    if (SCRIPT_URL.test(seen.replace(/%3A/gi, ':'))) {
        return 'about:blank';
    }

    const protocol = protocolOf(seen);

    return undefined === protocol || allowedProtocols().includes(protocol.toLowerCase()) ? url : 'about:blank';
};

/** Address of a card picture: a web address, a path, or an embedded picture. Anything else gives ''. */
export const sanitizeImg = (url) => {
    if ('string' !== typeof url) return '';

    const seen = compact(url);
    const protocol = protocolOf(seen);

    return undefined === protocol || /^https?$/i.test(protocol) || /^data:image\//i.test(seen) ? url : '';
};
