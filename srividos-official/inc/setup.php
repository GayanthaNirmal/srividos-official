<?php
/**
 * Theme supports, sizes and editor configuration.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Declare what the theme supports.
 *
 * A block theme gets title-tag, feed links, block templates and the block editor
 * styles automatically, so only the extras are declared here.
 *
 * @return void
 */
function sri_videos_setup() {
	load_theme_textdomain( 'sri-videos', SRI_VIDEOS_DIR . '/languages' );

	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support(
		'html5',
		array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);

	/* The editor loads the same stylesheet as the front end, so what an editor sees
	   in Gutenberg is what visitors get. */
	add_editor_style( 'assets/css/theme.css' );

	/* Thumbnail used for lesson cards and search results. */
	add_image_size( 'sri-videos-card', 640, 640, true );
	add_image_size( 'sri-videos-wide', 1280, 720, true );
}
add_action( 'after_setup_theme', 'sri_videos_setup' );

/**
 * Register the sizes above with the media picker so an editor can choose them.
 *
 * @param array $sizes Size name => label.
 * @return array
 */
function sri_videos_image_size_names( $sizes ) {
	return array_merge(
		$sizes,
		array(
			'sri-videos-card' => __( 'Lesson card (square)', 'sri-videos' ),
			'sri-videos-wide' => __( 'Lesson wide (16:9)', 'sri-videos' ),
		)
	);
}
add_filter( 'image_size_names_choose', 'sri_videos_image_size_names' );

/**
 * Allow mp4 and webm uploads for the roles that manage lessons.
 *
 * WordPress already allows video uploads, this only makes sure the mime types are
 * present on hosts that trim the default list.
 *
 * @param array $mimes Allowed mime types.
 * @return array
 */
function sri_videos_upload_mimes( $mimes ) {
	$mimes['mp4']  = 'video/mp4';
	$mimes['m4v']  = 'video/mp4';
	$mimes['webm'] = 'video/webm';

	return $mimes;
}
add_filter( 'upload_mimes', 'sri_videos_upload_mimes' );

/**
 * Register the pattern category the theme's patterns are filed under.
 *
 * @return void
 */
function sri_videos_pattern_category() {
	if ( ! function_exists( 'register_block_pattern_category' ) ) {
		return;
	}

	register_block_pattern_category(
		'sri-videos',
		array(
			'label'       => __( 'Sri-Videos', 'sri-videos' ),
			'description' => __( 'Sections built for the Sri-Videos theme.', 'sri-videos' ),
		)
	);
}
add_action( 'init', 'sri_videos_pattern_category' );

/**
 * Give the theme blocks their own category in the inserter.
 *
 * @param array $categories Existing categories.
 * @return array
 */
function sri_videos_block_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'sri-videos',
			'title' => __( 'Sri-Videos', 'sri-videos' ),
			'icon'  => null,
		)
	);

	return $categories;
}
add_filter( 'block_categories_all', 'sri_videos_block_category' );
