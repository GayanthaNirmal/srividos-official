<?php
/**
 * Videos → Bulk Add.
 *
 * A subject can hold a hundred classes, and opening the editor a hundred times to
 * attach them one by one is not realistic. This screen takes a subject and any number
 * of files already in the Media Library and makes one paid video per file: titled
 * 1, 2, 3 and so on, a six second free preview, a made-up running time, and the
 * teacher and class label left empty to be filled in later if wanted.
 *
 * Nothing here removes or changes anything that already exists. A file that is
 * already the full video of some lesson is skipped, so running it twice over the
 * same files does not make duplicates.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/** Most files taken in one go, so one request stays well inside the time limit. */
const SRI_VIDEOS_BULK_MAX = 300;

/**
 * Add the screen under the Videos menu.
 *
 * @return void
 */
function sri_videos_bulk_menu() {
	add_submenu_page(
		'edit.php?post_type=' . SRI_VIDEOS_CPT,
		__( 'Bulk Add Videos', 'sri-videos' ),
		__( 'Bulk Add', 'sri-videos' ),
		'publish_posts',
		'sri-videos-bulk',
		'sri_videos_bulk_screen'
	);
}
add_action( 'admin_menu', 'sri_videos_bulk_menu' );

/**
 * The media picker and the screen's script, on this screen only.
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function sri_videos_bulk_assets( $hook ) {
	if ( SRI_VIDEOS_CPT . '_page_sri-videos-bulk' !== $hook ) {
		return;
	}

	wp_enqueue_media();

	wp_enqueue_script(
		'sri-videos-bulk',
		sri_videos_asset_uri( 'assets/js/admin-bulk.js' ),
		array( 'jquery' ),
		sri_videos_asset_version( 'assets/js/admin-bulk.js' ),
		true
	);

	wp_localize_script(
		'sri-videos-bulk',
		'sriVideosBulk',
		array(
			'pickTitle'  => __( 'Choose the class videos', 'sri-videos' ),
			'pickButton' => __( 'Use these videos', 'sri-videos' ),
			'none'       => __( 'No videos chosen yet.', 'sri-videos' ),
			/* translators: %d: number of videos chosen. */
			'chosen'     => __( '%d videos chosen', 'sri-videos' ),
			'max'        => SRI_VIDEOS_BULK_MAX,
			'counts'     => sri_videos_bulk_subject_counts(),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'sri_videos_bulk_assets' );

/**
 * How many videos each subject already has, drafts included, so the numbering can
 * carry on from where the subject left off.
 *
 * @return array Term ID => count.
 */
function sri_videos_bulk_subject_counts() {
	$counts = array();
	$terms  = get_terms(
		array(
			'taxonomy'   => SRI_VIDEOS_TAX,
			'hide_empty' => false,
		)
	);

	if ( is_wp_error( $terms ) ) {
		return $counts;
	}

	foreach ( $terms as $term ) {
		$ids = get_posts(
			array(
				'post_type'      => SRI_VIDEOS_CPT,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => SRI_VIDEOS_TAX,
						'terms'    => $term->term_id,
					),
				),
			)
		);

		$counts[ $term->term_id ] = count( $ids );
	}

	return $counts;
}

/**
 * A believable class length: somewhere between 20 minutes and an hour and a half.
 *
 * @return string "48:07" or "1:12:40", the same shape as the demo videos.
 */
function sri_videos_bulk_random_duration() {
	$total   = wp_rand( 20 * 60, 90 * 60 );
	$hours   = intdiv( $total, 3600 );
	$minutes = intdiv( $total % 3600, 60 );
	$seconds = $total % 60;

	return $hours
		? sprintf( '%d:%02d:%02d', $hours, $minutes, $seconds )
		: sprintf( '%d:%02d', $minutes, $seconds );
}

/**
 * Make the videos.
 *
 * @return void
 */
function sri_videos_bulk_save() {
	if ( ! current_user_can( 'publish_posts' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sri-videos' ) );
	}

	check_admin_referer( 'sri_videos_bulk' );

	$back    = admin_url( 'edit.php?post_type=' . SRI_VIDEOS_CPT . '&page=sri-videos-bulk' );
	$subject = isset( $_POST['sv_subject'] ) ? absint( wp_unslash( $_POST['sv_subject'] ) ) : 0;
	$start   = isset( $_POST['sv_start'] ) ? max( 1, (int) wp_unslash( $_POST['sv_start'] ) ) : 1;
	$preview = isset( $_POST['sv_preview'] ) ? max( 0, (int) wp_unslash( $_POST['sv_preview'] ) ) : 6;
	$raw_ids = isset( $_POST['sv_files'] ) ? sanitize_text_field( wp_unslash( $_POST['sv_files'] ) ) : '';
	$files   = array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) ) ) );
	$term    = $subject ? get_term( $subject, SRI_VIDEOS_TAX ) : null;

	if ( ! $term || is_wp_error( $term ) ) {
		wp_safe_redirect( add_query_arg( 'sv_bulk_error', 'subject', $back ) );
		exit;
	}

	/* Only real video attachments. */
	$files = array_values(
		array_filter(
			$files,
			static function ( $id ) {
				return 'attachment' === get_post_type( $id ) && 0 === strpos( (string) get_post_mime_type( $id ), 'video/' );
			}
		)
	);

	if ( ! $files ) {
		wp_safe_redirect( add_query_arg( 'sv_bulk_error', 'files', $back ) );
		exit;
	}

	$files = array_slice( $files, 0, SRI_VIDEOS_BULK_MAX );

	/* Numbered in file-name order, the way the files sit in a folder: "Class 2"
	   before "Class 10". */
	usort(
		$files,
		static function ( $a, $b ) {
			return strnatcasecmp(
				wp_basename( (string) get_attached_file( $a ) ),
				wp_basename( (string) get_attached_file( $b ) )
			);
		}
	);

	/* Files that are already the full video of a lesson are left alone. */
	global $wpdb;
	$used = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT pm.meta_value FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status <> 'trash'",
			'_sv_video_id',
			SRI_VIDEOS_CPT
		)
	);
	$used = array_map( 'intval', $used );

	$made    = 0;
	$skipped = 0;
	$number  = $start;

	/* Each one a second apart and all in the past, so "newest first" has a clear
	   order and nothing ends up scheduled. */
	$fresh = array_values( array_diff( $files, $used ) );
	$clock = time() - count( $fresh );

	wp_defer_term_counting( true );

	foreach ( $files as $file_id ) {
		if ( in_array( $file_id, $used, true ) ) {
			$skipped++;
			continue;
		}

		$clock++;

		$post_id = wp_insert_post(
			array(
				'post_type'     => SRI_VIDEOS_CPT,
				'post_status'   => 'publish',
				'post_title'    => (string) $number,
				'post_content'  => '',
				'post_date'     => wp_date( 'Y-m-d H:i:s', $clock ),
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $clock ),
			),
			true
		);

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			continue;
		}

		wp_set_object_terms( $post_id, array( (int) $term->term_id ), SRI_VIDEOS_TAX );

		update_post_meta( $post_id, '_sv_access', 'paid' );
		update_post_meta( $post_id, '_sv_video_id', $file_id );
		update_post_meta( $post_id, '_sv_preview_seconds', $preview );
		update_post_meta( $post_id, '_sv_duration', sri_videos_bulk_random_duration() );
		update_post_meta( $post_id, '_sv_teacher', '' );
		update_post_meta( $post_id, '_sv_label', '' );

		$used[] = $file_id;
		$made++;
		$number++;
	}

	wp_defer_term_counting( false );

	wp_safe_redirect(
		add_query_arg(
			array(
				'sv_bulk_made'    => $made,
				'sv_bulk_skipped' => $skipped,
				'sv_bulk_subject' => (int) $term->term_id,
			),
			$back
		)
	);
	exit;
}
add_action( 'admin_post_sri_videos_bulk', 'sri_videos_bulk_save' );

/**
 * The screen.
 *
 * @return void
 */
function sri_videos_bulk_screen() {
	$subjects = get_terms(
		array(
			'taxonomy'   => SRI_VIDEOS_TAX,
			'hide_empty' => false,
		)
	);
	$subjects = is_wp_error( $subjects ) ? array() : $subjects;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only notices after the redirect.
	$made    = isset( $_GET['sv_bulk_made'] ) ? absint( $_GET['sv_bulk_made'] ) : null;
	$skipped = isset( $_GET['sv_bulk_skipped'] ) ? absint( $_GET['sv_bulk_skipped'] ) : 0;
	$done_in = isset( $_GET['sv_bulk_subject'] ) ? absint( $_GET['sv_bulk_subject'] ) : 0;
	$error   = isset( $_GET['sv_bulk_error'] ) ? sanitize_key( $_GET['sv_bulk_error'] ) : '';
	// phpcs:enable
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Bulk Add Videos', 'sri-videos' ); ?></h1>

		<?php if ( null !== $made ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				printf(
					/* translators: %d: number of videos created. */
					esc_html( _n( '%d video added.', '%d videos added.', $made, 'sri-videos' ) ),
					(int) $made
				);

				if ( $skipped ) {
					echo ' ';
					printf(
						/* translators: %d: number of files skipped. */
						esc_html( _n( '%d file was skipped because a video already uses it.', '%d files were skipped because a video already uses them.', $skipped, 'sri-videos' ) ),
						(int) $skipped
					);
				}

				if ( $done_in ) {
					printf(
						' <a href="%s">%s</a>',
						esc_url( admin_url( 'edit.php?post_type=' . SRI_VIDEOS_CPT . '&' . SRI_VIDEOS_TAX . '=' . rawurlencode( (string) get_term_field( 'slug', $done_in, SRI_VIDEOS_TAX ) ) ) ),
						esc_html__( 'See them', 'sri-videos' )
					);
				}
				?>
			</p></div>
		<?php elseif ( 'subject' === $error ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Please choose a subject.', 'sri-videos' ); ?></p></div>
		<?php elseif ( 'files' === $error ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Please choose at least one video file.', 'sri-videos' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Upload the class videos to Media first, then pick them all here at once. One paid video is made for each file, numbered 1, 2, 3… in file-name order.', 'sri-videos' ); ?></p>

		<?php if ( ! $subjects ) : ?>
			<div class="notice notice-warning inline"><p>
				<?php esc_html_e( 'There are no subjects yet.', 'sri-videos' ); ?>
				<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . SRI_VIDEOS_TAX . '&post_type=' . SRI_VIDEOS_CPT ) ); ?>"><?php esc_html_e( 'Add a subject first', 'sri-videos' ); ?></a>
			</p></div>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="sv-bulk-form">
				<input type="hidden" name="action" value="sri_videos_bulk">
				<input type="hidden" name="sv_files" id="sv_files" value="">
				<?php wp_nonce_field( 'sri_videos_bulk' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sv_subject"><?php esc_html_e( 'Subject', 'sri-videos' ); ?></label></th>
						<td>
							<select name="sv_subject" id="sv_subject" required>
								<option value=""><?php esc_html_e( '— Choose a subject —', 'sri-videos' ); ?></option>
								<?php foreach ( $subjects as $subject ) : ?>
									<option value="<?php echo esc_attr( $subject->term_id ); ?>"><?php echo esc_html( $subject->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Video files', 'sri-videos' ); ?></th>
						<td>
							<button type="button" class="button" id="sv-bulk-pick"><?php esc_html_e( 'Choose videos from Media', 'sri-videos' ); ?></button>
							<p class="description" id="sv-bulk-count"><?php esc_html_e( 'No videos chosen yet.', 'sri-videos' ); ?></p>
							<ol id="sv-bulk-list" style="max-height:260px;overflow:auto;margin-top:10px"></ol>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="sv_start"><?php esc_html_e( 'Start numbering from', 'sri-videos' ); ?></label></th>
						<td>
							<input type="number" name="sv_start" id="sv_start" min="1" step="1" value="1" class="small-text">
							<p class="description"><?php esc_html_e( 'Filled in for you from how many videos the subject already has.', 'sri-videos' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="sv_preview"><?php esc_html_e( 'Free preview (seconds)', 'sri-videos' ); ?></label></th>
						<td>
							<input type="number" name="sv_preview" id="sv_preview" min="0" step="1" value="6" class="small-text">
							<p class="description"><?php esc_html_e( 'Every video is made paid. 0 means no free preview at all.', 'sri-videos' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Add videos', 'sri-videos' ), 'primary', 'submit', true, array( 'id' => 'sv-bulk-submit', 'disabled' => 'disabled' ) ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
