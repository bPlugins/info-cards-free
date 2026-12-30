<?php
/**
 * Plugin settings: "Load Google Fonts".
 *
 * @package InfoCards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores the plugin settings (option infocards_settings) and saves the dashboard toggle.
 */
class InfoCards_Settings {

	const OPTION = 'infocards_settings';

	const NONCE = 'infocards_google_fonts';

	/**
	 * Admin action and nonce of the question about Google Fonts.
	 */
	const ANSWER = 'infocards_google_fonts_answer';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'init', [ $this, 'maybe_add_google_fonts_option' ], 5 );
		add_action( 'wp_ajax_infocards_save_google_fonts', [ $this, 'save_google_fonts' ] );
		add_action( 'admin_notices', [ $this, 'google_fonts_notice' ] );
		add_action( 'admin_post_' . self::ANSWER, [ $this, 'save_answer' ] );
	}

	/**
	 * All settings, merged with the defaults.
	 *
	 * @return array
	 */
	public static function get_options() {
		$defaults = [
			// Whether a Google font chosen in a block's Typography loads from Google.
			'google_fonts' => false,
		];

		$options = get_option( self::OPTION, [] );

		return wp_parse_args( is_array( $options ) ? $options : [], $defaults );
	}

	/**
	 * Saves some settings.
	 *
	 * @param array $new_options Settings to change.
	 * @return bool
	 */
	public static function update_options( $new_options ) {
		return update_option( self::OPTION, array_merge( self::get_options(), $new_options ) );
	}

	/**
	 * Whether Google Fonts may load (fonts.googleapis.com). Off unless an administrator turned it on.
	 *
	 * @return bool
	 */
	public static function google_fonts() {
		return (bool) self::get_options()['google_fonts'];
	}

	/**
	 * Gives the "Load Google Fonts" setting its first value: off, on a new site and on an updated one.
	 *
	 * Versions before 3.0.7 always loaded the chosen fonts, and the first 3.0.7 and 3.0.8 builds turned the
	 * setting on for updated sites. Nothing may be requested from Google before an administrator agrees
	 * (WordPress.org guideline 7), so only a value an administrator chose stays. A site whose cards use a
	 * Google font gets one question on the plugin's own screens (google_fonts_notice()).
	 *
	 * Versions before 3.0.7 schedule their cleanup event without arguments, this version with one
	 * (InfoCards_Analytics::schedule()): the old event is removed.
	 *
	 * @return void
	 */
	public function maybe_add_google_fonts_option() {
		if ( false !== wp_next_scheduled( InfoCards_Analytics::CRON_HOOK ) ) {
			wp_clear_scheduled_hook( InfoCards_Analytics::CRON_HOOK );
		}

		$stored = get_option( self::OPTION, [] );
		$stored = is_array( $stored ) ? $stored : [];

		if ( ! empty( $stored['google_fonts_chosen'] ) || ( isset( $stored['google_fonts'] ) && ! $stored['google_fonts'] ) ) {
			return;
		}

		self::update_options(
			[
				'google_fonts'     => false,
				'google_fonts_ask' => $this->uses_google_font(),
			]
		);
	}

	/**
	 * Whether an Info Cards block of this site has a font family chosen in its Typography (any post status:
	 * a post in the trash can be restored).
	 *
	 * @return bool
	 */
	private function uses_google_font() {
		global $wpdb;

		$block = '<!-- wp:icb/cards';
		$font  = '"fontFamily":"';

		$widgets = (string) wp_json_encode( get_option( 'widget_block', [] ), JSON_UNESCAPED_SLASHES );

		if ( false !== strpos( $widgets, $block ) && false !== strpos( stripslashes( $widgets ), $font ) ) {
			return true;
		}

		// Runs once, when the setting is first added, so no cache.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_content LIKE %s LIMIT 1",
				'%' . $wpdb->esc_like( $block ) . '%' . $wpdb->esc_like( $font ) . '%'
			)
		);
	}

	/**
	 * Asks once, on this plugin's own screens, whether the Google fonts chosen in the cards may load.
	 *
	 * @return void
	 */
	public function google_fonts_notice() {
		$options = self::get_options();
		$screen  = get_current_screen();

		if ( empty( $options['google_fonts_ask'] ) || ! empty( $options['google_fonts_chosen'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( ! $screen || ( InfoCards_Plugin::POST_TYPE !== $screen->post_type && false === strpos( $screen->id, 'info-cards' ) ) ) {
			return;
		}
		?>
		<div class="notice notice-info infocardsNotice">
			<p>
				<strong><?php esc_html_e( 'Some of your cards use a Google font. Load Google Fonts?', 'info-cards' ); ?></strong><br>
				<?php esc_html_e( 'The font then loads from fonts.googleapis.com and fonts.gstatic.com, and each visitor\'s browser sends its IP address to Google. Until you turn it on, these cards show a standard font. You can change this later under Help And Demo > Settings.', 'info-cards' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ANSWER ); ?>">
				<?php wp_nonce_field( self::ANSWER ); ?>
				<p>
					<button type="submit" class="button button-primary" name="google_fonts" value="1"><?php esc_html_e( 'Turn on Google Fonts', 'info-cards' ); ?></button>
					<button type="submit" class="button" name="google_fonts" value="0"><?php esc_html_e( 'Keep them off', 'info-cards' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Saves the answer to google_fonts_notice().
	 *
	 * @return void
	 */
	public function save_answer() {
		check_admin_referer( self::ANSWER );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'info-cards' ), '', [ 'response' => 403 ] );
		}

		self::update_options(
			[
				'google_fonts'        => isset( $_POST['google_fonts'] ) && '1' === $_POST['google_fonts'],
				'google_fonts_chosen' => true,
			]
		);

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Saves the dashboard "Load Google Fonts" toggle via AJAX: reads $_POST['nonce'] and $_POST['enabled'].
	 *
	 * @return void
	 */
	public function save_google_fonts() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'You do not have permission to perform this action.', 'info-cards' ) ], 403 );
		}

		$enabled = isset( $_POST['enabled'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );

		self::update_options(
			[
				'google_fonts'        => $enabled,
				'google_fonts_chosen' => true,
			]
		);

		wp_send_json_success(
			[
				'enabled' => $enabled,
				'message' => $enabled
					? __( 'Google Fonts are on. Fonts chosen in a block now load from Google.', 'info-cards' )
					: __( 'Google Fonts are off. Nothing is loaded from Google.', 'info-cards' ),
			]
		);
	}
}
