<?php
/**
 * Reviews sliding past.
 *
 * The list is printed twice inside each row so the animation can loop without a
 * visible jump, and it pauses on hover and for anyone who has asked for less
 * movement.
 *
 * @package SriVideos
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$sv_count   = max( 2, min( 30, (int) $attributes['count'] ) );
$sv_rows    = max( 1, min( 3, (int) $attributes['rows'] ) );
$sv_speed   = max( 12, min( 200, (int) $attributes['speed'] ) );
$sv_reviews = sri_videos_get_reviews( $sv_count, (int) $attributes['minRating'] );

if ( count( $sv_reviews ) < 2 ) {
	$sv_notice = sri_videos_empty_notice( __( 'The marquee needs at least two approved reviews.', 'sri-videos' ) );

	if ( $sv_notice ) {
		printf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $sv_notice ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	return;
}

/* Split the reviews between the rows so each row shows different ones. */
$sv_lanes = array_fill( 0, $sv_rows, array() );

foreach ( $sv_reviews as $sv_index => $sv_post ) {
	$sv_lanes[ $sv_index % $sv_rows ][] = $sv_post;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'review-marquee' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php foreach ( $sv_lanes as $sv_lane_index => $sv_lane ) : ?>
		<?php if ( ! $sv_lane ) { continue; } ?>
		<div class="marquee-row<?php echo ( $sv_lane_index % 2 ) ? ' is-reverse' : ''; ?>"
			style="--sv-marquee-speed:<?php echo esc_attr( $sv_speed ); ?>s">
			<div class="marquee-track">
				<?php for ( $sv_pass = 0; $sv_pass < 2; $sv_pass++ ) : ?>
					<?php foreach ( $sv_lane as $sv_post ) : ?>
						<?php $sv_review = sri_videos_get_review( $sv_post ); ?>
						<?php if ( ! $sv_review ) { continue; } ?>
						<article class="review-card is-compact" <?php echo $sv_pass ? 'aria-hidden="true"' : ''; ?>>
							<?php echo sri_videos_stars( $sv_review['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup. ?>
							<p class="review-text"><?php echo esc_html( wp_trim_words( $sv_review['text'], 26 ) ); ?></p>
							<footer class="review-who">
								<?php if ( $sv_review['avatar'] ) : ?>
									<img class="review-avatar" src="<?php echo esc_url( $sv_review['avatar'] ); ?>" alt="" loading="lazy" decoding="async">
								<?php else : ?>
									<span class="review-avatar is-letter"><?php echo esc_html( $sv_review['letter'] ); ?></span>
								<?php endif; ?>
								<span class="review-name"><b><?php echo esc_html( $sv_review['name'] ); ?></b></span>
							</footer>
						</article>
					<?php endforeach; ?>
				<?php endfor; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
