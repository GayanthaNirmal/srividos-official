<?php
/**
 * The content model: a Video post type and a Subject taxonomy.
 *
 * A video is written exactly like a post - title, editor, featured image, publish -
 * and a subject behaves like a category, so nobody has to learn a new screen.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/** Post type name. Kept under 20 characters as WordPress requires. */
define( 'SRI_VIDEOS_CPT', 'sv_video' );

/** Taxonomy name. */
define( 'SRI_VIDEOS_TAX', 'sv_subject' );

/**
 * Register the Video post type.
 *
 * @return void
 */
function sri_videos_register_post_type() {
	$labels = array(
		'name'                     => _x( 'Videos', 'post type general name', 'sri-videos' ),
		'singular_name'            => _x( 'Video', 'post type singular name', 'sri-videos' ),
		'add_new'                  => __( 'Add Video', 'sri-videos' ),
		'add_new_item'             => __( 'Add New Video', 'sri-videos' ),
		'edit_item'                => __( 'Edit Video', 'sri-videos' ),
		'new_item'                 => __( 'New Video', 'sri-videos' ),
		'view_item'                => __( 'View Video', 'sri-videos' ),
		'view_items'               => __( 'View Videos', 'sri-videos' ),
		'search_items'             => __( 'Search Videos', 'sri-videos' ),
		'not_found'                => __( 'No videos yet. Add your first one.', 'sri-videos' ),
		'not_found_in_trash'       => __( 'No videos in the bin.', 'sri-videos' ),
		'all_items'                => __( 'All Videos', 'sri-videos' ),
		'archives'                 => __( 'Video Archive', 'sri-videos' ),
		'attributes'               => __( 'Video Attributes', 'sri-videos' ),
		'insert_into_item'         => __( 'Insert into video', 'sri-videos' ),
		'uploaded_to_this_item'    => __( 'Uploaded to this video', 'sri-videos' ),
		'featured_image'           => __( 'Video thumbnail', 'sri-videos' ),
		'set_featured_image'       => __( 'Set video thumbnail', 'sri-videos' ),
		'remove_featured_image'    => __( 'Remove video thumbnail', 'sri-videos' ),
		'use_featured_image'       => __( 'Use as video thumbnail', 'sri-videos' ),
		'menu_name'                => _x( 'Videos', 'admin menu', 'sri-videos' ),
		'name_admin_bar'           => _x( 'Video', 'add new on admin bar', 'sri-videos' ),
		'item_published'           => __( 'Video published.', 'sri-videos' ),
		'item_updated'             => __( 'Video updated.', 'sri-videos' ),
		'item_link'                => __( 'Video Link', 'sri-videos' ),
		'item_link_description'    => __( 'A link to a video.', 'sri-videos' ),
	);

	$args = array(
		'labels'             => $labels,
		'description'        => __( 'A class video with its own page, subject and access setting.', 'sri-videos' ),
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_nav_menus'  => true,
		'show_in_admin_bar'  => true,
		'show_in_rest'       => true,
		'rest_base'          => 'videos',
		'menu_position'      => 5,
		'menu_icon'          => 'dashicons-video-alt3',
		'capability_type'    => 'post',
		'map_meta_cap'       => true,
		'hierarchical'       => false,
		'has_archive'        => 'videos',
		'rewrite'            => array(
			'slug'       => 'video',
			'with_front' => false,
		),
		'query_var'          => true,
		'supports'           => array(
			'title',
			'editor',
			'excerpt',
			'thumbnail',
			'revisions',
			'custom-fields',
			'author',
			'page-attributes',
			'comments',
		),
		'taxonomies'         => array( SRI_VIDEOS_TAX ),
		'template'           => array(
			array(
				'core/paragraph',
				array(
					'placeholder' => __( 'What is covered in this class? This shows under the player.', 'sri-videos' ),
				),
			),
		),
	);

	/**
	 * Filter the Video post type arguments before registration.
	 *
	 * @param array $args Arguments passed to register_post_type().
	 */
	register_post_type( SRI_VIDEOS_CPT, apply_filters( 'sri_videos_post_type_args', $args ) );
}
add_action( 'init', 'sri_videos_register_post_type' );

/**
 * Register the Subject taxonomy.
 *
 * @return void
 */
function sri_videos_register_taxonomy() {
	$labels = array(
		'name'                       => _x( 'Subjects', 'taxonomy general name', 'sri-videos' ),
		'singular_name'              => _x( 'Subject', 'taxonomy singular name', 'sri-videos' ),
		'search_items'               => __( 'Search Subjects', 'sri-videos' ),
		'popular_items'              => __( 'Popular Subjects', 'sri-videos' ),
		'all_items'                  => __( 'All Subjects', 'sri-videos' ),
		'parent_item'                => __( 'Parent Subject', 'sri-videos' ),
		'parent_item_colon'          => __( 'Parent Subject:', 'sri-videos' ),
		'edit_item'                  => __( 'Edit Subject', 'sri-videos' ),
		'update_item'                => __( 'Update Subject', 'sri-videos' ),
		'add_new_item'               => __( 'Add New Subject', 'sri-videos' ),
		'new_item_name'              => __( 'New Subject Name', 'sri-videos' ),
		'separate_items_with_commas' => __( 'Separate subjects with commas', 'sri-videos' ),
		'add_or_remove_items'        => __( 'Add or remove subjects', 'sri-videos' ),
		'choose_from_most_used'      => __( 'Choose from the most used subjects', 'sri-videos' ),
		'not_found'                  => __( 'No subjects found.', 'sri-videos' ),
		'back_to_items'              => __( '&larr; Back to Subjects', 'sri-videos' ),
		'menu_name'                  => __( 'Subjects', 'sri-videos' ),
	);

	$args = array(
		'labels'             => $labels,
		'description'        => __( 'Groups videos the way categories group posts. Each subject gets a tile on the home page.', 'sri-videos' ),
		'public'             => true,
		'publicly_queryable' => true,
		'hierarchical'       => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_nav_menus'  => true,
		'show_in_rest'       => true,
		'rest_base'          => 'subjects',
		'show_admin_column'  => true,
		'show_tagcloud'      => false,
		'rewrite'            => array(
			'slug'         => 'subject',
			'with_front'   => false,
			'hierarchical' => false,
		),
	);

	/**
	 * Filter the Subject taxonomy arguments before registration.
	 *
	 * @param array $args Arguments passed to register_taxonomy().
	 */
	register_taxonomy( SRI_VIDEOS_TAX, array( SRI_VIDEOS_CPT ), apply_filters( 'sri_videos_taxonomy_args', $args ) );
}
add_action( 'init', 'sri_videos_register_taxonomy', 9 );

/**
 * Flush rewrite rules once after the post type and taxonomy first appear.
 *
 * Flushing on every load is expensive, so a flag records that it has been done and
 * the theme only repeats it when the flag is missing (activation, or after an update
 * that bumps the value).
 *
 * @return void
 */
function sri_videos_maybe_flush_rewrites() {
	if ( get_option( 'sri_videos_permalinks_flushed' ) === SRI_VIDEOS_VERSION ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( 'sri_videos_permalinks_flushed', SRI_VIDEOS_VERSION, false );
}
add_action( 'init', 'sri_videos_maybe_flush_rewrites', 20 );

/**
 * Drop the flag when the theme is switched away, so the next theme starts clean.
 *
 * @return void
 */
function sri_videos_clear_flush_flag() {
	delete_option( 'sri_videos_permalinks_flushed' );
}
add_action( 'switch_theme', 'sri_videos_clear_flush_flag' );
