<?php
/**
 * Front-end markup of the Info Cards block: an empty container that build/blocks/info-cards/view.js fills
 * from data-attributes.
 *
 * @package InfoCards
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Character references in the stored strings are decoded once, as the browser always did when it read this
 * attribute (esc_attr() does not encode an existing reference). Decoding here and printing the JSON with
 * JSON_HEX_* gives view.js the same strings as before, without any character that is special in HTML.
 * The card texts are sanitised where they become HTML: src/blocks/info-cards/escapeHTML.js.
 */
$infocards_decode = static function ( $value ) use ( &$infocards_decode ) {
	if ( is_array( $value ) ) {
		return array_map( $infocards_decode, $value );
	}

	return is_string( $value ) ? InfoCards_Plugin::decode_entities( $value ) : $value;
};

// Not printed: what only the editor or Info Cards Pro uses. The empty productsInfo stays, because view.js of
// version 3.0.6 (still in browser and page caches) stops without it.
$infocards_unused = [ 'styles', 'grabCardInfo', 'alignment', 'options', 'clientId', 'align', 'className' ];

$infocards_attributes = array_diff_key( $attributes, array_flip( $infocards_unused ) );

$infocards_attributes['productsInfo'] = [];

$infocards_attributes = $infocards_decode( $infocards_attributes );
$infocards_cards      = isset( $infocards_attributes['cards'] ) && is_array( $infocards_attributes['cards'] ) ? $infocards_attributes['cards'] : [];

// Only safe protocols in the links.
foreach ( $infocards_cards as $infocards_index => $infocards_card ) {
	foreach ( [ 'btnUrl', 'cardUrl' ] as $infocards_key ) {
		if ( is_array( $infocards_card ) && isset( $infocards_card[ $infocards_key ] ) ) {
			$infocards_cards[ $infocards_index ][ $infocards_key ] = is_string( $infocards_card[ $infocards_key ] ) ? esc_url_raw( $infocards_card[ $infocards_key ] ) : '';
		}
	}
}

$infocards_attributes['cards'] = $infocards_cards;

$infocards_json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$infocards_clicks     = class_exists( 'InfoCards_Analytics' ) ? InfoCards_Analytics::click_data( $infocards_cards ) : null;

$infocards_id          = wp_unique_id( 'icbCards-' );
$infocards_json        = (string) wp_json_encode( $infocards_attributes, $infocards_json_flags );
$infocards_clicks_json = $infocards_clicks ? (string) wp_json_encode( $infocards_clicks, $infocards_json_flags ) : '';

// WordPress runs shortcodes in the finished page, also inside these attributes, and some break the JSON.
InfoCards_Plugin::remember_json(
	$infocards_id,
	[
		'data-attributes' => $infocards_json,
		'data-clicks'     => $infocards_clicks_json,
	]
);

// WordPress prints the class "align" when no alignment is chosen (the saved default is ""): left out.
$infocards_wrapper = get_block_wrapper_attributes();
if ( empty( $attributes['align'] ) ) {
	$infocards_wrapper = preg_replace( '/(?<=class="|\s)align(?:\s+|(?="))/', '', $infocards_wrapper, 1 );
}
?>
<div
	<?php echo wp_kses_data( $infocards_wrapper ); ?>
	id="<?php echo esc_attr( $infocards_id ); ?>"
	<?php if ( $infocards_clicks ) : ?>
	data-clicks='<?php echo esc_attr( $infocards_clicks_json ); ?>'
	<?php endif; ?>
	data-google-fonts="<?php echo InfoCards_Settings::google_fonts() ? '1' : '0'; ?>"
	data-attributes='<?php echo esc_attr( $infocards_json ); ?>'>
</div>
