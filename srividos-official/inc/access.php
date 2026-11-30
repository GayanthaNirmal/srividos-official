<?php
/**
 * Who may watch what.
 *
 * One payment opens the whole library, so access is a single yes/no per visitor
 * rather than a list of purchased videos. The checkout that grants it is built in
 * a later step; everything that renders a video asks the question through here so
 * there is exactly one place to change when a real gateway is connected.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/** Seconds of a paid video given away when nobody has said otherwise. */
define( 'SRI_VIDEOS_DEFAULT_PREVIEW', 30 );

/** User meta key holding the unlock. */
define( 'SRI_VIDEOS_ACCESS_META', 'sri_videos_access' );

/**
 * Theme settings with their defaults.
 *
 * @return array
 */
function sri_videos_settings() {
	$defaults = array(
		'price'            => 99,
		'was_price'        => 1999,
		'currency'         => 'Rs.',
		'preview_ratio'    => 0.4,
		/* The client asked for the demo checkout to always come back declined.
		   Leave this on until a real payment gateway is wired into sri_videos_pay(). */
		'force_decline'    => true,
		'methods_card'     => true,
		'methods_ezcash'   => false,
		'methods_bank'     => false,
		'age_gate'         => true,
		'protect_media'    => true,
		/* The ticked list in the unlock panel. Edited under Videos → Settings so it
		   never means opening the site editor to change four lines of text. */
		'perks'            => array(
			__( 'Unlimited re-watch until the term ends', 'sri-videos' ),
			__( 'Works on phone, tablet and laptop', 'sri-videos' ),
			__( 'Every video in every subject included', 'sri-videos' ),
			__( 'New classes added the same day', 'sri-videos' ),
		),
	);

	$saved = get_option( SRI_VIDEOS_PREFIX . '_settings', array() );
	$saved = is_array( $saved ) ? $saved : array();

	/**
	 * Filter the resolved theme settings.
	 *
	 * @param array $settings Settings with defaults applied.
	 */
	return apply_filters( 'sri_videos_settings', wp_parse_args( $saved, $defaults ) );
}

/**
 * Does the current visitor have library access?
 *
 * @param int|null $user_id Optional user. Defaults to the current user.
 * @return bool
 */
function sri_videos_has_access( $user_id = null ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();

	$has = $user_id ? (bool) get_user_meta( $user_id, SRI_VIDEOS_ACCESS_META, true ) : false;

	/* Anyone who can edit videos is working on the site and needs to see them. */
	if ( ! $has && current_user_can( 'edit_posts' ) ) {
		$has = true;
	}

	/**
	 * Filter whether this visitor may watch paid videos.
	 *
	 * Membership plugins hook in here.
	 *
	 * @param bool $has     Whether access is granted.
	 * @param int  $user_id User being checked, 0 for a guest.
	 */
	return (bool) apply_filters( 'sri_videos_has_access', $has, $user_id );
}

/**
 * Can this visitor watch this particular video in full?
 *
 * @param int|WP_Post|null $post Video post.
 * @return bool
 */
function sri_videos_can_watch( $post = null ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return false;
	}

	if ( 'free' === get_post_meta( $post->ID, '_sv_access', true ) ) {
		return true;
	}

	return sri_videos_has_access();
}

/**
 * The video URL this visitor is allowed to load right now.
 *
 * A visitor without access never receives the full file address - the page is only
 * ever printed with the preview. This is the one rule a front end can genuinely
 * enforce, so it is enforced here in PHP rather than in JavaScript.
 *
 * @param int|WP_Post|null $post Video post.
 * @return string URL or empty string.
 */
function sri_videos_playable_url( $post = null ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return '';
	}

	if ( sri_videos_can_watch( $post ) ) {
		return sri_videos_video_url( $post->ID, 'full' );
	}

	/* A free preview of nought seconds means there is no free preview: the visitor is
	   sent no file at all and has to pay before anything will play. Enforced here
	   rather than by stopping the player, so the address is never on the page. */
	if ( sri_videos_preview_seconds( $post ) < 1 ) {
		return '';
	}

	return sri_videos_video_url( $post->ID, 'preview' );
}

/**
 * The short clip a card or a search row may show for this video.
 *
 * Same rule as the player: with the free preview set to nought, somebody without
 * access is sent nothing, so the address does not appear on a listing page or come
 * back from the search endpoint either.
 *
 * @param int|WP_Post|null $post Video post.
 * @return string URL or empty string.
 */
function sri_videos_preview_clip_url( $post = null ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return '';
	}

	if ( ! sri_videos_can_watch( $post ) && sri_videos_preview_seconds( $post ) < 1 ) {
		return '';
	}

	return sri_videos_video_url( $post->ID, 'preview' );
}

/**
 * How many seconds of this video a visitor may watch for free.
 *
 * Set on the video itself, under Access & price, so a long theory class and a short
 * revision can give away different amounts. Nought is a real answer and means
 * exactly what it says: no free preview, nothing plays until the library has been
 * paid for.
 *
 * @param int|WP_Post|null $post Video post. Defaults to the current one.
 * @return int
 */
function sri_videos_preview_seconds( $post = null ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return SRI_VIDEOS_DEFAULT_PREVIEW;
	}

	$value = get_post_meta( $post->ID, '_sv_preview_seconds', true );

	if ( '' === $value || null === $value ) {
		$value = SRI_VIDEOS_DEFAULT_PREVIEW;
	}

	return max( 0, (int) $value );
}
