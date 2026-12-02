<?php
namespace ICB;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Deal class
 * Holds the current sale and adds its page under the plugin menu while the sale runs.
 *
 * @package ICB
 */
class Deal {
    /**
     * Admin page slug. Must contain the text the plugin's admin_enqueue_scripts check looks for ('info-cards-dashboard').
     */
    const SLUG = 'info-cards-dashboard-deal';

    /**
     * Parent menu of the sale page.
     */
    const PARENT = 'info-cards-dashboard';

    /**
     * Last second of the sale.
     */
    const END = '2026-12-07 23:59:59 UTC';

    /**
     * Discount percentage.
     */
    const DISCOUNT = 45;

    /**
     * Bigger discount for lifetime plans, for the "up to" version of the sale; 0 turns it off.
     * Set it to 60 and the sale reads "Up to 60%": lifetime plans get 60% off, yearly and monthly keep DISCOUNT.
     */
    const UP_TO = 0;

    /**
     * Coupon passed to the checkout.
     */
    const COUPON = 'BFCM2026';

    /**
     * Constructor.
     * Registers the menu after the plugin's other submenus.
     */
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'adminMenu' ], 20 );
    }

    /**
     * Unix timestamp of the end of the sale.
     *
     * @return int
     */
    public static function endTime() {
        return (int) strtotime( self::END );
    }

    /**
     * Whether the sale should be shown: it has not ended and the site is not on Pro.
     *
     * @return bool
     */
    public static function isActive() {
        if ( time() > self::endTime() ) {
            return false;
        }

        return ! ( function_exists( 'info_cards_fs' ) && is_object( info_cards_fs() ) && info_cards_fs()->can_use_premium_code() );
    }

    /**
     * Whether the "up to" version of the sale is on.
     *
     * @return bool
     */
    public static function isUpTo() {
        return self::UP_TO > self::DISCOUNT;
    }

    /**
     * The discount as it reads inside a sentence: "45%" or "up to 60%".
     *
     * @return string
     */
    public static function offText() {
        return self::isUpTo()
            /* translators: %d: Lifetime discount percentage. */
            ? sprintf( __( 'up to %d%%', 'info-cards' ), self::UP_TO )
            /* translators: %d: Discount percentage. */
            : sprintf( __( '%d%%', 'info-cards' ), self::DISCOUNT );
    }

    /**
     * Address of the sale page in the admin area.
     * A top-level menu gives admin.php?page=..., a .php parent gives e.g. edit.php?post_type=...&page=...
     *
     * @return string
     */
    public static function url() {
        $base = false === strpos( self::PARENT, '.php' ) ? 'admin.php' : self::PARENT;

        return add_query_arg( 'page', self::SLUG, admin_url( $base ) );
    }

    /**
     * Adds the sale submenu page.
     *
     * @return void
     */
    public function adminMenu() {
        if ( ! self::isActive() ) {
            return;
        }

        $badge = self::isUpTo()
            /* translators: %d: Lifetime discount percentage. */
            ? sprintf( __( 'UP TO %d%%', 'info-cards' ), self::UP_TO )
            /* translators: %d: Discount percentage. */
            : sprintf( __( '%d%% OFF', 'info-cards' ), self::DISCOUNT );

        add_submenu_page(
            self::PARENT,
            __( 'Black Friday Deal', 'info-cards' ),
            esc_html__( 'Black Friday', 'info-cards' ) . ' <span style="display:inline-block;margin-left:2px;padding:0 5px;border-radius:9px;background:#7047eb;color:#fff;font-size:9px;font-weight:700;line-height:17px;vertical-align:1px;">' . esc_html( $badge ) . '</span>',
            'manage_options',
            self::SLUG,
            [ $this, 'renderPage' ]
        );
    }

    /**
     * Renders the container for the sale page React app.
     *
     * @return void
     */
    public function renderPage() {
        $info = [
            'version'      => ICB_VERSION,
            'endTime'      => self::endTime() * 1000,
            'discount'     => self::DISCOUNT,
            'upTo'         => self::isUpTo() ? self::UP_TO : 0,
            'coupon'       => self::COUPON,
            'dashboardUrl' => admin_url( 'admin.php?page=info-cards-dashboard#/welcome' ),
        ];
        ?>
        <div id='icbDeal' data-info='<?php echo esc_attr( wp_json_encode( $info ) ); ?>'></div>
        <?php
    }
}
new Deal();
