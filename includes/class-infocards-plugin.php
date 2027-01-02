<?php
/**
 * The Info Cards block, the "ShortCodes" post type, the [icb] shortcode and the dashboard.
 *
 * @package InfoCards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers everything the plugin adds, except the settings and the analytics.
 */
class InfoCards_Plugin {

	/**
	 * Post type of the shortcodes (stored in the database: never rename).
	 */
	const POST_TYPE = 'icb';

	/**
	 * Block name (stored in post content: never rename).
	 */
	const BLOCK = 'icb/cards';

	/**
	 * Post types [icb] may show although they have no page of their own: ShortCodes, synced patterns and
	 * template parts. All of them are made to be shown inside other pages.
	 */
	const SHORTCODE_POST_TYPES = [ 'icb', 'wp_block', 'wp_template_part' ];

	/**
	 * Dashboard page slug (unchanged, so bookmarks keep working).
	 */
	const DASHBOARD_SLUG = 'info-cards-dashboard';

	/**
	 * Place in the admin menu: right below Pages, as before version 3.0.7. Not 20 itself, which is Pages.
	 */
	const MENU_POSITION = 20.37;

	/**
	 * Names of the blocks turned off on the dashboard (stored in the database: never rename).
	 */
	const OPTION_DISABLED_BLOCKS = 'icbBlocks';

	/**
	 * AJAX action and nonce of the dashboard "Blocks" page.
	 */
	const AJAX_BLOCKS = 'infocards_blocks';

	/**
	 * How many [icb] shortcodes are rendering a post that is not published yet, see is_rendering_draft().
	 *
	 * @var int
	 */
	private static $drafts = 0;

	/**
	 * JSON of blocks whose texts have square brackets, by id and attribute, see repair_json().
	 *
	 * @var array<string, array<string, string>>
	 */
	private static $json = [];

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'init', [ $this, 'register_block' ] );
		add_action( 'init', [ $this, 'register_post_type' ] );
		add_filter( 'block_categories_all', [ $this, 'register_block_category' ] );
		add_filter( 'use_block_editor_for_post', [ $this, 'use_block_editor' ], 999, 2 );
		add_shortcode( 'icb', [ $this, 'shortcode' ] );
		add_filter( 'content_save_pre', [ $this, 'filter_card_text' ], 11 );

		// Right after do_shortcode(), which runs at 11.
		add_filter( 'the_content', [ $this, 'repair_json' ], 12 );
		add_filter( 'widget_block_content', [ $this, 'repair_json' ], 12 );

		add_action( 'admin_menu', [ $this, 'admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'admin_enqueue_scripts' ] );
		add_action( 'wp_ajax_' . self::AJAX_BLOCKS, [ $this, 'ajax_blocks' ] );

		add_filter( 'manage_icb_posts_columns', [ $this, 'manage_columns' ] );
		add_action( 'manage_icb_posts_custom_column', [ $this, 'manage_custom_column' ], 10, 2 );

		add_filter( 'plugin_action_links_' . plugin_basename( INFOCARDS_FILE ), [ $this, 'plugin_action_links' ] );
	}

	/**
	 * Blocks turned off on the dashboard.
	 *
	 * @return string[]
	 */
	private function disabled_blocks() {
		$disabled = get_option( self::OPTION_DISABLED_BLOCKS, [] );

		return is_array( $disabled ) ? $disabled : [];
	}

	/**
	 * Registers the block and the data its scripts need.
	 *
	 * @return void
	 */
	public function register_block() {
		if ( in_array( 'info-cards', $this->disabled_blocks(), true ) ) {
			return;
		}

		register_block_type( INFOCARDS_DIR_PATH . 'build/blocks/info-cards' );

		$editor_handle = generate_block_asset_handle( self::BLOCK, 'editorScript' );

		wp_set_script_translations( $editor_handle, 'info-cards', INFOCARDS_DIR_PATH . 'languages' );

		$google_fonts = InfoCards_Settings::google_fonts();
		$can_manage   = current_user_can( 'manage_options' );

		// "Load Google Fonts" setting, read by src/utils/googleFonts.js before any block CSS is printed.
		wp_add_inline_script(
			$editor_handle,
			'window.infoCardsGoogleFonts = ' . wp_json_encode(
				[
					'enabled'     => $google_fonts,
					'settingsUrl' => $can_manage ? $this->dashboard_url( 'settings' ) : '',
				]
			) . ';' .
			'window.infoCardsEditor = ' . wp_json_encode(
				[
					'pricingUrl' => $can_manage ? $this->dashboard_url( 'pricing' ) : 'https://bplugins.com/products/info-cards/pricing/',
				]
			) . ';',
			'before'
		);

		// Front end (view.js): the same setting, and the protocols a link may have (a site can add some).
		wp_add_inline_script(
			generate_block_asset_handle( self::BLOCK, 'viewScript' ),
			'window.infoCardsView = ' . wp_json_encode(
				[
					'googleFonts' => $google_fonts,
					'protocols'   => array_values( wp_allowed_protocols() ),
				]
			) . ';',
			'before'
		);
	}

	/**
	 * Address of a dashboard page.
	 *
	 * @param string $route Dashboard route, e.g. "pricing".
	 * @return string
	 */
	private function dashboard_url( $route ) {
		return admin_url( 'admin.php?page=' . self::DASHBOARD_SLUG . '#/' . $route );
	}

	/**
	 * Adds the "Info Cards" block category at the top of the inserter.
	 *
	 * @param array $categories Block categories.
	 * @return array
	 */
	public function register_block_category( $categories ) {
		$categories = is_array( $categories ) ? $categories : [];

		if ( in_array( 'info-cards', wp_list_pluck( $categories, 'slug' ), true ) ) {
			return $categories;
		}

		array_unshift(
			$categories,
			[
				'slug'  => 'info-cards',
				'title' => __( 'Info Cards', 'info-cards' ),
				'icon'  => null,
			]
		);

		return $categories;
	}

	/**
	 * Registers the "ShortCodes" post type, locked to one Info Cards block.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			[
				'labels'                => [
					'name'          => __( 'ShortCodes', 'info-cards' ),
					'singular_name' => __( 'ShortCode', 'info-cards' ),
					'add_new'       => __( 'Add New', 'info-cards' ),
					'add_new_item'  => __( 'Add New ShortCode', 'info-cards' ),
					'edit_item'     => __( 'Edit ShortCode', 'info-cards' ),
					'new_item'      => __( 'New ShortCode', 'info-cards' ),
					'view_item'     => __( 'View ShortCode', 'info-cards' ),
					'search_items'  => __( 'Search ShortCodes', 'info-cards' ),
					'not_found'     => __( 'Sorry, we couldn\'t find the ShortCode you are looking for.', 'info-cards' ),
				],
				'public'                => false,
				'show_ui'               => true,
				'show_in_rest'          => true,
				// Published ShortCodes are not for visitors.
				'rest_controller_class' => InfoCards_REST_Controller::class,
				'publicly_queryable'    => false,
				'show_in_menu'          => self::DASHBOARD_SLUG,
				'exclude_from_search'   => true,
				'has_archive'           => false,
				'hierarchical'          => false,
				'capability_type'       => 'page',
				'rewrite'               => false,
				'supports'              => [ 'title', 'editor' ],
				'template'              => [ [ self::BLOCK ] ],
				'template_lock'         => 'all',
			]
		);
	}

	/**
	 * ShortCodes are always edited in the block editor.
	 *
	 * @param bool    $use_block_editor Whether the block editor is used.
	 * @param WP_Post $post             The post.
	 * @return bool
	 */
	public function use_block_editor( $use_block_editor, $post ) {
		return $post instanceof WP_Post && self::POST_TYPE === $post->post_type ? true : $use_block_editor;
	}

	/**
	 * [icb id="N"]: renders the Info Cards block saved in post N.
	 *
	 * N is normally a "ShortCodes" post; a post of another viewable post type also works, as before, but
	 * only its Info Cards are shown.
	 * Drafts, private and scheduled posts render only for users who may read them.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts    = shortcode_atts( [ 'id' => 0 ], $atts, 'icb' );
		$post_id = (int) $atts['id'];
		$post    = $post_id > 0 ? get_post( $post_id ) : null;

		if ( ! $post ) {
			return '';
		}

		// Never the content of a private post type.
		if ( ! in_array( $post->post_type, self::SHORTCODE_POST_TYPES, true ) && ! is_post_type_viewable( $post->post_type ) ) {
			return '';
		}

		if ( post_password_required( $post ) ) {
			return get_the_password_form( $post );
		}

		if ( ! in_array( $post->post_status, [ 'publish', 'private', 'draft', 'pending', 'future' ], true ) ) {
			return '';
		}

		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post_id ) ) {
			return '';
		}

		$block = self::block_to_show( $post );

		if ( ! $block ) {
			return '';
		}

		if ( in_array( $post->post_status, [ 'publish', 'private' ], true ) ) {
			return render_block( $block );
		}

		++self::$drafts;

		try {
			return render_block( $block );
		} finally {
			--self::$drafts;
		}
	}

	/**
	 * Whether [icb] is rendering a draft, a pending or a scheduled post for somebody who may read it. Clicks
	 * on such cards are not counted.
	 *
	 * @return bool
	 */
	public static function is_rendering_draft() {
		return self::$drafts > 0;
	}

	/**
	 * The block [icb] shows of a post: the first one, whatever wraps the cards (Group, Columns, synced
	 * pattern), which is the output old shortcodes always had. Only blank lines before it are skipped.
	 *
	 * The first block of another post, page or pattern counts only when it has Info Cards in it; otherwise
	 * the first Info Cards block of the post is shown, and never anything else.
	 *
	 * @param WP_Post $post The post.
	 * @return array|null Parsed block.
	 */
	private static function block_to_show( $post ) {
		$first = true;
		$seen  = [];

		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( empty( $block['blockName'] ) && '' === trim( $block['innerHTML'] ) ) {
				continue;
			}

			if ( self::POST_TYPE === $post->post_type ) {
				return $block;
			}

			$cards = self::find_cards( [ $block ], $seen );

			if ( $cards ) {
				return $first ? $block : $cards;
			}

			$first = false;
		}

		return null;
	}

	/**
	 * The first Info Cards block, looked for in inner blocks and synced patterns too. A pattern counts only
	 * when WordPress itself would show it: published and without a password.
	 *
	 * @param array[] $blocks Parsed blocks.
	 * @param int[]   $seen   Patterns already looked into.
	 * @return array|null Parsed block.
	 */
	private static function find_cards( array $blocks, array &$seen ) {
		foreach ( $blocks as $block ) {
			if ( self::BLOCK === $block['blockName'] ) {
				return $block;
			}

			$inner = $block['innerBlocks'];

			if ( 'core/block' === $block['blockName'] ) {
				$ref     = (int) ( $block['attrs']['ref'] ?? 0 );
				$pattern = $ref > 0 && ! in_array( $ref, $seen, true ) ? get_post( $ref ) : null;
				$seen[]  = $ref;
				$inner   = $pattern && 'wp_block' === $pattern->post_type && 'publish' === $pattern->post_status && '' === $pattern->post_password ? parse_blocks( $pattern->post_content ) : [];
			}

			$cards = self::find_cards( $inner, $seen );

			if ( $cards ) {
				return $cards;
			}
		}

		return null;
	}

	/**
	 * Keeps the JSON of a block whose texts have square brackets. Called by render.php.
	 *
	 * @param string                $id   Id of the block's element.
	 * @param array<string, string> $json JSON by attribute name. Quotes in a text are \u0022, so everything
	 *                                    between two quotes is one text.
	 * @return void
	 */
	public static function remember_json( $id, array $json ) {
		foreach ( $json as $name => $value ) {
			if ( self::typed_shortcodes( $value ) !== $value ) {
				self::$json[ $id ][ $name ] = $value;
			}
		}
	}

	/**
	 * WordPress runs the shortcodes of a page after the blocks are rendered, also in the texts of the cards. One
	 * that prints HTML ([audio], [video]) breaks the JSON, and the whole block stayed empty. Only such a
	 * block gets its JSON back, with the shortcodes as typed. Where the JSON is still good nothing changes: a
	 * shortcode that prints plain text, such as a year, goes on working in a card.
	 *
	 * @param string $content Content after do_shortcode().
	 * @return string
	 */
	public function repair_json( $content ) {
		if ( ! self::$json || ! is_string( $content ) || false === strpos( $content, 'wp-block-icb-cards' ) ) {
			return $content;
		}

		$tags    = new WP_HTML_Tag_Processor( $content );
		$changed = false;

		while ( $tags->next_tag( [ 'class_name' => 'wp-block-icb-cards' ] ) ) {
			$id = $tags->get_attribute( 'id' );

			foreach ( is_string( $id ) && isset( self::$json[ $id ] ) ? self::$json[ $id ] : [] as $name => $json ) {
				$now = $tags->get_attribute( $name );

				if ( is_string( $now ) && null === json_decode( $now ) ) {
					$tags->set_attribute( $name, self::typed_shortcodes( $json ) );
					$changed = true;
				}
			}
		}

		return $changed ? $tags->get_updated_html() : $content;
	}

	/**
	 * The JSON with [ and ] in its texts as \u005b and \u005d, so no later do_shortcode() finds a shortcode.
	 *
	 * @param string $json JSON.
	 * @return string
	 */
	private static function typed_shortcodes( $json ) {
		return (string) preg_replace_callback(
			'/"[^"]*+"/',
			static function ( $text ) {
				return str_replace( [ '[', ']' ], [ '\u005b', '\u005d' ], $text[0] );
			},
			$json
		);
	}

	/**
	 * Decodes character references as a browser does. PHP leaves &#128; to &#159; alone; browsers read
	 * them as Windows-1252 (&#150; is an en dash).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function decode_entities( $text ) {
		if ( false !== strpos( $text, '&#' ) ) {
			// The code points of bytes 0x80 to 0x9F; 0 where Windows-1252 has none.
			$points = [ 0x20AC, 0, 0x201A, 0x0192, 0x201E, 0x2026, 0x2020, 0x2021, 0x02C6, 0x2030, 0x0160, 0x2039, 0x0152, 0, 0x017D, 0, 0, 0x2018, 0x2019, 0x201C, 0x201D, 0x2022, 0x2013, 0x2014, 0x02DC, 0x2122, 0x0161, 0x203A, 0x0153, 0, 0x017E, 0x0178 ];

			$text = (string) preg_replace_callback(
				'/&#(?:0*(1[2-5]\d)|x0*([89][0-9a-f]));/i',
				static function ( $matches ) use ( $points ) {
					$code  = empty( $matches[2] ) ? (int) $matches[1] : hexdec( $matches[2] );
					$point = $points[ $code - 128 ] ?? 0;

					return $point ? '&#' . $point . ';' : $matches[0];
				},
				$text
			);
		}

		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Card texts written as character references (&lt;span style=…&gt;) become markup when the block is shown,
	 * but wp_kses() sees them as plain text. When WordPress filters the HTML of a post being saved (the
	 * author has no "unfiltered_html"), the styles in such texts get the same check as styles written as
	 * markup. Saved posts and the posts of administrators and editors are not touched.
	 *
	 * @param string $content Post content (slashed).
	 * @return string
	 */
	public function filter_card_text( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, '<!-- wp:' . self::BLOCK ) || ! has_filter( 'content_save_pre', 'wp_filter_post_kses' ) ) {
			return $content;
		}

		$changed = false;
		$blocks  = self::filter_blocks( parse_blocks( wp_unslash( $content ) ), $changed );

		return $changed ? wp_slash( serialize_blocks( $blocks ) ) : $content;
	}

	/**
	 * Checks the card texts of Info Cards blocks, nested ones included.
	 *
	 * @param array $blocks  Parsed blocks.
	 * @param bool  $changed Set to true when a text was changed.
	 * @return array
	 */
	private static function filter_blocks( array $blocks, &$changed ) {
		foreach ( $blocks as $index => $block ) {
			if ( ! empty( $block['innerBlocks'] ) ) {
				$blocks[ $index ]['innerBlocks'] = self::filter_blocks( $block['innerBlocks'], $changed );
			}

			if ( self::BLOCK !== $block['blockName'] || empty( $block['attrs']['cards'] ) || ! is_array( $block['attrs']['cards'] ) ) {
				continue;
			}

			foreach ( $block['attrs']['cards'] as $card_index => $card ) {
				foreach ( [ 'title', 'desc', 'btnLabal' ] as $key ) {
					if ( ! is_array( $card ) || ! isset( $card[ $key ] ) || ! is_string( $card[ $key ] ) ) {
						continue;
					}

					$text = self::filter_encoded_styles( $card[ $key ] );

					if ( $text !== $card[ $key ] ) {
						$blocks[ $index ]['attrs']['cards'][ $card_index ][ $key ] = $text;

						$changed = true;
					}
				}
			}
		}

		return $blocks;
	}

	/**
	 * Removes the unsafe declarations of the styles that appear when a card text is decoded. A text without
	 * such a style, or with safe styles only, is returned as it is.
	 *
	 * @param string $text Card text as stored.
	 * @return string
	 */
	private static function filter_encoded_styles( $text ) {
		$decoded = self::decode_entities( $text );

		if ( $decoded === $text || false === stripos( $decoded, 'style' ) ) {
			return $text;
		}

		// escapeHTML.js shows every other tag as text, so only its own tags may count as tags here (inside a
		// <textarea>, for example, the parser below would skip them).
		$mark = '[infocards-' . md5( $decoded ) . ']';
		$html = (string) preg_replace( '/<(?!\/?(?:b|strong|i|em|span|a|br)(?:[\s\/>]|$))/i', $mark, $decoded );
		$tags = new WP_HTML_Tag_Processor( $html );

		$changed = false;

		while ( $tags->next_tag() ) {
			$style = $tags->get_attribute( 'style' );

			if ( ! is_string( $style ) ) {
				continue;
			}

			$safe = self::filter_style( $style );

			if ( $safe === $style ) {
				continue;
			}

			if ( '' === $safe ) {
				$tags->remove_attribute( 'style' );
			} else {
				$tags->set_attribute( 'style', $safe );
			}

			$changed = true;
		}

		if ( ! $changed ) {
			return $text;
		}

		// Encoded again, so decoding gives this text and nothing else.
		return htmlspecialchars( str_replace( $mark, '<', $tags->get_updated_html() ), ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Removes declarations that can load a file, run code or cover the page. WordPress' own list
	 * (safecss_filter_attr()) also refuses rgb() colors and other harmless styles that saved cards use, so a
	 * declaration it refuses goes only when is_unsafe_declaration() says so.
	 *
	 * @param string $style Value of a style attribute.
	 * @return string The same string when nothing is removed.
	 */
	private static function filter_style( $style ) {
		$normalize = static function ( $css ) {
			return strtolower( rtrim( (string) preg_replace( '/\s+/', '', $css ), ';' ) );
		};

		$covers = (bool) preg_match( '/position\s*:\s*(?:fixed|sticky)/i', self::plain_css( $style ) . ';' . $style );
		$kept   = [];
		$parts  = explode( ';', $style );

		foreach ( $parts as $part ) {
			if ( self::is_unsafe_declaration( $part, $covers ) && $normalize( safecss_filter_attr( $part ) ) !== $normalize( $part ) ) {
				continue;
			}

			$kept[] = $part;
		}

		return count( $kept ) === count( $parts ) ? $style : trim( implode( ';', $kept ) );
	}

	/**
	 * Whether a declaration uses a function that is not known to be harmless (url(), image-set(), src(),
	 * expression()…), a script binding, or "inset" on an element that is fixed to the window.
	 *
	 * @param string $declaration Declaration.
	 * @param bool   $covers      The element has a fixed or sticky position.
	 * @return bool
	 */
	private static function is_unsafe_declaration( $declaration, $covers ) {
		$css = self::plain_css( $declaration );

		if ( preg_match( '/^\s*(?:behavior|-moz-binding)\s*:|(?:java|vb)script\s*:|@import/i', $css ) || ( $covers && preg_match( '/^\s*inset[a-z-]*\s*:/i', $css ) ) ) {
			return true;
		}

		$harmless = '/^(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color|color-mix|light-dark|calc|min|max|clamp|round|var|env|(?:repeating-)?(?:linear|radial|conic)-gradient|(?:-webkit-|-moz-|-o-)(?:repeating-)?(?:linear|radial)-gradient|blur|brightness|contrast|drop-shadow|grayscale|hue-rotate|invert|opacity|saturate|sepia|matrix(?:3d)?|perspective|rotate(?:3d|[xyz])?|scale(?:3d|[xyz])?|skew[xy]?|translate(?:3d|[xyz])?|cubic-bezier|steps|linear|circle|ellipse|inset|polygon|rect|repeat|minmax|fit-content)$/i';

		// The scan also reads the text of comments and strings: a function hidden there is refused as well.
		foreach ( [ $css, $declaration ] as $text ) {
			preg_match_all( '/([^\s(),:;\'"\/*!+]*)\(/', $text, $matches );

			foreach ( $matches[1] as $name ) {
				if ( '' !== $name && ! preg_match( $harmless, $name ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * CSS without comments and with its escapes resolved (\75rl( is url( to a browser).
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	private static function plain_css( $css ) {
		$css = (string) preg_replace( '~/\*.*?(?:\*/|$)~s', '', $css );

		return (string) preg_replace_callback(
			'/\\\\(?:([0-9a-f]{1,6})\s?|(.))/is',
			static function ( $matches ) {
				return isset( $matches[2] ) ? $matches[2] : html_entity_decode( '&#x' . $matches[1] . ';', ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			},
			$css
		);
	}

	/**
	 * Adds the ShortCode column to the "ShortCodes" list table.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function manage_columns( $columns ) {
		unset( $columns['date'] );
		$columns['shortcode'] = __( 'ShortCode', 'info-cards' );
		$columns['date']      = __( 'Date', 'info-cards' );

		return $columns;
	}

	/**
	 * Prints the click-to-copy shortcode (handled by build/admin-post.js).
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function manage_custom_column( $column, $post_id ) {
		if ( 'shortcode' !== $column ) {
			return;
		}

		printf(
			'<div class="infoCardsAdminShortcode"><input readonly value="%1$s" aria-label="%2$s"><span class="infoCardsTooltip">%3$s</span></div>',
			esc_attr( '[icb id="' . absint( $post_id ) . '"]' ),
			esc_attr__( 'ShortCode', 'info-cards' ),
			esc_html__( 'Copy To Clipboard', 'info-cards' )
		);
	}

	/**
	 * Adds the "Info Cards" menu and its "Help And Demo" dashboard.
	 *
	 * @return void
	 */
	public function admin_menu() {
		$icon = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 576 512"><path fill="currentColor" d="M64 32C28.7 32 0 60.7 0 96V416c0 35.3 28.7 64 64 64H512c35.3 0 64-28.7 64-64V96c0-35.3-28.7-64-64-64H64zm80 256h64c44.2 0 80 35.8 80 80c0 8.8-7.2 16-16 16H80c-8.8 0-16-7.2-16-16c0-44.2 35.8-80 80-80zm-32-96a64 64 0 1 1 128 0 64 64 0 1 1 -128 0zm256-32H496c8.8 0 16 7.2 16 16s-7.2 16-16 16H368c-8.8 0-16-7.2-16-16s7.2-16 16-16zm0 64H496c8.8 0 16 7.2 16 16s-7.2 16-16 16H368c-8.8 0-16-7.2-16-16s7.2-16 16-16zm0 64H496c8.8 0 16 7.2 16 16s-7.2 16-16 16H368c-8.8 0-16-7.2-16-16s7.2-16 16-16z"/></svg>';

		add_menu_page(
			__( 'Info Cards - bPlugins', 'info-cards' ),
			__( 'Info Cards', 'info-cards' ),
			'manage_options',
			self::DASHBOARD_SLUG,
			'',
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress takes an SVG menu icon as a base64 data URI.
			'data:image/svg+xml;base64,' . base64_encode( $icon ),
			self::MENU_POSITION
		);

		add_submenu_page(
			self::DASHBOARD_SLUG,
			__( 'Help And Demo - bPlugins', 'info-cards' ),
			__( 'Help And Demo', 'info-cards' ),
			'manage_options',
			self::DASHBOARD_SLUG,
			[ $this, 'render_dashboard' ],
			2
		);
	}

	/**
	 * Container of the dashboard React app (build/admin-dashboard.js).
	 *
	 * @return void
	 */
	public function render_dashboard() {
		$info = [
			'version'          => INFOCARDS_VERSION,
			'adminUrl'         => admin_url(),
			'action'           => self::AJAX_BLOCKS,
			'nonce'            => wp_create_nonce( self::AJAX_BLOCKS ),
			'googleFonts'      => InfoCards_Settings::google_fonts(),
			'googleFontsNonce' => wp_create_nonce( InfoCards_Settings::NONCE ),
		];
		?>
		<div id="bpInfoCardsBlock" data-info="<?php echo esc_attr( wp_json_encode( $info ) ); ?>"></div>
		<?php
	}

	/**
	 * Admin assets: the dashboard on its own page, the shortcode column on the "ShortCodes" screens.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function admin_enqueue_scripts( $hook ) {
		$screen = get_current_screen();

		if ( 'toplevel_page_' . self::DASHBOARD_SLUG === $hook ) {
			wp_enqueue_style( 'infocards-fonts', INFOCARDS_DIR_URL . 'assets/css/fonts.css', [], INFOCARDS_VERSION );

			// wp-util provides wp.ajax (bpl-tools useWPAjax): a runtime global, so not in the asset file.
			$this->enqueue_build_asset( 'admin-dashboard', [ 'wp-util' ] );
		}

		if ( $screen && self::POST_TYPE === $screen->post_type && 'edit' === $screen->base ) {
			$this->enqueue_build_asset( 'admin-post' );
		}
	}

	/**
	 * Enqueues build/{name}.js and build/{name}.css with the dependencies and version of build/{name}.asset.php.
	 *
	 * @param string $name       Build entry name.
	 * @param array  $extra_deps Script dependencies not listed in the asset file.
	 * @return void
	 */
	private function enqueue_build_asset( $name, $extra_deps = [] ) {
		$asset_file = INFOCARDS_DIR_PATH . 'build/' . $name . '.asset.php';
		$asset      = file_exists( $asset_file ) ? require $asset_file : [];
		$handle     = 'infocards-' . $name;
		$version    = $asset['version'] ?? INFOCARDS_VERSION;

		wp_enqueue_script( $handle, INFOCARDS_DIR_URL . 'build/' . $name . '.js', array_merge( $asset['dependencies'] ?? [], $extra_deps ), $version, true );
		wp_set_script_translations( $handle, 'info-cards', INFOCARDS_DIR_PATH . 'languages' );
		wp_enqueue_style( $handle, INFOCARDS_DIR_URL . 'build/' . $name . '.css', [], $version );
	}

	/**
	 * Dashboard "Blocks" page (AJAX): returns the names of the disabled blocks, after saving them when
	 * $_POST['data'] holds a JSON list.
	 *
	 * @return void
	 */
	public function ajax_blocks() {
		check_ajax_referer( self::AJAX_BLOCKS );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'You do not have permission to perform this action.', 'info-cards' ) ], 403 );
		}

		if ( ! isset( $_POST['data'] ) ) {
			wp_send_json_success( $this->disabled_blocks() );
		}

		$names = json_decode( sanitize_text_field( wp_unslash( $_POST['data'] ) ), true );

		if ( ! is_array( $names ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid data.', 'info-cards' ) ], 400 );
		}

		$names = array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( $names, 'is_string' ) ) ) ) );

		update_option( self::OPTION_DISABLED_BLOCKS, $names );

		wp_send_json_success( $names );
	}

	/**
	 * Adds the "Upgrade to Pro" link to this plugin's row on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$links['help-and-demos'] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer" style="%s">%s</a>',
			esc_url( 'https://bplugins.com/products/info-cards/pricing/?utm_source=admin&utm_medium=plugins' ),
			esc_attr( 'color:#d63638;font-weight:bold;' ),
			esc_html__( 'Upgrade to Pro', 'info-cards' )
		);

		return $links;
	}
}
