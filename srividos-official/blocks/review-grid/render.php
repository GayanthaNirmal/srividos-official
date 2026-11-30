<?php
/**
 * Review cards.
 *
 * @package SriVideos
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$sv_count   = max( 1, min( 30, (int) $attributes['count'] ) );
$sv_columns = max( 1, min( 4, (int) $attributes['columns'] ) );
$sv_reviews = sri_videos_get_reviews( $sv_count, (int) $attributes['minRating'] );

if ( ! $sv_reviews ) {
	$sv_notice = sri_videos_empty_notice( __( 'No approved reviews yet. Add one under Videos → Reviews.', 'sri-videos' ) );

	if ( $sv_notice ) {
		printf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $sv_notice ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'review-grid' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	style="--sv-review-cols:<?php echo esc_attr( $sv_columns ); ?>">
	<?php foreach ( $sv_reviews as $sv_post ) : ?>
		<?php $sv_review = sri_videos_get_review( $sv_post ); ?>
		<?php if ( ! $sv_review ) { continue; } ?>
		<article class="review-card reveal">
			<?php echo sri_videos_stars( $sv_review['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup. ?>

			<p class="review-text"><?php echo esc_html( $sv_review['text'] ); ?></p>

			<footer class="review-who">
				<?php if ( $sv_review['avatar'] ) : ?>
					<img class="review-avatar" src="<?php echo esc_url( $sv_review['avatar'] ); ?>" alt="" loading="lazy" decoding="async">
				<?php else : ?>
					<span class="review-avatar is-letter"><?php echo esc_html( $sv_review['letter'] ); ?></span>
				<?php endif; ?>

				<span class="review-name">
					<b><?php echo esc_html( $sv_review['name'] ); ?></b>
					<?php if ( $sv_review['role'] ) : ?>
						<span><?php echo esc_html( $sv_review['role'] ); ?></span>
					<?php elseif ( ! empty( $attributes['showSource'] ) && $sv_review['source'] ) : ?>
						<span><?php echo esc_html( $sv_review['source'] ); ?></span>
					<?php endif; ?>
				</span>
			</footer>
		</article>
	<?php endforeach; ?>
</div>
