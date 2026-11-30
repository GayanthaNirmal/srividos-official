<?php
/**
 * Paid students.
 *
 * A member is written like a short post: the title is the student's name, the body
 * is the one line said about them, and the plan they paid for sits beside it. The
 * list is shown in the slide-in panel from the header.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/** Paid student post type. */
define( 'SRI_VIDEOS_MEMBER_CPT', 'sv_member' );

/**
 * Register the Paid Student post type.
 *
 * It has no page of its own - members are only ever shown in the panel - so it is
 * registered private with the admin screens switched on, exactly like a review.
 *
 * @return void
 */
function sri_videos_register_member_cpt() {
	$labels = array(
		'name'               => _x( 'Paid Students', 'post type general name', 'sri-videos' ),
		'singular_name'      => _x( 'Paid Student', 'post type singular name', 'sri-videos' ),
		'add_new'            => __( 'Add Student', 'sri-videos' ),
		'add_new_item'       => __( 'Add New Student', 'sri-videos' ),
		'edit_item'          => __( 'Edit Student', 'sri-videos' ),
		'new_item'           => __( 'New Student', 'sri-videos' ),
		'view_item'          => __( 'View Student', 'sri-videos' ),
		'search_items'       => __( 'Search Students', 'sri-videos' ),
		'not_found'          => __( 'No paid students yet.', 'sri-videos' ),
		'not_found_in_trash' => __( 'No paid students in the bin.', 'sri-videos' ),
		'all_items'          => __( 'Paid Students', 'sri-videos' ),
		'menu_name'          => __( 'Paid Students', 'sri-videos' ),
	);

	register_post_type(
		SRI_VIDEOS_MEMBER_CPT,
		array(
			'labels'          => $labels,
			'description'     => __( 'Students who have paid, shown in the panel in the header.', 'sri-videos' ),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=' . SRI_VIDEOS_CPT,
			'show_in_rest'    => true,
			'rest_base'       => 'members',
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'hierarchical'    => false,
			'has_archive'     => false,
			'rewrite'         => false,
			'query_var'       => false,
			/* 'custom-fields' is what puts `meta` in the REST schema. Without it the
			   plan box in the sidebar would save without saving anything. */
			'supports'        => array( 'title', 'editor', 'custom-fields', 'page-attributes' ),
			'menu_icon'       => 'dashicons-groups',
		)
	);
}
add_action( 'init', 'sri_videos_register_member_cpt' );

/**
 * The fields a paid student carries.
 *
 * @return array
 */
function sri_videos_member_fields() {
	return array(
		'_sv_plan' => array(
			'type'     => 'string',
			'default'  => '',
			'label'    => __( 'Paid version', 'sri-videos' ),
			'sanitize' => 'sanitize_text_field',
		),
	);
}

/**
 * Register the paid student fields.
 *
 * @return void
 */
function sri_videos_register_member_meta() {
	foreach ( sri_videos_member_fields() as $key => $field ) {
		register_post_meta(
			SRI_VIDEOS_MEMBER_CPT,
			$key,
			array(
				'type'              => $field['type'],
				'description'       => $field['label'],
				'single'            => true,
				'default'           => $field['default'],
				'show_in_rest'      => true,
				'sanitize_callback' => $field['sanitize'],
				'auth_callback'     => 'sri_videos_meta_auth',
			)
		);
	}
}
add_action( 'init', 'sri_videos_register_member_meta', 11 );

/**
 * Everything a template needs about one paid student.
 *
 * @param int|WP_Post|null $post Member post.
 * @return array|null
 */
function sri_videos_get_member( $post = null ) {
	$post = get_post( $post );

	if ( ! $post || SRI_VIDEOS_MEMBER_CPT !== $post->post_type ) {
		return null;
	}

	$name = get_the_title( $post );

	return array(
		'id'     => $post->ID,
		'name'   => $name,
		'plan'   => (string) get_post_meta( $post->ID, '_sv_plan', true ),
		'note'   => wp_strip_all_tags( (string) $post->post_content ),
		'letter' => mb_substr( $name ? $name : '?', 0, 1 ),
	);
}

/**
 * Published paid students, in the order set on the list screen.
 *
 * @param int $limit How many.
 * @return WP_Post[]
 */
function sri_videos_get_members( $limit = 20 ) {
	return get_posts(
		array(
			'post_type'      => SRI_VIDEOS_MEMBER_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, (int) $limit ),
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'no_found_rows'  => true,
		)
	);
}

/**
 * How many paid students there are in total.
 *
 * @return int
 */
function sri_videos_member_count() {
	$counts = wp_count_posts( SRI_VIDEOS_MEMBER_CPT );

	return $counts ? (int) $counts->publish : 0;
}

/* -------------------------------------------------------------------------
 * Admin
 * ---------------------------------------------------------------------- */

/**
 * Columns on the paid student list.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function sri_videos_member_columns( $columns ) {
	$rebuilt = array();

	foreach ( $columns as $key => $label ) {
		$rebuilt[ $key ] = ( 'title' === $key ) ? __( 'Student', 'sri-videos' ) : $label;

		if ( 'title' === $key ) {
			$rebuilt['sv_plan'] = __( 'Paid version', 'sri-videos' );
			$rebuilt['sv_note'] = __( 'Comment', 'sri-videos' );
		}
	}

	return $rebuilt;
}
add_filter( 'manage_' . SRI_VIDEOS_MEMBER_CPT . '_posts_columns', 'sri_videos_member_columns' );

/**
 * Render the paid student columns.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 * @return void
 */
function sri_videos_member_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'sv_plan':
			$plan = get_post_meta( $post_id, '_sv_plan', true );
			echo $plan ? esc_html( $plan ) : '&mdash;';
			break;

		case 'sv_note':
			$note = wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ), 14 );
			echo $note ? esc_html( $note ) : '&mdash;';
			break;
	}
}
add_action( 'manage_' . SRI_VIDEOS_MEMBER_CPT . '_posts_custom_column', 'sri_videos_member_column_content', 10, 2 );
