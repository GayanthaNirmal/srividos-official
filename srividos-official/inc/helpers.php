<?php
/**
 * Small helpers shared across the theme.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cache busting version for a theme asset.
 *
 * Uses the file modification time while developing (SCRIPT_DEBUG or WP_DEBUG on) so
 * a hard refresh is never needed, and the theme version in production so browsers
 * and CDNs can cache the file for as long as they like.
 *
 * @param string $relative_path Path relative to the theme root, e.g. 'assets/css/theme.css'.
 * @return string Version string.
 */
function sri_videos_asset_version( $relative_path ) {
	$relative_path = ltrim( $relative_path, '/' );

	$developing = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG )
		|| ( defined( 'WP_DEBUG' ) && WP_DEBUG );

	if ( $developing ) {
		$file = SRI_VIDEOS_DIR . '/' . $relative_path;

		if ( file_exists( $file ) ) {
			return (string) filemtime( $file );
		}
	}

	return SRI_VIDEOS_VERSION;
}

/**
 * Full URL of a theme asset.
 *
 * @param string $relative_path Path relative to the theme root.
 * @return string Absolute URL.
 */
function sri_videos_asset_uri( $relative_path ) {
	return SRI_VIDEOS_URI . '/' . ltrim( $relative_path, '/' );
}

/**
 * Update a single theme option.
 *
 * @param string $key   Option key.
 * @param mixed  $value New value.
 * @return bool True when the option was written.
 */
function sri_videos_update_option( $key, $value ) {
	$options = get_option( SRI_VIDEOS_PREFIX . '_settings', array() );

	if ( ! is_array( $options ) ) {
		$options = array();
	}

	$options[ $key ] = $value;

	return update_option( SRI_VIDEOS_PREFIX . '_settings', $options );
}

/**
 * Turn a textarea of one-per-line values into a clean array.
 *
 * @param string $value Raw textarea contents.
 * @param int    $max   Most lines to keep.
 * @return string[]
 */
function sri_videos_lines_to_array( $value, $max = 12 ) {
	$lines = preg_split( '/\R/', (string) $value );
	$clean = array();

	foreach ( (array) $lines as $line ) {
		$line = sanitize_text_field( trim( (string) $line ) );

		if ( '' !== $line ) {
			$clean[] = $line;
		}
	}

	return array_slice( $clean, 0, $max );
}

/**
 * Format an amount the way the site shows prices, e.g. "Rs. 1,999".
 *
 * @param int|float $amount         Amount in rupees.
 * @param bool      $force_decimals Always show two decimals, e.g. "Rs. 99.00".
 * @return string Formatted price, safe to echo after escaping.
 */
function sri_videos_price( $amount, $force_decimals = false ) {
	$settings = sri_videos_settings();
	$currency = (string) $settings['currency'];
	$amount   = is_numeric( $amount ) ? (float) $amount : 0;
	$decimals = ( $force_decimals || floor( $amount ) !== $amount ) ? 2 : 0;

	return trim( $currency . ' ' . number_format_i18n( $amount, $decimals ) );
}
