<?php
/**
 * Card click analytics: recording, storage, the Analytics screen and the CSV export.
 *
 * @package InfoCards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

	/**
	 * Counts clicks on cards and shows them in wp-admin.
	 */
class InfoCards_Analytics {

	const OPTION_DATA = 'infocards_analytics_data';

	const OPTION_DAILY = 'infocards_daily_clicks';

	const OPTION_RETENTION = 'infocards_analytics_retention';

	const PAGE_SLUG = 'info-cards-analytics';

	/**
	 * Hook of the Analytics page.
	 *
	 * @var string
	 */
	private $hook_suffix;

	const HISTORY_DAYS = 90;

	const MAX_ENTRIES = 300;

	const DEDUPE_SECONDS = 60;

	/**
	 * Most clicks counted per card and address in DEDUPE_SECONDS. More than one, because the visitors of an
	 * office, a mobile network or a site behind a proxy share an address.
	 */
	const MAX_PER_ADDRESS = 5;

	/**
	 * What wp_kses() lets through in sparkline(). Attribute names are lower case there; the browser reads
	 * viewbox of an inline SVG as viewBox.
	 */
	const SPARKLINE_HTML = [
		'svg'      => [
			'class'       => true,
			'viewbox'     => true,
			'width'       => true,
			'height'      => true,
			'fill'        => true,
			'aria-hidden' => true,
			'focusable'   => true,
		],
		'polyline' => [
			'points'          => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		],
	];

	/**
	 * Most clicks recorded per address and minute.
	 */
	const RATE_LIMIT = 300;

	/**
	 * Daily cleanup event. Scheduled with CRON_ARGS; versions before 3.0.7 scheduled it without arguments,
	 * which is how InfoCards_Settings recognises an updated site.
	 */
	const CRON_HOOK = 'infocards_daily_retention_cleanup';

	const CRON_ARGS = [ '3.0.7' ];

	const MAX_TEXT = 200;

	const PER_PAGE = 10;

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_menu' ], 11 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend' ] );

		add_action( 'wp_ajax_infocards_track_click', [ $this, 'track' ] );
		add_action( 'wp_ajax_nopriv_infocards_track_click', [ $this, 'track' ] );

		add_action( 'admin_post_infocards_export_analytics', [ $this, 'export_csv' ] );
		add_action( 'admin_post_infocards_clear_analytics', [ $this, 'clear' ] );
		add_action( 'admin_post_infocards_save_retention', [ $this, 'save_retention' ] );

		add_action( self::CRON_HOOK, [ $this, 'apply_retention' ], 10, 0 );

		// After InfoCards_Settings::maybe_add_google_fonts_option().
		add_action( 'init', [ $this, 'schedule' ], 6 );
	}

	/**
	 * Schedules the daily cleanup.
	 *
	 * @return void
	 */
	public function schedule() {
		if ( ! wp_next_scheduled( self::CRON_HOOK, self::CRON_ARGS ) ) {
			wp_schedule_event( time(), 'daily', self::CRON_HOOK, self::CRON_ARGS );
		}
	}

	/**
	 * Adds the Analytics page to the Info Cards menu.
	 *
	 * @return void
	 */
	public function register_menu() {
		$this->hook_suffix = add_submenu_page(
			'info-cards-dashboard',
			__( 'Analytics', 'info-cards' ),
			__( 'Analytics', 'info-cards' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render' ]
		);
	}

	/**
	 * Styles and script of the Analytics page.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( empty( $this->hook_suffix ) || $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'infocards-fonts', INFOCARDS_DIR_URL . 'assets/css/fonts.css', [], INFOCARDS_VERSION );

		wp_enqueue_style(
			'infocards-admin-screens',
			INFOCARDS_DIR_URL . 'assets/css/analytics.css',
			[ 'infocards-fonts' ],
			INFOCARDS_VERSION
		);

		wp_enqueue_script( 'infocards-analytics-admin', INFOCARDS_DIR_URL . 'assets/js/analytics-admin.js', [], INFOCARDS_VERSION, true );
	}

	/**
	 * Removes the daily cleanup event (plugin deactivation).
	 */
	public static function unschedule() {
		wp_unschedule_hook( self::CRON_HOOK );
	}

	/**
	 * The click tracker on the front end.
	 *
	 * @return void
	 */
	public function enqueue_frontend() {
		wp_enqueue_script(
			'infocards-analytics-tracker',
			INFOCARDS_DIR_URL . 'assets/js/analytics-tracker.js',
			[],
			INFOCARDS_VERSION,
			true
		);

		wp_localize_script(
			'infocards-analytics-tracker',
			'infocardsAnalytics',
			[
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'action'  => 'infocards_track_click',
			]
		);
	}

	/**
	 * What the tracker may report for a block: each card's title, signed together with the page
	 * address. Printed by render.php as data-clicks. Because the server signs the values while it
	 * renders the block, track() accepts only cards this site really shows (posts, widgets, templates
	 * and shortcodes alike), and cached pages keep working.
	 *
	 * @param array $cards The block's "cards" attribute, with character references decoded.
	 * @return array{page: string, cards: array}|null Null where clicks do not count, see is_public_view().
	 */
	public static function click_data( $cards ) {
		if ( ! self::is_public_view() ) {
			return null;
		}

		$page = self::current_url();
		$list = [];

		foreach ( (array) $cards as $card ) {
			$names = is_array( $card ) ? self::card_names( $card ) : [ '', '' ];
			$item  = null;

			if ( '' !== $names[0] ) {
				$item = [
					'title' => $names[0],
					'key'   => self::sign( $names[0], $page ),
				];

				// A card without a title is listed under another name when its button is clicked.
				if ( '' !== $names[1] && $names[1] !== $names[0] ) {
					$item['btn'] = [
						'title' => $names[1],
						'key'   => self::sign( $names[1], $page ),
					];
				}
			}

			$list[] = $item;
		}

		return [
			'page'  => $page,
			'cards' => $list,
		];
	}

	/**
	 * Whether the block is being shown on the site itself. Somebody who may write but not publish must not
	 * get signatures for unpublished cards: not from the block editor (wp-admin and the REST block
	 * renderer), a preview, an unpublished post or [icb] with a draft.
	 *
	 * Cards that visitors and members load through AJAX or REST ("load more") are shown on the site, so there
	 * only users who may write, and cards of a post that does not count, are refused.
	 *
	 * @return bool
	 */
	private static function is_public_view() {
		if ( InfoCards_Plugin::is_rendering_draft() || is_preview() ) {
			return false;
		}

		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) && self::may_count( (int) get_the_ID() );
		}

		return ! is_singular() || self::may_count( get_queried_object_id() );
	}

	/**
	 * Whether clicks on the page of a post count: not while the post is a draft, pending, scheduled or in
	 * the trash. Private posts count. Pages that are no post (home, archives, virtual pages of other
	 * plugins) have no ID here and count too.
	 *
	 * @param int $post_id Post ID, 0 for none.
	 * @return bool
	 */
	private static function may_count( $post_id ) {
		$post = $post_id > 0 ? get_post( $post_id ) : null;

		if ( ! $post ) {
			return true;
		}

		$status = get_post_status_object( (string) get_post_status( $post ) );

		return $status && ( $status->public || $status->private );
	}

	/**
	 * The names a card is listed under: [ on a click on the card, on a click on its button ].
	 *
	 * The clicks are stored under md5( name ), and before version 3.0.7 the name was read from the page, so
	 * this gives the same text to continue the same row: the title; without one, the first bold text; without
	 * that, the text of what was clicked (the button, or the whole card).
	 *
	 * @param array $card A card, with character references decoded.
	 * @return string[]
	 */
	private static function card_names( array $card ) {
		$html = [];

		foreach ( [ 'title', 'desc', 'btnLabal' ] as $key ) {
			$html[ $key ] = isset( $card[ $key ] ) && is_scalar( $card[ $key ] ) ? (string) $card[ $key ] : '';
		}

		if ( empty( $card['isBtn'] ) ) {
			$html['btnLabal'] = '';
		}

		$shown = self::shown_text( $html['title'] );
		$name  = self::clean_title( $shown );

		// A title of spaces only was never counted.
		if ( '' === $name && '' !== $shown ) {
			return [ '', '' ];
		}

		if ( '' === $html['title'] && preg_match( '#<(b|strong)(?:\s[^>]*)?>(.*?)</\1\s*>#is', $html['desc'] . ' ' . $html['btnLabal'], $bold ) ) {
			$name = self::clean_title( self::shown_text( $bold[2] ) );
		}

		if ( '' !== $name ) {
			return [ $name, $name ];
		}

		$button = self::shown_text( $html['btnLabal'] );

		return [
			self::clean_title( self::shown_text( $html['desc'] ) . $button ),
			self::clean_title( $button ),
		];
	}

	/**
	 * Text a browser shows for a card's HTML after escapeHTML.js: the allowed tags are gone, other opening
	 * tags are text and a tag that never ends is dropped.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function shown_text( $html ) {
		$text = (string) preg_replace( [ '#<!--.*?-->#s', '#</[a-z][^>]*>#i', '#<(?:b|strong|i|em|span|a|br)(?:[\s/][^>]*)?>#i', '#<[a-z][^>]*$#i' ], '', $html );

		// Browsers also read these without the semicolon.
		$text = (string) preg_replace( '/&(amp|lt|gt|quot|nbsp|copy|reg|not)(?!;)/', '&$1;', $text );

		return InfoCards_Plugin::decode_entities( $text );
	}

	/**
	 * Plain text, shortened to the stored length. Trims and counts like the click tracker of earlier
	 * versions (JavaScript: no-break spaces are spaces, an emoji counts as two).
	 *
	 * @param string $title Text.
	 * @return string
	 */
	private static function clean_title( $title ) {
		$title = self::trim_text( $title );
		$chars = preg_split( '//u', $title, -1, PREG_SPLIT_NO_EMPTY );
		$units = 0;
		$short = '';

		foreach ( is_array( $chars ) ? $chars : [] as $char ) {
			$size = 4 === strlen( $char ) ? 2 : 1;

			if ( $units + $size > self::MAX_TEXT ) {
				// Half an emoji was sent as U+FFFD.
				$short .= $units < self::MAX_TEXT ? "\u{FFFD}" : '';
				break;
			}

			$units += $size;
			$short .= $char;
		}

		return trim( mb_substr( sanitize_text_field( self::trim_text( $short ) ), 0, self::MAX_TEXT ) );
	}

	/**
	 * Removes the characters JavaScript's trim() removes.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function trim_text( $text ) {
		return (string) preg_replace( '/^[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+$/u', '', (string) $text );
	}

	/**
	 * Signature of a card title on a page.
	 *
	 * @param string $title Card title.
	 * @param string $page  Page address.
	 * @return string
	 */
	private static function sign( $title, $page ) {
		return hash_hmac( 'sha256', $title . '|' . $page, wp_salt( 'nonce' ) );
	}

	/**
	 * Address of the page being shown, without its query string.
	 *
	 * @return string
	 */
	private static function current_url() {
		global $wp;

		if ( is_singular() ) {
			$url = get_permalink( get_queried_object_id() );
		} else {
			$url = home_url( user_trailingslashit( isset( $wp->request ) ? (string) $wp->request : '' ) );
		}

		return esc_url_raw( (string) $url );
	}

	/**
	 * Records one click (AJAX, visitors included).
	 *
	 * There is no nonce: the request changes nothing on behalf of the visitor, and a nonce in a cached
	 * page expires. The signature made by click_data() proves that this site rendered the card; without one
	 * the card must exist in the published post it was clicked in. A signature made for a post that is not
	 * published (previews had one before) does not count.
	 */
	public function track() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- see above: checked by signature.
		// Only strings: a visitor can send title[]=… too.
		$title     = isset( $_POST['title'] ) && is_string( $_POST['title'] ) ? self::clean_title( sanitize_text_field( wp_unslash( $_POST['title'] ) ) ) : '';
		$source    = isset( $_POST['source_url'] ) && is_string( $_POST['source_url'] ) ? esc_url_raw( wp_unslash( $_POST['source_url'] ) ) : '';
		$signature = isset( $_POST['key'] ) && is_string( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// Pages rendered before version 3.0.7 and kept by a page cache have no signature: the card is looked up.
		$signed = '' !== $signature;

		if ( '' === $title || ( $signed && ! hash_equals( self::sign( $title, $source ), $signature ) ) ) {
			wp_send_json_error( 'invalid card', 403 );
		}

		if ( $this->is_bot() ) {
			wp_send_json_success(
				[
					'recorded' => false,
					'reason'   => 'bot',
				]
			);
		}

		if ( $this->is_rate_limited() ) {
			wp_send_json_error( 'too many requests', 429 );
		}

		$post_id = url_to_postid( $source );

		if ( $signed ? ! self::may_count( $post_id ) : ( ! $post_id || ! self::is_card_of_post( $title, $post_id ) ) ) {
			wp_send_json_error( 'invalid card', 403 );
		}

		if ( ! $signed ) {
			$source = esc_url_raw( (string) get_permalink( $post_id ) );
		}

		// Answered after the lock is released: wp_send_json_success() ends the request.
		$result = $this->locked(
			function () use ( $title, $source ) {
				return $this->record( $title, $source );
			}
		);

		wp_send_json_success( $result );
	}

	/**
	 * Adds a click to the stored numbers.
	 *
	 * @param string $title  Name of the card.
	 * @param string $source Page address.
	 * @return array{recorded: bool, reason?: string}
	 */
	private function record( $title, $source ) {
		$key = md5( $title );

		if ( $this->seen_recently( $key ) ) {
			return [
				'recorded' => false,
				'reason'   => 'duplicate',
			];
		}

		$data  = $this->read( self::OPTION_DATA );
		$today = $this->today();

		if ( ! isset( $data[ $key ] ) ) {

			if ( count( $data ) >= self::MAX_ENTRIES ) {
				return [ 'recorded' => false ];
			}

			$data[ $key ] = [
				'title'  => $title,
				'count'  => 0,
				'last'   => '',
				'source' => $source,
				'daily'  => [],
			];
		}

		$entry = $data[ $key ];

		$entry['title']           = $title;
		$entry['count']           = (int) $entry['count'] + 1;
		$entry['last']            = $today;
		$entry['source']          = $source ? $source : ( $entry['source'] ?? '' );
		$entry['daily'][ $today ] = (int) ( $entry['daily'][ $today ] ?? 0 ) + 1;
		$entry['daily']           = $this->trim_days( $entry['daily'] );

		$data[ $key ] = $entry;

		$this->write( self::OPTION_DATA, $data );

		$daily           = $this->read( self::OPTION_DAILY );
		$daily[ $today ] = (int) ( $daily[ $today ] ?? 0 ) + 1;

		$this->write( self::OPTION_DAILY, $this->trim_days( $daily ) );

		$this->remember_visit( $key );

		return [ 'recorded' => true ];
	}

	/**
	 * Runs a change of the stored numbers while no other request changes them, so that clicks at the same
	 * moment are not lost. Without the lock (a database that has none, or one second of waiting) the change
	 * is made anyway.
	 *
	 * @param callable $change Reads and writes the options.
	 * @return mixed What $change returns.
	 */
	private function locked( callable $change ) {
		global $wpdb;

		// Lock names are shared by the whole database server.
		$name   = 'infocards_' . md5( $wpdb->prefix . '|' . wp_salt( 'nonce' ) );
		$errors = $wpdb->suppress_errors();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WordPress has no function for a lock.
		$locked = '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 1 )', $name ) );
		$wpdb->suppress_errors( $errors );

		try {
			$this->forget_cached_options();

			return $change();
		} finally {
			if ( $locked ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- see above.
				$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $name ) );
			}
		}
	}

	/**
	 * Drops what this request read of the two options before it had the lock.
	 *
	 * @return void
	 */
	private function forget_cached_options() {
		foreach ( [ self::OPTION_DATA, self::OPTION_DAILY ] as $option ) {
			wp_cache_delete( $option, 'options' );

			foreach ( [ 'alloptions', 'notoptions' ] as $list ) {
				$cached = wp_cache_get( $list, 'options' );

				if ( is_array( $cached ) && isset( $cached[ $option ] ) ) {
					wp_cache_delete( $list, 'options' );
				}
			}
		}
	}

	/**
	 * Whether a public post shows a card with this name.
	 *
	 * @param string $name    Name, see card_names().
	 * @param int    $post_id Post ID.
	 * @return bool
	 */
	private static function is_card_of_post( $name, $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post || '' !== $post->post_password || ! is_post_publicly_viewable( $post ) ) {
			return false;
		}

		return in_array( $name, self::content_names( $post->post_content ), true );
	}

	/**
	 * Names of all cards in block markup, including synced patterns and [icb] shortcodes.
	 *
	 * @param string $content Block markup.
	 * @param int[]  $seen    Posts already read.
	 * @return string[]
	 */
	private static function content_names( $content, &$seen = [] ) {
		$names  = [];
		$ids    = [];
		$blocks = parse_blocks( $content );

		while ( $blocks ) {
			$block  = array_shift( $blocks );
			$blocks = array_merge( $blocks, $block['innerBlocks'] );

			if ( 'core/block' === $block['blockName'] ) {
				$ids[] = (int) ( $block['attrs']['ref'] ?? 0 );
			}

			if ( InfoCards_Plugin::BLOCK !== $block['blockName'] ) {
				continue;
			}

			$type  = WP_Block_Type_Registry::get_instance()->get_registered( InfoCards_Plugin::BLOCK );
			$cards = $block['attrs']['cards'] ?? ( $type->attributes['cards']['default'] ?? [] );

			foreach ( is_array( $cards ) ? $cards : [] as $card ) {
				if ( is_array( $card ) ) {
					$card  = array_map(
						static function ( $value ) {
							return is_string( $value ) ? InfoCards_Plugin::decode_entities( $value ) : $value;
						},
						$card
					);
					$names = array_merge( $names, self::card_names( $card ) );
				}
			}
		}

		if ( preg_match_all( '/\[icb\s[^\]]*?id\s*=\s*["\']?(\d+)/', $content, $matches ) ) {
			$ids = array_merge( $ids, array_map( 'intval', $matches[1] ) );
		}

		foreach ( array_diff( array_unique( $ids ), $seen ) as $id ) {
			$seen[] = $id;
			$post   = get_post( $id );

			if ( $post && 'publish' === $post->post_status && '' === $post->post_password && in_array( $post->post_type, InfoCards_Plugin::SHORTCODE_POST_TYPES, true ) ) {
				$names = array_merge( $names, self::content_names( $post->post_content, $seen ) );
			}
		}

		return array_filter( $names, 'strlen' );
	}

	/**
	 * Whether the request comes from a crawler or a script.
	 *
	 * @return bool
	 */
	private function is_bot() {
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';

		if ( '' === $agent ) {
			// No user agent at all is not a browser doing this.
			return true;
		}

		$needles = [
			'bot',
			'crawl',
			'spider',
			'slurp',
			'scrape',
			'curl',
			'wget',
			'python-requests',
			'headlesschrome',
			'phantomjs',
			'lighthouse',
			'pingdom',
			'gtmetrix',
			'facebookexternalhit',
			'preview',
		];

		foreach ( $needles as $needle ) {
			if ( false !== strpos( $agent, $needle ) ) {
				return true;
			}
		}

		return (bool) apply_filters( 'infocards_is_bot', false, $agent );
	}

	/**
	 * Salted hash that stands for the address of the visitor. The address is the one of the connection;
	 * headers like X-Forwarded-For can be made up. Of an IPv6 address only the network part (/64) counts,
	 * because one visitor has all addresses in it.
	 *
	 * @return string
	 */
	private function address_key() {
		$ip     = ! empty( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$packed = filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? (string) inet_pton( $ip ) : '';

		// ::ffff:0:0/96 and 64:ff9b::/96 hold an IPv4 address in the last part: there the whole address counts.
		if ( '' !== $packed && 0 !== strpos( $packed, str_repeat( "\0", 8 ) ) && 0 !== strpos( $packed, "\x00\x64\xff\x9b" ) ) {
			$ip = bin2hex( substr( $packed, 0, 8 ) );
		}

		return substr( md5( $ip . '|' . wp_salt( 'nonce' ) ), 0, 20 );
	}

	/**
	 * Hash that stands for the browser of the visitor.
	 *
	 * @return string
	 */
	private function browser_key() {
		$agent = ! empty( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		return substr( md5( $agent . '|' . wp_salt( 'nonce' ) ), 0, 12 );
	}

	/**
	 * Clicks counted for the visitor's address in the last DEDUPE_SECONDS: card => browser => time. One
	 * transient per address, so changing the user agent adds no rows to the database. Every new click renews
	 * the transient, so each entry is dropped by its own time.
	 *
	 * @return array<string, array<string, int>>
	 */
	private function recent_clicks() {
		$stored = get_transient( 'infocards_seen_' . $this->address_key() );
		$recent = [];
		$now    = time();

		foreach ( is_array( $stored ) ? $stored : [] as $card => $browsers ) {
			foreach ( is_array( $browsers ) ? $browsers : [] as $browser => $time ) {
				if ( is_int( $time ) && $time <= $now && $time > $now - self::DEDUPE_SECONDS ) {
					$recent[ $card ][ $browser ] = $time;
				}
			}
		}

		return $recent;
	}

	/**
	 * Whether this browser clicked this card a moment ago, or its address reached MAX_PER_ADDRESS.
	 *
	 * @param string $card_key Card key.
	 * @return bool
	 */
	private function seen_recently( $card_key ) {
		$browsers = $this->recent_clicks()[ $card_key ] ?? [];

		return isset( $browsers[ $this->browser_key() ] ) || count( $browsers ) >= self::MAX_PER_ADDRESS;
	}

	/**
	 * Remembers that this visitor clicked this card.
	 *
	 * @param string $card_key Card key.
	 * @return void
	 */
	private function remember_visit( $card_key ) {
		$recent = $this->recent_clicks();

		$recent[ $card_key ][ $this->browser_key() ] = time();

		set_transient( 'infocards_seen_' . $this->address_key(), $recent, self::DEDUPE_SECONDS );
	}

	/**
	 * Counts requests per address in one-minute windows. Runs before any other transient is written,
	 * so one address cannot fill the database. Only a salted hash of the address is kept.
	 *
	 * @return bool
	 */
	private function is_rate_limited() {
		$name   = 'infocards_rate_' . $this->address_key();
		$window = (int) floor( time() / MINUTE_IN_SECONDS );
		$state  = get_transient( $name );
		$count  = is_array( $state ) && ( $state['window'] ?? 0 ) === $window ? (int) ( $state['count'] ?? 0 ) : 0;

		if ( $count >= self::RATE_LIMIT ) {
			return true;
		}

		set_transient(
			$name,
			[
				'window' => $window,
				'count'  => $count + 1,
			],
			MINUTE_IN_SECONDS
		);

		return false;
	}

	/**
	 * Reads an analytics option.
	 *
	 * @param string $option Option name.
	 * @return array
	 */
	private function read( $option ) {
		$value = get_option( $option, [] );

		return is_array( $value ) ? $value : [];
	}

	/**
	 * Saves an analytics option (not autoloaded).
	 *
	 * @param string $option Option name.
	 * @param array  $value  Value.
	 * @return void
	 */
	private function write( $option, array $value ) {
		update_option( $option, $value, false );
	}

	/**
	 * Drops days older than HISTORY_DAYS.
	 *
	 * @param array $days Clicks by day.
	 * @return array
	 */
	private function trim_days( array $days ) {
		$cutoff = $this->day_string( $this->today_date()->modify( '-' . ( self::HISTORY_DAYS - 1 ) . ' days' ) );

		foreach ( array_keys( $days ) as $day ) {
			if ( (string) $day < $cutoff ) {
				unset( $days[ $day ] );
			}
		}

		return $days;
	}

	/**
	 * Now, in the site timezone.
	 *
	 * @return DateTimeImmutable
	 */
	private function today_date() {
		return new DateTimeImmutable( 'now', wp_timezone() );
	}

	/**
	 * Day key of a date.
	 *
	 * @param DateTimeImmutable $date Date.
	 * @return string
	 */
	private function day_string( DateTimeImmutable $date ) {
		return $date->format( 'Y-m-d' );
	}

	/**
	 * Day key of today.
	 *
	 * @return string
	 */
	private function today() {
		return $this->day_string( $this->today_date() );
	}

	/**
	 * The preset periods in the filter bar. Every one ends today and fits
	 * inside the kept history.
	 */
	private function periods() {
		return [
			'7'  => [
				'label' => __( '7D', 'info-cards' ),
				'days'  => 7,
			],
			'30' => [
				'label' => __( '30D', 'info-cards' ),
				'days'  => 30,
			],
			'90' => [
				'label' => __( '3M', 'info-cards' ),
				'days'  => 90,
			],
		];
	}

	/**
	 * The period being viewed, read from the request. Anything that is not
	 * one of the presets falls back to the last 30 days.
	 *
	 * @param string $key The requested period.
	 * @return array{key: string, start: DateTimeImmutable, end: DateTimeImmutable, days: int}
	 */
	private function current_window( $key ) {
		$today   = $this->today_date()->setTime( 0, 0 );
		$periods = $this->periods();

		if ( ! isset( $periods[ $key ] ) ) {
			$key = '30';
		}

		return [
			'key'   => (string) $key,
			'start' => $today->modify( '-' . ( $periods[ $key ]['days'] - 1 ) . ' days' ),
			'end'   => $today,
			'days'  => $periods[ $key ]['days'],
		];
	}

	/**
	 * Day keys of a period.
	 *
	 * @param DateTimeImmutable $start First day.
	 * @param int               $days  Number of days.
	 * @return string[]
	 */
	private function day_range( DateTimeImmutable $start, $days ) {
		$keys = [];

		for ( $i = 0; $i < $days; $i++ ) {
			$keys[] = $this->day_string( $start->modify( '+' . $i . ' days' ) );
		}

		return $keys;
	}

	/**
	 * Clicks on the given days.
	 *
	 * @param array    $daily Clicks by day.
	 * @param string[] $days  Day keys.
	 * @return int
	 */
	private function sum( array $daily, array $days ) {
		$total = 0;

		foreach ( $days as $day ) {
			$total += (int) ( $daily[ $day ] ?? 0 );
		}

		return $total;
	}

	/**
	 * Change in percent.
	 *
	 * @param int $now    Clicks now.
	 * @param int $before Clicks before.
	 * @return float|null Null when both are zero.
	 */
	private function delta( $now, $before ) {
		if ( 0 === $before ) {
			return ( 0 === $now ) ? null : 100.0;
		}

		return ( ( $now - $before ) / $before ) * 100;
	}


	/**
	 * Sends the CSV file.
	 *
	 * @return void
	 */
	public function export_csv() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'infocards_export_analytics' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'info-cards' ), '', [ 'response' => 403 ] );
		}

		$period = $this->current_window( isset( $_POST['range'] ) ? sanitize_key( wp_unslash( $_POST['range'] ) ) : '' );
		$range  = $period['days'];

		$rows = $this->rows_for_range( $range, 'clicks', '', $period['start'] );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=info-cards-analytics-' . $range . 'd-' . $this->today() . '.csv' );

		$out = fopen( 'php://output', 'w' );

		$this->put_csv_row(
			$out,
			[
				__( 'Card', 'info-cards' ),
				/* translators: %d: number of days. */
				sprintf( __( 'Clicks (last %d days)', 'info-cards' ), $range ),
				/* translators: %d: number of days. */
				sprintf( __( 'Clicks (previous %d days)', 'info-cards' ), $range ),
				__( 'Change %', 'info-cards' ),
				__( 'All-time clicks', 'info-cards' ),
				__( 'Last clicked', 'info-cards' ),
				__( 'Page', 'info-cards' ),
			]
		);

		foreach ( $rows as $row ) {
			$change = $this->delta( $row['range'], $row['prev'] );

			$this->put_csv_row(
				$out,
				[
					$row['title'],
					$row['range'],
					$row['prev'],
					null === $change ? '' : round( $change ),
					$row['total'],
					$row['last'],
					$row['source'],
				]
			);
		}

		exit;
	}

	/**
	 * Writes one CSV line. Text that a spreadsheet would run as a formula (=, +, -, @ first) gets a
	 * leading apostrophe; numbers are written as they are.
	 *
	 * @param resource $out   Open file.
	 * @param array    $cells Cells.
	 * @return void
	 */
	private function put_csv_row( $out, array $cells ) {
		foreach ( $cells as $index => $cell ) {
			if ( is_string( $cell ) && preg_match( '/^[=+\-@\t\r]/', $cell ) ) {
				$cells[ $index ] = "'" . $cell;
			}
		}

		fputcsv( $out, $cells, ',', '"', '\\' );
	}

	/**
	 * One row per card clicked in a period.
	 *
	 * @param int                    $range  Number of days.
	 * @param string                 $sort   Order: clicks, total, title or last.
	 * @param string                 $search Text the title must contain.
	 * @param DateTimeImmutable|null $start  First day; without it the period ends today.
	 * @return array
	 */
	private function rows_for_range( $range, $sort = 'clicks', $search = '', $start = null ) {
		// Without a start the range ends today, as it always has.
		$start     = $start instanceof DateTimeImmutable ? $start : $this->today_date()->modify( '-' . ( $range - 1 ) . ' days' );
		$days      = $this->day_range( $start, $range );
		$prev_days = $this->day_range( $start->modify( '-' . $range . ' days' ), $range );

		$rows   = [];
		$search = trim( (string) $search );

		foreach ( $this->read( self::OPTION_DATA ) as $entry ) {
			$daily    = is_array( $entry['daily'] ?? null ) ? $entry['daily'] : [];
			$in_range = $this->sum( $daily, $days );

			if ( 0 === $in_range ) {
				continue;
			}

			$title = (string) ( $entry['title'] ?? '' );

			if ( '' !== $search && false === ( function_exists( 'mb_stripos' ) ? mb_stripos( $title, $search ) : stripos( $title, $search ) ) ) {
				continue;
			}

			$series = [];

			foreach ( $days as $day ) {
				$series[] = (int) ( $daily[ $day ] ?? 0 );
			}

			$rows[] = [
				'title'  => $title,
				'range'  => $in_range,
				'prev'   => $this->sum( $daily, $prev_days ),
				'total'  => (int) ( $entry['count'] ?? 0 ),
				'last'   => (string) ( $entry['last'] ?? '' ),
				'source' => (string) ( $entry['source'] ?? '' ),
				'series' => $series,
			];
		}

		usort(
			$rows,
			static function ( $a, $b ) use ( $sort ) {
				switch ( $sort ) {
					case 'title':
						return strcasecmp( $a['title'], $b['title'] );
					case 'total':
						return $b['total'] <=> $a['total'];
					case 'last':
						return strcmp( $b['last'], $a['last'] );
					case 'clicks':
					default:
						// Ties broken by the all-time count, so equal weeks
						// do not reshuffle between page loads.
						return [ $b['range'], $b['total'] ] <=> [ $a['range'], $a['total'] ];
				}
			}
		);

		return $rows;
	}

	/**
	 * One card's own trend, as a tiny inline SVG.
	 *
	 * A shape rather than numbers: at this size the only readable question
	 * is "rising, falling or flat", and that is exactly the question the
	 * column is there to answer.
	 *
	 * @param int[] $series Clicks per day, oldest first.
	 * @return string
	 */
	public static function sparkline( array $series ) {
		$count = count( $series );

		if ( $count < 2 ) {
			return '';
		}

		$width  = 88;
		$height = 22;
		$peak   = max( 1, max( $series ) );
		$step   = $width / ( $count - 1 );

		$points = [];

		foreach ( $series as $index => $value ) {
			$x = round( $index * $step, 1 );
			$y = round( $height - ( ( $value / $peak ) * ( $height - 2 ) ) - 1, 1 );

			$points[] = $x . ',' . $y;
		}

		$line = implode( ' ', $points );

		return '<svg class="infocardsSpark" viewBox="0 0 ' . $width . ' ' . $height . '" width="' . $width . '" height="' . $height . '"'
			. ' fill="none" aria-hidden="true" focusable="false">'
			. '<polyline points="' . esc_attr( $line ) . '" stroke="currentColor" stroke-width="1.5"'
			. ' stroke-linecap="round" stroke-linejoin="round" />'
			. '</svg>';
	}

	/**
	 * Deletes all recorded clicks.
	 *
	 * @return void
	 */
	public function clear() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'infocards_clear_analytics' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'info-cards' ), '', [ 'response' => 403 ] );
		}

		$this->locked(
			static function () {
				delete_option( self::OPTION_DATA );
				delete_option( self::OPTION_DAILY );
			}
		);

		wp_safe_redirect( add_query_arg( 'cleared', '1', admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) );
		exit;
	}

	/**
	 * Saves how long the history is kept.
	 *
	 * @return void
	 */
	public function save_retention() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'infocards_save_retention' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'info-cards' ), '', [ 'response' => 403 ] );
		}

		$days = isset( $_POST['retention'] ) ? absint( $_POST['retention'] ) : 0;
		$days = min( self::HISTORY_DAYS, $days );

		update_option( self::OPTION_RETENTION, $days, false );

		$this->apply_retention();

		wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) );
		exit;
	}

	/**
	 * Drop day buckets older than the retention setting. Runs daily on
	 * cron, and immediately when the setting changes so the effect is
	 * visible rather than promised.
	 */
	public function apply_retention() {
		$days = (int) get_option( self::OPTION_RETENTION, 0 );

		if ( $days < 1 ) {
			return;
		}

		$this->locked(
			function () use ( $days ) {
				$this->drop_days( $days );
			}
		);
	}

	/**
	 * Drops the day buckets older than a number of days.
	 *
	 * @param int $days Days to keep.
	 * @return void
	 */
	private function drop_days( $days ) {
		$cutoff  = $this->day_string( $this->today_date()->modify( '-' . ( $days - 1 ) . ' days' ) );
		$entries = $this->read( self::OPTION_DATA );

		foreach ( $entries as $key => $entry ) {
			$daily = is_array( $entry['daily'] ?? null ) ? $entry['daily'] : [];

			foreach ( array_keys( $daily ) as $day ) {
				if ( (string) $day < $cutoff ) {
					unset( $daily[ $day ] );
				}
			}

			$entries[ $key ]['daily'] = $daily;
		}

		$this->write( self::OPTION_DATA, $entries );

		$daily = $this->read( self::OPTION_DAILY );

		foreach ( array_keys( $daily ) as $day ) {
			if ( (string) $day < $cutoff ) {
				unset( $daily[ $day ] );
			}
		}

		$this->write( self::OPTION_DAILY, $daily );
	}


	/**
	 * Prints the Analytics page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'info-cards' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view state.
		$period  = $this->current_window( isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '' );
		$periods = $this->periods();
		$range   = $period['days'];
		$start   = $period['start'];
		$end     = $period['end'];
		$days    = $this->day_range( $start, $range );

		// Only the site wide series is needed here; the per card rows are
		// built by rows_for_range() below.
		$daily = $this->read( self::OPTION_DAILY );

		$total   = $this->sum( $daily, $days );
		$busiest = 0;
		$series  = [];

		foreach ( $days as $day ) {
			$value    = (int) ( $daily[ $day ] ?? 0 );
			$series[] = [
				'day'   => $day,
				'value' => $value,
			];

			if ( $value > $busiest ) {
				$busiest = $value;
			}
		}

		// Rank cards by clicks inside the range, not all time — otherwise
		// the table disagrees with the chart above it. Built by the same
		// method the CSV export uses.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view state.
		$sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'clicks';
		$sort = in_array( $sort, [ 'clicks', 'total', 'title', 'last' ], true ) ? $sort : 'clicks';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view state.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		$rows = $this->rows_for_range( $range, $sort, $search, $start );

		// The click summary describes the whole range, whatever is searched for below it.
		$cards_clicked = '' === $search ? count( $rows ) : count( $this->rows_for_range( $range, $sort, '', $start ) );
		$average       = $total / max( 1, $range );

		// The period before this one, when the kept history still covers it.
		$has_previous = 2 * $range <= self::HISTORY_DAYS;
		$total_change = $has_previous ? $this->delta( $total, $this->sum( $daily, $this->day_range( $start->modify( '-' . $range . ' days' ), $range ) ) ) : null;

		// Everything a link on the screen has to carry to keep the view.
		$view_args = array_filter(
			[
				'range' => $period['key'],
				'sort'  => $sort,
				's'     => $search,
			]
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only paging.
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$pages  = max( 1, (int) ceil( count( $rows ) / self::PER_PAGE ) );
		$paged  = min( $paged, $pages );
		$window = array_slice( $rows, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE );

		include INFOCARDS_DIR_PATH . 'includes/views/analytics.php';
	}

	/**
	 * A percentage change as a small coloured badge.
	 *
	 * @param float|null $change Change in percent.
	 * @return string
	 */
	public static function trend_badge( $change ) {
		if ( null === $change ) {
			return '<span class="infocardsTrend isFlat">' . esc_html__( 'no change', 'info-cards' ) . '</span>';
		}

		$rounded = (int) round( $change );
		$class   = ( $rounded > 0 ) ? 'isUp' : ( ( $rounded < 0 ) ? 'isDown' : 'isFlat' );
		$arrow   = ( $rounded > 0 ) ? '▲' : ( ( $rounded < 0 ) ? '▼' : '–' );

		return '<span class="infocardsTrend ' . esc_attr( $class ) . '">' . $arrow . ' ' . esc_html( abs( $rounded ) ) . '%</span>';
	}
}
