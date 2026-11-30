<?php
/**
 * The age notice.
 *
 * A small script in the head applies a saved answer before the first paint, so the
 * site is never seen behind the gate. The gate markup itself is printed after the
 * body opens. Whether it shows at all is a setting.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the gate switched on?
 *
 * @return bool
 */
function sri_videos_age_gate_on() {
	$settings = sri_videos_settings();

	return ! empty( $settings['age_gate'] );
}

/**
 * Apply the saved answer before the page paints.
 *
 * @return void
 */
function sri_videos_age_gate_head() {
	if ( ! sri_videos_age_gate_on() ) {
		return;
	}
	?>
	<script>
		try {
			if ( JSON.parse( localStorage.getItem( 'srividos:age' ) ) === 'ok' ) {
				document.documentElement.setAttribute( 'data-age', 'ok' );
			}
		} catch ( e ) {}
	</script>
	<?php
}
add_action( 'wp_head', 'sri_videos_age_gate_head', 2 );

/**
 * Print the gate just inside the body.
 *
 * @return void
 */
function sri_videos_age_gate_markup() {
	if ( ! sri_videos_age_gate_on() ) {
		return;
	}
	?>
	<div class="age-gate" data-age-gate role="dialog" aria-modal="true" aria-labelledby="sv-age-q">
		<div class="age-card" data-age-card>
			<span class="brand"><?php bloginfo( 'name' ); ?></span>
			<h2 id="sv-age-q"><?php esc_html_e( 'Notice to Users', 'sri-videos' ); ?></h2>
			<p>
				<?php
				esc_html_e(
					'This website contains age-restricted materials including nudity and explicit depictions of sexual activity. By entering, you affirm that you are at least 18 years of age or the age of majority in the jurisdiction you are accessing the website from and you consent to viewing sexually explicit content.',
					'sri-videos'
				);
				?>
			</p>
			<div class="age-actions">
				<button class="btn btn--dark" data-age-yes><?php esc_html_e( 'Yes, I am 18 or older', 'sri-videos' ); ?></button>
				<button class="btn btn--outline" data-age-no><?php esc_html_e( 'No, I am under 18', 'sri-videos' ); ?></button>
			</div>
			<p class="demo-note"><?php esc_html_e( 'Your answer is remembered on this device only.', 'sri-videos' ); ?></p>
		</div>
	</div>
	<?php
}
add_action( 'wp_body_open', 'sri_videos_age_gate_markup' );
