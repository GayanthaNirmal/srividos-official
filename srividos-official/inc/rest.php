<?php
/**
 * REST routes the front end talks to.
 *
 * Search is here rather than in a page load because the overlay has to answer
 * while somebody types. Only published videos are ever returned, and the response
 * carries no file address for a video the caller may not watch.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/** REST namespace for everything the theme exposes. */
define( 'SRI_VIDEOS_REST_NS', 'sri-videos/v1' );

/**
 * Register the routes.
 *
 * @return void
 */
function sri_videos_register_rest_routes() {
	register_rest_route(
		SRI_VIDEOS_REST_NS,
		'/search',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'sri_videos_rest_search',
			'permission_callback' => '__return_true',
			'args'                => array(
				'q'        => array(
					'type'              => 'string',
					'required'          => false,
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'per_page' => array(
					'type'              => 'integer',
					'required'          => false,
					'default'           => 8,
					'minimum'           => 1,
					'maximum'           => 20,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'sri_videos_register_rest_routes' );

/**
 * Search published videos by title, subject, teacher and class label.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function sri_videos_rest_search( WP_REST_Request $request ) {
	$term     = trim( (string) $request->get_param( 'q' ) );
	$per_page = (int) $request->get_param( 'per_page' );

	$args = array(
		'post_type'           => SRI_VIDEOS_CPT,
		'post_status'         => 'publish',
		'posts_per_page'      => $per_page,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);

	if ( '' !== $term ) {
		$args['s'] = $term;
	}

	$query   = new WP_Query( $args );
	$results = array();

	foreach ( $query->posts as $post ) {
		$results[] = sri_videos_rest_video_shape( $post );
	}

	/* A title search misses a teacher name or a subject, so widen it once before
	   giving up. Meta and taxonomy are separate queries because WordPress does not
	   fold them into `s`. */
	if ( '' !== $term && count( $results ) < $per_page ) {
		$found  = wp_list_pluck( $query->posts, 'ID' );
		$extras = sri_videos_search_by_meta( $term, $per_page - count( $results ), $found );

		foreach ( $extras as $post ) {
			$results[] = sri_videos_rest_video_shape( $post );
		}
	}

	return rest_ensure_response(
		array(
			'query'   => $term,
			'total'   => count( $results ),
			'results' => $results,
		)
	);
}

/**
 * Second pass: match the teacher, class label or subject name.
 *
 * @param string $term    Search term.
 * @param int    $limit   How many more are wanted.
 * @param array  $exclude Post IDs already found.
 * @return WP_Post[]
 */
function sri_videos_search_by_meta( $term, $limit, $exclude ) {
	if ( $limit < 1 ) {
		return array();
	}

	$by_meta = get_posts(
		array(
			'post_type'      => SRI_VIDEOS_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'post__not_in'   => $exclude,
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_sv_teacher',
					'value'   => $term,
					'compare' => 'LIKE',
				),
				array(
					'key'     => '_sv_label',
					'value'   => $term,
					'compare' => 'LIKE',
				),
			),
		)
	);

	if ( count( $by_meta ) >= $limit ) {
		return $by_meta;
	}

	$exclude = array_merge( $exclude, wp_list_pluck( $by_meta, 'ID' ) );

	$by_term = get_posts(
		array(
			'post_type'      => SRI_VIDEOS_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => $limit - count( $by_meta ),
			'post__not_in'   => $exclude,
			'no_found_rows'  => true,
			'tax_query'      => array(
				array(
					'taxonomy' => SRI_VIDEOS_TAX,
					'field'    => 'name',
					'terms'    => $term,
					'operator' => 'IN',
				),
			),
		)
	);

	return array_merge( $by_meta, $by_term );
}

/**
 * The shape a video takes in a REST response.
 *
 * Deliberately small: enough to draw a search row, and no file address for a
 * video this visitor is not allowed to watch.
 *
 * @param WP_Post $post Video post.
 * @return array
 */
function sri_videos_rest_video_shape( $post ) {
	$video = sri_videos_get_video( $post );

	if ( ! $video ) {
		return array();
	}

	return array(
		'id'       => $video['id'],
		'title'    => $video['title'],
		'url'      => $video['permalink'],
		'subject'  => $video['subject'] ? $video['subject']['name'] : '',
		'label'    => $video['label'],
		'duration' => $video['duration'],
		'teacher'  => $video['teacher'],
		'free'     => $video['is_free'],
		'open'     => sri_videos_can_watch( $post ),
		'thumb'    => $video['thumbnail'],
		'clip'     => $video['preview_url'],
	);
}
