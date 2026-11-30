<?php
/**
 * Title: Sign up strip
 * Slug: sri-videos/newsletter
 * Categories: sri-videos, call-to-action
 * Description: Dark strip inviting visitors to leave their email.
 * Keywords: newsletter, subscribe, email, sign up
 * Viewport Width: 1400
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:cover {"dimRatio":60,"overlayColor":"ink","isUserOverlayColor":true,"minHeight":320,"className":"newsletter","layout":{"type":"constrained"}} -->
<div class="wp-block-cover newsletter" style="min-height:320px"><span aria-hidden="true" class="wp-block-cover__background has-ink-background-color has-background-dim-60 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:group {"className":"newsletter-inner","layout":{"type":"constrained"}} -->
<div class="wp-block-group newsletter-inner"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center"><?php echo esc_html_x( 'Get told when a new class goes up', 'newsletter heading', 'sri-videos' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><?php echo esc_html_x( 'New video alerts, free model papers and revision tips before every term test — straight to your inbox.', 'newsletter text', 'sri-videos' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"align":"center","className":"form-note"} -->
<p class="has-text-align-center form-note"><?php echo esc_html_x( 'Add your sign up form here with any form plugin.', 'newsletter placeholder', 'sri-videos' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div></div>
<!-- /wp:cover -->
