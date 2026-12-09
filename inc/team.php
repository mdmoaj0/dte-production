<?php
/**
 * Trainer records and the Management → Team screen.
 *
 * The meet-trainers page fills its cards and bios from these records.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_TEAM_DB = '1';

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
		menu_order int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY menu_order (menu_order)
	) {$charset};";

	dbDelta( $sql );
	update_option( 'dte_team_db_version', DTE_TEAM_DB );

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
				<p class="dte-lead"><?php esc_html_e( 'Trainers shown on the Meet the Trainers page. Each person has a photo, title, and bio.', 'dogtrainingelite' ); ?></p>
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
				<p><?php esc_html_e( 'Columns: name, title, photo, bio. A matching name and title updates that trainer. Separate bio paragraphs with a blank line.', 'dogtrainingelite' ); ?></p>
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
					<input type="search" id="dte-search" placeholder="<?php esc_attr_e( 'Search by name, title, or bio', 'dogtrainingelite' ); ?>">
				</label>
				<div class="dte-bulk">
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
			<div class="dte-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-modal-title">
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
					<div class="dte-images">
						<div class="dte-image">
							<span><?php esc_html_e( 'Photo', 'dogtrainingelite' ); ?></span>
							<button type="button" class="dte-image-btn" data-input="dte-photo"><?php esc_html_e( 'Choose image', 'dogtrainingelite' ); ?></button>
							<input type="hidden" id="dte-photo" value="">
						</div>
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
 * @return array<int, array<string, mixed>>
 */
function dte_get_team() {
	global $wpdb;

	$table = dte_team_table();
	$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY menu_order ASC, id ASC", ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$items = array();
	foreach ( $rows as $row ) {
		$items[] = array(
			'id'         => (int) $row['id'],
			'name'       => (string) $row['name'],
			'title'      => (string) $row['title'],
			'photo'      => (string) $row['photo'],
			'photo_webp' => (string) $row['photo_webp'],
			'bio'        => dte_team_bio_text( (string) $row['bio'] ),
		);
	}

	return $items;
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
	);
	$format = array( '%s', '%s', '%s', '%s', '%s' );

	if ( $id > 0 ) {
		$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", $id ) );
		if ( ! $exists ) {
			return new WP_Error( 'dte_team_missing', __( 'That trainer no longer exists.', 'dogtrainingelite' ) );
		}
		$wpdb->update( $table, $data, array( 'id' => $id ), $format, array( '%d' ) );
		return $id;
	}

	$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
	$wpdb->insert( $table, $data, array( '%s', '%s', '%s', '%s', '%s', '%d' ) );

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

	return array(
		'name'       => $name,
		'title'      => isset( $raw['title'] ) ? sanitize_text_field( (string) $raw['title'] ) : '',
		'photo'      => $photo,
		'photo_webp' => $webp,
		'bio'        => dte_team_bio_html( isset( $raw['bio'] ) ? (string) $raw['bio'] : '' ),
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
		);
		$format = array( '%s', '%s', '%s', '%s', '%s' );

		if ( $match ) {
			$wpdb->update( $table, $data, array( 'id' => $match ), $format, array( '%d' ) );
			++$updated;
			continue;
		}

		$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
		$wpdb->insert( $table, $data, array( '%s', '%s', '%s', '%s', '%s', '%d' ) );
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
 * Replace the trainer cards on the meet-trainers page.
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
function dte_apply_team_frontend( $html, $path ) {
	$norm = '/' . trim( (string) $path, '/' );
	$meet = substr( $norm, -20 ) === '/about/meet-trainers';
	if ( ! $meet || false === strpos( $html, 'wi-team-cards-1' ) ) {
		return $html;
	}

	$members = dte_get_team();
	if ( ! $members ) {
		return $html;
	}

	$cards = '';
	$bios  = '';
	foreach ( $members as $member ) {
		$cards .= dte_team_card_html( $member );
		$bios  .= dte_team_bio_html_block( $member );
	}

	$html = dte_team_strip_bios( $html );
	$open = '<div class="row justify-content-center wi-team-cards-1">';
	$at   = strpos( $html, $open );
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
function dte_team_card_html( $member ) {
	$name  = esc_html( (string) $member['name'] );
	$title = esc_html( (string) $member['title'] );
	$id    = 'dte-team-' . (int) $member['id'];
	$bio   = '';
	if ( '' !== trim( (string) $member['bio'] ) ) {
		$bio = '<div class="bio-btn"> <a class="btn btn-primary" href="#" role="button" data-fancybox="team" data-src="#' . esc_attr( $id ) . '">Read Bio</a> </div> ';
	}

	return '<div class="col-lg-4 col-xl-3 col-md-6 col-12"> <div class="item"> <div class="img"> <picture> ' . dte_team_picture_html( $member ) . ' </picture> </div> <div class="sticker"> <div class="img-sticker"> <i class="fa-light fa-wreath-laurel"></i> </div> </div> <div class="box"> <div class="details"> <div class="h6 text-primary mb-1"> ' . $name . ' </div> <div class="h6 sub text-quaternary title"> ' . $title . ' </div> </div> ' . $bio . ' </div> </div> </div> ';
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

	return '<div class="wi-team-cards-bio container" data-move-to-body id="' . esc_attr( $id ) . '"> <div class="row"> <div class="col-lg-4 mb-lg-0 mb-10"> <div class="img"> <picture> ' . dte_team_picture_html( $member, true ) . ' </picture> </div> </div> <div class="col-lg-8"> <div class="h5 text-primary mb-1 text-lg-start text-center"> ' . $name . ' </div> <div class="h5 sub text-primary mb-5 text-lg-start text-center"> ' . $title . ' </div> ' . $bio . ' <a class="btn btn-primary" data-fancybox-close>Close</a> </div> </div> </div> ';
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
