<?php
/**
 * Video player with the preview gate.
 *
 * A visitor without access is never sent the full file: the src printed below is
 * the preview, and the full URL is only fetched after the server has confirmed
 * access. The JavaScript timer is a convenience, not the lock.
 *
 * @package SriVideos
 *
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$sv_post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
$sv_post    = get_post( $sv_post_id );

if ( ! $sv_post || SRI_VIDEOS_CPT !== $sv_post->post_type ) {
	return;
}

$sv_video = sri_videos_get_video( $sv_post );
$sv_can   = sri_videos_can_watch( $sv_post );
$sv_src   = sri_videos_playable_url( $sv_post );
$sv_free  = $sv_video['is_free'];
$sv_limit = sri_videos_preview_seconds( $sv_post );
$sv_ratio = (float) sri_videos_settings()['preview_ratio'];
$sv_thumb = $sv_video['thumbnail'];
$sv_gated = ( ! $sv_free && ! $sv_can );

/* Free preview set to nought: there is nothing to play here and no address to
   print. The player is still drawn - the thumbnail behind the unlock panel - but
   it holds no file, so there is nothing for a browser to fetch or a script to
   start. */
$sv_locked = ( $sv_gated && $sv_limit < 1 );

if ( ! $sv_src && ! $sv_locked ) {
	$sv_notice = sri_videos_empty_notice( __( 'No video file on this post yet. Add one in the Video files panel.', 'sri-videos' ) );

	if ( $sv_notice ) {
		printf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $sv_notice ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	return;
}
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="player"
		data-player-wrap
		data-gated="<?php echo $sv_gated ? '1' : '0'; ?>"
		data-locked="<?php echo $sv_locked ? '1' : '0'; ?>"
		data-preview="<?php echo esc_attr( $sv_limit ); ?>"
		data-ratio="<?php echo esc_attr( $sv_ratio ); ?>"
		data-video="<?php echo esc_attr( $sv_post->ID ); ?>">

		<video data-player playsinline controls preload="metadata"
			controlsList="nodownload noplaybackrate noremoteplayback"
			disablePictureInPicture disableRemotePlayback
			<?php echo $sv_thumb ? 'poster="' . esc_url( $sv_thumb ) . '"' : ''; ?>
			<?php echo $sv_src ? 'src="' . esc_url( $sv_src ) . '"' : ''; ?>></video>

		<?php if ( $sv_gated ) : ?>
			<?php if ( ! $sv_locked ) : ?>
				<div class="preview-chip is-on" data-preview-chip>
					<span class="dot"></span>
					<span data-preview-left>
						<?php
						printf(
							/* translators: %s: number of seconds. */
							esc_html__( 'Free preview - %ss', 'sri-videos' ),
							esc_html( $sv_limit )
						);
						?>
					</span>
				</div>
			<?php endif; ?>

			<div class="paywall<?php echo $sv_locked ? ' is-open' : ''; ?>" data-paywall>
				<div>
					<div class="lock"><?php echo sri_videos_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<h3 data-paywall-title><?php echo esc_html( $attributes['paywallTitle'] ); ?></h3>
					<p data-paywall-note>
						<?php
						if ( $sv_locked ) {
							/* There is no preview to have watched, so the editable
							   note - which talks about one - is not the right words. */
							esc_html_e( 'This class is for members. One payment opens it and every other video on the site.', 'sri-videos' );
						} else {
							/* The note is editable in the sidebar: %1$s is the preview
							   length and %2$s the full duration. Replaced literally, not
							   through sprintf, so an editor may type a percent sign
							   without taking the page down on PHP 8. */
							echo esc_html(
								str_replace(
									array( '%1$s', '%2$s' ),
									array(
										$sv_limit . 's',
										$sv_video['duration'] ? $sv_video['duration'] : __( 'full', 'sri-videos' ),
									),
									(string) $attributes['paywallNote']
								)
							);
						}
						?>
					</p>
					<div class="price-line" data-paywall-price>
						<?php
						$sv_settings = sri_videos_settings();
						echo esc_html( sri_videos_price( $sv_settings['price'] ) );
						if ( $sv_settings['was_price'] > $sv_settings['price'] ) {
							echo '<small>' . esc_html( sri_videos_price( $sv_settings['was_price'] ) ) . '</small>';
						}
						?>
					</div>
					<div class="row">
						<button class="btn btn--light" data-paywall-buy><?php echo esc_html( $attributes['unlockLabel'] ); ?></button>
						<?php if ( ! $sv_locked ) : ?>
							<button class="btn btn--ghost" data-restart><?php echo esc_html( $attributes['replayLabel'] ); ?></button>
						<?php endif; ?>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<?php
	if ( ! empty( $attributes['showStats'] ) ) :
		$sv_extra = array_values( array_filter( array_map( 'strval', (array) $attributes['extraStats'] ) ) );
		$sv_marks = array( 'file', 'device', 'repeat', 'check' );
		?>
		<div class="player-under">
			<?php if ( ! empty( $attributes['showAdded'] ) ) : ?>
				<span class="stat">
					<?php echo sri_videos_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup. ?>
					<?php
					printf(
						/* translators: %s: human readable time difference, e.g. "3 days". */
						esc_html__( 'Added %s ago', 'sri-videos' ),
						esc_html( human_time_diff( (int) get_post_timestamp( $sv_post ) ) )
					);
					?>
				</span>
			<?php endif; ?>

			<?php if ( ! empty( $attributes['showTeacher'] ) && $sv_video['teacher'] ) : ?>
				<span class="stat">
					<?php echo sri_videos_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup. ?>
					<?php echo esc_html( $sv_video['teacher'] ); ?>
				</span>
			<?php endif; ?>

			<?php foreach ( $sv_extra as $sv_i => $sv_line ) : ?>
				<span class="stat<?php echo ( count( $sv_extra ) - 1 === $sv_i ) ? ' spacer' : ''; ?>">
					<?php echo sri_videos_icon( $sv_marks[ $sv_i % count( $sv_marks ) ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup. ?>
					<?php echo esc_html( $sv_line ); ?>
				</span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
