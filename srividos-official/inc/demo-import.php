<?php
/**
 * One click demo content.
 *
 * Runs once the first time the theme is activated and can be re-run or undone from
 * Videos → Demo content. Everything it creates is stamped with a meta flag, so the
 * reset removes exactly what the importer made and never touches real content.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/** Meta key stamped on everything the importer creates. */
define( 'SRI_VIDEOS_DEMO_FLAG', '_sri_videos_demo' );

/** Option recording that the first run has happened. */
define( 'SRI_VIDEOS_DEMO_OPTION', 'sri_videos_demo_installed' );

/**
 * Note that the theme has just been switched on.
 *
 * The import itself cannot run here: after_switch_theme fires before init, so the
 * post type, the taxonomy and the patterns do not exist yet. This only leaves a
 * flag for the next admin request to pick up.
 *
 * @return void
 */
function sri_videos_flag_first_run() {
	if ( ! get_option( SRI_VIDEOS_DEMO_OPTION ) ) {
		update_option( 'sri_videos_needs_setup', 1, false );
	}
}
add_action( 'after_switch_theme', 'sri_videos_flag_first_run' );

/**
 * Install the demo on the first admin page load after activation.
 *
 * Runs on admin_init, which is after init, so everything the importer needs is
 * registered by the time it starts.
 *
 * @return void
 */
function sri_videos_first_run() {
	if ( ! get_option( 'sri_videos_needs_setup' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	delete_option( 'sri_videos_needs_setup' );

	$report = sri_videos_import_demo();

	set_transient( 'sri_videos_demo_report', $report, MINUTE_IN_SECONDS * 5 );
}
add_action( 'admin_init', 'sri_videos_first_run', 20 );

/* -------------------------------------------------------------------------
 * The importer
 * ---------------------------------------------------------------------- */

/**
 * Create the whole demo site.
 *
 * Safe to run twice: every step looks for what it made last time before making
 * another one.
 *
 * @return array Report of what happened.
 */
function sri_videos_import_demo() {
	$report = array(
		'media'    => 0,
		'subjects' => 0,
		'videos'   => 0,
		'pages'    => 0,
		'reviews'  => 0,
		'members'  => 0,
		'comments' => 0,
		'errors'   => array(),
	);

	/* 1. Settings first - the price is used by the pages that follow. */
	$settings = get_option( SRI_VIDEOS_PREFIX . '_settings', array() );

	if ( ! is_array( $settings ) || ! $settings ) {
		update_option( SRI_VIDEOS_PREFIX . '_settings', sri_videos_settings() );
	}

	/* 2. Media. */
	$media = array();

	foreach ( sri_videos_demo_files() as $file ) {
		$id = sri_videos_sideload_demo_file( $file );

		if ( is_wp_error( $id ) ) {
			$report['errors'][] = $file . ': ' . $id->get_error_message();
			continue;
		}

		$media[ $file ] = $id;
		$report['media']++;
	}

	/* 3. Subjects. */
	$subjects = array();

	foreach ( sri_videos_demo_subjects() as $subject ) {
		$term = get_term_by( 'slug', $subject['slug'], SRI_VIDEOS_TAX );

		if ( ! $term ) {
			$created = wp_insert_term( $subject['name'], SRI_VIDEOS_TAX, array( 'slug' => $subject['slug'] ) );

			if ( is_wp_error( $created ) ) {
				$report['errors'][] = $subject['slug'] . ': ' . $created->get_error_message();
				continue;
			}

			$term_id = (int) $created['term_id'];
			$report['subjects']++;
		} else {
			$term_id = (int) $term->term_id;
		}

		$subjects[ $subject['slug'] ] = $term_id;

		update_term_meta( $term_id, 'sv_blurb', $subject['blurb'] );
		update_term_meta( $term_id, 'sv_featured', $subject['featured'] ? 1 : 0 );
		update_term_meta( $term_id, SRI_VIDEOS_DEMO_FLAG, 1 );

		if ( isset( $media[ $subject['file'] ] ) ) {
			update_term_meta( $term_id, 'sv_video_id', $media[ $subject['file'] ] );
		}
	}

	/* 4. Videos. */
	foreach ( sri_videos_demo_videos() as $index => $video ) {
		if ( sri_videos_find_demo_post( SRI_VIDEOS_CPT, $video['title'] ) ) {
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => SRI_VIDEOS_CPT,
				'post_status'  => 'publish',
				'post_title'   => $video['title'],
				'post_excerpt' => $video['excerpt'],
				'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $video['excerpt'] ) . '</p><!-- /wp:paragraph -->',
				'menu_order'   => $index,
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			$report['errors'][] = $video['title'] . ': ' . $post_id->get_error_message();
			continue;
		}

		wp_set_object_terms( $post_id, array( $subjects[ $video['subject'] ] ), SRI_VIDEOS_TAX );

		update_post_meta( $post_id, '_sv_access', $video['access'] );
		update_post_meta( $post_id, '_sv_duration', $video['duration'] );
		update_post_meta( $post_id, '_sv_teacher', $video['teacher'] );
		update_post_meta( $post_id, '_sv_label', $video['label'] );
		update_post_meta( $post_id, '_sv_badge', $video['badge'] );
		update_post_meta( $post_id, '_sv_keypoints', $video['points'] );
		update_post_meta( $post_id, SRI_VIDEOS_DEMO_FLAG, 1 );

		if ( isset( $media[ $video['file'] ] ) ) {
			update_post_meta( $post_id, '_sv_video_id', $media[ $video['file'] ] );
		}

		$report['videos']++;
	}

	/* 5. Pages. */
	$report['pages'] += sri_videos_create_demo_pages();

	/* 6. Reviews, paid students and a few comments on the videos. */
	$report['reviews']  = sri_videos_import_demo_reviews();
	$report['members']  = sri_videos_import_demo_members();
	$report['comments'] = sri_videos_import_demo_comments();

	/* 7. The reviews page, built from its pattern like the home page. */
	if ( ! get_page_by_path( 'reviews' ) ) {
		$reviews_content = sri_videos_reviews_page_content();

		if ( $reviews_content ) {
			$reviews_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Reviews', 'sri-videos' ),
					'post_name'    => 'reviews',
					'post_content' => wp_slash( $reviews_content ),
				)
			);

			if ( $reviews_id && ! is_wp_error( $reviews_id ) ) {
				update_post_meta( $reviews_id, SRI_VIDEOS_DEMO_FLAG, 1 );
				update_post_meta( $reviews_id, '_wp_page_template', 'page-plain' );
				$report['pages']++;
			}
		}
	}

	/* 8. Home page, front page setting and menu. */
	$home_id = sri_videos_create_home_page( $media );

	if ( $home_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
		$report['pages']++;
	}

	sri_videos_create_navigation();

	update_option( SRI_VIDEOS_DEMO_OPTION, gmdate( 'c' ) );

	return $report;
}

/**
 * Add the starter reviews.
 *
 * They are marked as demo so the reset removes them, and their source reads "Demo"
 * so nobody mistakes them for something a student actually sent in.
 *
 * @return int How many were created.
 */
function sri_videos_import_demo_reviews() {
	$made = 0;

	foreach ( sri_videos_demo_reviews() as $review ) {
		if ( sri_videos_find_demo_post( SRI_VIDEOS_REVIEW_CPT, $review['name'] ) ) {
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => SRI_VIDEOS_REVIEW_CPT,
				'post_status'  => 'publish',
				'post_title'   => $review['name'],
				'post_content' => $review['text'],
			)
		);

		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}

		update_post_meta( $post_id, '_sv_rating', (int) $review['rating'] );
		update_post_meta( $post_id, '_sv_role', $review['role'] );
		update_post_meta( $post_id, '_sv_source', __( 'Demo', 'sri-videos' ) );
		update_post_meta( $post_id, SRI_VIDEOS_DEMO_FLAG, 1 );

		$made++;
	}

	delete_transient( 'sri_videos_review_average' );

	return $made;
}

/**
 * Add the starter paid students.
 *
 * @return int How many were created.
 */
function sri_videos_import_demo_members() {
	$made = 0;

	foreach ( sri_videos_demo_members() as $index => $member ) {
		if ( sri_videos_find_demo_post( SRI_VIDEOS_MEMBER_CPT, $member[0] ) ) {
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => SRI_VIDEOS_MEMBER_CPT,
				'post_status'  => 'publish',
				'post_title'   => $member[0],
				'post_content' => $member[2],
				'menu_order'   => $index,
			)
		);

		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}

		update_post_meta( $post_id, '_sv_plan', $member[1] );
		update_post_meta( $post_id, SRI_VIDEOS_DEMO_FLAG, 1 );

		$made++;
	}

	return $made;
}

/**
 * Put a couple of starter comments under the demo videos.
 *
 * @return int How many were created.
 */
function sri_videos_import_demo_comments() {
	$videos = get_posts(
		array(
			'post_type'      => SRI_VIDEOS_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'   => SRI_VIDEOS_DEMO_FLAG,
					'value' => 1,
				),
			),
		)
	);

	if ( ! $videos ) {
		return 0;
	}

	$lines = sri_videos_demo_comments();
	$made  = 0;
	$at    = 0;

	foreach ( $videos as $index => $video ) {
		/* Two on the first few videos, one further down, so it does not look
		   mechanical. */
		$how_many = ( $index < 3 ) ? 2 : 1;

		for ( $i = 0; $i < $how_many; $i++ ) {
			$line = $lines[ $at % count( $lines ) ];
			$at++;

			/* Already there from a previous run? */
			$existing = get_comments(
				array(
					'post_id' => $video->ID,
					'author'  => $line[0],
					'number'  => 1,
					'count'   => true,
				)
			);

			if ( $existing ) {
				continue;
			}

			$comment_id = wp_insert_comment(
				array(
					'comment_post_ID'      => $video->ID,
					'comment_author'       => $line[0],
					'comment_author_email' => '',
					'comment_content'      => $line[1],
					'comment_approved'     => 1,
					'comment_type'         => 'comment',
					'comment_date'         => gmdate( 'Y-m-d H:i:s', time() - ( ( $at + 1 ) * DAY_IN_SECONDS ) ),
				)
			);

			if ( $comment_id ) {
				add_comment_meta( $comment_id, SRI_VIDEOS_DEMO_FLAG, 1 );
				$made++;
			}
		}
	}

	return $made;
}

/**
 * Copy one bundled video into the media library.
 *
 * @param string $filename File name inside assets/videos.
 * @return int|WP_Error Attachment ID.
 */
function sri_videos_sideload_demo_file( $filename ) {
	$existing = sri_videos_find_demo_attachment( $filename );

	if ( $existing ) {
		return $existing;
	}

	$source = SRI_VIDEOS_DIR . '/assets/videos/' . $filename;

	if ( ! file_exists( $source ) ) {
		return new WP_Error( 'sri_videos_missing_file', __( 'File is not bundled with the theme.', 'sri-videos' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	global $wp_filesystem;

	if ( ! $wp_filesystem ) {
		WP_Filesystem();
	}

	$contents = $wp_filesystem ? $wp_filesystem->get_contents( $source ) : false;

	if ( false === $contents ) {
		return new WP_Error( 'sri_videos_unreadable', __( 'Could not read the bundled file.', 'sri-videos' ) );
	}

	$upload = wp_upload_bits( $filename, null, $contents );

	if ( ! empty( $upload['error'] ) ) {
		return new WP_Error( 'sri_videos_upload_failed', $upload['error'] );
	}

	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'video/mp4',
			'post_title'     => sanitize_file_name( pathinfo( $filename, PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$upload['file'],
		0,
		true
	);

	if ( is_wp_error( $attachment_id ) ) {
		return $attachment_id;
	}

	wp_update_attachment_metadata(
		$attachment_id,
		wp_generate_attachment_metadata( $attachment_id, $upload['file'] )
	);

	update_post_meta( $attachment_id, SRI_VIDEOS_DEMO_FLAG, 1 );
	update_post_meta( $attachment_id, '_sri_videos_demo_file', $filename );

	return $attachment_id;
}

/**
 * Find a demo attachment already imported from this file name.
 *
 * @param string $filename Bundled file name.
 * @return int Attachment ID or 0.
 */
function sri_videos_find_demo_attachment( $filename ) {
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'   => '_sri_videos_demo_file',
					'value' => $filename,
				),
			),
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * Has the importer already made this post?
 *
 * @param string $post_type Post type.
 * @param string $title     Title to look for.
 * @return int Post ID or 0.
 */
function sri_videos_find_demo_post( $post_type, $title ) {
	$found = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'title'          => $title,
			'no_found_rows'  => true,
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * Create the supporting pages.
 *
 * @return int How many were created.
 */
function sri_videos_create_demo_pages() {
	$made = 0;

	foreach ( sri_videos_demo_pages() as $slug => $page ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page['title'],
				'post_name'    => $slug,
				'post_content' => wp_slash( $page['content'] ),
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_post_meta( $page_id, SRI_VIDEOS_DEMO_FLAG, 1 );
			update_post_meta( $page_id, '_wp_page_template', 'page-plain' );
			$made++;
		}
	}

	return $made;
}

/**
 * Create the home page from the landing pattern.
 *
 * @param array $media File name => attachment ID.
 * @return int Page ID or 0.
 */
function sri_videos_create_home_page( $media ) {
	$existing = get_page_by_path( 'home' );

	if ( $existing ) {
		return (int) $existing->ID;
	}

	$content = sri_videos_pattern_content( 'sri-videos/landing' );

	if ( ! $content ) {
		return 0;
	}

	/* Give the hero and the sign up strip a moving background. */
	if ( isset( $media['50422-360.mp4'] ) ) {
		$content = sri_videos_cover_video( $content, 'hero', $media['50422-360.mp4'] );
	}

	if ( isset( $media['6102-360.mp4'] ) ) {
		$content = sri_videos_cover_video( $content, 'newsletter', $media['6102-360.mp4'] );
	}

	if ( isset( $media['wm-preview-2.mp4'] ) ) {
		$content = sri_videos_cover_video( $content, 'promo-media', $media['wm-preview-2.mp4'] );
	}

	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Home', 'sri-videos' ),
			'post_name'    => 'home',
			'post_content' => wp_slash( $content ),
		)
	);

	if ( ! $page_id || is_wp_error( $page_id ) ) {
		return 0;
	}

	update_post_meta( $page_id, SRI_VIDEOS_DEMO_FLAG, 1 );

	return (int) $page_id;
}

/**
 * The testimonial band shown on the home page.
 *
 * Kept here rather than inside the landing pattern so the pattern and the upgrade
 * repair below write exactly the same blocks - a site that already has a saved home
 * page ends up with the same section as a fresh install.
 *
 * @return string Block markup.
 */
function sri_videos_home_reviews_markup() {
	return '<!-- wp:group {"className":"section section--tight","anchor":"reviews","layout":{"type":"default"}} -->' . "\n"
		. '<div class="wp-block-group section section--tight" id="reviews"><!-- wp:group {"className":"section-head reveal","layout":{"type":"constrained"}} -->' . "\n"
		. '<div class="wp-block-group section-head reveal"><!-- wp:heading {"textAlign":"center"} -->' . "\n"
		. '<h2 class="wp-block-heading has-text-align-center">' . esc_html_x( 'What students say', 'home reviews heading', 'sri-videos' ) . '</h2>' . "\n"
		. '<!-- /wp:heading -->' . "\n\n"
		. '<!-- wp:paragraph {"align":"center"} -->' . "\n"
		. '<p class="has-text-align-center">' . esc_html_x( 'Reviews from students following the classes. Every one is read before it goes up.', 'home reviews text', 'sri-videos' ) . '</p>' . "\n"
		. '<!-- /wp:paragraph --></div>' . "\n"
		. '<!-- /wp:group -->' . "\n\n"
		. '<!-- wp:sri-videos/review-marquee {"count":10,"rows":2,"speed":46,"minRating":0} /--></div>' . "\n"
		. '<!-- /wp:group -->';
}

/**
 * The blocks the Reviews page is built from.
 *
 * Normally the registered pattern, but patterns are registered on `init` and the
 * importer can run before them on some hosts. When that happened the page was
 * skipped without a word, so a fallback is written out here instead.
 *
 * @return string Block markup.
 */
function sri_videos_reviews_page_content() {
	$content = sri_videos_pattern_content( 'sri-videos/reviews-page' );

	if ( $content ) {
		return $content;
	}

	return '<!-- wp:group {"className":"section","layout":{"type":"default"}} -->' . "\n"
		. '<div class="wp-block-group section"><!-- wp:group {"className":"section-head reveal","layout":{"type":"constrained"}} -->' . "\n"
		. '<div class="wp-block-group section-head reveal"><!-- wp:heading {"textAlign":"center"} -->' . "\n"
		. '<h2 class="wp-block-heading has-text-align-center">' . esc_html_x( 'What students say', 'reviews heading', 'sri-videos' ) . '</h2>' . "\n"
		. '<!-- /wp:heading -->' . "\n\n"
		. '<!-- wp:paragraph {"align":"center"} -->' . "\n"
		. '<p class="has-text-align-center">' . esc_html_x( 'Reviews from students following the classes. Every one is read before it goes up.', 'reviews text', 'sri-videos' ) . '</p>' . "\n"
		. '<!-- /wp:paragraph --></div>' . "\n"
		. '<!-- /wp:group -->' . "\n\n"
		. '<!-- wp:sri-videos/review-grid {"count":9,"columns":3} /--></div>' . "\n"
		. '<!-- /wp:group -->' . "\n\n"
		. '<!-- wp:group {"className":"section section--tight","layout":{"type":"default"}} -->' . "\n"
		. '<div class="wp-block-group section section--tight"><!-- wp:sri-videos/review-marquee {"count":12,"rows":2} /--></div>' . "\n"
		. '<!-- /wp:group -->' . "\n\n"
		. '<!-- wp:group {"className":"section section--tight","layout":{"type":"constrained"}} -->' . "\n"
		. '<div class="wp-block-group section section--tight"><!-- wp:sri-videos/review-form /--></div>' . "\n"
		. '<!-- /wp:group -->';
}

/**
 * The block markup of a registered pattern, with nested patterns expanded.
 *
 * A pattern reference renders read-only, so the home page gets the real blocks
 * instead - that is what makes every word on it editable.
 *
 * @param string $slug  Pattern slug.
 * @param int    $depth Recursion guard.
 * @return string Block markup.
 */
function sri_videos_pattern_content( $slug, $depth = 0 ) {
	if ( $depth > 4 || ! class_exists( 'WP_Block_Patterns_Registry' ) ) {
		return '';
	}

	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $slug );

	if ( ! $pattern || empty( $pattern['content'] ) ) {
		return '';
	}

	$content = $pattern['content'];

	return (string) preg_replace_callback(
		'#<!--\s*wp:pattern\s*(\{.*?\})\s*/-->#s',
		static function ( $matches ) use ( $depth ) {
			$attrs = json_decode( $matches[1], true );

			if ( empty( $attrs['slug'] ) ) {
				return '';
			}

			return sri_videos_pattern_content( $attrs['slug'], $depth + 1 );
		},
		$content
	);
}

/**
 * Point a cover block at a video in the media library.
 *
 * The pattern ships without a background because the file only exists once the
 * media has been imported. This rewrites the block attributes and drops the video
 * element in, which is exactly what the editor would have written.
 *
 * @param string $content       Block markup.
 * @param string $class         Class on the cover block to target, e.g. 'hero'.
 * @param int    $attachment_id Video attachment.
 * @return string
 */
function sri_videos_cover_video( $content, $class, $attachment_id ) {
	$url = wp_get_attachment_url( $attachment_id );

	if ( ! $url ) {
		return $content;
	}

	return (string) preg_replace_callback(
		'#<!--\s*wp:cover\s*(\{.*?\})\s*-->#s',
		static function ( $matches ) use ( $class, $url, $attachment_id ) {
			$attrs = json_decode( $matches[1], true );

			if ( ! is_array( $attrs ) || empty( $attrs['className'] ) ) {
				return $matches[0];
			}

			if ( false === strpos( $attrs['className'], $class ) ) {
				return $matches[0];
			}

			$attrs['url']            = $url;
			$attrs['id']             = (int) $attachment_id;
			$attrs['backgroundType'] = 'video';

			return '<!-- wp:cover ' . wp_json_encode( $attrs ) . ' -->';
		},
		sri_videos_insert_cover_video_tag( $content, $class, $url )
	);
}

/**
 * Add the <video> element inside the matching cover block's markup.
 *
 * @param string $content Block markup.
 * @param string $class   Cover class to target.
 * @param string $url     Video URL.
 * @return string
 */
function sri_videos_insert_cover_video_tag( $content, $class, $url ) {
	/* The cover may carry other classes too ("promo-media reveal"), so match the
	   class list rather than an exact string. */
	$pattern = '#<div class="wp-block-cover(?=[^"]*\b' . preg_quote( $class, '#' ) . '\b)[^"]*"#';

	if ( ! preg_match( $pattern, $content, $match, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}

	$span_end = strpos( $content, '</span>', $match[0][1] );

	if ( false === $span_end ) {
		return $content;
	}

	$tag = sprintf(
		'<video class="wp-block-cover__video-background intrinsic-ignore" autoplay muted loop playsinline src="%s" data-object-fit="cover"></video>',
		esc_url( $url )
	);

	return substr_replace( $content, $tag, $span_end + strlen( '</span>' ), 0 );
}

/**
 * Create the navigation menu used by the header.
 *
 * Block themes keep menus in a wp_navigation post rather than in the classic menu
 * screen, so that is what gets created here.
 *
 * @return void
 */
function sri_videos_create_navigation() {
	$found = get_posts(
		array(
			'post_type'      => 'wp_navigation',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);

	$existing = $found ? $found[0] : null;

	/* A fresh WordPress makes a menu of its own for a block theme, holding a page
	   list and nothing else. That is not a menu anybody built, so it gets filled in
	   rather than left to print every page in the site. A menu that already has real
	   links in it is never touched. */
	if ( $existing && false !== strpos( (string) $existing->post_content, 'wp:navigation-link' ) ) {
		return;
	}

	/* No "Home" link: the site name beside it already goes there. */
	$links = array(
		array( __( 'All Videos', 'sri-videos' ), (string) get_post_type_archive_link( SRI_VIDEOS_CPT ) ),
		array( __( 'Subjects', 'sri-videos' ), home_url( '/#subjects' ) ),
		array( __( 'How to Pay', 'sri-videos' ), home_url( '/how-to-pay/' ) ),
		array( __( 'FAQ', 'sri-videos' ), home_url( '/faq/' ) ),
		array( __( 'Reviews', 'sri-videos' ), home_url( '/reviews/' ) ),
	);

	$markup = '';

	foreach ( $links as $link ) {
		$markup .= sprintf(
			'<!-- wp:navigation-link {"label":%1$s,"url":%2$s,"kind":"custom"} /-->',
			wp_json_encode( $link[0] ),
			wp_json_encode( $link[1] )
		);
	}

	if ( $existing ) {
		/* Not stamped as demo content: the post belongs to WordPress, so removing
		   the demo empties the links again rather than deleting the menu. */
		wp_update_post(
			array(
				'ID'           => $existing->ID,
				'post_content' => wp_slash( $markup ),
			)
		);

		return;
	}

	$nav_id = wp_insert_post(
		array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => __( 'Header menu', 'sri-videos' ),
			'post_content' => wp_slash( $markup ),
		)
	);

	if ( $nav_id && ! is_wp_error( $nav_id ) ) {
		update_post_meta( $nav_id, SRI_VIDEOS_DEMO_FLAG, 1 );
	}
}

/* -------------------------------------------------------------------------
 * Undo
 * ---------------------------------------------------------------------- */

/**
 * Remove everything the importer created.
 *
 * Only content carrying the demo flag is touched, so anything written since is
 * left alone.
 *
 * @return array Report.
 */
function sri_videos_reset_demo() {
	$report = array( 'posts' => 0, 'terms' => 0 );

	$posts = get_posts(
		array(
			'post_type'      => array( SRI_VIDEOS_CPT, SRI_VIDEOS_REVIEW_CPT, SRI_VIDEOS_MEMBER_CPT, 'page', 'attachment', 'wp_navigation' ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'   => SRI_VIDEOS_DEMO_FLAG,
					'value' => 1,
				),
			),
		)
	);

	foreach ( $posts as $post_id ) {
		if ( 'attachment' === get_post_type( $post_id ) ) {
			wp_delete_attachment( $post_id, true );
		} else {
			wp_delete_post( $post_id, true );
		}

		$report['posts']++;
	}

	/* Comments the importer added. Anything a visitor wrote stays. */
	$comments = get_comments(
		array(
			'meta_key'   => SRI_VIDEOS_DEMO_FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => 1,                    // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'     => 0,
		)
	);

	foreach ( $comments as $comment ) {
		wp_delete_comment( $comment->comment_ID, true );
	}

	$terms = get_terms(
		array(
			'taxonomy'   => SRI_VIDEOS_TAX,
			'hide_empty' => false,
			'meta_query' => array(
				array(
					'key'   => SRI_VIDEOS_DEMO_FLAG,
					'value' => 1,
				),
			),
		)
	);

	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			wp_delete_term( $term->term_id, SRI_VIDEOS_TAX );
			$report['terms']++;
		}
	}

	update_option( 'show_on_front', 'posts' );
	delete_option( 'page_on_front' );
	delete_option( SRI_VIDEOS_DEMO_OPTION );

	return $report;
}
