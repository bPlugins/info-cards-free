import { __ } from "@wordpress/i18n";

import pluginIcon from '../../images/icon-128x128.png';
import pluginThumbnail from '../../images/icon.svg';

import { animatedGradientCardsIcon, expandableAnimatedCardSliderIcon, expandingFlexCardsIcon, foldOutRevealIcon, infoCardsIcon, magnifyingGlassCardsIcon, newsCardsIcon, playerCardsIcon } from "../../utils/icons";

const slug = "info-cards";

// The steps of the Welcome page are printed as HTML. A translation is plain text there, except for these three tags.
const richText = (text) => text
  .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
  .replace(/&lt;(\/?(?:strong|code|pre))&gt;/g, "<$1>");

export const dashboardInfo = (info) => {
  const { version, action, nonce, adminUrl = '', googleFonts = false, googleFontsNonce = '' } = info;

  return {
    name: __("Info Cards", "info-cards"),
    displayName: __("Info Cards — Add Text and Media in Card Layouts.", "info-cards"),
    description:
      __("The Info Cards Block Plugin for WordPress allows you to create beautifully designed and informative cards within your content . With this plugin, you can present your content interactively and engagingly, making it easier for your audience to consume and understand your message.", "info-cards"),
    slug,
    version,
    displayOurPlugins: false,
    // Bundled with the plugin (src/images), so the dashboard loads nothing from WordPress.org.
    media: {
      logo: pluginIcon,
      thumbnail: pluginThumbnail,
    },
    pages: {
      org: `https://wordpress.org/plugins/${slug}/`,
      // landing: `https://bplugins.com/products/${slug}/`,
      docs: `https://bplugins.com/docs/${slug}/`,
      pricing: `https://bplugins.com/products/${slug}/pricing`,
    },
    freemius: {
      product_id: 17727,
      plan_id: 29468,
      public_key: "pk_a98bc1d71dc1e0a8bf0aede3af3e0",
    },
    action,
    nonce,
    adminUrl,
    googleFonts,
    googleFontsNonce,
    startButton: {
      label: __("Start Now", "info-cards"),
      // Opens a new ShortCode, which starts with an Info Cards block.
      url: `${adminUrl}post-new.php?post_type=icb`,
    },
  };
};

export const welcomeInfo = (adminUrl = "") => ({
  // Hero card keyword chips
  keywords: [__("Info Cards", "info-cards"), __("Shortcode", "info-cards"), __("6 Themes", "info-cards")],
  keywordsLabel: __("Features", "info-cards"),

  // Getting Started tabbed steps
  gettingStarted: {
    tabs: [
      {
        key: "gutenberg",
        label: "Gutenberg",
        steps: [
          {
            num: 1,
            title: __("Add the Block", "info-cards"),
            body: richText(__("Open the block editor. Click <strong>+</strong> or type <strong>/Info Cards</strong>.", "info-cards")),
            link: { url: `${adminUrl}post-new.php`, label: __("Open Editor", "info-cards") },
          },
          {
            num: 2,
            title: __("Pick a Layout", "info-cards"),
            body: richText(__("Choose a card layout or one of the <strong>6 ready-made themes</strong>.", "info-cards")),
          },
          {
            num: 3,
            title: __("Add Your Content", "info-cards"),
            body: richText(__("Add a title, description, image, button and link to each card.", "info-cards")),
          },
          {
            num: 4,
            title: __("Style & Publish", "info-cards"),
            body: richText(__("Adjust colors, typography, spacing and corners, then publish.", "info-cards")),
          },
        ],
      },
      {
        key: "shortcode",
        label: __("Shortcode", "info-cards"),
        steps: [
          {
            num: 1,
            title: __("Create an Info Card", "info-cards"),
            body: richText(__("Go to <strong>Info Cards -> ShortCodes</strong> and click <strong>Add New</strong>.", "info-cards")),
            link: { url: `${adminUrl}post-new.php?post_type=icb`, label: __("Add New", "info-cards") },
          },
          {
            num: 2,
            title: __("Build & Publish", "info-cards"),
            body: richText(__("Add your cards, configure the layout, and <strong>Publish</strong> the post.", "info-cards")),
          },
          {
            num: 3,
            title: __("Copy the Shortcode", "info-cards"),
            body: richText(__("Go to <strong>Info Cards -> ShortCodes</strong> to find and copy the shortcode (e.g. <code>[icb id=\"123\"]</code>).", "info-cards")),
            link: { url: `${adminUrl}edit.php?post_type=icb`, label: __("All ShortCodes", "info-cards") },
          },
          {
            num: 4,
            title: __("Paste & Display", "info-cards"),
            body: richText(__("Paste the shortcode into any post, page, widget, or page builder layout.", "info-cards")),
          },
        ],
      },
      {
        key: "elementor",
        label: "Elementor",
        steps: [
          {
            num: 1,
            title: __("Create an Info Card", "info-cards"),
            body: richText(__("Go to <strong>Info Cards -> ShortCodes</strong> and click <strong>Add New</strong> to build and publish a card, then copy its shortcode.", "info-cards")),
            link: { url: `${adminUrl}post-new.php?post_type=icb`, label: __("Add New", "info-cards") },
          },
          {
            num: 2,
            title: __("Edit with Elementor", "info-cards"),
            body: richText(__("Open any post or page in the <strong>Elementor</strong> editor.", "info-cards")),
          },
          {
            num: 3,
            title: __("Add Shortcode Widget", "info-cards"),
            body: richText(__("Search for the <strong>Shortcode</strong> widget in the Elementor elements panel and drag it into your layout.", "info-cards")),
          },
          {
            num: 4,
            title: __("Paste Shortcode", "info-cards"),
            body: richText(__("Paste your shortcode (e.g., <code>[icb id=\"123\"]</code>) into the widget input field and save your changes.", "info-cards")),
          },
        ],
      },
      {
        key: "php",
        label: "PHP",
        steps: [
          {
            num: 1,
            title: __("Get the ID", "info-cards"),
            body: richText(__("Go to <strong>Info Cards -> ShortCodes</strong> and note the <strong>ID</strong> of the card you want to embed.", "info-cards")),
            link: { url: `${adminUrl}edit.php?post_type=icb`, label: __("All ShortCodes", "info-cards") },
          },
          {
            num: 2,
            title: __("Copy PHP Function", "info-cards"),
            body: richText(__("Copy the WordPress <code>do_shortcode</code> function: <pre><code><?php echo do_shortcode('[icb id=\"YOUR_ID\"]'); ?></code></pre>", "info-cards")),
          },
          {
            num: 3,
            title: __("Insert in Template", "info-cards"),
            body: richText(__("Open your theme or template files (e.g., <code>single.php</code>, <code>page.php</code>) in an editor.", "info-cards")),
          },
          {
            num: 4,
            title: __("Replace ID & Save", "info-cards"),
            body: richText(__("Paste the code into your PHP file and replace <code>YOUR_ID</code> with the actual ID of your info card.", "info-cards")),
          },
        ],
      },
    ],
  },

  // Changelogs — each list item starts with <strong>Type:</strong> for badges
  changelogs: [
    {
      version: "3.0.8",
      type: "update",
      list: [
        "<strong>Update:</strong> Updated libraries and less unused CSS.",
        "<strong>Security:</strong> Safer links and card text, a safer shortcode and click counter.",
        "<strong>Update:</strong> Google Fonts load only after you turn them on (Settings).",
        "<strong>Fix:</strong> The block no longer crashes in the Widgets editor.",
      ],
    },
    {
      version: "3.0.7",
      type: "update",
      list: [
        "<strong>New:</strong> \"Load Google Fonts\" setting (Settings).",
        "<strong>New:</strong> The Analytics page shows your real click summary.",
        "<strong>Update:</strong> The dashboard and the editor no longer load anything from other servers.",
        "<strong>Security:</strong> Safer card text, styles, shortcode and click tracking.",
      ],
    },
{
  version: "3.0.6",
  type: "new",
  list: [
    "<strong>New:</strong> Added a Black Friday deal page with live sale prices; the promotional banner and plugin action link now open it.",
  ],
},
{
  version: "3.0.5",
  type: "update",
  list: [
    "<strong>Update:</strong> Added Black Friday & Cyber Monday (BFCM) promotional banner.",
  ],
},
    {
      version: "3.0.4",
      type: "update",
      list: [
        "<strong>Update:</strong> Improved the Analytics page with card click tracking, 7D/30D/3M date ranges, a daily clicks chart and CSV export.",
        "<strong>Update:</strong> Added data retention settings and an option to clear analytics data.",
      ],
    },
     {
  version:"3.0.3",
  type:"new",
  list:[
    "<strong>New:</strong> Added a new Analytics page to track block performance and activity.",
  ]
},
    {
      version: "3.0.2",
      type: "update",
      list: [
        "<strong>Update:</strong>Add the Modern Dashboard. ",
      ],
    },
    {
      version: "3.0.1",
      type: "fix",
      list: [
        "<strong>Update:</strong> Added a modern and intuitive dashboard layout.",
        "<strong>Fix:</strong> CDN loading issue on page load.",
      ],
    },
    {
      version: "3.0.0",
      type: "new",
      list: ["<strong>New:</strong> Added 8+ new built-in blocks (Pro)."],
    },
    {
      version: "2.0.7",
      type: "update",
      list: ["<strong>Update:</strong> Admin Dashboard updated."],
    },
    {
      version: "2.0.6",
      type: "update",
      list: ["<strong>Update:</strong> Universal Shortcodes — compatible with all page builders."],
    },
    {
      version: "2.0.5",
      type: "update",
      list: ["<strong>Update:</strong> Added a shortcode for the Pro version."],
    },
    {
      version: "2.0.4",
      type: "update",
      list: ["<strong>Update:</strong> Added a help page to this plugin."],
    },
  ],
  changelogsLimit: 6,
  changelogsReadMoreLabel: __("View More Changelogs", "info-cards"),
});

export const demoInfo = {

  demos: [
    {
      icon: infoCardsIcon,
      title: __("Info Cards", "info-cards"),
      children: [
        {
          title: __("Default", "info-cards"),
          category: "basic",
          description: __("Clean and minimal default layout design.", "info-cards"),
          url: "https://bblockswp.com/demo/info-card-default/",
        },
        {
          title: __("Theme 1", "info-cards"),
          category: "theme",
          description: __("Modern styled layout with enhanced typography.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-1/",
        },
        {
          title: __("Theme 2", "info-cards"),
          category: "theme",
          description: __("Balanced layout with subtle design accents.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-2/",
        },
        {
          title: __("Theme 3", "info-cards"),
          category: "theme",
          description: __("Elegant card layout with refined spacing.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-3/",
        },
        {
          title: __("Theme 4", "info-cards"),
          category: "theme",
          description: __("Bold visual style with strong highlight areas.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-4/",
        },
        {
          title: __("Theme 5", "info-cards"),
          category: "theme",
          description: __("Clean boxed layout with modern UI elements.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-5/",
        },
        {
          title: __("Theme 6 (Pro)", "info-cards"),
          category: "theme",
          description: __("Creative layout with layered design structure.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-6/",
        },
        {
          title: __("Theme 7 (Pro)", "info-cards"),
          category: "theme",
          description: __("Minimal and spacious design for modern sites.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-7/",
        },
        {
          title: __("Theme 8 (Pro)", "info-cards"),
          category: "theme",
          description: __("Professional style layout with refined visuals.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-8/",
        },
        {
          title: __("Theme 9 (Pro)", "info-cards"),
          category: "theme",
          description: __("Advanced structured layout with stylish elements.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-9/",
        },
        {
          title: __("Theme 10 (Pro)", "info-cards"),
          category: "theme",
          description: __("Modern UI layout optimized for readability.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-10/",
        },
        {
          title: __("Theme 11 (Pro)", "info-cards"),
          category: "theme",
          description: __("Creative visual layout with dynamic design.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-11/",
        },
        {
          title: __("Theme 12 (Pro)", "info-cards"),
          category: "premium",
          description: __("Advanced premium layout with enhanced styling.", "info-cards"),
          url: "https://bblockswp.com/demo/info-cards-theme-12/",
        },
      ]
    },
    {
      icon: foldOutRevealIcon,
      title: __("3D Fold Out Reveal (Pro)", "info-cards"),
      category: "basic",
      description: __("Clean and minimal default layout design.", "info-cards"),
      url: "https://bblockswp.com/demo/info-cards-3d-fold-out-reveal/",
    },
    {
      icon: expandingFlexCardsIcon,
      title: __("Expanding Flex Cards (Pro)", "info-cards"),
      category: "basic",
      description: __("Clean and minimal default layout design.", "info-cards"),
      url: "https://bblockswp.com/demo/info-cards-expanding-flex-cards/",
    },
    {
      icon: animatedGradientCardsIcon,
      title: __("Animated Gradient Cards (Pro)", "info-cards"),
      category: "basic",
      description: __("Clean and minimal default layout design.", "info-cards"),
      url: "https://bblockswp.com/demo/info-cards-animated-gradient-cards/",
    },
    {
      icon: expandableAnimatedCardSliderIcon,
      title: __("Expandable Animated Card Slider (Pro)", "info-cards"),
      category: "basic",
      description: __("Clean and minimal default layout design.", "info-cards"),
      url: "https://bblockswp.com/demo/info-cards-2/",
    },
    {
      icon: magnifyingGlassCardsIcon,
      title: __("Magnifying Glass Cards (Pro)", "info-cards"),
      category: "basic",
      description: __("Clean and minimal default layout design.", "info-cards"),
      url: "https://bblockswp.com/demo/info-cards-magnifying-glass-card/",
    },
    {
      icon: newsCardsIcon,
      title: __("News Cards (Pro)", "info-cards"),
      category: "basic",
      description: __("Clean and minimal default layout design.", "info-cards"),
      url: "https://bblockswp.com/demo/info-cards-news-cards/",
    },
    {
      icon: playerCardsIcon,
      title: __("Player Cards (Pro)", "info-cards"),
      category: "basic",
      description: __("Clean and minimal default layout design.", "info-cards"),
      url: "https://bblockswp.com/demo/info-cards-player-cards/",
    }



  ],
};

export const pricingInfo = {
  pluginId: 17727,
  planId: 29468,
  licenses: [1, 3, null],
  button: {
    label: __("Buy Now ➜", "info-cards"),
  },
  featured: {
    selected: 3, // choose from licenses item
  },
};
