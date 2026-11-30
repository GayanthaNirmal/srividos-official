<?php
/**
 * Videos → Settings.
 *
 * The one price, which payment methods are live, and the
 * switches for the age gate, media protection and the always-decline demo mode.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add the settings screen under the Videos menu.
 *
 * @return void
 */
function sri_videos_settings_menu() {
	add_submenu_page(
		'edit.php?post_type=' . SRI_VIDEOS_CPT,
		__( 'Settings', 'sri-videos' ),
		__( 'Settings', 'sri-videos' ),
		'manage_options',
		'sri-videos-settings',
		'sri_videos_settings_screen'
	);
}
add_action( 'admin_menu', 'sri_videos_settings_menu' );

/**
 * Save the settings.
 *
 * @return void
 */
function sri_videos_settings_save() {
	if ( empty( $_POST['sri_videos_settings_submit'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sri-videos' ) );
	}

	check_admin_referer( 'sri_videos_settings' );

	$in = wp_unslash( $_POST );

	$settings = array(
		'price'           => max( 0, (int) ( $in['price'] ?? 0 ) ),
		'was_price'       => max( 0, (int) ( $in['was_price'] ?? 0 ) ),
		'currency'        => sanitize_text_field( $in['currency'] ?? 'Rs.' ),
		'preview_ratio'   => min( 0.9, max( 0.1, (float) ( $in['preview_ratio'] ?? 0.4 ) ) ),
		'force_decline'   => ! empty( $in['force_decline'] ),
		'methods_card'    => ! empty( $in['methods_card'] ),
		'methods_ezcash'  => ! empty( $in['methods_ezcash'] ),
		'methods_bank'    => ! empty( $in['methods_bank'] ),
		'age_gate'        => ! empty( $in['age_gate'] ),
		'protect_media'   => ! empty( $in['protect_media'] ),
		'perks'           => sri_videos_lines_to_array( $in['perks'] ?? '' ),
	);

	update_option( SRI_VIDEOS_PREFIX . '_settings', $settings );

	wp_safe_redirect(
		add_query_arg(
			array( 'post_type' => SRI_VIDEOS_CPT, 'page' => 'sri-videos-settings', 'saved' => 1 ),
			admin_url( 'edit.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'sri_videos_settings_save' );

/**
 * The settings screen.
 *
 * @return void
 */
function sri_videos_settings_screen() {
	$s = sri_videos_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Sri-Videos settings', 'sri-videos' ); ?></h1>

		<?php if ( isset( $_GET['saved'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'sri-videos' ); ?></p></div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'sri_videos_settings' ); ?>

			<h2><?php esc_html_e( 'Price', 'sri-videos' ); ?></h2>
			<p class="description" style="max-width:44em"><?php esc_html_e( 'One payment opens every video on the site. There is no per-video price.', 'sri-videos' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sv-price"><?php esc_html_e( 'Price now', 'sri-videos' ); ?></label></th>
					<td><input name="price" id="sv-price" type="number" min="0" step="1" value="<?php echo esc_attr( $s['price'] ); ?>" class="small-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="sv-was"><?php esc_html_e( 'Old price (struck through)', 'sri-videos' ); ?></label></th>
					<td>
						<input name="was_price" id="sv-was" type="number" min="0" step="1" value="<?php echo esc_attr( $s['was_price'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Set the same as the price, or lower, to hide the crossed-out price.', 'sri-videos' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sv-currency"><?php esc_html_e( 'Currency', 'sri-videos' ); ?></label></th>
					<td><input name="currency" id="sv-currency" type="text" value="<?php echo esc_attr( $s['currency'] ); ?>" class="small-text"></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Free preview', 'sri-videos' ); ?></h2>
			<p class="description" style="max-width:44em">
				<?php esc_html_e( 'How many seconds of a paid class are given away is set on each video, under Access &amp; price. This is only the safety cap that keeps the unlock panel reachable on a very short clip.', 'sri-videos' ); ?>
			</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sv-ratio"><?php esc_html_e( 'Cap at this share of a short clip', 'sri-videos' ); ?></label></th>
					<td>
						<input name="preview_ratio" id="sv-ratio" type="number" min="0.1" max="0.9" step="0.05" value="<?php echo esc_attr( $s['preview_ratio'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Keeps the paywall visible when a clip is shorter than the preview asked for.', 'sri-videos' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Checkout', 'sri-videos' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Payment methods', 'sri-videos' ); ?></th>
					<td>
						<label><input type="checkbox" name="methods_card" value="1" <?php checked( $s['methods_card'] ); ?>> <?php esc_html_e( 'Card payment', 'sri-videos' ); ?></label><br>
						<label><input type="checkbox" name="methods_ezcash" value="1" <?php checked( $s['methods_ezcash'] ); ?>> <?php esc_html_e( 'eZ Cash / mCash', 'sri-videos' ); ?></label><br>
						<label><input type="checkbox" name="methods_bank" value="1" <?php checked( $s['methods_bank'] ); ?>> <?php esc_html_e( 'Bank deposit', 'sri-videos' ); ?></label>
						<p class="description"><?php esc_html_e( 'Unticked methods show as "temporarily unavailable" at checkout.', 'sri-videos' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Demo mode', 'sri-videos' ); ?></th>
					<td>
						<label><input type="checkbox" name="force_decline" value="1" <?php checked( $s['force_decline'] ); ?>> <?php esc_html_e( 'Always decline the card at checkout', 'sri-videos' ); ?></label>
						<p class="description" style="max-width:44em">
							<?php esc_html_e( 'Requested by the client: whatever card is entered, the payment comes back declined and nothing is unlocked. The card the student typed is still recorded under Student Cards. Turn this off once a real access check is wired into sri_videos_pay().', 'sri-videos' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Unlock panel wording', 'sri-videos' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sv-perks"><?php esc_html_e( 'What is included', 'sri-videos' ); ?></label></th>
					<td>
						<textarea name="perks" id="sv-perks" rows="5" class="large-text code"><?php
							echo esc_textarea( implode( "\n", (array) $s['perks'] ) );
						?></textarea>
						<p class="description">
							<?php esc_html_e( 'One line per point. This is the ticked list beside the player on every video page.', 'sri-videos' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Front of site', 'sri-videos' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Age gate', 'sri-videos' ); ?></th>
					<td><label><input type="checkbox" name="age_gate" value="1" <?php checked( $s['age_gate'] ); ?>> <?php esc_html_e( 'Show the age notice before the site loads', 'sri-videos' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Media protection', 'sri-videos' ); ?></th>
					<td>
						<label><input type="checkbox" name="protect_media" value="1" <?php checked( $s['protect_media'] ); ?>> <?php esc_html_e( 'Block right-click, drag-save and save shortcuts on videos', 'sri-videos' ); ?></label>
						<p class="description"><?php esc_html_e( 'A deterrent only. Real protection is server side — see SECURITY.md in the theme.', 'sri-videos' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save settings', 'sri-videos' ), 'primary', 'sri_videos_settings_submit' ); ?>
		</form>
	</div>
	<?php
}
