<?php
/**
 * Admin screens: subject fields, video list columns and filters.
 *
 * Term editing is not a block editor screen, so the subject fields are rendered the
 * classic way - with a nonce and a capability check on save.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Subject fields on the term screens
 * ---------------------------------------------------------------------- */

/**
 * Fields on the "Add New Subject" form.
 *
 * @return void
 */
function sri_videos_term_add_fields() {
	wp_nonce_field( 'sri_videos_term', 'sri_videos_term_nonce' );
	?>
	<div class="form-field">
		<label for="sv_video_id"><?php esc_html_e( 'Tile video', 'sri-videos' ); ?></label>
		<input type="hidden" name="sv_video_id" id="sv_video_id" value="0">
		<button type="button" class="button sv-pick-video" data-target="sv_video_id">
			<?php esc_html_e( 'Choose video', 'sri-videos' ); ?>
		</button>
		<span class="sv-picked" data-for="sv_video_id"></span>
		<p><?php esc_html_e( 'The short clip that plays behind this subject on the home page.', 'sri-videos' ); ?></p>
	</div>

	<div class="form-field">
		<label for="sv_blurb"><?php esc_html_e( 'Tile text', 'sri-videos' ); ?></label>
		<input type="text" name="sv_blurb" id="sv_blurb" value="">
		<p><?php esc_html_e( 'One line shown on the featured tile. Leave empty for a plain tile.', 'sri-videos' ); ?></p>
	</div>

	<div class="form-field">
		<label for="sv_count_label"><?php esc_html_e( 'Video count on the tile', 'sri-videos' ); ?></label>
		<input type="text" name="sv_count_label" id="sv_count_label" value="">
		<p><?php esc_html_e( 'Leave empty and the tile counts the published videos in this subject by itself. Type something here to print that instead, e.g. "24 classes".', 'sri-videos' ); ?></p>
	</div>

	<div class="form-field">
		<label for="sv_featured">
			<input type="checkbox" name="sv_featured" id="sv_featured" value="1">
			<?php esc_html_e( 'Featured tile', 'sri-videos' ); ?>
		</label>
		<p><?php esc_html_e( 'Featured subjects get the larger tile with a button.', 'sri-videos' ); ?></p>
	</div>
	<?php
}
add_action( SRI_VIDEOS_TAX . '_add_form_fields', 'sri_videos_term_add_fields' );

/**
 * Fields on the "Edit Subject" form.
 *
 * @param WP_Term $term Term being edited.
 * @return void
 */
function sri_videos_term_edit_fields( $term ) {
	$video_id = (int) get_term_meta( $term->term_id, 'sv_video_id', true );
	$blurb    = (string) get_term_meta( $term->term_id, 'sv_blurb', true );
	$featured = (bool) get_term_meta( $term->term_id, 'sv_featured', true );
	$count_label = (string) get_term_meta( $term->term_id, 'sv_count_label', true );
	$filename = $video_id ? basename( (string) wp_get_attachment_url( $video_id ) ) : '';

	wp_nonce_field( 'sri_videos_term', 'sri_videos_term_nonce' );
	?>
	<tr class="form-field">
		<th scope="row"><label for="sv_video_id"><?php esc_html_e( 'Tile video', 'sri-videos' ); ?></label></th>
		<td>
			<input type="hidden" name="sv_video_id" id="sv_video_id" value="<?php echo esc_attr( $video_id ); ?>">
			<button type="button" class="button sv-pick-video" data-target="sv_video_id">
				<?php echo $video_id ? esc_html__( 'Replace video', 'sri-videos' ) : esc_html__( 'Choose video', 'sri-videos' ); ?>
			</button>
			<span class="sv-picked" data-for="sv_video_id"><?php echo esc_html( $filename ); ?></span>
			<p class="description"><?php esc_html_e( 'The short clip that plays behind this subject on the home page.', 'sri-videos' ); ?></p>
		</td>
	</tr>

	<tr class="form-field">
		<th scope="row"><label for="sv_blurb"><?php esc_html_e( 'Tile text', 'sri-videos' ); ?></label></th>
		<td>
			<input type="text" name="sv_blurb" id="sv_blurb" value="<?php echo esc_attr( $blurb ); ?>" class="regular-text">
			<p class="description"><?php esc_html_e( 'One line shown on the featured tile. Leave empty for a plain tile.', 'sri-videos' ); ?></p>
		</td>
	</tr>

	<tr class="form-field">
		<th scope="row"><label for="sv_count_label"><?php esc_html_e( 'Video count on the tile', 'sri-videos' ); ?></label></th>
		<td>
			<input type="text" name="sv_count_label" id="sv_count_label" value="<?php echo esc_attr( $count_label ); ?>" class="regular-text">
			<p class="description">
				<?php
				printf(
					/* translators: %s: how many videos are published in this subject right now. */
					esc_html__( 'Leave empty and the tile counts them itself - right now that is %s. Type something here to print that instead, e.g. "24 classes".', 'sri-videos' ),
					esc_html( number_format_i18n( (int) $term->count ) )
				);
				?>
			</p>
		</td>
	</tr>

	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'Featured tile', 'sri-videos' ); ?></th>
		<td>
			<label for="sv_featured">
				<input type="checkbox" name="sv_featured" id="sv_featured" value="1" <?php checked( $featured ); ?>>
				<?php esc_html_e( 'Show this subject on the larger tile with a button', 'sri-videos' ); ?>
			</label>
		</td>
	</tr>
	<?php
}
add_action( SRI_VIDEOS_TAX . '_edit_form_fields', 'sri_videos_term_edit_fields' );

/**
 * Save the subject fields.
 *
 * @param int $term_id Term being saved.
 * @return void
 */
function sri_videos_save_term_fields( $term_id ) {
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	$nonce = isset( $_POST['sri_videos_term_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['sri_videos_term_nonce'] ) )
		: '';

	if ( ! wp_verify_nonce( $nonce, 'sri_videos_term' ) ) {
		return;
	}

	$video_id = isset( $_POST['sv_video_id'] ) ? absint( wp_unslash( $_POST['sv_video_id'] ) ) : 0;
	$blurb    = isset( $_POST['sv_blurb'] ) ? sanitize_text_field( wp_unslash( $_POST['sv_blurb'] ) ) : '';
	$featured = isset( $_POST['sv_featured'] ) ? 1 : 0;
	$count_label = isset( $_POST['sv_count_label'] ) ? sanitize_text_field( wp_unslash( $_POST['sv_count_label'] ) ) : '';

	update_term_meta( $term_id, 'sv_video_id', $video_id );
	update_term_meta( $term_id, 'sv_blurb', $blurb );
	update_term_meta( $term_id, 'sv_featured', $featured );
	update_term_meta( $term_id, 'sv_count_label', $count_label );
}
add_action( 'created_' . SRI_VIDEOS_TAX, 'sri_videos_save_term_fields' );
add_action( 'edited_' . SRI_VIDEOS_TAX, 'sri_videos_save_term_fields' );

/**
 * Extra column on the subject list showing whether a tile video is set.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function sri_videos_term_columns( $columns ) {
	$posts = $columns['posts'];
	unset( $columns['posts'] );

	$columns['sv_video']    = __( 'Tile video', 'sri-videos' );
	$columns['sv_featured'] = __( 'Featured', 'sri-videos' );
	$columns['posts']       = $posts;

	return $columns;
}
add_filter( 'manage_edit-' . SRI_VIDEOS_TAX . '_columns', 'sri_videos_term_columns' );

/**
 * Render the subject columns.
 *
 * @param string $content Existing content.
 * @param string $column  Column name.
 * @param int    $term_id Term ID.
 * @return string
 */
function sri_videos_term_column_content( $content, $column, $term_id ) {
	if ( 'sv_video' === $column ) {
		$id = (int) get_term_meta( $term_id, 'sv_video_id', true );
		return $id
			? esc_html( basename( (string) wp_get_attachment_url( $id ) ) )
			: '<span style="color:#b3b3b3">' . esc_html__( 'Not set', 'sri-videos' ) . '</span>';
	}

	if ( 'sv_featured' === $column ) {
		return get_term_meta( $term_id, 'sv_featured', true )
			? '<span class="dashicons dashicons-star-filled" style="color:#dba617"></span>'
			: '&mdash;';
	}

	return $content;
}
add_filter( 'manage_' . SRI_VIDEOS_TAX . '_custom_column', 'sri_videos_term_column_content', 10, 3 );

/* -------------------------------------------------------------------------
 * Video list table
 * ---------------------------------------------------------------------- */

/**
 * Columns on the Videos list.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function sri_videos_video_columns( $columns ) {
	$rebuilt = array();

	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$rebuilt['sv_thumb'] = __( 'Thumbnail', 'sri-videos' );
		}

		$rebuilt[ $key ] = $label;

		if ( 'title' === $key ) {
			$rebuilt['sv_order']    = __( 'Rank', 'sri-videos' );
			$rebuilt['sv_access']   = __( 'Access', 'sri-videos' );
			$rebuilt['sv_duration'] = __( 'Duration', 'sri-videos' );
			$rebuilt['sv_teacher']  = __( 'Teacher', 'sri-videos' );
		}
	}

	return $rebuilt;
}
add_filter( 'manage_' . SRI_VIDEOS_CPT . '_posts_columns', 'sri_videos_video_columns' );

/**
 * Render the video columns.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 * @return void
 */
function sri_videos_video_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'sv_thumb':
			if ( has_post_thumbnail( $post_id ) ) {
				echo get_the_post_thumbnail( $post_id, array( 60, 60 ), array( 'style' => 'border-radius:6px;object-fit:cover' ) );
			} else {
				echo '<span class="dashicons dashicons-format-video" style="color:#c3c4c7;font-size:26px"></span>';
			}
			break;

		case 'sv_order':
			/* Typed straight into the list. 0 means "not ranked" and leaves the video
			   in the newest-first run; 1 and up pin it to the front in that order. */
			printf(
				'<input type="number" class="sv-rank" min="0" step="1" value="%1$d" data-id="%2$d" aria-label="%3$s"><span class="sv-rank-note" aria-live="polite"></span>',
				(int) get_post_field( 'menu_order', $post_id ),
				(int) $post_id,
				/* translators: %s: video title. */
				esc_attr( sprintf( __( 'Rank for %s', 'sri-videos' ), get_the_title( $post_id ) ) )
			);
			break;

		case 'sv_access':
			$free = ( 'free' === get_post_meta( $post_id, '_sv_access', true ) );
			printf(
				'<span style="display:inline-block;padding:2px 9px;border-radius:20px;font-size:11px;background:%1$s;color:%2$s">%3$s</span>',
				$free ? '#dff0e6' : '#f0f0f1',
				$free ? '#14683f' : '#50575e',
				$free ? esc_html__( 'Free', 'sri-videos' ) : esc_html__( 'Paid', 'sri-videos' )
			);
			break;

		case 'sv_duration':
			$value = get_post_meta( $post_id, '_sv_duration', true );
			echo $value ? esc_html( $value ) : '&mdash;';
			break;

		case 'sv_teacher':
			$value = get_post_meta( $post_id, '_sv_teacher', true );
			echo $value ? esc_html( $value ) : '&mdash;';
			break;
	}
}
add_action( 'manage_' . SRI_VIDEOS_CPT . '_posts_custom_column', 'sri_videos_video_column_content', 10, 2 );

/**
 * Let the access column be sorted.
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function sri_videos_sortable_columns( $columns ) {
	$columns['sv_access'] = 'sv_access';
	$columns['sv_order']  = 'menu_order';

	return $columns;
}
add_filter( 'manage_edit-' . SRI_VIDEOS_CPT . '_sortable_columns', 'sri_videos_sortable_columns' );

/**
 * Save one video's rank, typed into the Videos list.
 *
 * The rank is WordPress's own menu_order, so it is the same number the Order box in
 * the editor sidebar writes and nothing new has to be kept in step.
 *
 * @return void
 */
function sri_videos_ajax_save_rank() {
	check_ajax_referer( 'sri_videos_rank', 'nonce' );

	$post_id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
	$rank    = isset( $_POST['rank'] ) ? max( 0, (int) wp_unslash( $_POST['rank'] ) ) : 0;

	if ( ! $post_id || SRI_VIDEOS_CPT !== get_post_type( $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'That video no longer exists.', 'sri-videos' ) ), 404 );
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'sri-videos' ) ), 403 );
	}

	wp_update_post(
		array(
			'ID'         => $post_id,
			'menu_order' => $rank,
		)
	);

	wp_send_json_success( array( 'rank' => $rank ) );
}
add_action( 'wp_ajax_sri_videos_save_rank', 'sri_videos_ajax_save_rank' );

/**
 * A "Free / Paid" dropdown above the Videos list.
 *
 * @param string $post_type Current post type.
 * @return void
 */
function sri_videos_access_filter( $post_type ) {
	if ( SRI_VIDEOS_CPT !== $post_type ) {
		return;
	}

	$current = isset( $_GET['sv_access'] ) ? sanitize_key( wp_unslash( $_GET['sv_access'] ) ) : '';
	?>
	<label class="screen-reader-text" for="sv_access_filter"><?php esc_html_e( 'Filter by access', 'sri-videos' ); ?></label>
	<select name="sv_access" id="sv_access_filter">
		<option value=""><?php esc_html_e( 'All access levels', 'sri-videos' ); ?></option>
		<option value="free" <?php selected( $current, 'free' ); ?>><?php esc_html_e( 'Free only', 'sri-videos' ); ?></option>
		<option value="paid" <?php selected( $current, 'paid' ); ?>><?php esc_html_e( 'Paid only', 'sri-videos' ); ?></option>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'sri_videos_access_filter' );

/**
 * Apply the access filter and the access sort to the admin query.
 *
 * @param WP_Query $query Current query.
 * @return void
 */
function sri_videos_admin_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || SRI_VIDEOS_CPT !== $query->get( 'post_type' ) ) {
		return;
	}

	$access = isset( $_GET['sv_access'] ) ? sanitize_key( wp_unslash( $_GET['sv_access'] ) ) : '';

	if ( 'free' === $access || 'paid' === $access ) {
		$query->set(
			'meta_query',
			array(
				array(
					'key'   => '_sv_access',
					'value' => $access,
				),
			)
		);
	}

	if ( 'sv_access' === $query->get( 'orderby' ) ) {
		$query->set( 'meta_key', '_sv_access' );
		$query->set( 'orderby', 'meta_value' );
	}
}
add_action( 'pre_get_posts', 'sri_videos_admin_query' );
