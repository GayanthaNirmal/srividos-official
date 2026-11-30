<?php
/**
 * Title: Reviews page
 * Slug: sri-videos/reviews-page
 * Categories: sri-videos, text
 * Description: A heading, the review cards, a marquee and the form to leave one.
 * Keywords: reviews, testimonials, ratings, feedback
 * Block Types: core/post-content
 * Viewport Width: 1400
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"section","layout":{"type":"default"}} -->
<div class="wp-block-group section"><!-- wp:group {"className":"section-head reveal","layout":{"type":"constrained"}} -->
<div class="wp-block-group section-head reveal"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center"><?php echo esc_html_x( 'What students say', 'reviews heading', 'sri-videos' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><?php echo esc_html_x( 'Reviews from students following the classes. Every one is read before it goes up.', 'reviews text', 'sri-videos' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:sri-videos/review-grid {"count":9,"columns":3} /--></div>
<!-- /wp:group -->

<!-- wp:group {"className":"section section--tight","layout":{"type":"default"}} -->
<div class="wp-block-group section section--tight"><!-- wp:sri-videos/review-marquee {"count":12,"rows":2} /--></div>
<!-- /wp:group -->

<!-- wp:group {"className":"section section--tight","layout":{"type":"constrained"}} -->
<div class="wp-block-group section section--tight"><!-- wp:sri-videos/review-form /--></div>
<!-- /wp:group -->
