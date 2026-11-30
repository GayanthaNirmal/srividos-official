<?php
/**
 * Search engines and link previews.
 *
 * Enough to make a shared video link look right in WhatsApp, Facebook and Google.
 * If the site later installs Yoast or Rank Math, those plugins print their own tags
 * and this file steps aside.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is a dedicated SEO plugin already handling this?
 *
 * @return bool
 */
function sri_videos_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' )
		|| class_exists( 'RankMath' )
		|| defined( 'AIOSEO_VERSION' )
		|| defined( 'SEOPRESS_VERSION' );
}

/**
 * Print the meta description and the sharing tags.
 *
 * @return void
 */
function sri_videos_meta_tags() {
	if ( sri_videos_seo_plugin_active() ) {
		return;
	}

	$title       = '';
	$description = '';
	$image       = '';
	$type        = 'website';

	if ( is_singular( SRI_VIDEOS_CPT ) ) {
		$post = get_post();

		$title       = get_the_title( $post );
		$description = sri_videos_shorten( get_the_excerpt( $post ) );
		$image       = get_the_post_thumbnail_url( $post, 'sri-videos-wide' );
		$type        = 'video.other';
	} elseif ( is_singular() ) {
		$post = get_post();

		$title       = get_the_title( $post );
		$description = sri_videos_shorten( get_the_excerpt( $post ) );
		$image       = get_the_post_thumbnail_url( $post, 'sri-videos-wide' );
		$type        = 'article';
	} elseif ( is_tax( SRI_VIDEOS_TAX ) ) {
		$term = get_queried_object();

		if ( $term instanceof WP_Term ) {
			$title       = $term->name;
			$description = sri_videos_shorten( (string) $term->description );
		}
	} elseif ( is_front_page() ) {
		$title       = get_bloginfo( 'name' );
		$description = sri_videos_shorten( (string) get_bloginfo( 'description' ) );
	}

	if ( ! $title ) {
		return;
	}

	if ( $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}

	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $type ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( sri_videos_current_url() ) );

	if ( $description ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
	}

	if ( $image ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	} else {
		echo '<meta name="twitter:card" content="summary">' . "\n";
	}
}
add_action( 'wp_head', 'sri_videos_meta_tags', 5 );

/**
 * Structured data for a single video, so Google can show it as a video result.
 *
 * Only the fields that are actually filled in are included - an incomplete schema is
 * worse than none.
 *
 * @return void
 */
function sri_videos_video_schema() {
	if ( ! is_singular( SRI_VIDEOS_CPT ) || sri_videos_seo_plugin_active() ) {
		return;
	}

	$post  = get_post();
	$video = sri_videos_get_video( $post );

	if ( ! $video ) {
		return;
	}

	$schema = array(
		'@context'     => 'https://schema.org',
		'@type'        => 'VideoObject',
		'name'         => $video['title'],
		'description'  => sri_videos_shorten( $video['excerpt'] ),
		'uploadDate'   => get_the_date( 'c', $post ),
		'url'          => $video['permalink'],
		'isAccessibleForFree' => $video['is_free'],
	);

	if ( $video['thumbnail'] ) {
		$schema['thumbnailUrl'] = $video['thumbnail'];
	}

	if ( $video['teacher'] ) {
		$schema['author'] = array(
			'@type' => 'Person',
			'name'  => $video['teacher'],
		);
	}

	$duration = sri_videos_iso_duration( $video['duration'] );

	if ( $duration ) {
		$schema['duration'] = $duration;
	}

	printf(
		'<script type="application/ld+json">%s</script>' . "\n",
		wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
	);
}
add_action( 'wp_head', 'sri_videos_video_schema', 6 );

/**
 * Turn "1:12:40" into the ISO 8601 duration Google expects.
 *
 * @param string $duration Human duration.
 * @return string ISO duration, or an empty string when it cannot be read.
 */
function sri_videos_iso_duration( $duration ) {
	$duration = trim( (string) $duration );

	if ( ! preg_match( '/^(\d{1,2}:)?\d{1,2}:\d{2}$/', $duration ) ) {
		return '';
	}

	$parts = array_map( 'intval', explode( ':', $duration ) );

	if ( 2 === count( $parts ) ) {
		array_unshift( $parts, 0 );
	}

	list( $hours, $minutes, $seconds ) = $parts;

	$iso = 'PT';
	$iso .= $hours ? $hours . 'H' : '';
	$iso .= $minutes ? $minutes . 'M' : '';
	$iso .= $seconds ? $seconds . 'S' : '';

	return ( 'PT' === $iso ) ? '' : $iso;
}

/**
 * Trim text to a length that survives a link preview.
 *
 * @param string $text Text.
 * @return string
 */
function sri_videos_shorten( $text ) {
	$text = wp_strip_all_tags( (string) $text );
	$text = preg_replace( '/\s+/', ' ', $text );

	return trim( wp_html_excerpt( (string) $text, 155, '…' ) );
}

/**
 * The URL of the page being viewed.
 *
 * @return string
 */
function sri_videos_current_url() {
	if ( is_singular() ) {
		return (string) get_permalink();
	}

	if ( is_tax() || is_category() || is_tag() ) {
		$link = get_term_link( get_queried_object() );

		return is_wp_error( $link ) ? home_url( '/' ) : $link;
	}

	if ( is_post_type_archive( SRI_VIDEOS_CPT ) ) {
		return (string) get_post_type_archive_link( SRI_VIDEOS_CPT );
	}

	return home_url( '/' );
}
