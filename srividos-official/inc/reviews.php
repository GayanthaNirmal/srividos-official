<?php
/**
 * Reviews.
 *
 * A review is written like a post: the title is the reviewer's name, the body is
 * what they wrote, and a star rating sits beside it. Anything a visitor sends in
 * arrives as Pending so somebody reads it before it appears on the site.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/** Review post type. */
define( 'SRI_VIDEOS_REVIEW_CPT', 'sv_review' );

/**
 * Register the Review post type.
 *
 * It has no page of its own - reviews are shown in blocks - so it is registered
 * private with the admin screens switched on.
 *
 * @return void
 */
function sri_videos_register_review_cpt() {
	$labels = array(
		'name'               => _x( 'Reviews', 'post type general name', 'sri-videos' ),
		'singular_name'      => _x( 'Review', 'post type singular name', 'sri-videos' ),
		'add_new'            => __( 'Add Review', 'sri-videos' ),
		'add_new_item'       => __( 'Add New Review', 'sri-videos' ),
		'edit_item'          => __( 'Edit Review', 'sri-videos' ),
		'new_item'           => __( 'New Review', 'sri-videos' ),
		'view_item'          => __( 'View Review', 'sri-videos' ),
		'search_items'       => __( 'Search Reviews', 'sri-videos' ),
		'not_found'          => __( 'No reviews yet.', 'sri-videos' ),
		'not_found_in_trash' => __( 'No reviews in the bin.', 'sri-videos' ),
		'all_items'          => __( 'Reviews', 'sri-videos' ),
		'menu_name'          => __( 'Reviews', 'sri-videos' ),
	);

	register_post_type(
		SRI_VIDEOS_REVIEW_CPT,
		array(
			'labels'          => $labels,
			'description'     => __( 'What people say about the classes.', 'sri-videos' ),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=' . SRI_VIDEOS_CPT,
			'show_in_rest'    => true,
			'rest_base'       => 'reviews',
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'hierarchical'    => false,
			'has_archive'     => false,
			'rewrite'         => false,
			'query_var'       => false,
			/* 'custom-fields' is what puts `meta` in the REST schema. Without it the
			   block editor's sidebar saves silently do nothing, so the star rating and
			   the two labels below the name could never be changed. */
			'supports'        => array( 'title', 'editor', 'thumbnail', 'revisions', 'custom-fields' ),
			'menu_icon'       => 'dashicons-star-filled',
		)
	);
}
add_action( 'init', 'sri_videos_register_review_cpt' );

/**
 * The fields a review carries.
 *
 * @return array
 */
function sri_videos_review_fields() {
	return array(
		'_sv_rating' => array(
			'type'     => 'integer',
			'default'  => 5,
			'label'    => __( 'Star rating', 'sri-videos' ),
			'sanitize' => 'sri_videos_sanitize_rating',
		),
		'_sv_source' => array(
			'type'     => 'string',
			'default'  => '',
			'label'    => __( 'Where it came from', 'sri-videos' ),
			'sanitize' => 'sanitize_text_field',
		),
		'_sv_role'   => array(
			'type'     => 'string',
			'default'  => '',
			'label'    => __( 'Under the name', 'sri-videos' ),
			'sanitize' => 'sanitize_text_field',
		),
	);
}

/**
 * Keep a rating between one and five stars.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function sri_videos_sanitize_rating( $value ) {
	return max( 1, min( 5, (int) $value ) );
}

/**
 * Register the review fields.
 *
 * @return void
 */
function sri_videos_register_review_meta() {
	foreach ( sri_videos_review_fields() as $key => $field ) {
		register_post_meta(
			SRI_VIDEOS_REVIEW_CPT,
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
add_action( 'init', 'sri_videos_register_review_meta', 11 );

/**
 * Everything a template needs about one review.
 *
 * @param int|WP_Post|null $post Review post.
 * @return array|null
 */
function sri_videos_get_review( $post = null ) {
	$post = get_post( $post );

	if ( ! $post || SRI_VIDEOS_REVIEW_CPT !== $post->post_type ) {
		return null;
	}

	$name = get_the_title( $post );

	return array(
		'id'     => $post->ID,
		'name'   => $name,
		'text'   => wp_strip_all_tags( (string) $post->post_content ),
		'rating' => sri_videos_sanitize_rating( get_post_meta( $post->ID, '_sv_rating', true ) ),
		'role'   => (string) get_post_meta( $post->ID, '_sv_role', true ),
		'source' => (string) get_post_meta( $post->ID, '_sv_source', true ),
		'avatar' => get_post_thumbnail_id( $post ) ? wp_get_attachment_image_url( get_post_thumbnail_id( $post ), 'thumbnail' ) : '',
		'letter' => mb_substr( $name ? $name : '?', 0, 1 ),
		'date'   => get_the_date( '', $post ),
	);
}

/**
 * Published reviews, newest first.
 *
 * @param int $limit  How many.
 * @param int $rating Optional minimum rating.
 * @return WP_Post[]
 */
function sri_videos_get_reviews( $limit = 12, $rating = 0 ) {
	$args = array(
		'post_type'      => SRI_VIDEOS_REVIEW_CPT,
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, (int) $limit ),
		'no_found_rows'  => true,
	);

	if ( $rating > 0 ) {
		$args['meta_query'] = array(
			array(
				'key'     => '_sv_rating',
				'value'   => (int) $rating,
				'compare' => '>=',
				'type'    => 'NUMERIC',
			),
		);
	}

	return get_posts( $args );
}

/**
 * The average rating and how many reviews it is based on.
 *
 * @return array { average, total }
 */
function sri_videos_review_average() {
	$cached = get_transient( 'sri_videos_review_average' );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$reviews = get_posts(
		array(
			'post_type'      => SRI_VIDEOS_REVIEW_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	$total = count( $reviews );
	$sum   = 0;

	foreach ( $reviews as $id ) {
		$sum += sri_videos_sanitize_rating( get_post_meta( $id, '_sv_rating', true ) );
	}

	$result = array(
		'average' => $total ? round( $sum / $total, 1 ) : 0,
		'total'   => $total,
	);

	set_transient( 'sri_videos_review_average', $result, HOUR_IN_SECONDS );

	return $result;
}

/**
 * Forget the cached average whenever a review changes.
 *
 * @param int $post_id Post being saved.
 * @return void
 */
function sri_videos_clear_review_cache( $post_id ) {
	if ( SRI_VIDEOS_REVIEW_CPT === get_post_type( $post_id ) ) {
		delete_transient( 'sri_videos_review_average' );
	}
}
add_action( 'save_post', 'sri_videos_clear_review_cache' );
add_action( 'deleted_post', 'sri_videos_clear_review_cache' );
add_action( 'trashed_post', 'sri_videos_clear_review_cache' );

/**
 * Star markup, filled and empty.
 *
 * @param int $rating One to five.
 * @return string
 */
function sri_videos_stars( $rating ) {
	$rating = sri_videos_sanitize_rating( $rating );
	$out    = '<span class="stars" role="img" aria-label="' . esc_attr(
		sprintf(
			/* translators: %d: star rating out of five. */
			_n( '%d star out of 5', '%d stars out of 5', $rating, 'sri-videos' ),
			$rating
		)
	) . '">';

	for ( $i = 1; $i <= 5; $i++ ) {
		$out .= '<span class="star' . ( $i <= $rating ? ' is-on' : '' ) . '" aria-hidden="true">&#9733;</span>';
	}

	return $out . '</span>';
}

/* -------------------------------------------------------------------------
 * Submissions from the site
 * ---------------------------------------------------------------------- */

/**
 * Register the review submission route.
 *
 * @return void
 */
function sri_videos_register_review_route() {
	register_rest_route(
		SRI_VIDEOS_REST_NS,
		'/review',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'sri_videos_rest_submit_review',
			'permission_callback' => 'sri_videos_pay_permission',
			'args'                => array(
				'name'   => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
				'text'   => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_textarea_field' ),
				'rating' => array( 'type' => 'integer', 'default' => 5, 'sanitize_callback' => 'absint' ),
			),
		)
	);
}
add_action( 'rest_api_init', 'sri_videos_register_review_route' );

/**
 * Take a review from the site and hold it for approval.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function sri_videos_rest_submit_review( WP_REST_Request $request ) {
	$name   = trim( (string) $request->get_param( 'name' ) );
	$text   = trim( (string) $request->get_param( 'text' ) );
	$rating = sri_videos_sanitize_rating( $request->get_param( 'rating' ) );

	if ( mb_strlen( $name ) < 2 || mb_strlen( $text ) < 10 ) {
		return rest_ensure_response(
			array(
				'status'  => 'invalid',
				'message' => __( 'Please add your name and a few words about the classes.', 'sri-videos' ),
			)
		);
	}

	/* One review per visitor per hour, so a stuck button cannot fill the queue. */
	$fingerprint = 'sri_videos_review_' . md5( sri_videos_client_ip() );

	if ( get_transient( $fingerprint ) ) {
		return rest_ensure_response(
			array(
				'status'  => 'invalid',
				'message' => __( 'Thanks - you have already sent a review. We are reading it.', 'sri-videos' ),
			)
		);
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => SRI_VIDEOS_REVIEW_CPT,
			/* Held for approval: nothing a visitor writes appears until it is read. */
			'post_status'  => 'pending',
			'post_title'   => $name,
			'post_content' => $text,
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return rest_ensure_response(
			array(
				'status'  => 'error',
				'message' => __( 'Something went wrong. Please try again in a moment.', 'sri-videos' ),
			)
		);
	}

	update_post_meta( $post_id, '_sv_rating', $rating );
	update_post_meta( $post_id, '_sv_source', __( 'Website', 'sri-videos' ) );

	set_transient( $fingerprint, 1, HOUR_IN_SECONDS );

	/**
	 * Fires after a visitor's review has been stored, still pending.
	 *
	 * @param int $post_id Review post ID.
	 */
	do_action( 'sri_videos_review_submitted', $post_id );

	return rest_ensure_response(
		array(
			'status'  => 'pending',
			'message' => __( 'Thank you. Your review has been sent and will appear once it has been read.', 'sri-videos' ),
		)
	);
}

/* -------------------------------------------------------------------------
 * Comments on videos
 * ---------------------------------------------------------------------- */

/**
 * Hold every visitor comment on a video for approval.
 *
 * Somebody who can moderate is posting on purpose - usually answering a student -
 * so their comment goes straight up. Everyone else waits to be read, which is what
 * keeps bad language off the site.
 *
 * @param int|string $approved   Whether the comment is approved.
 * @param array      $commentdata Comment being inserted.
 * @return int|string
 */
function sri_videos_hold_video_comments( $approved, $commentdata ) {
	if ( 'spam' === $approved || 'trash' === $approved ) {
		return $approved;
	}

	$post_id = isset( $commentdata['comment_post_ID'] ) ? (int) $commentdata['comment_post_ID'] : 0;

	if ( ! $post_id || SRI_VIDEOS_CPT !== get_post_type( $post_id ) ) {
		return $approved;
	}

	if ( current_user_can( 'moderate_comments' ) ) {
		return $approved;
	}

	return 0;
}
add_filter( 'pre_comment_approved', 'sri_videos_hold_video_comments', 20, 2 );

/**
 * Turn comments on for a new video, whatever the site default is.
 *
 * @param array $data Post data about to be saved.
 * @return array
 */
function sri_videos_default_comment_status( $data ) {
	if ( SRI_VIDEOS_CPT === $data['post_type'] && 'auto-draft' === $data['post_status'] ) {
		$data['comment_status'] = 'open';
	}

	return $data;
}
add_filter( 'wp_insert_post_data', 'sri_videos_default_comment_status' );

/**
 * Is the comment form being drawn for a video?
 *
 * @return bool
 */
function sri_videos_is_video_comment_form() {
	$post = get_post();

	return ( $post && SRI_VIDEOS_CPT === $post->post_type );
}

/**
 * Ask a student for their name and their comment, and nothing else.
 *
 * The e-mail and website boxes are dropped from the form under a video. Nobody is
 * written back to by e-mail - the reply appears under the video - so the two fields
 * only stood between a student and their question.
 *
 * @param array $fields Comment form fields.
 * @return array
 */
function sri_videos_comment_fields( $fields ) {
	if ( ! sri_videos_is_video_comment_form() ) {
		return $fields;
	}

	unset( $fields['email'], $fields['url'] );

	/* Core's tick box says "Save my name, email, and website" - two of which are no
	   longer asked for. Rewritten so the form does not mention boxes that are not
	   on it. */
	if ( isset( $fields['cookies'] ) ) {
		$commenter = wp_get_current_commenter();
		$checked   = empty( $commenter['comment_author'] ) ? '' : ' checked="checked"';

		$fields['cookies'] = sprintf(
			'<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"%1$s /> <label for="wp-comment-cookies-consent">%2$s</label></p>',
			$checked,
			esc_html__( 'Save my name in this browser for the next time I comment.', 'sri-videos' )
		);
	}

	return $fields;
}
add_filter( 'comment_form_default_fields', 'sri_videos_comment_fields' );

/**
 * Drop the "Your email address will not be published" line.
 *
 * There is no e-mail box on a video any more, so the note described a field that is
 * not there.
 *
 * @param array $defaults Comment form arguments.
 * @return array
 */
function sri_videos_comment_form_defaults( $defaults ) {
	if ( ! sri_videos_is_video_comment_form() ) {
		return $defaults;
	}

	$defaults['comment_notes_before'] = '';

	return $defaults;
}
add_filter( 'comment_form_defaults', 'sri_videos_comment_form_defaults' );

/**
 * Stop WordPress rejecting a video comment that carries no e-mail address.
 *
 * Removing the field from the form is only half of it: wp-comments-post.php reads
 * the "require name and email" setting and turns the comment away before it is ever
 * saved. This relaxes that rule for videos only - comments on posts and pages keep
 * whatever the site owner chose under Settings → Discussion.
 *
 * @param mixed $value Stored option value.
 * @return mixed
 */
function sri_videos_comment_email_optional( $value ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- read only, to see which post is being commented on. WordPress verifies the submission itself.
	if ( empty( $_POST['comment_post_ID'] ) ) {
		return $value;
	}

	$post_id = absint( wp_unslash( $_POST['comment_post_ID'] ) );
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	return ( $post_id && SRI_VIDEOS_CPT === get_post_type( $post_id ) ) ? 0 : $value;
}
add_filter( 'option_require_name_email', 'sri_videos_comment_email_optional' );

/**
 * A comment count column on the video list, linking to that video's comments.
 *
 * Adding a comment to one particular video is done on the Comments screen, and this
 * is the shortest way to the right one.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function sri_videos_video_comment_column( $columns ) {
	$columns['sv_comments'] = __( 'Comments', 'sri-videos' );

	return $columns;
}
add_filter( 'manage_' . SRI_VIDEOS_CPT . '_posts_columns', 'sri_videos_video_comment_column', 20 );

/**
 * Render the comment count column.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 * @return void
 */
function sri_videos_video_comment_column_content( $column, $post_id ) {
	if ( 'sv_comments' !== $column ) {
		return;
	}

	$total   = (int) get_comments_number( $post_id );
	$pending = (int) get_comments(
		array(
			'post_id' => $post_id,
			'status'  => 'hold',
			'count'   => true,
		)
	);

	$url = admin_url( 'edit-comments.php?p=' . $post_id );

	printf(
		'<a href="%1$s">%2$s</a>',
		esc_url( $url ),
		esc_html( $total ? number_format_i18n( $total ) : __( 'Add', 'sri-videos' ) )
	);

	if ( $pending ) {
		printf(
			' <span style="background:#d63638;color:#fff;border-radius:10px;padding:1px 7px;font-size:11px">%s</span>',
			esc_html( number_format_i18n( $pending ) )
		);
	}
}
add_action( 'manage_' . SRI_VIDEOS_CPT . '_posts_custom_column', 'sri_videos_video_comment_column_content', 10, 2 );

/* -------------------------------------------------------------------------
 * Admin
 * ---------------------------------------------------------------------- */

/**
 * Columns on the review list.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function sri_videos_review_columns( $columns ) {
	$rebuilt = array();

	foreach ( $columns as $key => $label ) {
		$rebuilt[ $key ] = ( 'title' === $key ) ? __( 'Reviewer', 'sri-videos' ) : $label;

		if ( 'title' === $key ) {
			$rebuilt['sv_rating'] = __( 'Rating', 'sri-videos' );
			$rebuilt['sv_text']   = __( 'Review', 'sri-videos' );
			$rebuilt['sv_source'] = __( 'Source', 'sri-videos' );
		}
	}

	return $rebuilt;
}
add_filter( 'manage_' . SRI_VIDEOS_REVIEW_CPT . '_posts_columns', 'sri_videos_review_columns' );

/**
 * Render the review columns.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 * @return void
 */
function sri_videos_review_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'sv_rating':
			$rating = sri_videos_sanitize_rating( get_post_meta( $post_id, '_sv_rating', true ) );
			echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) );
			break;

		case 'sv_text':
			echo esc_html( wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ), 14 ) );
			break;

		case 'sv_source':
			$source = get_post_meta( $post_id, '_sv_source', true );
			echo $source ? esc_html( $source ) : '&mdash;';
			break;
	}
}
add_action( 'manage_' . SRI_VIDEOS_REVIEW_CPT . '_posts_custom_column', 'sri_videos_review_column_content', 10, 2 );

/**
 * Tell an administrator when reviews are waiting.
 *
 * @return void
 */
function sri_videos_pending_review_notice() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( $screen && SRI_VIDEOS_REVIEW_CPT === $screen->post_type ) {
		return;
	}

	$counts  = wp_count_posts( SRI_VIDEOS_REVIEW_CPT );
	$pending = $counts ? (int) $counts->pending : 0;

	if ( ! $pending ) {
		return;
	}
	?>
	<div class="notice notice-info is-dismissible">
		<p>
			<?php
			printf(
				/* translators: %s: number of reviews awaiting approval. */
				esc_html( _n( '%s review is waiting for approval.', '%s reviews are waiting for approval.', $pending, 'sri-videos' ) ),
				esc_html( number_format_i18n( $pending ) )
			);
			?>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_status=pending&post_type=' . SRI_VIDEOS_REVIEW_CPT ) ); ?>">
				<?php esc_html_e( 'Read them', 'sri-videos' ); ?>
			</a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'sri_videos_pending_review_notice' );
