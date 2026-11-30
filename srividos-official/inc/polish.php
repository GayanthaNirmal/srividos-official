<?php
/**
 * The finishing touches: accessibility, admin conveniences and the small pieces
 * every site wants once it is live.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * A skip link, so a keyboard or screen reader user is not walked through the whole
 * header on every page.
 *
 * @return void
 */
function sri_videos_skip_link() {
	printf(
		'<a class="skip-link screen-reader-text" href="#wp--skip-link--target">%s</a>',
		esc_html__( 'Skip to content', 'sri-videos' )
	);
}
add_action( 'wp_body_open', 'sri_videos_skip_link', 1 );

/**
 * The target the skip link jumps to.
 *
 * Block themes do not print one, so it is added just before the footer content
 * begins - which puts it at the top of the main region in practice.
 *
 * @param string $content Block content.
 * @param array  $block   Block data.
 * @return string
 */
function sri_videos_skip_link_target( $content, $block ) {
	if ( empty( $block['blockName'] ) || 'core/group' !== $block['blockName'] ) {
		return $content;
	}

	if ( false === strpos( $content, '<main' ) ) {
		return $content;
	}

	static $done = false;

	if ( $done ) {
		return $content;
	}

	$done = true;

	return preg_replace(
		'/<main([^>]*)>/',
		'<main$1><span id="wp--skip-link--target" tabindex="-1"></span>',
		$content,
		1
	);
}
add_filter( 'render_block', 'sri_videos_skip_link_target', 10, 2 );

/**
 * Mark pages that open with a hero, so the header knows it may go transparent.
 *
 * Without this the header would print white text on whatever is behind it, and on
 * a page with no hero that is a white page - an invisible header.
 *
 * @param array $classes Body classes.
 * @return array
 */
function sri_videos_hero_body_class( $classes ) {
	if ( ! is_singular() ) {
		return $classes;
	}

	$post = get_post();

	if ( ! $post ) {
		return $classes;
	}

	$content = (string) $post->post_content;

	/* A hero is a cover block carrying the hero class, and it has to be the first
	   thing on the page for the header to sit on top of it. */
	$first_block = strpos( $content, '<!-- wp:' );
	$hero_at     = strpos( $content, 'wp-block-cover hero' );

	if ( false !== $hero_at && false !== $first_block && $hero_at - $first_block < 400 ) {
		$classes[] = 'sv-has-hero';
	}

	return $classes;
}
add_filter( 'body_class', 'sri_videos_hero_body_class' );

/**
 * Videos in the "At a Glance" dashboard box, next to posts and pages.
 *
 * @param array $items Existing lines.
 * @return array
 */
function sri_videos_dashboard_glance( $items ) {
	$counts = wp_count_posts( SRI_VIDEOS_CPT );

	if ( ! $counts || ! $counts->publish ) {
		return $items;
	}

	$count = (int) $counts->publish;

	$text = sprintf(
		/* translators: %s: number of videos. */
		_n( '%s Video', '%s Videos', $count, 'sri-videos' ),
		number_format_i18n( $count )
	);

	if ( current_user_can( 'edit_posts' ) ) {
		$text = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'edit.php?post_type=' . SRI_VIDEOS_CPT ) ),
			esc_html( $text )
		);
	} else {
		$text = esc_html( $text );
	}

	$items[] = '<span class="sri-videos-count">' . $text . '</span>';

	return $items;
}
add_filter( 'dashboard_glance_items', 'sri_videos_dashboard_glance' );

/**
 * "Add Video" in the admin bar's + New menu.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 * @return void
 */
function sri_videos_admin_bar( $bar ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$bar->add_node(
		array(
			'id'     => 'new-sv_video',
			'parent' => 'new-content',
			'title'  => __( 'Video', 'sri-videos' ),
			'href'   => admin_url( 'post-new.php?post_type=' . SRI_VIDEOS_CPT ),
		)
	);
}
add_action( 'admin_bar_menu', 'sri_videos_admin_bar', 80 );

/**
 * A "Duplicate" row action on the Videos list.
 *
 * Publishing a series of classes usually means changing two fields on the last one,
 * so copying it is faster than starting from an empty screen.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Post.
 * @return array
 */
function sri_videos_duplicate_action( $actions, $post ) {
	if ( SRI_VIDEOS_CPT !== $post->post_type || ! current_user_can( 'edit_posts' ) ) {
		return $actions;
	}

	$url = wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'sri_videos_duplicate',
				'post'   => $post->ID,
			),
			admin_url( 'admin.php' )
		),
		'sri_videos_duplicate_' . $post->ID
	);

	$actions['sri_videos_duplicate'] = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url( $url ),
		esc_html__( 'Duplicate', 'sri-videos' )
	);

	return $actions;
}
add_filter( 'post_row_actions', 'sri_videos_duplicate_action', 10, 2 );

/**
 * Make the copy.
 *
 * @return void
 */
function sri_videos_do_duplicate() {
	$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;

	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sri-videos' ) );
	}

	check_admin_referer( 'sri_videos_duplicate_' . $post_id );

	$original = get_post( $post_id );

	if ( ! $original || SRI_VIDEOS_CPT !== $original->post_type ) {
		wp_die( esc_html__( 'That video no longer exists.', 'sri-videos' ) );
	}

	$copy_id = wp_insert_post(
		array(
			'post_type'    => SRI_VIDEOS_CPT,
			'post_status'  => 'draft',
			/* translators: %s: original video title. */
			'post_title'   => sprintf( __( '%s (copy)', 'sri-videos' ), $original->post_title ),
			'post_content' => $original->post_content,
			'post_excerpt' => $original->post_excerpt,
			'menu_order'   => $original->menu_order,
		),
		true
	);

	if ( is_wp_error( $copy_id ) ) {
		wp_die( esc_html( $copy_id->get_error_message() ) );
	}

	/* Same subjects. */
	$terms = wp_get_object_terms( $post_id, SRI_VIDEOS_TAX, array( 'fields' => 'ids' ) );

	if ( ! is_wp_error( $terms ) ) {
		wp_set_object_terms( $copy_id, $terms, SRI_VIDEOS_TAX );
	}

	/* Same fields, except the video files - those belong to the original class. */
	foreach ( array_keys( sri_videos_meta_fields() ) as $key ) {
		if ( in_array( $key, array( '_sv_video_id', '_sv_preview_id', '_sv_video_url' ), true ) ) {
			continue;
		}

		update_post_meta( $copy_id, $key, get_post_meta( $post_id, $key, true ) );
	}

	update_post_meta( $copy_id, '_sv_keypoints', (array) get_post_meta( $post_id, '_sv_keypoints', true ) );

	wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $copy_id ) );
	exit;
}
add_action( 'admin_action_sri_videos_duplicate', 'sri_videos_do_duplicate' );

/**
 * Let the block editor's "excerpt" fall back to the first lines of the content.
 *
 * Cards and search results read the excerpt, and an empty one looks broken.
 *
 * @param string  $excerpt Current excerpt.
 * @param WP_Post $post    Post.
 * @return string
 */
function sri_videos_excerpt_fallback( $excerpt, $post ) {
	if ( $excerpt || ! $post || SRI_VIDEOS_CPT !== $post->post_type ) {
		return $excerpt;
	}

	return wp_trim_words( wp_strip_all_tags( (string) $post->post_content ), 28 );
}
add_filter( 'get_the_excerpt', 'sri_videos_excerpt_fallback', 10, 2 );

/**
 * Keep videos out of the plain site search, because the theme's own search covers
 * them properly and the two results lists confuse people.
 *
 * Only applies to the front end search page, never to the REST search or the admin.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function sri_videos_search_scope( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}

	$query->set( 'post_type', array( SRI_VIDEOS_CPT, 'page' ) );
}
add_action( 'pre_get_posts', 'sri_videos_search_scope' );
