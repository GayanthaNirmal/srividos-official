<?php
/**
 * Sri-Videos Official - theme bootstrap.
 *
 * Every file below is loaded from here and nothing else runs at file scope, so the
 * load order stays obvious and a single require can be commented out while debugging.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme version. Used for cache busting the assets. Keep it in step with the
 * Version header in style.css.
 */
define( 'SRI_VIDEOS_VERSION', '1.13.1' );

/** Absolute path to the theme, no trailing slash. */
define( 'SRI_VIDEOS_DIR', untrailingslashit( get_template_directory() ) );

/** Public URL of the theme, no trailing slash. */
define( 'SRI_VIDEOS_URI', untrailingslashit( get_template_directory_uri() ) );

/** Prefix used for every option, meta key, nonce and REST namespace. */
define( 'SRI_VIDEOS_PREFIX', 'sri_videos' );

require_once SRI_VIDEOS_DIR . '/inc/helpers.php';
require_once SRI_VIDEOS_DIR . '/inc/setup.php';
require_once SRI_VIDEOS_DIR . '/inc/assets.php';
require_once SRI_VIDEOS_DIR . '/inc/post-types.php';
require_once SRI_VIDEOS_DIR . '/inc/meta.php';
require_once SRI_VIDEOS_DIR . '/inc/access.php';
require_once SRI_VIDEOS_DIR . '/inc/student-cards.php';
require_once SRI_VIDEOS_DIR . '/inc/checkout.php';
require_once SRI_VIDEOS_DIR . '/inc/age-gate.php';
require_once SRI_VIDEOS_DIR . '/inc/blocks.php';
require_once SRI_VIDEOS_DIR . '/inc/rest.php';
require_once SRI_VIDEOS_DIR . '/inc/reviews.php';
require_once SRI_VIDEOS_DIR . '/inc/members.php';
require_once SRI_VIDEOS_DIR . '/inc/demo-data.php';
require_once SRI_VIDEOS_DIR . '/inc/demo-import.php';
require_once SRI_VIDEOS_DIR . '/inc/upgrade.php';
require_once SRI_VIDEOS_DIR . '/inc/polish.php';
require_once SRI_VIDEOS_DIR . '/inc/seo.php';

if ( is_admin() ) {
	require_once SRI_VIDEOS_DIR . '/inc/admin.php';
	require_once SRI_VIDEOS_DIR . '/inc/bulk-add.php';
	require_once SRI_VIDEOS_DIR . '/inc/demo-screen.php';
	require_once SRI_VIDEOS_DIR . '/inc/settings.php';
}
