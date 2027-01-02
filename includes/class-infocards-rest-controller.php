<?php
/**
 * REST access to the ShortCodes (/wp/v2/icb).
 *
 * The post type is not public, but the block editor needs it in the REST API, and there WordPress shows
 * published posts to everyone. Only people who may edit ShortCodes can read them here. The [icb] shortcode
 * does not use the REST API.
 *
 * @package InfoCards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class InfoCards_REST_Controller
 */
class InfoCards_REST_Controller extends WP_REST_Posts_Controller {

	/**
	 * The list: for everyone who may edit posts of this type.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		$type = get_post_type_object( $this->post_type );

		if ( ! $type || ! current_user_can( $type->cap->edit_posts ) ) {
			return $this->refuse();
		}

		return parent::get_items_permissions_check( $request );
	}

	/**
	 * One ShortCode: for everyone who may edit it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		$post = $this->get_post( $request['id'] );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return $this->refuse();
		}

		return parent::get_item_permissions_check( $request );
	}

	/**
	 * 401 for visitors, 403 for people who are logged in.
	 *
	 * @return WP_Error
	 */
	private function refuse() {
		return new WP_Error(
			'infocards_rest_forbidden',
			__( 'You are not allowed to do that.', 'info-cards' ),
			[ 'status' => rest_authorization_required_code() ]
		);
	}
}
