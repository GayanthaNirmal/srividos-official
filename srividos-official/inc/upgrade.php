<?php
/**
 * Repairs that run when the theme is updated.
 *
 * A page's blocks are saved in the database, so changing a pattern file does not
 * change a page that already exists. Anything that has to reach a live site has to
 * be migrated, which is what happens here - once per version, automatically, with
 * no re-import and nothing the site owner has to remember to press.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Run any repair the stored version has not seen yet.
 *
 * @return void
 */
function sri_videos_maybe_upgrade() {
	$stored = (string) get_option( 'sri_videos_version', '' );

	if ( SRI_VIDEOS_VERSION === $stored ) {
		return;
	}

	/* Version 1.0.0 shipped without recording a version, so an install from then
	   looks blank. The demo option is the giveaway that a site already exists and
	   therefore has saved pages that may need repairing. A genuinely fresh install
	   has neither, and the importer builds it correctly to begin with. */
	$existing_site = ( '' !== $stored ) || (bool) get_option( SRI_VIDEOS_DEMO_OPTION );

	if ( $existing_site ) {
		sri_videos_move_preview_onto_videos();
		sri_videos_repair_front_page();
		sri_videos_repair_other_page_escapes();
		sri_videos_repair_navigation();
		sri_videos_top_up_demo();
		/* After the top-up, so the Reviews page exists to link to. */
		sri_videos_repair_navigation_reviews();
		sri_videos_repair_header_members();
	}

	update_option( 'sri_videos_version', SRI_VIDEOS_VERSION, false );
}
add_action( 'admin_init', 'sri_videos_maybe_upgrade', 15 );

/**
 * Add demo pieces that arrived in a later version of the theme.
 *
 * The importer only runs by itself on a brand new site, so a site set up before a
 * feature existed would never see its starter content - deleting and re-uploading
 * the theme folder does not help, because the record of the first install lives in
 * the database, not in the folder. This tops up whatever is missing, and adds
 * nothing that is already there.
 *
 * @return void
 */
function sri_videos_top_up_demo() {
	if ( ! function_exists( 'sri_videos_import_demo_reviews' ) ) {
		return;
	}

	/* Reviews and their page. */
	$has_reviews = get_posts(
		array(
			'post_type'      => SRI_VIDEOS_REVIEW_CPT,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	if ( ! $has_reviews ) {
		sri_videos_import_demo_reviews();
	}

	if ( ! get_page_by_path( 'reviews' ) ) {
		$content = sri_videos_reviews_page_content();

		if ( $content ) {
			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Reviews', 'sri-videos' ),
					'post_name'    => 'reviews',
					'post_content' => wp_slash( $content ),
				)
			);

			if ( $page_id && ! is_wp_error( $page_id ) ) {
				update_post_meta( $page_id, SRI_VIDEOS_DEMO_FLAG, 1 );
				update_post_meta( $page_id, '_wp_page_template', 'page-plain' );
			}
		}
	}

	/* Paid students for the header panel. */
	$has_members = get_posts(
		array(
			'post_type'      => SRI_VIDEOS_MEMBER_CPT,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	if ( ! $has_members && function_exists( 'sri_videos_import_demo_members' ) ) {
		sri_videos_import_demo_members();
	}

	/* Comments under the demo videos. */
	$has_comments = get_comments(
		array(
			'meta_key'   => SRI_VIDEOS_DEMO_FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => 1,                    // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'     => 1,
			'count'      => true,
		)
	);

	if ( ! $has_comments ) {
		sri_videos_import_demo_comments();
	}
}

/**
 * Fix blocks on the saved front page.
 *
 * @return void
 */
function sri_videos_repair_front_page() {
	$front_id = (int) get_option( 'page_on_front' );

	if ( ! $front_id ) {
		return;
	}

	$page = get_post( $front_id );

	if ( ! $page ) {
		return;
	}

	$before  = (string) $page->post_content;
	$content = $before;

	$content = sri_videos_repair_block_escapes( $content );
	$content = sri_videos_repair_video_rail( $content );
	$content = sri_videos_repair_promo_block( $content );
	$content = sri_videos_repair_subject_grid( $content );
	$content = sri_videos_repair_promo_price( $content );
	$content = sri_videos_repair_front_reviews( $content );

	if ( $content === $before ) {
		return;
	}

	wp_update_post(
		array(
			'ID'           => $front_id,
			'post_content' => wp_slash( $content ),
		)
	);
}

/**
 * Carry the old site-wide free preview length onto each video.
 *
 * The preview length used to be one number under Videos → Settings and is now set
 * per video. A site that had chosen, say, fifteen seconds would otherwise find every
 * class quietly back at the built-in thirty, so the number it was actually using is
 * written onto the videos before the old setting is dropped.
 *
 * Only videos that have not been given a length of their own are touched, and the
 * whole thing runs once.
 *
 * @return void
 */
function sri_videos_move_preview_onto_videos() {
	$settings = get_option( SRI_VIDEOS_PREFIX . '_settings', array() );

	if ( ! is_array( $settings ) || ! isset( $settings['preview_seconds'] ) ) {
		return;
	}

	$seconds = max( 0, (int) $settings['preview_seconds'] );

	$videos = get_posts(
		array(
			'post_type'      => SRI_VIDEOS_CPT,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	foreach ( $videos as $video_id ) {
		/* metadata_exists() and not get_post_meta(): the field is registered with a
		   default, so get_post_meta() answers 30 for a video that has never been
		   given a value and every one of them would look already set. */
		if ( ! metadata_exists( 'post', $video_id, '_sv_preview_seconds' ) ) {
			update_post_meta( $video_id, '_sv_preview_seconds', $seconds );
		}
	}

	unset( $settings['preview_seconds'] );
	update_option( SRI_VIDEOS_PREFIX . '_settings', $settings );
}

/**
 * Give the home page's video grid its arrows and its "see all" button.
 *
 * The block ships with both switched off so no grid anywhere else changes shape on
 * its own. The one on the home page is the one that was asked for, so it is turned
 * on here, and the number of videos it loads is raised - a rail with exactly one
 * screenful in it has nothing to slide to and would hide its own arrows.
 *
 * A grid that already carries the setting is left alone, so this cannot undo a
 * later decision to switch it off.
 *
 * @param string $content Page content.
 * @return string
 */
function sri_videos_repair_video_rail( $content ) {
	return (string) preg_replace_callback(
		'#<!--\s*wp:sri-videos/lesson-grid\s*(\{.*?\})?\s*/-->#',
		static function ( $matches ) {
			$attrs = isset( $matches[1] ) ? json_decode( $matches[1], true ) : array();
			$attrs = is_array( $attrs ) ? $attrs : array();

			if ( array_key_exists( 'slider', $attrs ) ) {
				return $matches[0];
			}

			$attrs['slider']  = true;
			$attrs['showAll'] = true;

			if ( empty( $attrs['count'] ) || (int) $attrs['count'] <= 8 ) {
				$attrs['count'] = 16;
			}

			return '<!-- wp:sri-videos/lesson-grid ' . wp_json_encode( $attrs ) . ' /-->';
		},
		$content,
		1
	);
}

/**
 * Run the escape repair over the other pages the importer built.
 *
 * The front page is handled by sri_videos_repair_front_page(); this catches the
 * Reviews page and anything else stamped as demo content, which was written the
 * same way and lost the same backslashes.
 *
 * @return void
 */
function sri_videos_repair_other_page_escapes() {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => 50,
			'no_found_rows'  => true,
			'post__not_in'   => array( (int) get_option( 'page_on_front' ) ),
			'meta_query'     => array(
				array(
					'key'   => SRI_VIDEOS_DEMO_FLAG,
					'value' => 1,
				),
			),
		)
	);

	foreach ( $pages as $page ) {
		$before = (string) $page->post_content;
		$after  = sri_videos_repair_block_escapes( $before );

		if ( $after !== $before ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => wp_slash( $after ),
				)
			);
		}
	}
}

/**
 * Put back the backslashes that were eaten out of the block attributes.
 *
 * wp_insert_post() and wp_update_post() expect slashed data and run wp_unslash()
 * over whatever they are given, so block markup handed to them raw came out with
 * every backslash stripped. WordPress writes "--", "<", ">", "&" and an escaped
 * quote inside a block comment as -, <, >, & and ", and
 * losing the backslash turned, for example, class "btn--light" into
 * "btnu002du002dlight".
 *
 * The markup still rendered - the class in the HTML itself was untouched - but the
 * block editor rebuilds each block from its attributes and compares the result with
 * the saved HTML. They no longer matched, so those blocks were marked as containing
 * unexpected content and their children could not be reached at all. That is why
 * only the hero was editable on the home page.
 *
 * Only sequences inside a block comment are touched, and only the five WordPress
 * escapes, so ordinary page text is never rewritten.
 *
 * @param string $content Page content.
 * @return string
 */
function sri_videos_repair_block_escapes( $content ) {
	if ( false === strpos( $content, '<!-- wp:' ) ) {
		return $content;
	}

	return (string) preg_replace_callback(
		'#<!--\s+/?wp:[^>]*?-->#',
		static function ( $matches ) {
			/* A backslash already in front means this one survived - leave it be. */
			return preg_replace(
				'#(?<!\\\\)u(002d|003c|003e|0026|0022)#',
				'\\\\u$1',
				$matches[0]
			);
		},
		$content
	);
}

/**
 * Replace the old promo image block with a cover.
 *
 * The original pattern held an image block with no source. The block editor reads
 * that as invalid content and refuses to edit it, which is why the promo section
 * could not be changed. A cover block takes a video or an image and stays editable
 * whether or not one has been chosen.
 *
 * @param string $content Page content.
 * @return string
 */
function sri_videos_repair_promo_block( $content ) {
	if ( false === strpos( $content, 'wp-block-cover promo-media' ) ) {
		/* The attributes hold nested braces ("layout":{...}), so the opening comment
		   is matched up to its own --> rather than by trying to balance them. */
		$pattern = '#<!--\s*wp:group\s+\{"className":"promo-media.*?-->.*?<!--\s*/wp:group\s*-->#s';

		if ( ! preg_match( $pattern, $content ) ) {
			return $content;
		}

		$cover = '<!-- wp:cover {"dimRatio":0,"overlayColor":"tile","isUserOverlayColor":true,"minHeight":380,"className":"promo-media reveal","layout":{"type":"constrained"}} -->'
			. "\n" . '<div class="wp-block-cover promo-media reveal" style="min-height:380px"><span aria-hidden="true" class="wp-block-cover__background has-tile-background-color has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"></div></div>'
			. "\n" . '<!-- /wp:cover -->';

		$content = (string) preg_replace( $pattern, $cover, $content, 1 );
	}

	/* Whether the cover was just made or came from an earlier repair, it only needs
	   a file if nobody has chosen one yet. */
	if ( sri_videos_cover_has_video( $content, 'promo-media' ) ) {
		return $content;
	}

	$video_id = sri_videos_find_demo_attachment( 'wm-preview-2.mp4' );

	if ( $video_id ) {
		$content = sri_videos_cover_video( $content, 'promo-media', $video_id );
	}

	return (string) $content;
}

/**
 * Has a cover block already been given a background file?
 *
 * @param string $content Page content.
 * @param string $class   Class on the cover to look at.
 * @return bool
 */
function sri_videos_cover_has_video( $content, $class ) {
	if ( ! preg_match_all( '#<!--\s*wp:cover\s*(\{[\s\S]*?\})\s*-->#', $content, $matches ) ) {
		return false;
	}

	foreach ( $matches[1] as $json ) {
		$attrs = json_decode( $json, true );

		if ( ! is_array( $attrs ) || empty( $attrs['className'] ) ) {
			continue;
		}

		if ( false === strpos( $attrs['className'], $class ) ) {
			continue;
		}

		return ! empty( $attrs['url'] );
	}

	return false;
}

/**
 * Let the subject tiles show every subject, including new and empty ones.
 *
 * The saved block asked for six subjects ordered by how many videos they held, so a
 * subject added later never appeared. Clearing the count lets the block use its own
 * defaults, which show them all.
 *
 * @param string $content Page content.
 * @return string
 */
function sri_videos_repair_subject_grid( $content ) {
	return (string) preg_replace(
		'#<!--\s*wp:sri-videos/subject-grid\s*\{[^}]*"count":6[^}]*\}\s*/-->#',
		'<!-- wp:sri-videos/subject-grid /-->',
		$content
	);
}

/**
 * Show the price in the promo section, not the saving.
 *
 * The block was set to print how much is saved, which read as the old price. The
 * client wants the price everyone pays.
 *
 * @param string $content Page content.
 * @return string
 */
function sri_videos_repair_promo_price( $content ) {
	return (string) preg_replace(
		'#<!--\s*wp:sri-videos/price\s*\{[^}]*"kind":"saving"[^}]*\}\s*/-->#',
		'<!-- wp:sri-videos/price {"kind":"price","showWas":false,"inline":true,"decimals":true} /-->',
		$content
	);
}

/**
 * Put the testimonial band on a home page that was saved before it existed.
 *
 * Inserted just above the sign up strip, which is the last section on the page, so
 * it lands in the same place the landing pattern puts it. A page that already has a
 * review block - because it was imported since, or because somebody added one - is
 * left exactly as it is.
 *
 * @param string $content Page content.
 * @return string
 */
function sri_videos_repair_front_reviews( $content ) {
	if ( false !== strpos( $content, 'wp:sri-videos/review-marquee' )
		|| false !== strpos( $content, 'wp:sri-videos/review-grid' ) ) {
		return $content;
	}

	$section = sri_videos_home_reviews_markup();
	$at      = strpos( $content, '"className":"newsletter"' );

	if ( false !== $at ) {
		$start = strrpos( substr( $content, 0, $at ), '<!-- wp:cover' );

		if ( false !== $start ) {
			return substr_replace( $content, $section . "\n\n", $start, 0 );
		}
	}

	/* No sign up strip to sit above - the section goes at the end instead. */
	return rtrim( $content ) . "\n\n" . $section;
}

/**
 * Add the Reviews link to a menu that was built before the page existed.
 *
 * @return void
 */
function sri_videos_repair_navigation_reviews() {
	if ( ! get_page_by_path( 'reviews' ) ) {
		return;
	}

	$menus = get_posts(
		array(
			'post_type'      => 'wp_navigation',
			'post_status'    => 'any',
			'posts_per_page' => 5,
			'no_found_rows'  => true,
		)
	);

	foreach ( $menus as $menu ) {
		$before = (string) $menu->post_content;

		if ( false !== strpos( $before, '/reviews' ) ) {
			continue;
		}

		wp_update_post(
			array(
				'ID'           => $menu->ID,
				'post_content' => wp_slash(
					$before . sprintf(
						'<!-- wp:navigation-link {"label":%1$s,"url":%2$s,"kind":"custom"} /-->',
						wp_json_encode( __( 'Reviews', 'sri-videos' ) ),
						wp_json_encode( home_url( '/reviews/' ) )
					)
				),
			)
		);
	}
}

/**
 * Put the paid students button into a header that was edited before it existed.
 *
 * A template part is only read from the theme folder until somebody opens it in the
 * Site Editor - after that a copy lives in the database and the file is ignored. So
 * a site whose header has been touched would never see the new button.
 *
 * Only a saved header carrying the light/dark switch and no members block is
 * changed, and the button goes in right beside that switch.
 *
 * @return void
 */
function sri_videos_repair_header_members() {
	$parts = get_posts(
		array(
			'post_type'      => 'wp_template_part',
			'post_status'    => 'any',
			'posts_per_page' => 10,
			'no_found_rows'  => true,
		)
	);

	foreach ( $parts as $part ) {
		$before = (string) $part->post_content;

		if ( false === strpos( $before, 'wp:sri-videos/theme-toggle' )
			|| false !== strpos( $before, 'wp:sri-videos/members' ) ) {
			continue;
		}

		$after = str_replace(
			'<!-- wp:sri-videos/theme-toggle /-->',
			"<!-- wp:sri-videos/theme-toggle /-->\n\n<!-- wp:sri-videos/members /-->",
			$before
		);

		if ( $after !== $before ) {
			wp_update_post(
				array(
					'ID'           => $part->ID,
					'post_content' => wp_slash( $after ),
				)
			);
		}
	}
}

/**
 * Drop the "Home" link from the header menu.
 *
 * The site name sits beside it and already goes home, so the link was a duplicate.
 *
 * @return void
 */
function sri_videos_repair_navigation() {
	$menus = get_posts(
		array(
			'post_type'      => 'wp_navigation',
			'post_status'    => 'any',
			'posts_per_page' => 5,
			'no_found_rows'  => true,
		)
	);

	foreach ( $menus as $menu ) {
		$before = (string) $menu->post_content;

		/* Only a link whose label is exactly Home, so a page genuinely called
		   "Home Study" is left alone. */
		$after = preg_replace(
			'#<!--\s*wp:navigation-link\s*\{[^}]*"label":"Home"[^}]*\}\s*/-->\s*#',
			'',
			$before
		);

		if ( null !== $after && $after !== $before ) {
			wp_update_post(
				array(
					'ID'           => $menu->ID,
					'post_content' => wp_slash( $after ),
				)
			);
		}
	}
}
