<?php
/**
 * Custom fields for videos and subjects.
 *
 * Everything is registered with register_post_meta()/register_term_meta() so the
 * fields have a schema, are sanitised in one place, and appear in the REST API -
 * which is what lets the block editor read and write them.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * The video fields, in one place so the editor panel, the REST schema and the
 * importer all agree on the keys.
 *
 * @return array Key => definition.
 */
function sri_videos_meta_fields() {
	return array(
		'_sv_access'     => array(
			'type'    => 'string',
			'default' => 'paid',
			'label'   => __( 'Access', 'sri-videos' ),
			'sanitize'=> 'sri_videos_sanitize_access',
		),
		'_sv_video_id'   => array(
			'type'    => 'integer',
			'default' => 0,
			'label'   => __( 'Full video', 'sri-videos' ),
			'sanitize'=> 'absint',
		),
		'_sv_preview_id' => array(
			'type'    => 'integer',
			'default' => 0,
			'label'   => __( 'Free preview video', 'sri-videos' ),
			'sanitize'=> 'absint',
		),
		'_sv_video_url'  => array(
			'type'    => 'string',
			'default' => '',
			'label'   => __( 'External video URL', 'sri-videos' ),
			'sanitize'=> 'esc_url_raw',
		),
		'_sv_preview_seconds' => array(
			'type'    => 'integer',
			'default' => SRI_VIDEOS_DEFAULT_PREVIEW,
			'label'   => __( 'Free preview seconds', 'sri-videos' ),
			'sanitize'=> 'sri_videos_sanitize_preview_seconds',
		),
		'_sv_duration'   => array(
			'type'    => 'string',
			'default' => '',
			'label'   => __( 'Duration', 'sri-videos' ),
			'sanitize'=> 'sanitize_text_field',
		),
		'_sv_teacher'    => array(
			'type'    => 'string',
			'default' => '',
			'label'   => __( 'Teacher', 'sri-videos' ),
			'sanitize'=> 'sanitize_text_field',
		),
		'_sv_label'      => array(
			'type'    => 'string',
			'default' => '',
			'label'   => __( 'Class label', 'sri-videos' ),
			'sanitize'=> 'sanitize_text_field',
		),
		'_sv_badge'      => array(
			'type'    => 'string',
			'default' => '',
			'label'   => __( 'Badge', 'sri-videos' ),
			'sanitize'=> 'sanitize_text_field',
		),
	);
}

/**
 * Only free or paid, nothing else.
 *
 * @param string $value Raw value.
 * @return string Either 'free' or 'paid'.
 */
function sri_videos_sanitize_access( $value ) {
	return ( 'free' === $value ) ? 'free' : 'paid';
}

/**
 * A whole number of seconds, nought or more.
 *
 * Nought is a real answer: it means this class has no free preview at all.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function sri_videos_sanitize_preview_seconds( $value ) {
	return max( 0, (int) $value );
}

/**
 * Can the current user edit this video's fields?
 *
 * @param bool   $allowed   Unused default.
 * @param string $meta_key  Unused.
 * @param int    $object_id Post ID.
 * @return bool
 */
function sri_videos_meta_auth( $allowed, $meta_key, $object_id ) {
	return current_user_can( 'edit_post', $object_id );
}

/**
 * Register the video fields.
 *
 * @return void
 */
function sri_videos_register_post_meta() {
	foreach ( sri_videos_meta_fields() as $key => $field ) {
		register_post_meta(
			SRI_VIDEOS_CPT,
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

	/* The bullet list under the player. Stored as an array of short strings. */
	register_post_meta(
		SRI_VIDEOS_CPT,
		'_sv_keypoints',
		array(
			'type'              => 'array',
			'description'       => __( 'What this class covers', 'sri-videos' ),
			'single'            => true,
			'default'           => array(),
			'show_in_rest'      => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			'sanitize_callback' => 'sri_videos_sanitize_keypoints',
			'auth_callback'     => 'sri_videos_meta_auth',
		)
	);
}
add_action( 'init', 'sri_videos_register_post_meta', 11 );

/**
 * Clean the key points list: strings only, trimmed, no blanks, capped at 12.
 *
 * @param mixed $value Raw value.
 * @return array
 */
function sri_videos_sanitize_keypoints( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$clean = array();

	foreach ( $value as $line ) {
		$line = sanitize_text_field( (string) $line );

		if ( '' !== trim( $line ) ) {
			$clean[] = $line;
		}
	}

	return array_slice( $clean, 0, 12 );
}

/* -------------------------------------------------------------------------
 * Subject (term) fields
 * ---------------------------------------------------------------------- */

/**
 * The subject fields.
 *
 * @return array Key => definition.
 */
function sri_videos_term_fields() {
	return array(
		'sv_video_id' => array(
			'type'     => 'integer',
			'default'  => 0,
			'label'    => __( 'Tile video', 'sri-videos' ),
			'help'     => __( 'The short clip that plays behind this subject on the home page.', 'sri-videos' ),
			'sanitize' => 'absint',
		),
		'sv_blurb'    => array(
			'type'     => 'string',
			'default'  => '',
			'label'    => __( 'Tile text', 'sri-videos' ),
			'help'     => __( 'One line shown on the featured tile. Leave empty for a plain tile.', 'sri-videos' ),
			'sanitize' => 'sanitize_text_field',
		),
		'sv_featured' => array(
			'type'     => 'integer',
			'default'  => 0,
			'label'    => __( 'Featured tile', 'sri-videos' ),
			'help'     => __( 'Featured subjects get the larger tile with a button.', 'sri-videos' ),
			'sanitize' => 'sri_videos_sanitize_bool',
		),
		'sv_count_label' => array(
			'type'     => 'string',
			'default'  => '',
			'label'    => __( 'Video count shown on the tile', 'sri-videos' ),
			'help'     => __( 'Leave empty to show how many videos are actually published in this subject.', 'sri-videos' ),
			'sanitize' => 'sanitize_text_field',
		),
	);
}

/**
 * Cast a checkbox to 1 or 0.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function sri_videos_sanitize_bool( $value ) {
	return ( $value && '0' !== $value ) ? 1 : 0;
}

/**
 * Can the current user edit subject fields?
 *
 * @return bool
 */
function sri_videos_term_meta_auth() {
	return current_user_can( 'manage_categories' );
}

/**
 * Register the subject fields.
 *
 * @return void
 */
function sri_videos_register_term_meta() {
	foreach ( sri_videos_term_fields() as $key => $field ) {
		register_term_meta(
			SRI_VIDEOS_TAX,
			$key,
			array(
				'type'              => $field['type'],
				'description'       => $field['label'],
				'single'            => true,
				'default'           => $field['default'],
				'show_in_rest'      => true,
				'sanitize_callback' => $field['sanitize'],
				'auth_callback'     => 'sri_videos_term_meta_auth',
			)
		);
	}
}
add_action( 'init', 'sri_videos_register_term_meta', 11 );

/* -------------------------------------------------------------------------
 * Reading the data back
 * ---------------------------------------------------------------------- */

/**
 * Everything a template needs about one video, already escaped-safe as raw values.
 *
 * @param int|WP_Post|null $post Post or ID. Defaults to the current post.
 * @return array|null Null when the post is not a video.
 */
function sri_videos_get_video( $post = null ) {
	$post = get_post( $post );

	if ( ! $post || SRI_VIDEOS_CPT !== $post->post_type ) {
		return null;
	}

	$subjects = get_the_terms( $post, SRI_VIDEOS_TAX );
	$subjects = is_array( $subjects ) ? $subjects : array();
	$primary  = $subjects ? $subjects[0] : null;

	$access = get_post_meta( $post->ID, '_sv_access', true );

	return array(
		'id'          => $post->ID,
		'title'       => get_the_title( $post ),
		'permalink'   => get_permalink( $post ),
		'excerpt'     => get_the_excerpt( $post ),
		'thumbnail'   => get_post_thumbnail_id( $post ) ? wp_get_attachment_image_url( get_post_thumbnail_id( $post ), 'sri-videos-card' ) : '',
		'is_free'     => ( 'free' === $access ),
		'duration'    => (string) get_post_meta( $post->ID, '_sv_duration', true ),
		'teacher'     => (string) get_post_meta( $post->ID, '_sv_teacher', true ),
		'label'       => (string) get_post_meta( $post->ID, '_sv_label', true ),
		'badge'       => (string) get_post_meta( $post->ID, '_sv_badge', true ),
		'keypoints'   => (array) get_post_meta( $post->ID, '_sv_keypoints', true ),
		'preview_url' => sri_videos_preview_clip_url( $post ),
		'subject'     => $primary ? array(
			'id'   => $primary->term_id,
			'name' => $primary->name,
			'slug' => $primary->slug,
			'url'  => get_term_link( $primary ),
		) : null,
	);
}

/**
 * URL of a video file attached to a lesson.
 *
 * The full file is deliberately not exposed here for visitors without access -
 * that check lives with the access rules, and this helper only resolves the URL.
 *
 * @param int    $post_id Video post ID.
 * @param string $which   'full' or 'preview'.
 * @return string URL or an empty string.
 */
function sri_videos_video_url( $post_id, $which = 'full' ) {
	$meta_key = ( 'preview' === $which ) ? '_sv_preview_id' : '_sv_video_id';
	$id       = (int) get_post_meta( $post_id, $meta_key, true );

	if ( $id ) {
		$url = wp_get_attachment_url( $id );

		if ( $url ) {
			return $url;
		}
	}

	/* Fall back to the preview file when no separate preview was uploaded. */
	if ( 'preview' === $which ) {
		$full = (int) get_post_meta( $post_id, '_sv_video_id', true );

		if ( $full ) {
			$url = wp_get_attachment_url( $full );

			if ( $url ) {
				return $url;
			}
		}
	}

	return (string) get_post_meta( $post_id, '_sv_video_url', true );
}

/**
 * Everything a template needs about one subject.
 *
 * @param int|WP_Term $term Term or term ID.
 * @return array|null
 */
function sri_videos_get_subject( $term ) {
	$term = is_numeric( $term ) ? get_term( (int) $term, SRI_VIDEOS_TAX ) : $term;

	if ( ! $term || is_wp_error( $term ) ) {
		return null;
	}

	$video_id = (int) get_term_meta( $term->term_id, 'sv_video_id', true );

	return array(
		'id'          => $term->term_id,
		'name'        => $term->name,
		'slug'        => $term->slug,
		'url'         => get_term_link( $term ),
		'count'       => (int) $term->count,
		/* What the tile prints. Empty unless somebody typed a number of their own on
		   the subject screen, in which case that is shown instead of the real count. */
		'count_label' => trim( (string) get_term_meta( $term->term_id, 'sv_count_label', true ) ),
		'blurb'       => (string) get_term_meta( $term->term_id, 'sv_blurb', true ),
		'featured'    => (bool) get_term_meta( $term->term_id, 'sv_featured', true ),
		'video'       => $video_id ? (string) wp_get_attachment_url( $video_id ) : '',
	);
}
