<?php
/**
 * Videos → Demo content.
 *
 * Lets an administrator run the importer again or undo it. Every action is behind a
 * capability check and a nonce, and the reset asks for confirmation first.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add the screen under the Videos menu.
 *
 * @return void
 */
function sri_videos_demo_menu() {
	add_submenu_page(
		'edit.php?post_type=' . SRI_VIDEOS_CPT,
		__( 'Demo content', 'sri-videos' ),
		__( 'Demo content', 'sri-videos' ),
		'edit_theme_options',
		'sri-videos-demo',
		'sri_videos_demo_screen'
	);
}
add_action( 'admin_menu', 'sri_videos_demo_menu' );

/**
 * Handle the import and reset buttons.
 *
 * @return void
 */
function sri_videos_demo_actions() {
	if ( empty( $_POST['sri_videos_demo_action'] ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sri-videos' ) );
	}

	check_admin_referer( 'sri_videos_demo' );

	$action = sanitize_key( wp_unslash( $_POST['sri_videos_demo_action'] ) );

	if ( 'import' === $action ) {
		$report = sri_videos_import_demo();
		set_transient( 'sri_videos_demo_report', $report, MINUTE_IN_SECONDS * 5 );
	}

	if ( 'reset' === $action ) {
		$report = sri_videos_reset_demo();
		set_transient( 'sri_videos_demo_reset', $report, MINUTE_IN_SECONDS * 5 );
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'post_type' => SRI_VIDEOS_CPT,
				'page'      => 'sri-videos-demo',
				'done'      => $action,
			),
			admin_url( 'edit.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'sri_videos_demo_actions' );

/**
 * The screen itself.
 *
 * @return void
 */
function sri_videos_demo_screen() {
	$installed = get_option( SRI_VIDEOS_DEMO_OPTION );
	$done      = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Demo content', 'sri-videos' ); ?></h1>

		<?php if ( 'import' === $done ) : ?>
			<?php $report = get_transient( 'sri_videos_demo_report' ); ?>
			<div class="notice notice-success">
				<p>
					<?php
					if ( is_array( $report ) ) {
						printf(
							/* translators: 1: videos, 2: subjects, 3: pages, 4: media files, 5: reviews, 6: comments. */
							esc_html__( 'Installed %1$d videos, %2$d subjects, %3$d pages, %4$d video files, %5$d reviews and %6$d comments.', 'sri-videos' ),
							(int) $report['videos'],
							(int) $report['subjects'],
							(int) $report['pages'],
							(int) $report['media'],
							isset( $report['reviews'] ) ? (int) $report['reviews'] : 0,
							isset( $report['comments'] ) ? (int) $report['comments'] : 0
						);
					} else {
						esc_html_e( 'Demo content installed.', 'sri-videos' );
					}
					?>
				</p>
				<?php if ( is_array( $report ) && ! empty( $report['errors'] ) ) : ?>
					<p><strong><?php esc_html_e( 'Some items were skipped:', 'sri-videos' ); ?></strong></p>
					<ul style="list-style:disc;margin-left:20px">
						<?php foreach ( $report['errors'] as $error ) : ?>
							<li><?php echo esc_html( $error ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php elseif ( 'reset' === $done ) : ?>
			<div class="notice notice-success">
				<p><?php esc_html_e( 'Demo content removed. Anything you wrote yourself was left alone.', 'sri-videos' ); ?></p>
			</div>
		<?php endif; ?>

		<p style="max-width:38em">
			<?php
			esc_html_e(
				'The demo fills the site with subjects, videos, the home page and the supporting pages so you can see the finished shape before writing your own. Everything it creates is marked, so removing it never touches content you added.',
				'sri-videos'
			);
			?>
		</p>

		<?php if ( $installed ) : ?>
			<p>
				<em>
					<?php
					printf(
						/* translators: %s: date the demo was installed. */
						esc_html__( 'Installed on %s.', 'sri-videos' ),
						esc_html( mysql2date( get_option( 'date_format' ), $installed ) )
					);
					?>
				</em>
			</p>
		<?php endif; ?>

		<form method="post" style="margin-top:20px">
			<?php wp_nonce_field( 'sri_videos_demo' ); ?>

			<button type="submit" name="sri_videos_demo_action" value="import" class="button button-primary">
				<?php echo $installed
					? esc_html__( 'Add anything missing', 'sri-videos' )
					: esc_html__( 'Install demo content', 'sri-videos' ); ?>
			</button>

			<?php if ( $installed ) : ?>
				<button type="submit" name="sri_videos_demo_action" value="reset" class="button button-link-delete"
					onclick="return confirm('<?php echo esc_js( __( 'Remove every demo video, subject and page? Content you wrote yourself stays.', 'sri-videos' ) ); ?>')">
					<?php esc_html_e( 'Remove demo content', 'sri-videos' ); ?>
				</button>
			<?php endif; ?>
		</form>

	</div>
	<?php
}

/**
 * Point a new administrator at the site right after the theme is switched on.
 *
 * @return void
 */
function sri_videos_first_run_notice() {
	$report = get_transient( 'sri_videos_demo_report' );

	if ( ! $report || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	/* The demo screen reports the same numbers itself, so stay out of its way. */
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( $screen && false !== strpos( (string) $screen->id, 'sri-videos-demo' ) ) {
		return;
	}

	delete_transient( 'sri_videos_demo_report' );
	?>
	<div class="notice notice-success is-dismissible">
		<p>
			<strong><?php esc_html_e( 'Sri-Videos is ready.', 'sri-videos' ); ?></strong>
			<?php
			printf(
				/* translators: 1: videos, 2: subjects. */
				esc_html__( 'The demo installed %1$d videos across %2$d subjects, built the home page and set it as the front page.', 'sri-videos' ),
				(int) $report['videos'],
				(int) $report['subjects']
			);
			?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View the site', 'sri-videos' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . SRI_VIDEOS_CPT ) ); ?>"><?php esc_html_e( 'Manage videos', 'sri-videos' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>"><?php esc_html_e( 'Edit the design', 'sri-videos' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'sri_videos_first_run_notice' );
