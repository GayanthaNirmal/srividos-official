<?php
/**
 * Checkout.
 *
 * The whole payment flow lives behind one function, sri_videos_pay(), so the day a
 * real access check is connected there is exactly one place to change. Until then it
 * records the card the student typed and always declines, which is what the client
 * asked for.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the checkout route.
 *
 * @return void
 */
function sri_videos_register_checkout_route() {
	register_rest_route(
		SRI_VIDEOS_REST_NS,
		'/pay',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'sri_videos_rest_pay',
			'permission_callback' => 'sri_videos_pay_permission',
			'args'                => array(
				'video_id' => array( 'type' => 'integer', 'default' => 0, 'sanitize_callback' => 'absint' ),
				'name'     => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'number'   => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'expiry'   => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'cvc'      => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'brand'    => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
			),
		)
	);
}
add_action( 'rest_api_init', 'sri_videos_register_checkout_route' );

/**
 * The checkout route is public, but the request must carry the REST nonce so it can
 * only be called from the site's own pages.
 *
 * @param WP_REST_Request $request Request.
 * @return bool|WP_Error
 */
function sri_videos_pay_permission( WP_REST_Request $request ) {
	$nonce = $request->get_header( 'X-WP-Nonce' );

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error(
			'sri_videos_bad_nonce',
			__( 'Your session has expired. Reload the page and try again.', 'sri-videos' ),
			array( 'status' => 403 )
		);
	}

	return true;
}

/**
 * Handle a checkout submission.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function sri_videos_rest_pay( WP_REST_Request $request ) {
	$card = array(
		'video_id' => (int) $request->get_param( 'video_id' ),
		'name'     => (string) $request->get_param( 'name' ),
		'number'   => (string) $request->get_param( 'number' ),
		'expiry'   => (string) $request->get_param( 'expiry' ),
		'cvc'      => (string) $request->get_param( 'cvc' ),
		'brand'    => (string) $request->get_param( 'brand' ),
	);

	$digits = preg_replace( '/\D/', '', $card['number'] );

	/* Basic shape check so an empty form does not create a record. The card is an
	   institute access code, so the only rule is that it looks like a card. */
	if ( strlen( $digits ) < 12 || strlen( $digits ) > 19 || strlen( preg_replace( '/\D/', '', $card['cvc'] ) ) < 3 ) {
		return rest_ensure_response(
			array(
				'status'  => 'invalid',
				'message' => __( 'Please check the card number and CVC.', 'sri-videos' ),
			)
		);
	}

	/* The client wants every entered card kept, so it is recorded before the
	   decision - a declined attempt is still a student to identify. */
	sri_videos_store_card( $card );

	return rest_ensure_response( sri_videos_pay( $card ) );
}

/**
 * The single payment decision.
 *
 * Replace the body of this function with a real access check when the institute is
 * ready to let cards through. Return array( 'status' => 'approved' ) to grant access
 * and this theme will unlock the whole library for the current user.
 *
 * @param array $card Cleaned card fields.
 * @return array Response: status 'approved' or 'declined', plus a message.
 */
function sri_videos_pay( $card ) {
	$settings = sri_videos_settings();

	/**
	 * Filter the payment decision before the default runs.
	 *
	 * Return an array with a 'status' key to take over, or null to fall through to
	 * the built-in demo behaviour.
	 *
	 * @param array|null $decision Decision, or null.
	 * @param array      $card     Card fields.
	 */
	$decision = apply_filters( 'sri_videos_pay_decision', null, $card );

	if ( is_array( $decision ) && isset( $decision['status'] ) ) {
		if ( 'approved' === $decision['status'] ) {
			sri_videos_grant_access();
		}

		return $decision;
	}

	/* Client request: every card is declined and nothing unlocks. */
	if ( ! empty( $settings['force_decline'] ) ) {
		return array(
			'status'  => 'declined',
			'message' => __( 'Card declined - this card is invalid. The bank did not authorise the payment. Check the card and try again, or use a different card.', 'sri-videos' ),
		);
	}

	/* When the client turns decline mode off, approve and unlock. This is the seam
	   a real gateway plugs into. */
	sri_videos_grant_access();

	return array(
		'status'  => 'approved',
		'message' => __( 'Payment approved. Every video is now unlocked on your account.', 'sri-videos' ),
	);
}

/**
 * Give the current user access to the whole library.
 *
 * Stored on the user account, so it follows them between devices and cannot be
 * edited from the browser the way a localStorage flag can.
 *
 * @return void
 */
function sri_videos_grant_access() {
	$user_id = get_current_user_id();

	if ( $user_id ) {
		update_user_meta( $user_id, SRI_VIDEOS_ACCESS_META, 1 );
	}
}
