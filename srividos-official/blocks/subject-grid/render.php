<?php
/**
 * Subject tiles.
 *
 * Laid out in three columns of two, with alternating tile heights, which is what
 * gives the block its staggered look. Subjects marked "featured" get the taller
 * tile with its blurb and button.
 *
 * @package SriVideos
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$sv_count = max( 1, min( 12, (int) $attributes['count'] ) );

/* Ordered by name so the tiles keep a stable, predictable order and a subject
   added today is not pushed off the end by older ones with more videos. */
$sv_terms = get_terms(
	array(
		'taxonomy'   => SRI_VIDEOS_TAX,
		'hide_empty' => ! empty( $attributes['hideEmpty'] ),
		'number'     => $sv_count,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);

if ( is_wp_error( $sv_terms ) || ! $sv_terms ) {
	$sv_notice = sri_videos_empty_notice( __( 'No subjects yet. Add one under Videos → Subjects, or type a subject while writing a video.', 'sri-videos' ) );

	if ( $sv_notice ) {
		printf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $sv_notice ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	return;
}

$sv_subjects = array_map( 'sri_videos_get_subject', $sv_terms );
$sv_subjects = array_values( array_filter( $sv_subjects ) );

$sv_columns = array( array(), array(), array() );

foreach ( $sv_subjects as $sv_index => $sv_subject ) {
	$sv_columns[ $sv_index % 3 ][] = $sv_subject;
}

$sv_letters = array( 'a', 'b', 'c' );

/* The columns are deliberately uneven - a and c have the taller tile at the
   bottom, b at the top. A featured subject carries a blurb and a button, so it
   has to sit in whichever slot is the tall one or its text overflows. */
$sv_tall_first = array( false, true, false );

foreach ( $sv_columns as $sv_i => $sv_column ) {
	if ( count( $sv_column ) < 2 ) {
		continue;
	}

	usort(
		$sv_column,
		static function ( $a, $b ) use ( $sv_i, $sv_tall_first ) {
			if ( $a['featured'] === $b['featured'] ) {
				return 0;
			}

			$a_first = $sv_tall_first[ $sv_i ] ? $a['featured'] : $b['featured'];

			return $a_first ? -1 : 1;
		}
	);

	$sv_columns[ $sv_i ] = $sv_column;
}
$sv_button  = (string) $attributes['buttonLabel'];
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'bento' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php foreach ( $sv_columns as $sv_i => $sv_column ) : ?>
		<?php if ( ! $sv_column ) { continue; } ?>
		<div class="bento-col bento-col--<?php echo esc_attr( $sv_letters[ $sv_i ] ); ?>">
			<?php foreach ( $sv_column as $sv_subject ) : ?>
				<a class="tile reveal" href="<?php echo esc_url( $sv_subject['url'] ); ?>">
					<?php if ( $sv_subject['video'] ) : ?>
						<video muted loop playsinline preload="metadata" src="<?php echo esc_url( $sv_subject['video'] ); ?>#t=1"></video>
					<?php endif; ?>

					<span class="tile-count">
						<?php
						if ( '' !== $sv_subject['count_label'] ) {
							/* Typed on the subject screen - printed exactly as written, so
							   "24 classes" or "Coming soon" both work. */
							echo esc_html( $sv_subject['count_label'] );
						} else {
							printf(
								/* translators: %s: number of videos in this subject. */
								esc_html( _n( '%s video', '%s videos', $sv_subject['count'], 'sri-videos' ) ),
								esc_html( number_format_i18n( $sv_subject['count'] ) )
							);
						}
						?>
					</span>

					<span class="tile-inner">
						<h3><?php echo esc_html( $sv_subject['name'] ); ?></h3>
						<?php if ( $sv_subject['featured'] && $sv_subject['blurb'] ) : ?>
							<p><?php echo esc_html( $sv_subject['blurb'] ); ?></p>
						<?php endif; ?>
						<?php if ( $sv_subject['featured'] && $sv_button ) : ?>
							<span class="btn btn--light btn--sm"><?php echo esc_html( $sv_button ); ?></span>
						<?php endif; ?>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endforeach; ?>
</div>
