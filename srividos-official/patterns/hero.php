<?php
/**
 * Title: Hero
 * Slug: sri-videos/hero
 * Categories: sri-videos, banner
 * Description: Full width opening banner with a video or image behind it.
 * Keywords: hero, banner, cover, opening
 * Viewport Width: 1400
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:cover {"dimRatio":55,"overlayColor":"ink","isUserOverlayColor":true,"minHeight":560,"className":"hero","layout":{"type":"constrained"}} -->
<div class="wp-block-cover hero" style="min-height:560px"><span aria-hidden="true" class="wp-block-cover__background has-ink-background-color has-background-dim-60 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:group {"className":"hero-inner","layout":{"type":"constrained"}} -->
<div class="wp-block-group hero-inner"><!-- wp:heading {"textAlign":"center","level":1,"fontSize":"display"} -->
<h1 class="wp-block-heading has-text-align-center has-display-font-size"><?php echo esc_html_x( 'Sri-Videos Official', 'hero heading', 'sri-videos' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><?php echo esc_html_x( 'Full theory, revision and paper classes — recorded in the studio and uploaded the same day. Browse by subject, watch the free preview, and unlock everything whenever you are ready.', 'hero text', 'sri-videos' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"className":"btn btn--light"} -->
<div class="wp-block-button btn btn--light"><a class="wp-block-button__link wp-element-button" href="#lessons"><?php echo esc_html_x( 'Start Watching', 'hero button', 'sri-videos' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div></div>
<!-- /wp:cover -->
