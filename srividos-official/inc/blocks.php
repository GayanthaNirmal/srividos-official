<?php
/**
 * Block registration and the markup helpers the blocks share.
 *
 * Every block is server rendered from a render.php next to its block.json, so the
 * markup lives in one place and a saved page never goes stale when a video is
 * renamed, re-priced or unpublished.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register every block in the blocks/ folder.
 *
 * @return void
 */
function sri_videos_register_blocks() {
	$blocks = array(
		'lesson-grid',
		'subject-grid',
		'price',
		'player',
		'video-pills',
		'keypoints',
		'video-meta',
		'related',
		'search',
		'countdown',
		'theme-toggle',
		'menu-toggle',
		'review-grid',
		'review-marquee',
		'review-form',
		'members',
	);

	foreach ( $blocks as $block ) {
		$path = SRI_VIDEOS_DIR . '/blocks/' . $block;

		if ( file_exists( $path . '/block.json' ) ) {
			register_block_type( $path );
		}
	}
}
add_action( 'init', 'sri_videos_register_blocks' );

/**
 * The editor script shared by every block.
 *
 * Registered by hand rather than through block.json so every block reuses one
 * file and one HTTP request.
 *
 * @return void
 */
function sri_videos_register_block_editor_script() {
	wp_register_script(
		'sri-videos-blocks',
		sri_videos_asset_uri( 'assets/js/blocks.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-server-side-render', 'wp-data' ),
		sri_videos_asset_version( 'assets/js/blocks.js' ),
		true
	);

	wp_set_script_translations( 'sri-videos-blocks', 'sri-videos', SRI_VIDEOS_DIR . '/languages' );
}
add_action( 'init', 'sri_videos_register_block_editor_script', 5 );

/**
 * Order a video grid by rank, then by date.
 *
 * A rank of 0 means nobody has ranked that video, so those sort after the ranked
 * ones rather than in front of them - which is what plain "menu_order ASC" would do.
 * Within the unranked run it is newest first, so a class added today appears at the
 * top of it on its own.
 *
 * @param string   $orderby Existing ORDER BY clause.
 * @param WP_Query $query   The query being built.
 * @return string
 */
function sri_videos_ranked_orderby( $orderby, $query ) {
	if ( ! $query->get( 'sri_videos_ranked' ) ) {
		return $orderby;
	}

	global $wpdb;

	return "CASE WHEN {$wpdb->posts}.menu_order = 0 THEN 1 ELSE 0 END ASC, {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_date DESC";
}
add_filter( 'posts_orderby', 'sri_videos_ranked_orderby', 10, 2 );

/* -------------------------------------------------------------------------
 * Shared markup
 * ---------------------------------------------------------------- */

/**
 * An inline icon from the theme set.
 *
 * @param string $name Icon name.
 * @return string SVG markup, already safe to print.
 */
function sri_videos_icon( $name ) {
	$icons = array(
		'play'   => '<path d="M8 5.5v13l11-6.5-11-6.5z" fill="currentColor"/>',
		'lock'   => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/>',
		'heart'  => '<path d="M12 20s-7-4.4-7-9.3A3.9 3.9 0 0 1 12 8a3.9 3.9 0 0 1 7 2.7C19 15.6 12 20 12 20z"/>',
		'check'  => '<path d="M5 12.5l4.5 4.5L19 7"/>',
		'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
		'clock'  => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		'eye'    => '<path d="M2.5 12S6 6.5 12 6.5 21.5 12 21.5 12 18 17.5 12 17.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.6"/>',
		'file'   => '<path d="M14 3.5H7.5v17h9V6l-2.5-2.5z"/><path d="M14 3.5V6h2.5"/>',
		'device' => '<rect x="3" y="5" width="13" height="10" rx="1.5"/><rect x="17" y="9" width="4" height="10" rx="1"/>',
		'repeat' => '<path d="M4 11a7 7 0 0 1 12-4.9M20 13a7 7 0 0 1-12 4.9"/><path d="M16 3v3.5h-3.5M8 21v-3.5h3.5"/>',
		'video'  => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10.5l5-3v9l-5-3z"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	/* The icons are stroked; the one solid shape carries its own fill. */
	return sprintf(
		'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">%s</svg>',
		$icons[ $name ]
	);
}

/**
 * One video card, the same markup used by the grid, the related rail and search.
 *
 * @param WP_Post $post   Video post.
 * @param array   $args   Optional. 'reveal' => bool.
 * @return string HTML.
 */
function sri_videos_card_html( $post, $args = array() ) {
	$video = sri_videos_get_video( $post );

	if ( ! $video ) {
		return '';
	}

	$args   = wp_parse_args( $args, array( 'reveal' => true ) );
	$owned  = sri_videos_can_watch( $post );
	$poster = $video['thumbnail'];
	$clip   = $video['preview_url'];

	/* Badge: "Free" always wins, otherwise the editor's own badge text. */
	$badge = '';
	if ( $video['is_free'] ) {
		$badge = '<span class="badge badge--free">' . esc_html__( 'Free', 'sri-videos' ) . '</span>';
	} elseif ( $video['badge'] ) {
		$badge = '<span class="badge">' . esc_html( $video['badge'] ) . '</span>';
	}

	/* Status line. Paid and locked shows nothing, by design. */
	$status = '';
	if ( $video['is_free'] ) {
		$status = '<span class="card-price is-free">' . esc_html__( 'Free to watch', 'sri-videos' ) . '</span>';
	} elseif ( $owned ) {
		$status = '<span class="card-price is-free">' . esc_html__( 'Unlocked', 'sri-videos' ) . '</span>';
	}

	/* The thumbnail is the card picture. With a clip it is the poster - what is shown
	   until the clip plays on hover - and without one it is the picture itself. When
	   there is neither, a placeholder keeps the card looking deliberate instead of
	   leaving an empty grey square, so a video can be written before its thumbnail
	   and its file are ready. */
	if ( $poster ) {
		/* A thumbnail is a decision about what this card should look like, so it is
		   the whole card: no clip is put on the page at all, which is also what stops
		   it playing under the cursor. */
		$media = sprintf( '<img src="%s" alt="" loading="lazy" decoding="async">', esc_url( $poster ) );
	} elseif ( $clip ) {
		$media = sprintf(
			'<video muted playsinline preload="metadata" src="%s#t=1"></video>',
			esc_url( $clip )
		);
	} else {
		$media = '<span class="card-empty" aria-hidden="true">' . sri_videos_icon( 'video' ) . '</span>';
	}

	$sub = array_filter( array( $video['subject'] ? $video['subject']['name'] : '', $video['label'] ) );

	ob_start();
	?>
	<article class="card<?php echo $args['reveal'] ? ' reveal' : ''; ?>" data-id="<?php echo esc_attr( $video['id'] ); ?>">
		<a class="card-media" href="<?php echo esc_url( $video['permalink'] ); ?>">
			<?php echo $media; // phpcs:ignore WordPress.Security.EscapeOutput -- built above from escaped parts. ?>
			<?php echo $badge; // phpcs:ignore WordPress.Security.EscapeOutput -- built above from escaped parts. ?>
			<span class="card-play"><span><?php echo sri_videos_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></span>
			<?php if ( $video['duration'] ) : ?>
				<span class="card-duration"><?php echo esc_html( $video['duration'] ); ?></span>
			<?php endif; ?>
		</a>

		<button class="fav" data-fav="<?php echo esc_attr( $video['id'] ); ?>" aria-label="<?php esc_attr_e( 'Save this video', 'sri-videos' ); ?>">
			<?php echo sri_videos_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>

		<div class="card-body">
			<div>
				<a class="card-title" href="<?php echo esc_url( $video['permalink'] ); ?>"><?php echo esc_html( $video['title'] ); ?></a>
				<?php if ( $sub ) : ?>
					<div class="card-sub"><?php echo esc_html( implode( ' · ', $sub ) ); ?></div>
				<?php endif; ?>
				<?php echo $status; // phpcs:ignore WordPress.Security.EscapeOutput -- built above from escaped parts. ?>
			</div>
			<a class="card-cta<?php echo ( $owned && ! $video['is_free'] ) ? ' is-unlocked' : ''; ?>"
				href="<?php echo esc_url( $video['permalink'] ); ?>"
				aria-label="<?php echo $owned ? esc_attr__( 'Watch now', 'sri-videos' ) : esc_attr__( 'Unlock to watch', 'sri-videos' ); ?>">
				<?php echo sri_videos_icon( $owned ? 'play' : 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</a>
		</div>
	</article>
	<?php
	return (string) ob_get_clean();
}

/**
 * Message shown inside a block when there is nothing to list yet.
 *
 * Only editors see it - visitors get an empty section rather than an instruction.
 *
 * @param string $message What to add.
 * @return string HTML or empty string.
 */
function sri_videos_empty_notice( $message ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return '';
	}

	return '<p class="sv-empty">' . esc_html( $message ) . '</p>';
}
