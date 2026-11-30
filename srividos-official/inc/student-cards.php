<?php
/**
 * Student card records.
 *
 * IMPORTANT - read before changing anything here.
 *
 * The cards this site accepts are printed by the institute itself. The number,
 * expiry and CVC are codes the institute assigned to each student; they are not
 * issued by any bank and are not linked to any real payment network. So this table
 * holds access codes, the same way a library system holds membership numbers, and
 * there is no PCI-DSS scope.
 *
 * If the site is ever changed to take genuine bank Visa/Mastercard cards, this must
 * be torn out: real card numbers may only pass through a PCI-compliant gateway and
 * a real CVC may never be stored at all, encrypted or not.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/** Bumped whenever the table shape changes, to trigger dbDelta. */
define( 'SRI_VIDEOS_CARDS_DB_VERSION', '1.0.0' );

/**
 * The card records table name.
 *
 * @return string
 */
function sri_videos_cards_table() {
	global $wpdb;

	return $wpdb->prefix . 'sri_videos_student_cards';
}

/**
 * Create or update the table when the stored version is behind.
 *
 * @return void
 */
function sri_videos_maybe_create_cards_table() {
	if ( get_option( 'sri_videos_cards_db_version' ) === SRI_VIDEOS_CARDS_DB_VERSION ) {
		return;
	}

	global $wpdb;

	$table   = sri_videos_cards_table();
	$collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		video_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		cardholder VARCHAR(190) NOT NULL DEFAULT '',
		card_number VARCHAR(40) NOT NULL DEFAULT '',
		card_last4 VARCHAR(4) NOT NULL DEFAULT '',
		card_brand VARCHAR(20) NOT NULL DEFAULT '',
		expiry VARCHAR(7) NOT NULL DEFAULT '',
		cvc VARCHAR(6) NOT NULL DEFAULT '',
		user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		ip VARCHAR(45) NOT NULL DEFAULT '',
		created DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY created (created)
	) {$collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	update_option( 'sri_videos_cards_db_version', SRI_VIDEOS_CARDS_DB_VERSION, false );
}
add_action( 'admin_init', 'sri_videos_maybe_create_cards_table' );

/**
 * Store one card submission.
 *
 * @param array $data Cleaned card fields.
 * @return int|false Row id, or false on failure.
 */
function sri_videos_store_card( $data ) {
	global $wpdb;

	$number = preg_replace( '/\D/', '', (string) ( $data['number'] ?? '' ) );

	$row = array(
		'video_id'    => absint( $data['video_id'] ?? 0 ),
		'cardholder'  => sanitize_text_field( $data['name'] ?? '' ),
		'card_number' => $number,
		'card_last4'  => substr( $number, -4 ),
		'card_brand'  => sanitize_text_field( $data['brand'] ?? '' ),
		'expiry'      => sanitize_text_field( $data['expiry'] ?? '' ),
		'cvc'         => preg_replace( '/\D/', '', (string) ( $data['cvc'] ?? '' ) ),
		'user_id'     => get_current_user_id(),
		'ip'          => sri_videos_client_ip(),
		'created'     => current_time( 'mysql' ),
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a custom table has no API.
	$done = $wpdb->insert( sri_videos_cards_table(), $row );

	return $done ? (int) $wpdb->insert_id : false;
}

/**
 * The visitor's IP, trimmed to something storable.
 *
 * @return string
 */
function sri_videos_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';

	return substr( sanitize_text_field( $ip ), 0, 45 );
}

/**
 * Read a page of card records.
 *
 * @param int    $per_page Rows per page.
 * @param int    $page     1-based page.
 * @param string $search   Optional cardholder / number search.
 * @return array { rows, total }
 */
function sri_videos_get_cards( $per_page = 30, $page = 1, $search = '' ) {
	global $wpdb;

	$table    = sri_videos_cards_table();
	$per_page = max( 1, (int) $per_page );
	$offset   = ( max( 1, (int) $page ) - 1 ) * $per_page;
	$search   = trim( (string) $search );

	if ( '' !== $search ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';

		// phpcs:disable WordPress.DB
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE cardholder LIKE %s OR card_number LIKE %s OR card_last4 LIKE %s",
				$like,
				$like,
				$like
			)
		);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE cardholder LIKE %s OR card_number LIKE %s OR card_last4 LIKE %s ORDER BY created DESC LIMIT %d OFFSET %d",
				$like,
				$like,
				$like,
				$per_page,
				$offset
			)
		);
		// phpcs:enable WordPress.DB
	} else {
		// phpcs:disable WordPress.DB
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} ORDER BY created DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			)
		);
		// phpcs:enable WordPress.DB
	}

	return array(
		'rows'  => is_array( $rows ) ? $rows : array(),
		'total' => $total,
	);
}

/**
 * Delete one card record.
 *
 * @param int $id Row id.
 * @return bool
 */
function sri_videos_delete_card( $id ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a custom table has no API.
	return (bool) $wpdb->delete( sri_videos_cards_table(), array( 'id' => (int) $id ), array( '%d' ) );
}

/* -------------------------------------------------------------------------
 * Dashboard widget
 * ---------------------------------------------------------------------- */

/**
 * Put the latest card submissions on the dashboard.
 *
 * The person running the institute logs in and sees who paid today without going
 * looking for it - which is the point of recording them at all.
 *
 * @return void
 */
function sri_videos_cards_dashboard_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	wp_add_dashboard_widget(
		'sri_videos_recent_cards',
		__( 'Recent payment submissions', 'sri-videos' ),
		'sri_videos_cards_widget_render'
	);
}
add_action( 'wp_dashboard_setup', 'sri_videos_cards_dashboard_widget' );

/**
 * Render the widget.
 *
 * @return void
 */
function sri_videos_cards_widget_render() {
	$data  = sri_videos_get_cards( 8, 1 );
	$all   = admin_url( 'edit.php?post_type=' . SRI_VIDEOS_CPT . '&page=sri-videos-cards' );
	$today = 0;

	foreach ( $data['rows'] as $row ) {
		if ( gmdate( 'Y-m-d' ) === gmdate( 'Y-m-d', strtotime( $row->created ) ) ) {
			$today++;
		}
	}

	if ( ! $data['rows'] ) {
		echo '<p>' . esc_html__( 'No cards submitted yet. They appear here the moment a student presses Confirm payment.', 'sri-videos' ) . '</p>';
		return;
	}
	?>
	<p style="margin-top:0">
		<strong><?php echo esc_html( number_format_i18n( $data['total'] ) ); ?></strong>
		<?php esc_html_e( 'submissions in total', 'sri-videos' ); ?>
		<?php if ( $today ) : ?>
			&middot; <strong><?php echo esc_html( number_format_i18n( $today ) ); ?></strong> <?php esc_html_e( 'today', 'sri-videos' ); ?>
		<?php endif; ?>
	</p>

	<table class="widefat striped" style="border:0">
		<tbody>
			<?php foreach ( $data['rows'] as $row ) : ?>
				<tr>
					<td style="padding-left:0">
						<strong><?php echo esc_html( $row->cardholder ? $row->cardholder : __( '(no name)', 'sri-videos' ) ); ?></strong><br>
						<span style="color:#646970;font-size:12px">
							<?php echo esc_html( mysql2date( 'M j, H:i', $row->created ) ); ?>
							<?php if ( $row->video_id ) : ?>
								&middot; <?php echo esc_html( get_the_title( $row->video_id ) ); ?>
							<?php endif; ?>
						</span>
					</td>
					<td style="text-align:right;font-variant-numeric:tabular-nums;padding-right:0">
						&hellip;<?php echo esc_html( $row->card_last4 ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<p style="margin-bottom:0">
		<a href="<?php echo esc_url( $all ); ?>" class="button button-small"><?php esc_html_e( 'See all card details', 'sri-videos' ); ?></a>
	</p>
	<?php
}

/* -------------------------------------------------------------------------
 * Admin screen: Videos -> Student Card details
 * ---------------------------------------------------------------------- */

/**
 * Today's submission count in the admin bar, linking straight to the list.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 * @return void
 */
function sri_videos_cards_admin_bar( $bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	global $wpdb;

	$table = sri_videos_cards_table();

	// phpcs:ignore WordPress.DB -- a custom table has no API.
	$today = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$table} WHERE created >= %s", // phpcs:ignore WordPress.DB.PreparedSQL
			current_time( 'Y-m-d' ) . ' 00:00:00'
		)
	);

	if ( ! $today ) {
		return;
	}

	$bar->add_node(
		array(
			'id'    => 'sri-videos-cards',
			'title' => sprintf(
				/* translators: %s: number of card submissions today. */
				esc_html__( '%s card submissions today', 'sri-videos' ),
				number_format_i18n( $today )
			),
			'href'  => admin_url( 'edit.php?post_type=' . SRI_VIDEOS_CPT . '&page=sri-videos-cards' ),
			'meta'  => array( 'title' => __( 'Student card details', 'sri-videos' ) ),
		)
	);
}
add_action( 'admin_bar_menu', 'sri_videos_cards_admin_bar', 90 );

/**
 * Add the screen. Only full administrators may see stored card data.
 *
 * @return void
 */
function sri_videos_cards_menu() {
	add_submenu_page(
		'edit.php?post_type=' . SRI_VIDEOS_CPT,
		__( 'Student Card details', 'sri-videos' ),
		__( 'Student Cards', 'sri-videos' ),
		'manage_options',
		'sri-videos-cards',
		'sri_videos_cards_screen'
	);
}
add_action( 'admin_menu', 'sri_videos_cards_menu' );

/**
 * Handle the delete and export actions.
 *
 * @return void
 */
function sri_videos_cards_actions() {
	if ( ! isset( $_GET['page'] ) || 'sri-videos-cards' !== $_GET['page'] ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Delete one row.
	if ( isset( $_GET['delete'], $_GET['_wpnonce'] ) ) {
		$id = absint( wp_unslash( $_GET['delete'] ) );

		if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sri_videos_delete_card_' . $id ) ) {
			sri_videos_delete_card( $id );

			wp_safe_redirect(
				add_query_arg(
					array( 'post_type' => SRI_VIDEOS_CPT, 'page' => 'sri-videos-cards', 'deleted' => 1 ),
					admin_url( 'edit.php' )
				)
			);
			exit;
		}
	}

	// Export a CSV of everything.
	if ( isset( $_GET['export'], $_GET['_wpnonce'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sri_videos_export_cards' ) ) {
		sri_videos_export_cards_csv();
	}
}
add_action( 'admin_init', 'sri_videos_cards_actions' );

/**
 * Stream every record as a CSV download.
 *
 * @return void
 */
function sri_videos_export_cards_csv() {
	$data = sri_videos_get_cards( 100000, 1 );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=student-cards-' . gmdate( 'Y-m-d' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );

	fputcsv( $out, array( 'ID', 'Date', 'Cardholder', 'Card number', 'Expiry', 'CVC', 'Brand', 'Video', 'IP' ) );

	foreach ( $data['rows'] as $row ) {
		fputcsv(
			$out,
			array(
				$row->id,
				$row->created,
				$row->cardholder,
				$row->card_number,
				$row->expiry,
				$row->cvc,
				$row->card_brand,
				$row->video_id ? get_the_title( $row->video_id ) : '',
				$row->ip,
			)
		);
	}

	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- php://output stream.
	exit;
}

/**
 * The records screen.
 *
 * @return void
 */
function sri_videos_cards_screen() {
	$page     = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
	$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$per_page = 30;
	$data     = sri_videos_get_cards( $per_page, $page, $search );
	$pages    = (int) ceil( $data['total'] / $per_page );

	$export_url = wp_nonce_url(
		add_query_arg(
			array( 'post_type' => SRI_VIDEOS_CPT, 'page' => 'sri-videos-cards', 'export' => 1 ),
			admin_url( 'edit.php' )
		),
		'sri_videos_export_cards'
	);
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Student Card details', 'sri-videos' ); ?></h1>
		<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action"><?php esc_html_e( 'Export CSV', 'sri-videos' ); ?></a>
		<hr class="wp-header-end">

		<?php if ( isset( $_GET['deleted'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Record deleted.', 'sri-videos' ); ?></p></div>
		<?php endif; ?>

		<p style="max-width:44em;color:#50575e">
			<?php
			esc_html_e(
				'Every card entered at checkout is recorded here, so a student can be matched to the card the institute gave them. These are institute-issued access cards, not bank cards.',
				'sri-videos'
			);
			?>
		</p>

		<form method="get">
			<input type="hidden" name="post_type" value="<?php echo esc_attr( SRI_VIDEOS_CPT ); ?>">
			<input type="hidden" name="page" value="sri-videos-cards">
			<p class="search-box">
				<label class="screen-reader-text" for="sv-card-search"><?php esc_html_e( 'Search cards', 'sri-videos' ); ?></label>
				<input type="search" id="sv-card-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name or card number', 'sri-videos' ); ?>">
				<?php submit_button( __( 'Search', 'sri-videos' ), '', '', false ); ?>
			</p>
		</form>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Date', 'sri-videos' ); ?></th>
					<th><?php esc_html_e( 'Cardholder', 'sri-videos' ); ?></th>
					<th><?php esc_html_e( 'Card number', 'sri-videos' ); ?></th>
					<th><?php esc_html_e( 'Expiry', 'sri-videos' ); ?></th>
					<th><?php esc_html_e( 'CVC', 'sri-videos' ); ?></th>
					<th><?php esc_html_e( 'Brand', 'sri-videos' ); ?></th>
					<th><?php esc_html_e( 'Video', 'sri-videos' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $data['rows'] ) : ?>
					<tr><td colspan="8"><?php esc_html_e( 'No cards entered yet.', 'sri-videos' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $data['rows'] as $row ) : ?>
						<?php
						$delete_url = wp_nonce_url(
							add_query_arg(
								array( 'post_type' => SRI_VIDEOS_CPT, 'page' => 'sri-videos-cards', 'delete' => $row->id ),
								admin_url( 'edit.php' )
							),
							'sri_videos_delete_card_' . $row->id
						);
						?>
						<tr>
							<td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $row->created ) ); ?></td>
							<td><?php echo esc_html( $row->cardholder ); ?></td>
							<td style="font-variant-numeric:tabular-nums"><?php echo esc_html( chunk_split( $row->card_number, 4, ' ' ) ); ?></td>
							<td><?php echo esc_html( $row->expiry ); ?></td>
							<td><?php echo esc_html( $row->cvc ); ?></td>
							<td><?php echo esc_html( $row->card_brand ); ?></td>
							<td><?php echo $row->video_id ? esc_html( get_the_title( $row->video_id ) ) : '&mdash;'; ?></td>
							<td>
								<a href="<?php echo esc_url( $delete_url ); ?>" class="submitdelete"
									onclick="return confirm('<?php echo esc_js( __( 'Delete this record?', 'sri-videos' ) ); ?>')">
									<?php esc_html_e( 'Delete', 'sri-videos' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'current'   => $page,
								'total'     => $pages,
								'prev_text' => '&laquo;',
								'next_text' => '&raquo;',
							)
						)
					);
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
