<?php
/**
 * Title: All access price band
 * Slug: sri-videos/access-band
 * Categories: sri-videos, call-to-action
 * Description: States that one payment opens the whole library, with the price and a button.
 * Keywords: price, unlock, access, offer
 * Viewport Width: 1400
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"access-band","layout":{"type":"default"}} -->
<div class="wp-block-group access-band"><!-- wp:group {"className":"access-copy","layout":{"type":"default"}} -->
<div class="wp-block-group access-copy"><!-- wp:paragraph {"className":"access-kicker"} -->
<p class="access-kicker"><?php echo esc_html_x( 'One payment · every subject', 'access band kicker', 'sri-videos' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Unlock all videos, not one subject', 'access band heading', 'sri-videos' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'There is no separate price for each subject or each class. A single payment opens every video on the site, and you can re-watch them as many times as you like.', 'access band text', 'sri-videos' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"access-buy","layout":{"type":"default"}} -->
<div class="wp-block-group access-buy"><!-- wp:sri-videos/price {"kind":"price","showWas":true} /-->

<!-- wp:paragraph {"className":"access-note"} -->
<p class="access-note"><?php echo esc_html_x( 'one time payment · all subjects', 'access band note', 'sri-videos' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"btn btn--dark"} -->
<div class="wp-block-button btn btn--dark"><a class="wp-block-button__link wp-element-button" href="#lessons"><?php echo esc_html_x( 'Unlock all videos', 'access band button', 'sri-videos' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
