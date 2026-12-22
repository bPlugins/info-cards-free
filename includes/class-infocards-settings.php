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
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'init', [ $this, 'maybe_add_google_fonts_option' ], 5 );
		add_action( 'wp_ajax_infocards_save_google_fonts', [ $this, 'save_google_fonts' ] );
	}

	/**
	 * All settings, merged with the defaults.
	 *
	 * @return array
	 */
	public static function get_options() {
		$defaults = [
			// Whether a Google font chosen in a block's Typography loads from Google. Off on a new site;
			// see maybe_add_google_fonts_option() for sites updated from an earlier version.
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
	 * Whether Google Fonts may load (fonts.googleapis.com). Off unless an administrator turned it on,
	 * or the site used the plugin before this setting existed.
	 *
	 * @return bool
	 */
	public static function google_fonts() {
		return (bool) self::get_options()['google_fonts'];
	}

	/**
	 * Gives the "Load Google Fonts" setting its first value.
	 *
	 * A new site starts with Google Fonts off. A site that used the plugin before version 3.0.7 starts with
	 * it on: fonts chosen in a card always loaded there, so everything keeps looking and working the same.
	 * Nothing is requested from Google until a card has a Google font chosen in its Typography.
	 *
	 * Versions before 3.0.7 schedule their cleanup event without arguments, this version with one
	 * (InfoCards_Analytics::schedule()). Finding the old event means such a version ran here, also when a
	 * site went back to it for a while. An administrator's own choice is never changed.
	 *
	 * @return void
	 */
	public function maybe_add_google_fonts_option() {
		$stored  = get_option( self::OPTION, [] );
		$stored  = is_array( $stored ) ? $stored : [];
		$old_ran = false !== wp_next_scheduled( InfoCards_Analytics::CRON_HOOK );

		if ( ! $old_ran && array_key_exists( 'google_fonts', $stored ) ) {
			return;
		}

		if ( empty( $stored['google_fonts_chosen'] ) ) {
			self::update_options( [ 'google_fonts' => $old_ran || $this->used_before() ] );
		}

		if ( $old_ran ) {
			wp_clear_scheduled_hook( InfoCards_Analytics::CRON_HOOK );
		}
	}

	/**
	 * Whether an earlier version was used on this site: it left an option, or Info Cards content exists
	 * (any status: a post in the trash can be restored).
	 *
	 * @return bool
	 */
	private function used_before() {
		global $wpdb;

		$options = [ 'infocards_analytics_data', 'infocards_daily_clicks', 'infocards_analytics_retention', 'icbBlocks', 'icbDeleteDataOnUninstall', 'info-cards-redirect', 'info-cards-opt_in' ];

		foreach ( $options as $option ) {
			if ( null !== get_option( $option, null ) ) {
				return true;
			}
		}

		$marker = '<!-- wp:icb/cards';

		if ( false !== strpos( (string) wp_json_encode( get_option( 'widget_block', [] ), JSON_UNESCAPED_SLASHES ), $marker ) ) {
			return true;
		}

		// Runs once, when the setting is first added, so no cache.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s LIMIT 1",
				'%' . $wpdb->esc_like( $marker ) . '%'
			)
		);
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
