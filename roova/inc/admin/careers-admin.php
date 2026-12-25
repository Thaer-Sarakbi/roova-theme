<?php
/**
 * Careers in the dashboard: the job edit screen, the job and application
 * lists, one application's details and the CV download.
 *
 * Loaded behind is_admin() — which is also true on admin-post.php, where the
 * download runs.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * The job screen
 * ---------------------------------------------------------------------- */

/**
 * The places a role can be in: the site's destinations, empty ones included —
 * a town often has a job before it has a hotel on the site.
 *
 * @return WP_Term[]
 */
function roova_careers_admin_locations() {
	$taxonomy = function_exists( 'roova_destination_taxonomy' ) ? roova_destination_taxonomy() : 'pa_destination';
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms = get_terms( array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
		'orderby'    => 'name',
	) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Register the job details box.
 */
function roova_careers_add_job_box() {
	add_meta_box( 'roova-job-details', __( 'Job details', 'roova' ), 'roova_careers_job_box', 'roova_job', 'normal', 'high' );
}
add_action( 'add_meta_boxes_roova_job', 'roova_careers_add_job_box' );

/**
 * Category, description, location, type and shift.
 *
 * @param WP_Post $post Job.
 */
function roova_careers_job_box( $post ) {
	wp_nonce_field( 'roova_job_save', 'roova_job_nonce' );

	$taxonomy = roova_careers_team_taxonomy();
	$teams    = get_terms( array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
	) );
	$current  = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
	$current  = ( ! is_wp_error( $current ) && $current ) ? (int) $current[0] : 0;
	$location = absint( get_post_meta( $post->ID, '_roova_job_location', true ) );
	$shift    = (string) get_post_meta( $post->ID, '_roova_job_shift', true );
	$desc     = (string) get_post_meta( $post->ID, '_roova_job_description', true );
	$places   = roova_careers_admin_locations();
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="roova_job_team"><?php esc_html_e( 'Category', 'roova' ); ?></label></th>
			<td>
				<select name="roova_job_team" id="roova_job_team">
					<option value="0"><?php esc_html_e( '— Choose —', 'roova' ); ?></option>
					<?php if ( ! is_wp_error( $teams ) ) : ?>
						<?php foreach ( $teams as $team ) : ?>
							<option value="<?php echo esc_attr( $team->term_id ); ?>" <?php selected( $current, $team->term_id ); ?>><?php echo esc_html( $team->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to the categories screen */
						esc_html__( 'The team chip the role is listed under. %s', 'roova' ),
						'<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=roova_job' ) ) . '">' . esc_html__( 'Manage categories', 'roova' ) . '</a>'
					);
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="roova_job_description"><?php esc_html_e( 'Description', 'roova' ); ?></label></th>
			<td>
				<textarea name="roova_job_description" id="roova_job_description" rows="10" class="large-text"><?php echo esc_textarea( $desc ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Plain text. A blank line starts a new paragraph. The first paragraph is also the short line under the job in the list and in link previews.', 'roova' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="roova_job_location"><?php esc_html_e( 'Location', 'roova' ); ?></label></th>
			<td>
				<select name="roova_job_location" id="roova_job_location">
					<option value="0"><?php esc_html_e( '— Choose a destination —', 'roova' ); ?></option>
					<?php foreach ( $places as $place ) : ?>
						<option value="<?php echo esc_attr( $place->term_id ); ?>" <?php selected( $location, $place->term_id ); ?>><?php echo esc_html( $place->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'From Products → Attributes → Destination.', 'roova' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Type', 'roova' ); ?></th>
			<td><?php echo esc_html( roova_careers_type_label() ); ?> <span class="description"><?php esc_html_e( '(every role)', 'roova' ); ?></span></td>
		</tr>
		<tr>
			<th scope="row"><label for="roova_job_shift"><?php esc_html_e( 'Time', 'roova' ); ?></label></th>
			<td>
				<select name="roova_job_shift" id="roova_job_shift">
					<?php foreach ( roova_careers_shifts() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $shift, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Save the job details.
 *
 * @param int $post_id Job.
 */
function roova_careers_save_job( $post_id ) {
	if ( ! isset( $_POST['roova_job_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['roova_job_nonce'] ) ), 'roova_job_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$team = isset( $_POST['roova_job_team'] ) ? absint( $_POST['roova_job_team'] ) : 0;
	wp_set_object_terms( $post_id, $team ? array( $team ) : array(), roova_careers_team_taxonomy() );

	$desc = isset( $_POST['roova_job_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['roova_job_description'] ) ) : '';
	update_post_meta( $post_id, '_roova_job_description', $desc );

	$location = isset( $_POST['roova_job_location'] ) ? absint( $_POST['roova_job_location'] ) : 0;
	update_post_meta( $post_id, '_roova_job_location', $location );

	$shift = isset( $_POST['roova_job_shift'] ) ? sanitize_key( wp_unslash( $_POST['roova_job_shift'] ) ) : '';
	update_post_meta( $post_id, '_roova_job_shift', array_key_exists( $shift, roova_careers_shifts() ) ? $shift : 'day' );
}
add_action( 'save_post_roova_job', 'roova_careers_save_job' );

/**
 * Job list columns.
 *
 * @param string[] $columns Columns.
 * @return string[]
 */
function roova_careers_job_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'title' === $key ) {
			$out['roova_location']     = __( 'Location', 'roova' );
			$out['roova_shift']        = __( 'Time', 'roova' );
			$out['roova_applications'] = __( 'Applications', 'roova' );
		}
	}
	return $out;
}
add_filter( 'manage_roova_job_posts_columns', 'roova_careers_job_columns' );

/**
 * @param string $column  Column.
 * @param int    $post_id Job.
 */
function roova_careers_job_column( $column, $post_id ) {
	switch ( $column ) {
		case 'roova_location':
			$job = roova_careers_job( $post_id );
			echo esc_html( $job && '' !== $job['location'] ? $job['location'] : '—' );
			break;
		case 'roova_shift':
			$label = roova_careers_shift_label( (string) get_post_meta( $post_id, '_roova_job_shift', true ) );
			echo esc_html( '' !== $label ? $label : '—' );
			break;
		case 'roova_applications':
			$count = count( get_posts( array(
				'post_type'      => 'roova_application',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_roova_app_job', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $post_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			) ) );
			printf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'edit.php?post_type=roova_application&roova_job=' . $post_id ) ),
				esc_html( number_format_i18n( $count ) )
			);
			break;
	}
}
add_action( 'manage_roova_job_posts_custom_column', 'roova_careers_job_column', 10, 2 );

/* -------------------------------------------------------------------------
 * Applications
 * ---------------------------------------------------------------------- */

/**
 * The URL that downloads an application's CV.
 *
 * @param int $app_id Application.
 * @return string
 */
function roova_careers_cv_url( $app_id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=roova_application_cv&id=' . (int) $app_id ), 'roova_cv_' . (int) $app_id );
}

/**
 * Application list columns.
 *
 * @param string[] $columns Columns.
 * @return string[]
 */
function roova_careers_app_columns( $columns ) {
	return array(
		'cb'          => isset( $columns['cb'] ) ? $columns['cb'] : '',
		'title'       => __( 'Applicant', 'roova' ),
		'roova_role'  => __( 'Job', 'roova' ),
		'roova_email' => __( 'Email', 'roova' ),
		'roova_phone' => __( 'Phone', 'roova' ),
		'roova_cv'    => __( 'CV', 'roova' ),
		'date'        => __( 'Received', 'roova' ),
	);
}
add_filter( 'manage_roova_application_posts_columns', 'roova_careers_app_columns' );

/**
 * @param string $column  Column.
 * @param int    $post_id Application.
 */
function roova_careers_app_column( $column, $post_id ) {
	switch ( $column ) {
		case 'roova_role':
			$job_id = absint( get_post_meta( $post_id, '_roova_app_job', true ) );
			$role   = (string) get_post_meta( $post_id, '_roova_app_role', true );
			if ( $job_id && get_post( $job_id ) ) {
				printf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'edit.php?post_type=roova_application&roova_job=' . $job_id ) ), esc_html( $role ) );
			} else {
				echo esc_html( $role );
			}
			break;
		case 'roova_email':
			$email = (string) get_post_meta( $post_id, '_roova_app_email', true );
			printf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . $email ), esc_html( $email ) );
			break;
		case 'roova_phone':
			$phone = (string) get_post_meta( $post_id, '_roova_app_phone', true );
			echo esc_html( '' !== $phone ? $phone : '—' );
			break;
		case 'roova_cv':
			if ( get_post_meta( $post_id, '_roova_app_cv', true ) ) {
				printf( '<a href="%1$s">%2$s</a>', esc_url( roova_careers_cv_url( $post_id ) ), esc_html__( 'Download', 'roova' ) );
			}
			break;
	}
}
add_action( 'manage_roova_application_posts_custom_column', 'roova_careers_app_column', 10, 2 );

/**
 * Applications can be bulk-deleted, never "edited" in bulk.
 *
 * @param array $actions Bulk actions.
 * @return array
 */
function roova_careers_app_bulk_actions( $actions ) {
	unset( $actions['edit'] );
	return $actions;
}
add_filter( 'bulk_actions-edit-roova_application', 'roova_careers_app_bulk_actions' );

/**
 * No quick edit on an application.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Post.
 * @return array
 */
function roova_careers_app_row_actions( $actions, $post ) {
	if ( 'roova_application' === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'] );
		if ( isset( $actions['edit'] ) ) {
			$actions['edit'] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( get_edit_post_link( $post->ID ) ), esc_html__( 'View', 'roova' ) );
		}
	}
	return $actions;
}
add_filter( 'post_row_actions', 'roova_careers_app_row_actions', 10, 2 );

/**
 * A job filter above the list, and `?roova_job=` from the jobs list.
 *
 * @param string $post_type Screen's type.
 */
function roova_careers_app_filter( $post_type ) {
	if ( 'roova_application' !== $post_type ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$current = isset( $_GET['roova_job'] ) ? absint( $_GET['roova_job'] ) : 0;
	$jobs    = get_posts( array(
		'post_type'      => 'roova_job',
		'post_status'    => array( 'publish', 'draft', 'private' ),
		'posts_per_page' => 200,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	?>
	<select name="roova_job">
		<option value="0"><?php esc_html_e( 'All jobs', 'roova' ); ?></option>
		<?php foreach ( $jobs as $job ) : ?>
			<option value="<?php echo esc_attr( $job->ID ); ?>" <?php selected( $current, $job->ID ); ?>><?php echo esc_html( get_the_title( $job ) ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'roova_careers_app_filter' );

/**
 * @param WP_Query $query The list's query.
 */
function roova_careers_app_filter_query( $query ) {
	if ( ! $query->is_main_query() || 'roova_application' !== $query->get( 'post_type' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$job = isset( $_GET['roova_job'] ) ? absint( $_GET['roova_job'] ) : 0;
	if ( $job ) {
		$query->set( 'meta_key', '_roova_app_job' );
		$query->set( 'meta_value', $job );
	}
}
add_action( 'pre_get_posts', 'roova_careers_app_filter_query' );

/**
 * One application's details, read-only.
 */
function roova_careers_add_app_box() {
	add_meta_box( 'roova-application', __( 'Application', 'roova' ), 'roova_careers_app_box', 'roova_application', 'normal', 'high' );
	remove_meta_box( 'submitdiv', 'roova_application', 'side' );
	add_meta_box( 'roova-application-actions', __( 'Actions', 'roova' ), 'roova_careers_app_actions_box', 'roova_application', 'side', 'high' );
}
add_action( 'add_meta_boxes_roova_application', 'roova_careers_add_app_box' );

/**
 * @param WP_Post $post Application.
 */
function roova_careers_app_box( $post ) {
	$get   = function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_roova_app_' . $key, true );
	};
	$email = $get( 'email' );
	$phone = $get( 'phone' );
	$rows  = array(
		__( 'Name', 'roova' )  => esc_html( $get( 'name' ) ),
		__( 'Job', 'roova' )   => esc_html( $get( 'role' ) ),
		__( 'Email', 'roova' ) => sprintf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . $email ), esc_html( $email ) ),
		__( 'Phone', 'roova' ) => '' !== $phone ? sprintf( '<a href="%1$s">%2$s</a>', esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ), esc_html( $phone ) ) : '—',
		__( 'CV', 'roova' )    => $get( 'cv' ) ? sprintf( '<a class="button" href="%1$s">%2$s</a> <span class="description">%3$s</span>', esc_url( roova_careers_cv_url( $post->ID ) ), esc_html__( 'Download CV', 'roova' ), esc_html( $get( 'cv_name' ) ) ) : '—',
		__( 'Received', 'roova' ) => esc_html( get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post ) ),
	);
	?>
	<table class="form-table" role="presentation">
		<?php foreach ( $rows as $label => $value ) : ?>
			<tr>
				<th scope="row"><?php echo esc_html( $label ); ?></th>
				<td><?php echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></td>
			</tr>
		<?php endforeach; ?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Why Roova?', 'roova' ); ?></th>
			<td><?php echo '' !== $get( 'note' ) ? nl2br( esc_html( $get( 'note' ) ) ) : '—'; ?></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Agreed to', 'roova' ); ?></th>
			<td><span class="description"><?php echo esc_html( $get( 'consent' ) ); ?></span></td>
		</tr>
	</table>
	<?php
}

/**
 * Reply and delete, in place of the publish box.
 *
 * @param WP_Post $post Application.
 */
function roova_careers_app_actions_box( $post ) {
	$email = (string) get_post_meta( $post->ID, '_roova_app_email', true );
	$role  = (string) get_post_meta( $post->ID, '_roova_app_role', true );
	?>
	<p><a class="button button-primary" href="<?php echo esc_url( 'mailto:' . $email . '?subject=' . rawurlencode( $role ) ); ?>"><?php esc_html_e( 'Reply by email', 'roova' ); ?></a></p>
	<?php if ( current_user_can( 'delete_post', $post->ID ) ) : ?>
		<p><a class="submitdelete deletion" href="<?php echo esc_url( get_delete_post_link( $post->ID, '', true ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this application and its CV for good?', 'roova' ) ); ?>');"><?php esc_html_e( 'Delete for good', 'roova' ); ?></a></p>
	<?php endif; ?>
	<p class="description">
		<?php
		$months = (int) apply_filters( 'roova_careers_retention_months', 12 );
		if ( $months > 0 ) {
			/* translators: %d: months */
			printf( esc_html( _n( 'Applications and their CVs are deleted automatically %d month after they arrive.', 'Applications and their CVs are deleted automatically %d months after they arrive.', $months, 'roova' ) ), (int) $months );
		}
		?>
	</p>
	<?php
}

/**
 * Stream a CV to someone allowed to read the application.
 */
function roova_careers_download_cv() {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

	if ( ! $id || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'roova_cv_' . $id ) ) {
		wp_die( esc_html__( 'That link has expired.', 'roova' ), '', array( 'response' => 403 ) );
	}
	if ( 'roova_application' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'You are not allowed to download this CV.', 'roova' ), '', array( 'response' => 403 ) );
	}

	$cv   = basename( (string) get_post_meta( $id, '_roova_app_cv', true ) );
	$dir  = roova_careers_cv_dir();
	$path = $dir . $cv;
	if ( ! $cv || ! $dir || ! is_readable( $path ) ) {
		wp_die( esc_html__( 'This CV is no longer on the server.', 'roova' ), '', array( 'response' => 404 ) );
	}

	$name  = (string) get_post_meta( $id, '_roova_app_cv_name', true );
	$name  = '' !== $name ? $name : $cv;
	$types = array(
		'pdf'  => 'application/pdf',
		'doc'  => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	);
	$ext   = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

	nocache_headers();
	header( 'Content-Type: ' . ( isset( $types[ $ext ] ) ? $types[ $ext ] : 'application/octet-stream' ) );
	header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $name ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
add_action( 'admin_post_roova_application_cv', 'roova_careers_download_cv' );

/**
 * A count of applications on the Careers menu, for the last 7 days.
 */
function roova_careers_menu_count() {
	global $menu;
	if ( ! is_array( $menu ) ) {
		return;
	}
	$count = count( get_posts( array(
		'post_type'      => 'roova_application',
		'post_status'    => 'publish',
		'posts_per_page' => 99,
		'fields'         => 'ids',
		'date_query'     => array( array( 'after' => '7 days ago' ) ),
	) ) );
	if ( ! $count ) {
		return;
	}
	foreach ( $menu as $i => $item ) {
		if ( isset( $item[2] ) && 'edit.php?post_type=roova_job' === $item[2] ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . esc_html( number_format_i18n( $count ) ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	}
}
add_action( 'admin_menu', 'roova_careers_menu_count', 99 );
