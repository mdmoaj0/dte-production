<?php
/**
 * Trainer records and the Management → Team screen.
 *
 * The meet-trainers page fills its cards and bios from these records.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_TEAM_DB = '2';

add_action( 'init', 'dte_team_install' );
add_action( 'admin_menu', 'dte_team_admin_menu' );
add_action( 'admin_enqueue_scripts', 'dte_team_admin_assets' );
add_action( 'wp_ajax_dte_team', 'dte_team_ajax' );

/**
 * Table name.
 *
 * @return string
 */
function dte_team_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_team';
}

/**
 * Create the table and load the current trainer cards the first time it is empty.
 */
function dte_team_install() {
	if ( get_option( 'dte_team_db_version' ) === DTE_TEAM_DB && get_option( 'dte_team_seeded' ) ) {
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = dte_team_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		name varchar(191) NOT NULL DEFAULT '',
		title varchar(191) NOT NULL DEFAULT '',
		photo varchar(500) NOT NULL DEFAULT '',
		photo_webp varchar(500) NOT NULL DEFAULT '',
		bio longtext NOT NULL,
		is_active tinyint(1) NOT NULL DEFAULT 1,
		pages longtext NOT NULL,
		menu_order int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY menu_order (menu_order),
		KEY is_active (is_active)
	) {$charset};";

	dbDelta( $sql );
	dte_team_ensure_schema();

	if ( get_option( 'dte_team_db_version' ) !== DTE_TEAM_DB ) {
		dte_team_migrate_to_v2();
		update_option( 'dte_team_db_version', DTE_TEAM_DB );
	}

	if ( get_option( 'dte_team_seeded' ) ) {
		return;
	}

	$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	$file  = get_template_directory() . '/template-parts/about-meet-trainers/section-2.php';
	if ( 0 === $count && is_readable( $file ) ) {
		$html   = file_get_contents( $file );
		$result = dte_team_import_rows( dte_team_extract_members( is_string( $html ) ? $html : '' ) );
		if ( is_wp_error( $result ) ) {
			return;
		}
	}

	update_option( 'dte_team_seeded', 1 );
}

/**
 * Add status/pages columns on existing installs without wiping rows.
 */
function dte_team_ensure_schema() {
	global $wpdb;

	$table = dte_team_table();
	$cols  = $wpdb->get_col( "DESCRIBE {$table}", 0 );
	if ( ! is_array( $cols ) ) {
		return;
	}

	if ( ! in_array( 'is_active', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN is_active tinyint(1) NOT NULL DEFAULT 1 AFTER bio" );
	}
	if ( ! in_array( 'pages', $cols, true ) ) {
		// Nullable first so existing rows are safe on live MySQL.
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN pages longtext NULL AFTER is_active" );
	}
}

/**
 * Backfill active + page assignments, then hide McKenzie Taylor once.
 */
function dte_team_migrate_to_v2() {
	global $wpdb;

	$table = dte_team_table();
	$rows  = $wpdb->get_results( "SELECT id, name, photo, pages FROM {$table}", ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return;
	}

	foreach ( $rows as $row ) {
		$pages = dte_team_decode_pages( isset( $row['pages'] ) ? (string) $row['pages'] : '' );
		if ( ! $pages ) {
			$pages = dte_team_default_pages_for_photo( isset( $row['photo'] ) ? (string) $row['photo'] : '' );
			$wpdb->update(
				$table,
				array( 'pages' => dte_team_encode_pages( $pages ) ),
				array( 'id' => (int) $row['id'] ),
				array( '%s' ),
				array( '%d' )
			);
		}
	}

	if ( get_option( 'dte_team_mckenzie_deactivated' ) ) {
		return;
	}

	$wpdb->query(
		$wpdb->prepare(
			"UPDATE {$table} SET is_active = 0 WHERE name LIKE %s OR name LIKE %s",
			'McKenzie Taylor%',
			'%McKenzie Taylor%'
		)
	);
	update_option( 'dte_team_mckenzie_deactivated', 1 );
}

/**
 * Team item under the existing Management menu.
 */
function dte_team_admin_menu() {
	add_submenu_page(
		'dte-locations',
		__( 'Team', 'dogtrainingelite' ),
		__( 'Team', 'dogtrainingelite' ),
		'manage_options',
		'dte-team',
		'dte_team_admin_page'
	);
}

/**
 * Styles and script for the Team screen only.
 *
 * @param string $hook Current admin page hook.
 */
function dte_team_admin_assets( $hook ) {
	if ( 'management_page_dte-team' !== $hook ) {
		return;
	}

	$fonts = 'assets/fonts/fonts.css';
	$css   = 'assets/css/admin-locations.css';
	$js    = 'assets/js/admin-team.js';

	wp_enqueue_style(
		'dte-fonts',
		get_template_directory_uri() . '/' . $fonts,
		array(),
		(string) filemtime( get_template_directory() . '/' . $fonts )
	);

	wp_enqueue_style(
		'dte-admin-locations',
		get_template_directory_uri() . '/' . $css,
		array( 'dte-fonts' ),
		(string) filemtime( get_template_directory() . '/' . $css )
	);

	wp_enqueue_media();

	wp_enqueue_script(
		'dte-admin-team',
		get_template_directory_uri() . '/' . $js,
		array( 'jquery', 'media-editor' ),
		(string) filemtime( get_template_directory() . '/' . $js ),
		true
	);

	wp_localize_script(
		'dte-admin-team',
		'dteTeam',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'dte_team' ),
			'items'   => dte_get_team(),
			'pages'   => dte_team_page_catalog(),
		)
	);
}

/**
 * Team management screen.
 */
function dte_team_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="dte-app" id="dte-app">
		<header class="dte-top">
			<div>
				<p class="dte-kicker"><?php esc_html_e( 'Management', 'dogtrainingelite' ); ?></p>
				<h1><?php esc_html_e( 'Team', 'dogtrainingelite' ); ?></h1>
				<p class="dte-lead"><?php esc_html_e( 'Trainers for Meet the Trainers. Set active status and which live pages each person appears on. Inactive trainers stay in this list but are hidden on the site.', 'dogtrainingelite' ); ?></p>
			</div>
			<div class="dte-top-actions">
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-export"><?php esc_html_e( 'Export CSV', 'dogtrainingelite' ); ?></button>
				<button type="button" class="dte-btn dte-btn-primary" id="dte-add"><?php esc_html_e( 'Add trainer', 'dogtrainingelite' ); ?></button>
			</div>
		</header>

		<section class="dte-drop" id="dte-drop">
			<input type="file" id="dte-csv" accept=".csv,text/csv" hidden>
			<div>
				<strong><?php esc_html_e( 'Upload a CSV', 'dogtrainingelite' ); ?></strong>
				<p><?php esc_html_e( 'Columns: name, title, photo, bio, active, pages. Pages is a pipe-separated list of page keys (national or location slug). Matching name and title updates that trainer.', 'dogtrainingelite' ); ?></p>
			</div>
			<button type="button" class="dte-btn dte-btn-ghost" id="dte-browse"><?php esc_html_e( 'Choose file', 'dogtrainingelite' ); ?></button>
		</section>

		<section class="dte-panel">
			<div class="dte-toolbar">
				<label class="dte-check-all">
					<input type="checkbox" id="dte-check-all" aria-label="<?php esc_attr_e( 'Select all trainers', 'dogtrainingelite' ); ?>">
				</label>
				<label class="dte-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search trainers', 'dogtrainingelite' ); ?></span>
					<input type="search" id="dte-search" placeholder="<?php esc_attr_e( 'Search by name, title, bio, or page', 'dogtrainingelite' ); ?>">
				</label>
				<label class="dte-filter">
					<span class="screen-reader-text"><?php esc_html_e( 'Filter by status', 'dogtrainingelite' ); ?></span>
					<select id="dte-filter-status">
						<option value="all"><?php esc_html_e( 'All statuses', 'dogtrainingelite' ); ?></option>
						<option value="active"><?php esc_html_e( 'Active only', 'dogtrainingelite' ); ?></option>
						<option value="inactive"><?php esc_html_e( 'Inactive only', 'dogtrainingelite' ); ?></option>
					</select>
				</label>
				<label class="dte-filter">
					<span class="screen-reader-text"><?php esc_html_e( 'Filter by page', 'dogtrainingelite' ); ?></span>
					<select id="dte-filter-page">
						<option value="all"><?php esc_html_e( 'All pages', 'dogtrainingelite' ); ?></option>
					</select>
				</label>
				<div class="dte-bulk">
					<button type="button" class="dte-btn dte-btn-ghost" id="dte-activate-selected" disabled><?php esc_html_e( 'Activate selected', 'dogtrainingelite' ); ?></button>
					<button type="button" class="dte-btn dte-btn-ghost" id="dte-deactivate-selected" disabled><?php esc_html_e( 'Deactivate selected', 'dogtrainingelite' ); ?></button>
					<button type="button" class="dte-btn dte-btn-ghost" id="dte-delete-selected" disabled><?php esc_html_e( 'Delete selected', 'dogtrainingelite' ); ?></button>
					<button type="button" class="dte-btn dte-btn-danger" id="dte-delete-all"><?php esc_html_e( 'Delete all', 'dogtrainingelite' ); ?></button>
				</div>
				<p class="dte-count" id="dte-count"></p>
			</div>
			<div class="dte-table-wrap">
				<table class="dte-table">
					<thead>
						<tr>
							<th class="dte-check-col"></th>
							<th><?php esc_html_e( 'Photo', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Name', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Title', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Status', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Pages', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Bio', 'dogtrainingelite' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody id="dte-rows"></tbody>
				</table>
			</div>
			<p class="dte-empty" id="dte-empty" hidden><?php esc_html_e( 'No trainers yet. Add one, or drop in a CSV.', 'dogtrainingelite' ); ?></p>
		</section>

		<div class="dte-modal" id="dte-modal" hidden>
			<div class="dte-dialog dte-dialog-wide" role="dialog" aria-modal="true" aria-labelledby="dte-modal-title">
				<header>
					<h2 id="dte-modal-title"><?php esc_html_e( 'Add trainer', 'dogtrainingelite' ); ?></h2>
					<button type="button" class="dte-icon" id="dte-close" aria-label="<?php esc_attr_e( 'Close', 'dogtrainingelite' ); ?>">&times;</button>
				</header>
				<form id="dte-form">
					<input type="hidden" id="dte-id" value="">
					<label>
						<span><?php esc_html_e( 'Name', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-name" required>
					</label>
					<label>
						<span><?php esc_html_e( 'Title', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-title" placeholder="Owner &amp; Trainer - DTE Arizona">
					</label>
					<label class="dte-toggle-row" for="dte-active">
						<input type="checkbox" id="dte-active" checked>
						<span><?php esc_html_e( 'Active on assigned pages', 'dogtrainingelite' ); ?></span>
					</label>
					<div class="dte-images">
						<div class="dte-image">
							<span><?php esc_html_e( 'Photo', 'dogtrainingelite' ); ?></span>
							<button type="button" class="dte-image-btn" data-input="dte-photo"><?php esc_html_e( 'Choose image', 'dogtrainingelite' ); ?></button>
							<input type="hidden" id="dte-photo" value="">
						</div>
					</div>
					<div class="dte-pages-field">
						<div class="dte-pages-head">
							<span><?php esc_html_e( 'Show on pages', 'dogtrainingelite' ); ?></span>
							<div class="dte-pages-actions">
								<button type="button" class="dte-link" id="dte-pages-all"><?php esc_html_e( 'Assign all live pages', 'dogtrainingelite' ); ?></button>
								<button type="button" class="dte-link" id="dte-pages-none"><?php esc_html_e( 'Clear', 'dogtrainingelite' ); ?></button>
							</div>
						</div>
						<p class="dte-help"><?php esc_html_e( 'National controls who appears on /about/meet-trainers. Location checkboxes record where the trainer belongs. Deactivating a trainer hides them on national and removes their card from any location Meet the Trainers page.', 'dogtrainingelite' ); ?></p>
						<div class="dte-pages-list" id="dte-pages-list"></div>
					</div>
					<label>
						<span><?php esc_html_e( 'Bio', 'dogtrainingelite' ); ?></span>
						<textarea id="dte-bio"></textarea>
					</label>
					<p class="dte-form-error" id="dte-form-error" hidden></p>
					<footer>
						<button type="button" class="dte-btn dte-btn-ghost" id="dte-cancel"><?php esc_html_e( 'Cancel', 'dogtrainingelite' ); ?></button>
						<button type="submit" class="dte-btn dte-btn-primary" id="dte-save"><?php esc_html_e( 'Save trainer', 'dogtrainingelite' ); ?></button>
					</footer>
				</form>
			</div>
		</div>

		<div class="dte-toast" id="dte-toast" hidden></div>

		<div class="dte-modal" id="dte-progress" hidden>
			<div class="dte-dialog dte-progress-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-progress-title">
				<p class="dte-kicker"><?php esc_html_e( 'Import', 'dogtrainingelite' ); ?></p>
				<h2 id="dte-progress-title"><?php esc_html_e( 'Adding trainers', 'dogtrainingelite' ); ?></h2>
				<p class="dte-progress-num" id="dte-progress-done">0</p>
				<p class="dte-progress-label" id="dte-progress-label"><?php esc_html_e( 'trainers added', 'dogtrainingelite' ); ?></p>
				<div class="dte-progress-track" aria-hidden="true"><span id="dte-progress-bar"></span></div>
				<p class="dte-progress-meta" id="dte-progress-meta"></p>
				<button type="button" class="dte-btn dte-btn-primary" id="dte-progress-close" hidden><?php esc_html_e( 'Done', 'dogtrainingelite' ); ?></button>
			</div>
		</div>

		<div class="dte-modal" id="dte-confirm" hidden>
			<div class="dte-dialog dte-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-confirm-title">
				<h2 id="dte-confirm-title"><?php esc_html_e( 'Delete trainers', 'dogtrainingelite' ); ?></h2>
				<p class="dte-confirm-copy" id="dte-confirm-copy"></p>
				<footer>
					<button type="button" class="dte-btn dte-btn-ghost" id="dte-confirm-cancel"><?php esc_html_e( 'Cancel', 'dogtrainingelite' ); ?></button>
					<button type="button" class="dte-btn dte-btn-danger" id="dte-confirm-yes"><?php esc_html_e( 'Delete', 'dogtrainingelite' ); ?></button>
				</footer>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Ajax handler for list changes.
 */
function dte_team_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You cannot manage the team.', 'dogtrainingelite' ) ), 403 );
	}

	check_ajax_referer( 'dte_team', 'nonce' );

	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';

	if ( 'save' === $op ) {
		$raw    = isset( $_POST['item'] ) ? json_decode( wp_unslash( $_POST['item'] ), true ) : null;
		$result = dte_team_save( is_array( $raw ) ? $raw : array() );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'team'    => dte_get_team(),
				'message' => __( 'Trainer saved.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'delete' === $op ) {
		dte_team_delete( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		wp_send_json_success(
			array(
				'team'    => dte_get_team(),
				'message' => __( 'Trainer removed.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'set_active' === $op ) {
		$ids    = isset( $_POST['ids'] ) ? json_decode( wp_unslash( $_POST['ids'] ), true ) : array();
		$ids    = is_array( $ids ) ? array_values( array_filter( array_map( 'intval', $ids ) ) ) : array();
		$active = ! empty( $_POST['active'] );
		if ( ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'Select at least one trainer.', 'dogtrainingelite' ) ), 400 );
		}
		$changed = dte_team_set_active( $ids, $active );
		wp_send_json_success(
			array(
				'team'    => dte_get_team(),
				'message' => $active
					? sprintf(
						/* translators: %d: number updated */
						_n( '%d trainer activated.', '%d trainers activated.', $changed, 'dogtrainingelite' ),
						$changed
					)
					: sprintf(
						/* translators: %d: number updated */
						_n( '%d trainer deactivated.', '%d trainers deactivated.', $changed, 'dogtrainingelite' ),
						$changed
					),
			)
		);
	}

	if ( 'delete_selected' === $op ) {
		$ids = isset( $_POST['ids'] ) ? json_decode( wp_unslash( $_POST['ids'] ), true ) : array();
		$ids = is_array( $ids ) ? array_values( array_filter( array_map( 'intval', $ids ) ) ) : array();
		if ( ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'Select at least one trainer.', 'dogtrainingelite' ) ), 400 );
		}
		$removed = dte_team_delete_ids( $ids );
		wp_send_json_success(
			array(
				'team'    => dte_get_team(),
				'message' => sprintf(
					/* translators: %d: number removed */
					_n( '%d trainer removed.', '%d trainers removed.', $removed, 'dogtrainingelite' ),
					$removed
				),
			)
		);
	}

	if ( 'delete_all' === $op ) {
		$removed = dte_team_delete_ids( array(), true );
		wp_send_json_success(
			array(
				'team'    => dte_get_team(),
				'message' => sprintf(
					/* translators: %d: number removed */
					_n( '%d trainer removed.', '%d trainers removed.', $removed, 'dogtrainingelite' ),
					$removed
				),
			)
		);
	}

	if ( 'import_batch' === $op ) {
		$rows = isset( $_POST['rows'] ) ? json_decode( wp_unslash( $_POST['rows'] ), true ) : null;
		if ( ! is_array( $rows ) ) {
			wp_send_json_error( array( 'message' => __( 'The CSV rows could not be read.', 'dogtrainingelite' ) ), 400 );
		}
		$result = dte_team_import_rows( $rows );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		$payload = array(
			'added'   => (int) $result['added'],
			'updated' => (int) $result['updated'],
		);
		if ( ! empty( $_POST['finish'] ) ) {
			$payload['team'] = dte_get_team();
		}
		wp_send_json_success( $payload );
	}

	wp_send_json_error( array( 'message' => __( 'Unknown request.', 'dogtrainingelite' ) ), 400 );
}

/**
 * Trainers in page order.
 *
 * @param array<string, mixed> $args Optional. active_only, page.
 * @return array<int, array<string, mixed>>
 */
function dte_get_team( $args = array() ) {
	global $wpdb;

	dte_team_ensure_schema();

	$table = dte_team_table();
	$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY menu_order ASC, id ASC", ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$active_only = ! empty( $args['active_only'] );
	$page_key    = isset( $args['page'] ) ? sanitize_key( (string) $args['page'] ) : '';

	$items = array();
	foreach ( $rows as $row ) {
		$item = dte_team_format_row( $row );
		if ( $active_only && empty( $item['active'] ) ) {
			continue;
		}
		if ( '' !== $page_key && ! in_array( $page_key, $item['pages'], true ) ) {
			continue;
		}
		$items[] = $item;
	}

	return $items;
}

/**
 * Normalize one DB row for admin/JS.
 *
 * @param array<string, mixed> $row DB row.
 * @return array<string, mixed>
 */
function dte_team_format_row( $row ) {
	$pages = dte_team_decode_pages( isset( $row['pages'] ) ? (string) $row['pages'] : '' );
	if ( ! $pages ) {
		$pages = dte_team_default_pages_for_photo( isset( $row['photo'] ) ? (string) $row['photo'] : '' );
	}

	return array(
		'id'         => (int) $row['id'],
		'name'       => (string) $row['name'],
		'title'      => (string) $row['title'],
		'photo'      => (string) $row['photo'],
		'photo_webp' => (string) $row['photo_webp'],
		'bio'        => dte_team_bio_text( (string) $row['bio'] ),
		'active'     => ! isset( $row['is_active'] ) || (int) $row['is_active'] === 1,
		'pages'      => $pages,
	);
}

/**
 * Insert or update one trainer.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return int|WP_Error
 */
function dte_team_save( $raw ) {
	$clean = dte_team_sanitize( $raw );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	global $wpdb;

	$table  = dte_team_table();
	$id     = isset( $raw['id'] ) ? (int) $raw['id'] : 0;
	$data   = array(
		'name'       => $clean['name'],
		'title'      => $clean['title'],
		'photo'      => $clean['photo'],
		'photo_webp' => $clean['photo_webp'],
		'bio'        => $clean['bio'],
		'is_active'  => $clean['is_active'],
		'pages'      => $clean['pages'],
	);
	$format = array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' );

	if ( $id > 0 ) {
		$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", $id ) );
		if ( ! $exists ) {
			return new WP_Error( 'dte_team_missing', __( 'That trainer no longer exists.', 'dogtrainingelite' ) );
		}
		$wpdb->update( $table, $data, array( 'id' => $id ), $format, array( '%d' ) );
		return $id;
	}

	$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
	$wpdb->insert( $table, $data, array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d' ) );

	return (int) $wpdb->insert_id;
}

/**
 * Validate one trainer.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return array<string, string>|WP_Error
 */
function dte_team_sanitize( $raw ) {
	$name = isset( $raw['name'] ) ? sanitize_text_field( (string) $raw['name'] ) : '';
	if ( '' === $name ) {
		return new WP_Error( 'dte_team_name', __( 'Enter the trainer’s name.', 'dogtrainingelite' ) );
	}

	$photo = isset( $raw['photo'] ) ? esc_url_raw( (string) $raw['photo'] ) : '';
	$webp  = isset( $raw['photo_webp'] ) ? esc_url_raw( (string) $raw['photo_webp'] ) : '';
	if ( '' === $webp && '' !== $photo ) {
		$webp = dte_team_webp_from_photo( $photo );
	}

	$active = 1;
	if ( array_key_exists( 'active', $raw ) ) {
		$active = empty( $raw['active'] ) || '0' === (string) $raw['active'] || 'false' === strtolower( (string) $raw['active'] ) ? 0 : 1;
	} elseif ( array_key_exists( 'is_active', $raw ) ) {
		$active = empty( $raw['is_active'] ) || '0' === (string) $raw['is_active'] ? 0 : 1;
	}

	$pages = array();
	if ( isset( $raw['pages'] ) ) {
		if ( is_array( $raw['pages'] ) ) {
			$pages = dte_team_normalize_pages( $raw['pages'] );
		} else {
			$pages = dte_team_normalize_pages( preg_split( '/[|,]/', (string) $raw['pages'] ) );
		}
	} else {
		$pages = dte_team_default_pages_for_photo( $photo );
	}

	return array(
		'name'       => $name,
		'title'      => isset( $raw['title'] ) ? sanitize_text_field( (string) $raw['title'] ) : '',
		'photo'      => $photo,
		'photo_webp' => $webp,
		'bio'        => dte_team_bio_html( isset( $raw['bio'] ) ? (string) $raw['bio'] : '' ),
		'is_active'  => $active,
		'pages'      => dte_team_encode_pages( $pages ),
	);
}

/**
 * Guess the webp sibling used by the existing trainer photos.
 *
 * @param string $photo Jpeg URL.
 * @return string
 */
function dte_team_webp_from_photo( $photo ) {
	$path = wp_parse_url( $photo, PHP_URL_PATH );
	if ( ! is_string( $path ) || ! preg_match( '#/([^/]+)\.(jpe?g)$#i', $path, $match ) ) {
		return '';
	}

	$webp_path = preg_replace( '#/([^/]+)\.(jpe?g)$#i', '/webp/$1.webp', $path );
	if ( ! is_string( $webp_path ) ) {
		return '';
	}

	return (string) preg_replace( '#' . preg_quote( $path, '#' ) . '$#', $webp_path, $photo, 1 );
}

/**
 * Plain bio text for the editor and CSV.
 *
 * @param string $html Stored bio.
 * @return string
 */
function dte_team_bio_text( $html ) {
	$html = preg_replace( '#</p>\s*<p[^>]*>#i', "\n\n", (string) $html );
	$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );

	return trim( preg_replace( "/[ \t]+\n/", "\n", (string) $text ) );
}

/**
 * Bio paragraphs stored as HTML.
 *
 * @param string $value Plain text or existing HTML.
 * @return string
 */
function dte_team_bio_html( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( false !== stripos( $value, '<p' ) ) {
		return wp_kses_post( $value );
	}

	$html = '';
	foreach ( preg_split( "/\r\n\r\n|\n\s*\n|\r\r/", $value ) as $part ) {
		$part = trim( (string) $part );
		if ( '' === $part ) {
			continue;
		}
		$html .= '<p>' . nl2br( esc_html( $part ), false ) . '</p>';
	}

	return $html;
}

/**
 * Remove one trainer.
 *
 * @param int $id Row id.
 */
function dte_team_delete( $id ) {
	if ( $id < 1 ) {
		return;
	}

	global $wpdb;
	$wpdb->delete( dte_team_table(), array( 'id' => $id ), array( '%d' ) );
}

/**
 * Activate or deactivate trainers.
 *
 * @param array<int, int> $ids    Row ids.
 * @param bool            $active Active state.
 * @return int
 */
function dte_team_set_active( $ids, $active ) {
	global $wpdb;

	$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
	if ( ! $ids ) {
		return 0;
	}

	$table = dte_team_table();
	$in    = implode( ',', $ids );
	$flag  = $active ? 1 : 0;

	return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET is_active = %d WHERE id IN ({$in})", $flag ) );
}

/**
 * Remove selected trainers, or every trainer.
 *
 * @param array<int, int> $ids Row ids.
 * @param bool            $all Delete every row.
 * @return int
 */
function dte_team_delete_ids( $ids, $all = false ) {
	global $wpdb;

	$table = dte_team_table();
	if ( $all ) {
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		$wpdb->query( "DELETE FROM {$table}" );
		return $count;
	}

	$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
	if ( ! $ids ) {
		return 0;
	}

	$in = implode( ',', $ids );
	return (int) $wpdb->query( "DELETE FROM {$table} WHERE id IN ({$in})" );
}

/**
 * Insert or update CSV rows. A matching name and title updates that trainer.
 *
 * @param array<int, array<string, mixed>> $rows Rows.
 * @return array{added:int,updated:int}|WP_Error
 */
function dte_team_import_rows( $rows ) {
	global $wpdb;

	$added   = 0;
	$updated = 0;
	$table   = dte_team_table();

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$filled = false;
		foreach ( $row as $value ) {
			if ( '' !== trim( (string) $value ) ) {
				$filled = true;
				break;
			}
		}
		if ( ! $filled ) {
			continue;
		}

		$clean = dte_team_sanitize( $row );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		$match  = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE name = %s AND title = %s LIMIT 1",
				$clean['name'],
				$clean['title']
			)
		);
		$data   = array(
			'name'       => $clean['name'],
			'title'      => $clean['title'],
			'photo'      => $clean['photo'],
			'photo_webp' => $clean['photo_webp'],
			'bio'        => $clean['bio'],
			'is_active'  => $clean['is_active'],
			'pages'      => $clean['pages'],
		);
		$format = array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' );

		if ( $match ) {
			$wpdb->update( $table, $data, array( 'id' => $match ), $format, array( '%d' ) );
			++$updated;
			continue;
		}

		$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
		$wpdb->insert( $table, $data, array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d' ) );
		++$added;
	}

	return array(
		'added'   => $added,
		'updated' => $updated,
	);
}

/**
 * Read the current trainer cards and bios from the page markup.
 *
 * @param string $html Section HTML.
 * @return array<int, array<string, string>>
 */
function dte_team_extract_members( $html ) {
	$bios  = array();
	$start = 0;
	while ( false !== ( $at = strpos( $html, '<div class="wi-team-cards-bio', $start ) ) ) {
		if ( ! preg_match( '/id="([^"]+)"/', substr( $html, $at, 180 ), $id ) || ! function_exists( 'dte_html_div_span' ) ) {
			$start = $at + strlen( '<div class="wi-team-cards-bio' );
			continue;
		}
		$span = dte_html_div_span( $html, $at );
		if ( ! $span ) {
			$start = $at + strlen( '<div class="wi-team-cards-bio' );
			continue;
		}
		$inner = substr( $html, $span[0], $span[1] - $span[0] );
		$copy  = '';
		if ( preg_match_all( '#<p\b[^>]*>.*?</p>#s', $inner, $paragraphs ) ) {
			$copy = implode( '', $paragraphs[0] );
		}
		$bios[ $id[1] ] = $copy;
		$start          = $span[1] + 6;
	}

	$members = array();
	$parts   = explode( '<div class="item">', $html );
	array_shift( $parts );
	foreach ( $parts as $part ) {
		if ( false !== strpos( $part, 'wi-team-cards-bio' ) && false === strpos( $part, 'h6 text-primary' ) ) {
			continue;
		}
		if ( ! preg_match( '#<div class="h6 text-primary mb-1">\s*(.*?)\s*</div>#s', $part, $name ) ) {
			continue;
		}
		$title = '';
		if ( preg_match( '#<div class="h6 sub text-quaternary title">\s*(.*?)\s*</div>#s', $part, $title_match ) ) {
			$title = html_entity_decode( trim( $title_match[1] ), ENT_QUOTES, 'UTF-8' );
		}
		$photo = '';
		$webp  = '';
		if ( preg_match( '#type="image/jpeg" nitro-lazy-srcset="([^"]+)"#', $part, $photo_match ) ) {
			$photo = trim( $photo_match[1] );
		}
		if ( preg_match( '#type="image/webp" nitro-lazy-srcset="([^"]+)"#', $part, $webp_match ) ) {
			$webp = trim( $webp_match[1] );
		}
		$bio_id = '';
		if ( preg_match( '/data-src="#([^"]+)"/', $part, $bio_match ) ) {
			$bio_id = $bio_match[1];
		}
		$bio = '';
		if ( '' !== $bio_id && isset( $bios[ $bio_id ] ) ) {
			$bio = '' !== $bios[ $bio_id ] ? $bios[ $bio_id ] : '<p>&nbsp;</p>';
		}
		$members[] = array(
			'name'       => html_entity_decode( trim( $name[1] ), ENT_QUOTES, 'UTF-8' ),
			'title'      => $title,
			'photo'      => $photo,
			'photo_webp' => $webp,
			'bio'        => $bio,
		);
	}

	return $members;
}

/**
 * Names already printed on the trainer card row.
 *
 * @param string $html Page HTML.
 * @return array<int, string>
 */
function dte_team_names_on_page( $html ) {
	$open = '<div class="row justify-content-center wi-team-cards-1">';
	$at   = strpos( $html, $open );
	if ( false === $at || ! function_exists( 'dte_html_div_span' ) ) {
		return array();
	}
	$span = dte_html_div_span( $html, $at );
	if ( ! $span ) {
		return array();
	}
	$cards = substr( $html, $span[0], $span[1] - $span[0] );
	if ( ! preg_match_all( '#<div class="h6 text-primary mb-1">\s*(.*?)\s*</div>#s', $cards, $matches ) ) {
		return array();
	}

	$names = array();
	foreach ( $matches[1] as $name ) {
		$name = html_entity_decode( trim( wp_strip_all_tags( (string) $name ) ), ENT_QUOTES, 'UTF-8' );
		if ( '' !== $name ) {
			$names[] = $name;
		}
	}

	return array_values( array_unique( $names ) );
}

/**
 * Team rows for the names already on this page.
 *
 * @param array<int, string> $names Trainer names.
 * @return array<int, array<string, mixed>>
 */
function dte_team_rows_named( $names ) {
	global $wpdb;

	$names = array_values( array_unique( array_filter( array_map( 'strval', $names ) ) ) );
	if ( ! $names ) {
		return array();
	}

	$table = dte_team_table();
	$in    = implode( ',', array_fill( 0, count( $names ), '%s' ) );
	$sql   = $wpdb->prepare( "SELECT * FROM {$table} WHERE name IN ({$in}) ORDER BY menu_order ASC, id ASC", $names );
	$rows  = $wpdb->get_results( $sql, ARRAY_A );

	return is_array( $rows ) ? $rows : array();
}

/**
 * Update titles and bios for people already on a location meet-trainers page.
 *
 * Does not replace the card list.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_apply_team_location_bios( $html ) {
	$names = dte_team_names_on_page( $html );
	if ( ! $names ) {
		return $html;
	}

	$grouped = array();
	foreach ( dte_team_rows_named( $names ) as $row ) {
		$grouped[ (string) $row['name'] ][] = $row;
	}

	foreach ( $names as $name ) {
		if ( empty( $grouped[ $name ] ) ) {
			continue;
		}
		$rows   = $grouped[ $name ];
		$picked = $rows[0];
		if ( count( $rows ) > 1 ) {
			foreach ( $rows as $row ) {
				$photo = (string) $row['photo'];
				if ( '' !== $photo && false !== strpos( $html, $photo ) ) {
					$picked = $row;
					break;
				}
			}
		}
		$html = dte_team_patch_person( $html, $picked );
	}

	return $html;
}

/**
 * Swap one trainer's title and bio copy in the existing markup.
 *
 * @param string               $html Page HTML.
 * @param array<string, mixed> $row  Team row.
 * @return string
 */
function dte_team_patch_person( $html, $row ) {
	$name  = (string) $row['name'];
	$title = (string) $row['title'];
	$bio   = dte_team_bio_html( (string) $row['bio'] );
	$at    = 0;
	$mark  = '<div class="h6 text-primary mb-1">';

	while ( false !== ( $at = strpos( $html, $mark, $at ) ) ) {
		$end = strpos( $html, '</div>', $at );
		if ( false === $end ) {
			break;
		}
		$label = html_entity_decode( trim( wp_strip_all_tags( substr( $html, $at, $end - $at ) ) ), ENT_QUOTES, 'UTF-8' );
		if ( $label !== $name ) {
			$at = $end + 6;
			continue;
		}

		$html = dte_team_replace_title_div(
			$html,
			'<div class="h6 sub text-quaternary title">',
			$end + 6,
			800,
			$title,
			true
		);

		$window = substr( $html, $at, 1200 );
		if ( preg_match( '/data-src="#([^"]+)"/', $window, $src ) ) {
			$html = dte_team_patch_bio_popup( $html, $src[1], $title, $bio );
		}

		break;
	}

	return $html;
}

/**
 * Replace the inner title of the first matching heading in a bounded window.
 *
 * @param string $html       Page HTML.
 * @param string $open       Opening div tag.
 * @param int    $from       Search start.
 * @param int    $limit      Max bytes to search.
 * @param string $title      New title.
 * @param bool   $keep_after Keep a trailing <br> or " | " suffix.
 * @return string
 */
function dte_team_replace_title_div( $html, $open, $from, $limit, $title, $keep_after ) {
	$window = substr( $html, $from, $limit );
	$at     = strpos( $window, $open );
	if ( false === $at ) {
		return $html;
	}
	$abs   = $from + $at;
	$inner = strpos( $html, '>', $abs );
	$close = strpos( $html, '</div>', $inner );
	if ( false === $inner || false === $close ) {
		return $html;
	}
	++$inner;
	$current = substr( $html, $inner, $close - $inner );
	$suffix  = '';
	if ( $keep_after ) {
		$br = stripos( $current, '<br' );
		if ( false !== $br ) {
			$suffix = substr( $current, $br );
		} else {
			$pipe = strpos( $current, ' | ' );
			if ( false !== $pipe ) {
				$suffix = substr( $current, $pipe );
			}
		}
	}
	$prefix = ( '' === $suffix ) ? ' ' : '';
	$new    = $prefix . esc_html( $title ) . ( '' !== $suffix ? $suffix : ' ' );

	return substr( $html, 0, $inner ) . $new . substr( $html, $close );
}

/**
 * Replace the bio popup title and paragraphs for one trainer.
 *
 * @param string $html  Page HTML.
 * @param string $bio_id Popup id without #.
 * @param string $title New title.
 * @param string $bio   Bio HTML.
 * @return string
 */
function dte_team_patch_bio_popup( $html, $bio_id, $title, $bio ) {
	$needle = 'id="' . $bio_id . '"';
	$pos    = 0;
	while ( false !== ( $pos = strpos( $html, $needle, $pos ) ) ) {
		$look = substr( $html, max( 0, $pos - 90 ), 110 );
		if ( false === strpos( $look, 'wi-team-cards-bio' ) ) {
			$pos += strlen( $needle );
			continue;
		}
		$open = strrpos( substr( $html, 0, $pos ), '<div class="wi-team-cards-bio' );
		if ( false === $open || ! function_exists( 'dte_html_div_span' ) ) {
			return $html;
		}
		$span = dte_html_div_span( $html, $open );
		if ( ! $span ) {
			return $html;
		}

		$block = substr( $html, $open, $span[1] + 6 - $open );
		$block = dte_team_replace_title_div(
			$block,
			'<div class="h5 sub text-primary mb-5 text-lg-start text-center">',
			0,
			strlen( $block ),
			$title,
			true
		);

		$content_at = strpos( $block, '<div class="content' );
		if ( false !== $content_at ) {
			$content_span = dte_html_div_span( $block, $content_at );
			if ( $content_span ) {
				$block = substr( $block, 0, $content_span[0] ) . $bio . substr( $block, $content_span[1] );
			}
		} else {
			$p_at    = strpos( $block, '<p' );
			$close_a = strpos( $block, 'data-fancybox-close' );
			if ( false !== $p_at && false !== $close_a && $p_at < $close_a ) {
				$block = substr( $block, 0, $p_at ) . $bio . ' ' . substr( $block, $close_a );
			}
		}

		return substr( $html, 0, $open ) . $block . substr( $html, $span[1] + 6 );
	}

	return $html;
}

/**
 * Replace the trainer cards on the meet-trainers page.
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
/**
 * Updated 9-member staff roster for Dog Training Elite Kansas City.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_team_kansas_city_roster() {
	$base = trailingslashit( get_template_directory_uri() ) . 'assets/images/team/kansas-city/';
	return array(
		array(
			'id'         => 991001,
			'name'       => 'Chuck Klingsick',
			'title'      => 'Owner/ President',
			'bio'        => "As the Owner of Dog Training Elite Kansas City, Chuck is passionate about strengthening the bond between dogs and their families. Originally from the St. Louis area, Chuck lived in Indiana, where he met his wife and started a family, before settling in Kansas City.\n\nAn entrepreneur from an early age, Chuck owned a photography business while attending college before embarking on a successful, 30-year career in software development and project management. A career transition provided the opportunity to pursue his lifelong passion for dogs and helping others.\n\nDrawn to Dog Training Elite\xE2\x80\x99s relationship-based training philosophy, Chuck is dedicated to improving the quality of life for dogs and their owners through effective communication, trust, and consistency. He takes pride in helping families experience the confidence, companionship, and freedom that come with a well-trained dog.\n\nOutside of work, Chuck enjoys fishing, volunteering with the Knights of Columbus, and spending time outdoors with his three dogs: Zeta, Stark, and Sir Isaac Newton.",
			'photo'      => $base . 'chuck-klingsick.jpg',
			'photo_webp' => '',
			'pages'      => array( 'kansas-city' ),
			'active'     => true,
		),
		array(
			'id'         => 991002,
			'name'       => 'Cat Klingsick',
			'title'      => 'Master Trainer',
			'bio'        => "A lifelong Kansas City-area resident, Cat has always believed that dogs are more than pets\xE2\x80\x94they are cherished members of the family. Her passion for dogs and their well-being has inspired her dedication to helping families strengthen their relationships with their canine companions through trust, communication, and effective training.\n\nFrom an early age, Cat knew she wanted a career working with dogs, particularly in K-9 handling and training. She recalls, \xE2\x80\x9CWhile my best friend dreamed of becoming a doctor, I always knew I wanted to work with dogs- especially training them.\xE2\x80\x9D\n\nCat brings genuine compassion, enthusiasm, and a lifelong love of dogs to her work at Dog Training Elite, where she enjoys helping dogs and their owners build lasting bonds.\n\nOutside of work, Cat enjoys photography, hiking, writing, and exploring the outdoors. She also loves spending time with her own four-legged companion, Ygritte, an adorable Black Labrador and Saint Bernard mix.",
			'photo'      => $base . 'cat-klingsick.jpg',
			'photo_webp' => '',
			'pages'      => array( 'kansas-city' ),
			'active'     => true,
		),
		array(
			'id'         => 991003,
			'name'       => 'Kaylee Phillips',
			'title'      => 'Trainer/ Office Admin',
			'bio'        => "Kaylee\xE2\x80\x99s journey with Dog Training Elite began in November 2021 when she sought guidance on obtaining a service dog. Inspired by her experience as a client, she discovered a passion for helping others build stronger relationships with their dogs.\n\nAfter more than a decade in the green industry, Kaylee pursued her new calling, joining Dog Training Elite\xE2\x80\x99s trainer apprenticeship program in October 2022. Since then, her role has evolved into operations, where she supports clients, trainers, and the overall training experience.\n\n\xE2\x80\x9CMy purpose is to help others navigate the same overwhelming journey I once faced when seeking a service dog.\xE2\x80\x9D\n\nA lifelong Kansas City-area resident, Kaylee brings compassion, firsthand experience, and dedication to every client interaction. She currently lives in Kansas City with her two beloved Golden Retrievers, Olivia and Flora, her service dog.",
			'photo'      => $base . 'kaylee-phillips.jpg',
			'photo_webp' => '',
			'pages'      => array( 'kansas-city' ),
			'active'     => true,
		),
		array(
			'id'         => 991005,
			'name'       => 'Kim Brennan',
			'title'      => 'Trainer',
			'bio'        => "Kim\xE2\x80\x99s lifelong passion for animals began at age five when her grandfather, affectionately known as \xE2\x80\x9CGrandpa Doc,\xE2\x80\x9D gave her a pony for her birthday. That special gift sparked a love for animals that has remained a defining part of her life.\n\nOver the years, Kim has bred and shown Quarter Horses, worked with and hunted alongside Labrador Retrievers, and even taught her Egyptian Mau cats to perform tricks. Originally from Nebraska, she has lived in 12 different states, gaining a wealth of experiences and perspectives along the way.\n\nFollowing a successful career in the paper industry, where she advanced to a corporate leadership role in quality management and operations, Kim has made Lee\xE2\x80\x99s Summit her home.\n\nNow embracing an exciting new chapter with Dog Training Elite, Kim combines her professional experience with her lifelong love of animals to help families build stronger connections, improve communication, and develop lasting relationships with their beloved canine companions.",
			'photo'      => $base . 'kim-brennan.jpg',
			'photo_webp' => '',
			'pages'      => array( 'kansas-city' ),
			'active'     => true,
		),
		array(
			'id'         => 991006,
			'name'       => 'Elaine Walsh',
			'title'      => 'Office Admin/ Marketing',
			'bio'        => "Born in Kansas City, Elaine has lived in several states, but Kansas City has always been home. After earning her degree in Elementary Education, she taught third and fifth grades in Las Vegas before returning to Kansas City.\n\nElaine has always had a deep compassion for animals, particularly senior dogs and those with special needs. Her passion for dog training began with Ollie, her beloved Carolina Dog who was born completely blind. Through patience and specialized commands, she helped Ollie navigate the world, discovering the extraordinary bond that training can create.\n\nToday, Elaine brings her teaching experience, compassion, and love of animals to Dog Training Elite, helping families build stronger relationships with their dogs.\n\nOutside of work, Elaine enjoys spending time with her boyfriend and family, watching true crime documentaries, and sharing life with her two dogs, Rudie, a playful Pit Bull mix, and Lola, an intelligent German Shepherd/Belgian Malinois mix.",
			'photo'      => $base . 'elaine-walsh.jpg',
			'photo_webp' => '',
			'pages'      => array( 'kansas-city' ),
			'active'     => true,
		),
		array(
			'id'         => 991007,
			'name'       => 'Delaney Neath',
			'title'      => 'Trainer',
			'bio'        => "Delaney has been a dedicated member of the Dog Training Elite team for three years, bringing a genuine passion for animals and a strong foundation in animal behavior to her work as a trainer.\n\nShe graduated from the Animal Behavior Institute with specialized education in Wildlife Rehabilitation, Canine Behavior, with an emphasis on Service Dog Training, and Zoo and Aquarium Science. Her diverse background reflects her commitment to understanding animal behavior and improving the lives of animals and the people who care for them.\n\nOutside of Dog Training Elite, Delaney enjoys breeding and working with reptiles, creating art, and reading. Her compassion for animals extends beyond her professional work, as she frequently provides temporary care for stray and orphaned animals, including kittens, rabbits, and puppies. She lovingly bottle-feeds and nurtures them until local rescue organizations can provide permanent care.",
			'photo'      => $base . 'delaney-neath.jpg',
			'photo_webp' => '',
			'pages'      => array( 'kansas-city' ),
			'active'     => true,
		),
		array(
			'id'         => 991008,
			'name'       => 'Simone Holden',
			'title'      => 'Trainer',
			'bio'        => "Simone is currently completing her degree in Public Health at Xavier University of Louisiana. Through her experience working with dogs, Simone has developed a strong understanding of their behavior and has a natural ability to connect with dogs and make them feel safe.\n\nSimone\xE2\x80\x99s passion for dog training was inspired by the loss of her childhood Basenji, which taught her firsthand how important training is to a dog\xE2\x80\x99s safety. That experience is what motivates Simone to help other families avoid similar situations.\n\nSimone plans to further her career in animal training by working with service dogs, law enforcement K9s, and eventually other animals.\n\nFor Simone, dog training is more than a career; it\xE2\x80\x99s an opportunity to make a meaningful difference in the lives of animals and the people who love them.",
			'photo'      => $base . 'simone-holden.jpg',
			'photo_webp' => '',
			'pages'      => array( 'kansas-city' ),
			'active'     => true,
		),
		array(
			'id'         => 991009,
			'name'       => 'Blaire Borchert',
			'title'      => 'Junior Apprentice',
			'bio'        => "Blaire has been a member of the Dog Training Elite team since 2021, serving as a junior apprentice and dog walker. Her passion for animals and dedication to their care have continued to grow through her hands-on experience, including her work at Cuddle Up Pup, where she has been employed since 2023.\n\nBlaire\xE2\x80\x99s love for animals extends beyond her professional life. At home, she enjoys spending time with her three cats and her Saint Bernard, Pepper. When she isn\xE2\x80\x99t working with animals, Blaire enjoys bike riding and spending time with friends.",
			'photo'      => $base . 'blaire-borchert.jpg',
			'photo_webp' => '',
			'pages'      => array( 'kansas-city' ),
			'active'     => true,
		),
	);
}

function dte_apply_team_frontend( $html, $path ) {
	$path     = '/' . trim( (string) $path, '/' );
	$page_key = 'national';
	$is_loc   = false;

	// Ticket: Spencers — remove Richard only (no longer at Kentuckiana).
	if ( preg_match( '#^/kentuckiana(?:/|$)#', $path ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Richard' ) );
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Richard' );
		}
	}

	// Ticket: Doug Pfaff (Indianapolis & Carmel/Fishers) — remove Sonia Padjen.
	if ( preg_match( '#^/(?:indianapolis|carmel-fishers)(?:/|$)#', $path ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Sonia Padjen' ) );
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Sonia Padjen' );
		}
	}

	// Ticket: DTE KC — remove Gabrielle Mallory and Taylor Bogart from all KC pages.
	if ( preg_match( '#^/kansas-city(?:/|$)#', $path ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Gabrielle Mallory', 'Taylor Bogart' ) );
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Gabrielle Mallory' );
			$html = dte_location_strip_named_team_blocks( $html, 'Taylor Bogart' );
		}
	}

	// Ticket: DTE Charlotte — remove Kimberly from all Charlotte pages.
	if ( preg_match( '#^/charlotte(?:/|$)#', $path ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Kimberly' ) );
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Kimberly' );
		}
	}

	// Ticket: DTE Treasure Coast — remove Nate and Madison (Madi) from all Treasure Coast pages.
	if ( preg_match( '#^/(?:port-st-lucie|treasure-coast|treasurecoast)(?:/|$)#', $path ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Nate', 'Madison', 'Madi' ) );
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Nate' );
			$html = dte_location_strip_named_team_blocks( $html, 'Madison' );
			$html = dte_location_strip_named_team_blocks( $html, 'Madi' );
		}
	}

	// Ticket: DTE Little Rock — remove Holley/Holly Tinnell from all Little Rock pages.
	if ( preg_match( '#^/little-rock(?:/|$)#', $path ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Holley Tinnell', 'Holly Tinnell' ) );
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Holley Tinnell' );
			$html = dte_location_strip_named_team_blocks( $html, 'Holly Tinnell' );
		}
	}

	// Ticket: DTE Savannah — remove Jackson Hendrix from all Savannah pages.
	if ( preg_match( '#^/savannah(?:/|$)#', $path ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Jackson Hendrix' ) );
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Jackson Hendrix' );
		}
	}

	// Ticket: DTE Richmond — remove Matthew Perales from all Richmond pages.
	if ( preg_match( '#^/richmond(?:-va)?(?:/|$)#', $path ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Matthew Perales', 'Matt Perales', 'Perales' ) );
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Matthew Perales' );
			$html = dte_location_strip_named_team_blocks( $html, 'Matt Perales' );
		}
	}

	if ( '/about/meet-trainers' !== $path ) {
		if ( substr( $path, -20 ) !== '/about/meet-trainers' && false === strpos( $html, 'wi-team-cards-1' ) && false === strpos( $html, 'data-fancybox="team"' ) ) {
			return $html;
		}
		$is_loc   = true;
		$page_key = dte_team_page_key_from_path( $path );
		if ( '' === $page_key ) {
			$html = dte_apply_team_location_visibility( $html, $path );
			return dte_apply_team_location_bios( $html );
		}
		$members = dte_get_team(
			array(
				'active_only' => true,
				'page'        => $page_key,
			)
		);
		// Ticket: Oakley Thorn (SLC) — restore missing trainer Charlie Mason from archived SLC Meet the Team.
		if ( 'salt-lake-city' === $page_key ) {
			$has_charlie = false;
			foreach ( $members as $m ) {
				if ( isset( $m['name'] ) && false !== stripos( (string) $m['name'], 'Charlie Mason' ) ) {
					$has_charlie = true;
					break;
				}
			}
			if ( ! $has_charlie ) {
				$members[] = array(
					'id'         => 990001,
					'name'       => 'Charlie Mason',
					'title'      => 'Trainer',
					'bio'        => 'Charlie and her dog, Wiley, are the newest addition to the Dog Training Elite SLC team. Charlie has worked with dogs for the past 3 years. From daycares, kennels, dog boarding and training, she loves helping dogs become the best versions of themselves. She also enjoys teaching clients how to train their dream dog.',
					'photo'      => '',
					'photo_webp' => '',
					'pages'      => array( 'salt-lake-city' ),
					'active'     => true,
				);
			}
		}

		// Ticket: DTE KC — full updated 9-member staff roster.
		if ( 'kansas-city' === $page_key ) {
			$members = dte_team_kansas_city_roster();
		}

		// Ticket: DTE West Houston — update Alexandria photo and add Trois Shine.
		if ( 'west-houston' === $page_key ) {
			$wh_base       = trailingslashit( get_template_directory_uri() ) . 'assets/images/team/west-houston/';
			$has_alexandria = false;
			$has_trois      = false;
			foreach ( $members as &$m ) {
				$mname = isset( $m['name'] ) ? (string) $m['name'] : '';
				if ( false !== stripos( $mname, 'Alexandria' ) ) {
					$m['photo']      = $wh_base . 'alexandria.jpg';
					$m['photo_webp'] = '';
					$has_alexandria  = true;
				}
				if ( false !== stripos( $mname, 'Trois Shine' ) ) {
					$has_trois = true;
				}
			}
			unset( $m );
			if ( ! $has_alexandria ) {
				$members[] = array(
					'id'         => 992001,
					'name'       => 'Alexandria',
					'title'      => 'Trainer',
					'bio'        => '',
					'photo'      => $wh_base . 'alexandria.jpg',
					'photo_webp' => '',
					'pages'      => array( 'west-houston' ),
					'active'     => true,
				);
			}
			if ( ! $has_trois ) {
				$members[] = array(
					'id'         => 992002,
					'name'       => 'Trois Shine',
					'title'      => 'Trainer',
					'bio'        => "With over 17 years of hands-on experience working with dogs, Trois brings a wealth of knowledge, patience, and passion to every dog he works with. Throughout his career, he has worked with dogs in many capacities and has gained extensive experience in dog behaviors and body language. His experience spans all breeds, sizes, and stages of life, from young puppies to giant breeds, and includes working with reactive and aggressive dogs that require specialized care, understanding, and patience. Trois is passionate about helping dogs become the best versions of themselves and believes in taking the time to understand each dog's individual needs, personality, and challenges. His goal is to build confidence, strengthen the bond between dogs and their owners, and help create happier, healthier relationships through effective training of not just the dog, but the owners too!",
					'photo'      => $wh_base . 'trois-shine.jpg',
					'photo_webp' => '',
					'pages'      => array( 'west-houston' ),
					'active'     => true,
				);
			}
		}

		// Ticket: DTE Columbus — add Edward Solano Johnson.
		if ( 'columbus' === $page_key ) {
			$col_base   = trailingslashit( get_template_directory_uri() ) . 'assets/images/team/columbus/';
			$has_edward = false;
			foreach ( $members as $m ) {
				if ( false !== stripos( isset( $m['name'] ) ? (string) $m['name'] : '', 'Edward Solano Johnson' ) ) {
					$has_edward = true;
					break;
				}
			}
			if ( ! $has_edward ) {
				$members[] = array(
					'id'         => 992003,
					'name'       => 'Edward Solano Johnson',
					'title'      => 'Trainer',
					'bio'        => "Hi, my name is Edward. I was born and raised in Honduras, Central America, and came to the United States in 2013. I am a graduate of Mount Vernon Nazarene University with a degree in Pastoral Ministry. Nowadays, I serve as a Co-Lead Pastor at the Westerville Church of the Nazarene during the day and a dog trainer for Dog Training Elite in the evenings!\n\nAfter getting Numa, our Aussiedoodle, it did not take long for my wife and me to realize that we needed help with training. Numa was such an active dog-she needed a lot of physical and mental stimulation. I came across Dog Training Elite when looking for a trainer, and I am so happy that we chose this team to help us train Numa. Now, I'm a part of the Dog Training Elite team, and I am so excited to help dogs reach their potential!\n\nIn my free time, I enjoy reading poetry, playing music, hiking, and running with Numa!",
					'photo'      => $col_base . 'edward-solano-johnson.jpg',
					'photo_webp' => '',
					'pages'      => array( 'columbus' ),
					'active'     => true,
				);
			}
			$has_hannah = false;
			foreach ( $members as $m ) {
				if ( false !== stripos( isset( $m['name'] ) ? (string) $m['name'] : '', 'Hannah Frankfather' ) ) {
					$has_hannah = true;
					break;
				}
			}
			if ( ! $has_hannah ) {
				$members[] = array(
					'id'         => 992004,
					'name'       => 'Hannah Frankfather',
					'title'      => 'Admin',
					'bio'        => "Hi, my name is Hannah! I’m originally from Sandusky, Ohio, and moved to Columbus to study Psychology at The Ohio State University. I initially planned to pursue a career in counseling, as I’ve always had a passion for helping others and making a positive impact in my community.\n\nGrowing up, we always had a dog in the house. My parents trained our family dog, Myla, to become a therapy dog so my mom could bring her into local nursing homes. Getting to see the difference Myla made firsthand is what first sparked my interest in therapy and service dog work.\n\nBeing part of Dog Training Elite has been a great way to combine my passion for helping people with my love for dogs. In my free time, I enjoy visiting farmers markets and thrift stores, spending time with family and friends, and trying out new spots around the Columbus area!",
					'photo'      => $col_base . 'hannah-frankfather.jpg',
					'photo_webp' => '',
					'pages'      => array( 'columbus' ),
					'active'     => true,
				);
			}
		}
		// No assigned trainers for this location: keep mirrored cards, only hide inactive.
		if ( ! $members ) {
			$html = dte_apply_team_location_visibility( $html, $path );
			return dte_apply_team_location_bios( $html );
		}
	} else {
		if ( false === strpos( $html, 'wi-team-cards-1' ) ) {
			return $html;
		}
		$members = dte_get_team(
			array(
				'active_only' => true,
				'page'        => 'national',
			)
		);
	}

	$cards = '';
	$bios  = '';
	foreach ( $members as $member ) {
		$cards .= dte_team_card_html( $member, $page_key );
		$bios  .= dte_team_bio_html_block( $member );
	}

	$open = '<div class="row justify-content-center wi-team-cards-1">';
	$at   = strpos( $html, $open );

	// Location page that already has mirrored trainer cards: keep existing trainers,
	// deduplicate any trainer overridden in DB, and append new DB trainers + bios.
	if ( $is_loc && false !== $at && function_exists( 'dte_html_div_span' ) ) {
		$html     = dte_apply_team_location_visibility( $html, $path );
		$html     = dte_apply_team_location_bios( $html );
		$db_names = array();
		foreach ( $members as $member ) {
			if ( ! empty( $member['name'] ) ) {
				$db_names[] = (string) $member['name'];
			}
		}
		if ( $db_names ) {
			$html = dte_team_remove_named_cards( $html, $db_names );
		}
		$at = strpos( $html, $open );
		if ( false === $at ) {
			return $html;
		}
		$span = dte_html_div_span( $html, $at );
		if ( ! $span ) {
			return $html;
		}
		$html      = substr( $html, 0, $span[1] ) . $cards . substr( $html, $span[1] );
		$insert_at = $span[1] + strlen( $cards ) + strlen( '</div>' );
		$html      = substr( $html, 0, $insert_at ) . $bios . substr( $html, $insert_at );
		$isolated  = preg_replace( '#\bdata-fancybox="team"(\s+data-src="\#([^"]+)")#i', 'data-fancybox="$2"$1', $html );
		return is_string( $isolated ) ? $isolated : $html;
	}

	// Homepage / inner-page team slider (<div class="row slider"> with data-fancybox="team").
	if ( $is_loc && false === $at && false !== strpos( $html, 'data-fancybox="team"' ) && function_exists( 'dte_html_div_span' ) ) {
		$html     = dte_apply_team_location_visibility( $html, $path );
		$html     = dte_apply_team_location_bios( $html );
		$fb_pos   = strpos( $html, 'data-fancybox="team"' );
		$row_pos  = false !== $fb_pos ? strrpos( substr( $html, 0, $fb_pos ), '<div class="row slider">' ) : false;
		if ( false !== $row_pos ) {
			$rspan = dte_html_div_span( $html, $row_pos );
			if ( $rspan ) {
				$row_html     = substr( $html, $rspan[0], $rspan[1] - $rspan[0] );
				$slider_cards = '';
				$slider_bios  = '';
				foreach ( $members as $member ) {
					$mname = trim( (string) $member['name'] );
					if ( 'kansas-city' !== $page_key && $mname !== '' && false !== stripos( $row_html, $mname ) ) {
						continue;
					}
					$slider_cards .= dte_team_slider_card_html( $member );
					$slider_bios  .= dte_team_bio_html_block( $member );
				}
				if ( $slider_cards !== '' ) {
					if ( 'kansas-city' === $page_key ) {
						$open_len  = strlen( '<div class="row slider">' );
						$html      = substr( $html, 0, $rspan[0] + $open_len ) . $slider_cards . substr( $html, $rspan[1] );
						$insert_at = $rspan[0] + $open_len + strlen( $slider_cards ) + strlen( '</div>' );
						return substr( $html, 0, $insert_at ) . $slider_bios . substr( $html, $insert_at );
					}
					$html      = substr( $html, 0, $rspan[1] ) . $slider_cards . substr( $html, $rspan[1] );
					$insert_at = $rspan[1] + strlen( $slider_cards ) + strlen( '</div>' );
					return substr( $html, 0, $insert_at ) . $slider_bios . substr( $html, $insert_at );
				}
				return $html;
			}
		}
	}

	$html = dte_team_strip_bios( $html );
	$at   = strpos( $html, $open );

	// Location shells sometimes lack the Oak cards row (home clone + zip wall).
	// Inject a cards section under the hero and drop the zip gate heading.
	if ( false === $at && $is_loc && $cards !== '' ) {
		$html  = dte_team_strip_location_zip_heading( $html );
		$block = '<section class="bump-up" style="--bump-up:5rem"><div class="container">'
			. $open . $cards . '</div></div></section>' . $bios;
		// Prefer after the Meet-the-Team hero section (shared-hub zip wall).
		if ( preg_match( '#(<section\b[^>]*\bhero-section\b[^>]*>)(.*?)(</section>)#is', $html, $hm, PREG_OFFSET_CAPTURE ) ) {
			$hero_inner = $hm[2][0];
			if ( preg_match( '#Meet the Team#i', $hero_inner ) ) {
				$end = $hm[3][1] + strlen( $hm[3][0] );
				return substr( $html, 0, $end ) . $block . substr( $html, $end );
			}
		}
		if ( preg_match( '#(<h[12]\b[^>]*>\s*Meet the Team\s*</h[12]>)#i', $html, $hm, PREG_OFFSET_CAPTURE ) ) {
			$end = $hm[1][1] + strlen( $hm[1][0] );
			return substr( $html, 0, $end ) . $block . substr( $html, $end );
		}
		$replaced = preg_replace( '#</main>#i', $block . '</main>', $html, 1 );
		if ( is_string( $replaced ) && $replaced !== $html ) {
			return $replaced;
		}
		$replaced = preg_replace( '#</body>#i', $block . '</body>', $html, 1 );
		return is_string( $replaced ) ? $replaced : $html;
	}

	if ( false === $at || ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}
	$span = dte_html_div_span( $html, $at );
	if ( ! $span ) {
		return $html;
	}

	$html      = substr( $html, 0, $span[0] ) . $cards . substr( $html, $span[1] );
	$insert_at = $span[0] + strlen( $cards ) + strlen( '</div>' );

	return substr( $html, 0, $insert_at ) . $bios . substr( $html, $insert_at );
}

/**
 * Remove the mirrored zip-gate heading on location Meet the Trainers shells.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_team_strip_location_zip_heading( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$stripped = preg_replace(
		'#<h[12]\b[^>]*>\s*Enter your zipcode to see your local dog trainers\s*</h[12]>#i',
		'',
		$html,
		1
	);
	return is_string( $stripped ) ? $stripped : $html;
}

/**
 * Hide inactive trainers already printed on a location Meet the Trainers page.
 *
 * Does not rebuild location card lists from assignments (mirrored HTML stays source of truth).
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
function dte_apply_team_location_visibility( $html, $path ) {
	unset( $path );

	$hide = array();
	foreach ( dte_get_team() as $member ) {
		if ( empty( $member['active'] ) ) {
			$hide[] = (string) $member['name'];
		}
	}

	if ( ! $hide ) {
		return $html;
	}

	return dte_team_remove_named_cards( $html, $hide );
}

/**
 * Remove the original bio popups.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_team_strip_bios( $html ) {
	$needle = '<div class="wi-team-cards-bio';
	while ( false !== ( $at = strpos( $html, $needle ) ) ) {
		if ( ! function_exists( 'dte_html_div_span' ) ) {
			break;
		}
		$span = dte_html_div_span( $html, $at );
		if ( ! $span ) {
			break;
		}
		$html = substr( $html, 0, $at ) . substr( $html, $span[1] + 6 );
	}

	return $html;
}

/**
 * One trainer card.
 *
 * @param array<string, mixed> $member Trainer.
 * @return string
 */
function dte_team_card_dba_html( $member, $page_key = '' ) {
	$dba  = '';
	$page = sanitize_title( (string) $page_key );
	if ( $page === '' && ! empty( $member['pages'] ) && is_array( $member['pages'] ) ) {
		$page = sanitize_title( (string) $member['pages'][0] );
	}
	if ( $page === 'oklahoma-city' ) {
		$dba = '<br /> <span class="dba">Dog Training Elite Oklahoma</span>';
	} elseif ( $page !== '' && $page !== 'national' && function_exists( 'dte_get_location_by_slug' ) ) {
		$loc_row = dte_get_location_by_slug( $page );
		if ( is_array( $loc_row ) && ! empty( $loc_row['name'] ) ) {
			$dba = '<br /> <span class="dba">' . esc_html( (string) $loc_row['name'] ) . '</span>';
		}
	}
	return $dba;
}

/**
 * One homepage slider trainer card (<button data-fancybox="team">).
 *
 * @param array<string, mixed> $member Trainer.
 * @return string
 */
function dte_team_slider_card_html( $member ) {
	$name = esc_html( (string) $member['name'] );
	$id   = 'dte-team-' . (int) $member['id'];
	$pic  = dte_team_picture_html( $member );
	if ( '' === trim( $pic ) ) {
		$media = '<div class="no-avatar" style="min-height:260px;background:var(--quaternary);color:var(--light);display:flex;flex-direction:column;justify-content:center;align-items:center;gap:0.375rem;padding:1.5rem 1.25rem;"><i class="fa-light fa-dog" style="font-size:1.875rem"></i><div class="text" style="font-size:1.125rem;font-weight:700;">Photo Coming Soon</div></div>';
	} else {
		if ( false === strpos( $pic, 'class="' ) ) {
			$pic = str_replace( '<img ', '<img class="img" ', $pic );
		} else {
			$pic = preg_replace( '#(<img\b[^>]*\bclass=")([^"]*)#i', '$1$2 img', $pic, 1 );
		}
		$media = '<picture> ' . $pic . ' </picture>';
	}

	return '<div class="col-lg-3 col-md-5 col-sm-10 col-11 scroll-cols" role="tabpanel" tabindex="0"> <button data-fancybox="team" data-src="#' . esc_attr( $id ) . '" class="item"> ' . $media . ' <div class="name-wrapper wrapping-display-name"> <div class="name"> ' . $name . ' </div> </div> </button> </div> ';
}

/**
 * One trainer card.
 *
 * @param array<string, mixed> $member   Trainer.
 * @param string               $page_key Page key.
 * @return string
 */
function dte_team_card_html( $member, $page_key = '' ) {
	$name  = esc_html( (string) $member['name'] );
	$title = esc_html( (string) $member['title'] );
	$dba   = dte_team_card_dba_html( $member, $page_key );
	$id    = 'dte-team-' . (int) $member['id'];
	$bio   = '';
	if ( '' !== trim( (string) $member['bio'] ) ) {
		$bio = '<div class="bio-btn"> <button type="button" class="btn btn-primary" data-fancybox="' . esc_attr( $id ) . '" data-src="#' . esc_attr( $id ) . '">Read Bio</button> </div> ';
	}
	$pic   = dte_team_picture_html( $member );
	$media = '' !== trim( $pic )
		? '<picture> ' . $pic . ' </picture>'
		: '<div class="no-avatar"><i class="fa-light fa-dog"></i><div class="text">Photo Coming Soon</div></div>';

	return '<div class="col-lg-4 col-xl-3 col-md-6 col-12"> <div class="item"> <div class="img"> ' . $media . ' </div> <div class="sticker"> <div class="img-sticker"> <i class="fa-light fa-wreath-laurel"></i> </div> </div> <div class="box"> <div class="details"> <div class="h6 text-primary mb-1"> ' . $name . ' </div> <div class="h6 sub text-quaternary title"> ' . $title . $dba . ' </div> </div> ' . $bio . ' </div> </div> </div> ';
}

/**
 * Bio popup for one trainer.
 *
 * @param array<string, mixed> $member Trainer.
 * @return string
 */
function dte_team_bio_html_block( $member ) {
	if ( '' === trim( (string) $member['bio'] ) ) {
		return '';
	}

	$name  = esc_html( (string) $member['name'] );
	$title = esc_html( (string) $member['title'] );
	$id    = 'dte-team-' . (int) $member['id'];
	$bio   = dte_team_bio_html( (string) $member['bio'] );
	$pic   = dte_team_picture_html( $member, true );
	$media = '' !== trim( $pic )
		? '<picture> ' . $pic . ' </picture>'
		: '<div class="no-avatar"><i class="fa-light fa-dog"></i><div class="text">Photo Coming Soon</div></div>';

	return '<div class="wi-team-cards-bio container" data-move-to-body id="' . esc_attr( $id ) . '"> <div class="row"> <div class="col-lg-4 mb-lg-0 mb-10"> <div class="img"> ' . $media . ' </div> </div> <div class="col-lg-8"> <div class="h5 text-primary mb-1 text-lg-start text-center"> ' . $name . ' </div> <div class="h5 sub text-primary mb-5 text-lg-start text-center"> ' . $title . ' </div> ' . $bio . ' <a class="btn btn-primary" data-fancybox-close>Close</a> </div> </div> </div> ';
}

/**
 * Picture markup for a trainer photo.
 *
 * @param array<string, mixed> $member Trainer.
 * @param bool                 $top Keep the face at the top of the bio photo.
 * @return string
 */
function dte_team_picture_html( $member, $top = false ) {
	$photo = esc_url( (string) $member['photo'] );
	$webp  = esc_url( (string) $member['photo_webp'] );
	$alt   = esc_attr( trim( (string) $member['name'] . ( '' !== (string) $member['title'] ? ' - ' . (string) $member['title'] : '' ) ) );
	$html  = '';
	if ( '' !== $webp ) {
		$html .= '<source type="image/webp" srcset="' . $webp . '" /> ';
	}
	if ( '' !== $photo ) {
		$html .= '<source type="image/jpeg" srcset="' . $photo . '" /> ';
		$style = $top ? ' style="object-position:top"' : '';
		$html .= '<img alt="' . $alt . '" src="' . $photo . '"' . $style . ' />';
	}

	return $html;
}

/**
 * Live pages trainers can be assigned to.
 *
 * @return array<int, array{key:string,label:string,path:string}>
 */
function dte_team_page_catalog() {
	$pages   = array();
	$pages[] = array(
		'key'   => 'national',
		'label' => __( 'National Meet the Trainers', 'dogtrainingelite' ),
		'path'  => '/about/meet-trainers',
	);

	if ( ! function_exists( 'dte_get_locations' ) ) {
		return $pages;
	}

	foreach ( dte_get_locations() as $location ) {
		$status = isset( $location['publish_status'] ) ? strtolower( (string) $location['publish_status'] ) : 'published';
		if ( 'draft' === $status ) {
			continue;
		}
		$slug = function_exists( 'dte_location_slug' ) ? dte_location_slug( (string) $location['path'] ) : trim( (string) $location['path'], '/' );
		$slug = sanitize_title( $slug );
		if ( '' === $slug ) {
			continue;
		}
		$name = trim( (string) $location['name'] );
		if ( '' === $name ) {
			$name = ucwords( str_replace( '-', ' ', $slug ) );
		}
		$pages[] = array(
			'key'   => $slug,
			'label' => $name,
			'path'  => '/' . $slug . '/about/meet-trainers',
		);
	}

	return $pages;
}

/**
 * Page key from a request path.
 *
 * @param string $path Request path.
 * @return string
 */
function dte_team_page_key_from_path( $path ) {
	$path = '/' . trim( (string) $path, '/' );
	if ( '/about/meet-trainers' === $path ) {
		return 'national';
	}
	if ( preg_match( '#^/([^/]+)/about/meet-trainers$#', $path, $match ) ) {
		$slug = sanitize_title( $match[1] );
		// Shared hubs (/chicago?location=chitown): use the picked studio, not the hub slug.
		if ( $slug !== '' && function_exists( 'dte_requested_hub_member' ) ) {
			$member = dte_requested_hub_member( $slug );
			if ( is_string( $member ) && $member !== '' ) {
				return sanitize_title( $member );
			}
		}
		return $slug;
	}
	if ( function_exists( 'dte_match_location_prefix' ) ) {
		$loc_match = dte_match_location_prefix( $path );
		if ( $loc_match && ! empty( $loc_match['location'] ) ) {
			$slug = function_exists( 'dte_location_public_slug' )
				? sanitize_title( (string) dte_location_public_slug( $loc_match['location'] ) )
				: '';
			if ( $slug !== '' && function_exists( 'dte_requested_hub_member' ) ) {
				$member = dte_requested_hub_member( $slug );
				if ( is_string( $member ) && $member !== '' ) {
					return sanitize_title( $member );
				}
			}
			if ( $slug !== '' ) {
				return $slug;
			}
		}
	}

	return '';
}

/**
 * Default page keys inferred from a trainer photo URL.
 *
 * @param string $photo Photo URL.
 * @return array<int, string>
 */
function dte_team_default_pages_for_photo( $photo ) {
	$pages = array( 'national' );
	if ( preg_match( '#/locations/([a-z0-9\-]+)/#i', (string) $photo, $match ) ) {
		$slug = sanitize_title( $match[1] );
		if ( '' !== $slug && 'national' !== $slug ) {
			$pages[] = $slug;
		}
	}

	return array_values( array_unique( $pages ) );
}

/**
 * Normalize page keys.
 *
 * @param mixed $pages Raw pages.
 * @return array<int, string>
 */
function dte_team_normalize_pages( $pages ) {
	if ( ! is_array( $pages ) ) {
		return array();
	}

	$allowed = array();
	foreach ( dte_team_page_catalog() as $page ) {
		$allowed[ $page['key'] ] = true;
	}

	$out = array();
	foreach ( $pages as $page ) {
		$key = sanitize_title( (string) $page );
		if ( '' === $key ) {
			continue;
		}
		if ( 'about-meet-trainers' === $key || 'meet-trainers' === $key ) {
			$key = 'national';
		}
		if ( ! isset( $allowed[ $key ] ) && 'national' !== $key ) {
			// Keep unknown location keys from CSV/photo so drafts still round-trip.
			if ( ! preg_match( '/^[a-z0-9\-]+$/', $key ) ) {
				continue;
			}
		}
		$out[] = $key;
	}

	return array_values( array_unique( $out ) );
}

/**
 * Decode pages JSON.
 *
 * @param string $value Stored value.
 * @return array<int, string>
 */
function dte_team_decode_pages( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return array();
	}
	$decoded = json_decode( $value, true );
	if ( ! is_array( $decoded ) ) {
		return dte_team_normalize_pages( preg_split( '/[|,]/', $value ) );
	}

	return dte_team_normalize_pages( $decoded );
}

/**
 * Encode pages JSON.
 *
 * @param array<int, string> $pages Page keys.
 * @return string
 */
function dte_team_encode_pages( $pages ) {
	$pages = dte_team_normalize_pages( $pages );
	$json  = wp_json_encode( array_values( $pages ) );

	return is_string( $json ) ? $json : '[]';
}

/**
 * Remove trainer cards and bio popups by display name.
 *
 * @param string             $html  Page HTML.
 * @param array<int, string> $names Names to remove.
 * @return string
 */
function dte_team_remove_named_cards( $html, $names ) {
	$names = array_values( array_unique( array_filter( array_map( 'strval', $names ) ) ) );
	if ( ! $names || ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	$open = '<div class="row justify-content-center wi-team-cards-1">';
	$at   = strpos( $html, $open );
	if ( false === $at ) {
		return $html;
	}
	$span = dte_html_div_span( $html, $at );
	if ( ! $span ) {
		return $html;
	}

	$cards = substr( $html, $span[0], $span[1] - $span[0] );
	$bio_ids = array();
	$parts   = preg_split( '/(?=<div class="col-lg-4 col-xl-3 col-md-6 col-12">)/', $cards );
	if ( ! is_array( $parts ) ) {
		return $html;
	}

	$kept = array();
	foreach ( $parts as $part ) {
		if ( '' === trim( $part ) || false === strpos( $part, 'col-lg-4 col-xl-3 col-md-6 col-12' ) ) {
			if ( '' !== trim( $part ) && false === strpos( $part, 'col-lg-4' ) ) {
				$kept[] = $part;
			}
			continue;
		}
		$name = '';
		if ( preg_match( '#<div class="h6 text-primary mb-1">\s*(.*?)\s*</div>#s', $part, $match ) ) {
			$name = html_entity_decode( trim( wp_strip_all_tags( $match[1] ) ), ENT_QUOTES, 'UTF-8' );
		}
		if ( '' !== $name && in_array( $name, $names, true ) ) {
			if ( preg_match( '/data-src="#([^"]+)"/', $part, $bio ) ) {
				$bio_ids[] = $bio[1];
			}
			continue;
		}
		$kept[] = $part;
	}

	$html = substr( $html, 0, $span[0] ) . implode( '', $kept ) . substr( $html, $span[1] );

	foreach ( array_unique( $bio_ids ) as $bio_id ) {
		$needle = 'id="' . $bio_id . '"';
		$pos    = strpos( $html, $needle );
		if ( false === $pos ) {
			continue;
		}
		$start = strrpos( substr( $html, 0, $pos ), '<div class="wi-team-cards-bio' );
		if ( false === $start ) {
			continue;
		}
		$bio_span = dte_html_div_span( $html, $start );
		if ( ! $bio_span ) {
			continue;
		}
		$html = substr( $html, 0, $bio_span[0] ) . substr( $html, $bio_span[1] + 6 );
	}

	return $html;
}
