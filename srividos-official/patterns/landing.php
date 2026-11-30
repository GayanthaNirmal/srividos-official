<?php
/**
 * Title: Landing page
 * Slug: sri-videos/landing
 * Categories: sri-videos, featured
 * Description: The whole home page — hero, newest videos, subjects with the price band, a promo split and the sign up strip.
 * Keywords: home, landing, front page
 * Block Types: core/post-content
 * Viewport Width: 1400
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:pattern {"slug":"sri-videos/hero"} /-->

<!-- wp:group {"className":"section","anchor":"lessons","layout":{"type":"default"}} -->
<div class="wp-block-group section" id="lessons"><!-- wp:group {"className":"section-head reveal","layout":{"type":"constrained"}} -->
<div class="wp-block-group section-head reveal"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center"><?php echo esc_html_x( 'New Videos', 'section heading', 'sri-videos' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><?php echo esc_html_x( 'The latest classes on the site — every subject includes a free preview before you pay.', 'section text', 'sri-videos' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:sri-videos/lesson-grid {"count":16,"columns":4,"slider":true,"showAll":true} /--></div>
<!-- /wp:group -->

<!-- wp:group {"className":"section section--tight","anchor":"subjects","layout":{"type":"default"}} -->
<div class="wp-block-group section section--tight" id="subjects"><!-- wp:group {"className":"section-head reveal","layout":{"type":"constrained"}} -->
<div class="wp-block-group section-head reveal"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center"><?php echo esc_html_x( 'Browse by Subject', 'section heading', 'sri-videos' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><?php echo esc_html_x( 'Pick your subject and the class starts playing — free videos open straight away, everything else after one unlock.', 'section text', 'sri-videos' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"sri-videos/access-band"} /-->

<!-- wp:sri-videos/subject-grid /--></div>
<!-- /wp:group -->

<!-- wp:group {"className":"promo","anchor":"about","layout":{"type":"default"}} -->
<div class="wp-block-group promo" id="about"><!-- wp:cover {"dimRatio":0,"overlayColor":"tile","isUserOverlayColor":true,"minHeight":380,"className":"promo-media reveal","layout":{"type":"constrained"}} -->
<div class="wp-block-cover promo-media reveal" style="min-height:380px"><span aria-hidden="true" class="wp-block-cover__background has-tile-background-color has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"></div></div>
<!-- /wp:cover -->

<!-- wp:group {"className":"reveal","layout":{"type":"default"}} -->
<div class="wp-block-group reveal"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html_x( 'Watch the Classes From Anywhere', 'promo heading', 'sri-videos' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'No traffic, no crowded hall, no missed class. Every lesson is recorded and uploaded the same evening — rewind, re-watch and revise as many times as you like on your phone, tablet or laptop.', 'promo text', 'sri-videos' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"kicker"} -->
<p class="kicker"><?php echo esc_html_x( 'Save on every class right now', 'promo kicker', 'sri-videos' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"big","layout":{"type":"default"}} -->
<div class="wp-block-group big"><!-- wp:sri-videos/price {"kind":"price","showWas":false,"inline":true,"decimals":true} /--></div>
<!-- /wp:group -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"btn btn--dark"} -->
<div class="wp-block-button btn btn--dark"><a class="wp-block-button__link wp-element-button" href="#subjects"><?php echo esc_html_x( 'See the subjects', 'promo button', 'sri-videos' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<?php echo sri_videos_home_reviews_markup(); // phpcs:ignore WordPress.Security.EscapeOutput -- block markup, escaped where it is built. ?>

<!-- wp:pattern {"slug":"sri-videos/newsletter"} /-->
