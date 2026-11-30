<?php
/**
 * The review form.
 *
 * Posts to the REST route, which holds the review for approval. Nothing written
 * here appears on the site until somebody has read it.
 *
 * @package SriVideos
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'review-form' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php if ( $attributes['heading'] ) : ?>
		<h3><?php echo esc_html( $attributes['heading'] ); ?></h3>
	<?php endif; ?>

	<?php if ( $attributes['intro'] ) : ?>
		<p class="review-form__intro"><?php echo esc_html( $attributes['intro'] ); ?></p>
	<?php endif; ?>

	<form data-review-form novalidate>
		<div class="field">
			<label id="sv-rating-label"><?php esc_html_e( 'Your rating', 'sri-videos' ); ?></label>
			<div class="star-pick" data-star-pick role="radiogroup" aria-labelledby="sv-rating-label">
				<?php for ( $sv_i = 1; $sv_i <= 5; $sv_i++ ) : ?>
					<button type="button"
						class="star-pick__star<?php echo ( $sv_i <= 5 ) ? ' is-on' : ''; ?>"
						data-value="<?php echo esc_attr( $sv_i ); ?>"
						role="radio"
						aria-checked="<?php echo ( 5 === $sv_i ) ? 'true' : 'false'; ?>"
						aria-label="<?php
							printf(
								/* translators: %d: star rating. */
								esc_attr( _n( '%d star', '%d stars', $sv_i, 'sri-videos' ) ),
								(int) $sv_i
							);
						?>">&#9733;</button>
				<?php endfor; ?>
			</div>
			<input type="hidden" data-review-rating value="5">
		</div>

		<div class="field" data-f="name">
			<label for="sv-review-name"><?php esc_html_e( 'Your name', 'sri-videos' ); ?></label>
			<input type="text" id="sv-review-name" data-review-name autocomplete="name" maxlength="80">
			<span class="err"><?php esc_html_e( 'Please add your name', 'sri-videos' ); ?></span>
		</div>

		<div class="field" data-f="text">
			<label for="sv-review-text"><?php esc_html_e( 'Your review', 'sri-videos' ); ?></label>
			<textarea id="sv-review-text" data-review-text rows="4" maxlength="1000"></textarea>
			<span class="err"><?php esc_html_e( 'Please write a few words', 'sri-videos' ); ?></span>
		</div>

		<div class="notice" data-review-notice></div>

		<button type="submit" class="btn btn--dark btn--block" data-review-submit>
			<?php echo esc_html( $attributes['buttonLabel'] ); ?>
		</button>
	</form>
</div>
