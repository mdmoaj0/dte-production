<?php
/**
 * Location records and the Management screen.
 *
 * The Management screen stores locations. A matching public URL fills its
 * location card, heading, and map pin from that record.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_LOCATIONS_DB = '6';

add_action( 'init', 'dte_locations_install' );
add_action( 'admin_menu', 'dte_locations_admin_menu' );
add_action( 'admin_enqueue_scripts', 'dte_locations_admin_assets' );
add_action( 'wp_ajax_dte_locations', 'dte_locations_ajax' );
add_action( 'wp_ajax_dte_near_location', 'dte_near_location_ajax' );
add_action( 'wp_ajax_nopriv_dte_near_location', 'dte_near_location_ajax' );
add_action( 'wp_ajax_dte_zip_location', 'dte_zip_location_ajax' );
add_action( 'wp_ajax_nopriv_dte_zip_location', 'dte_zip_location_ajax' );

/**
 * Table name.
 *
 * @return string
 */
function dte_locations_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_locations';
}

/**
 * Create the table once and seed the sample studios when it is empty.
 */
function dte_locations_install() {
	if ( get_option( 'dte_locations_db_version' ) === DTE_LOCATIONS_DB && get_option( 'dte_locations_seeded' ) ) {
		dte_locations_ensure_widget_columns();
		dte_locations_repair_cities();
		dte_locations_repair_market_cities();
		dte_locations_ensure_missing_markets();
		dte_locations_seed_new_mexico_widgets();
		return;
	}

	// Already-seeded production: only add missing columns. Do not rescan/backfill on a live request.
	if ( get_option( 'dte_locations_seeded' ) ) {
		dte_locations_ensure_widget_columns();
		update_option( 'dte_locations_db_version', DTE_LOCATIONS_DB );
		dte_locations_repair_cities();
		dte_locations_repair_market_cities();
		dte_locations_ensure_missing_markets();
		dte_locations_seed_new_mexico_widgets();
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = dte_locations_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		location_num int(11) NOT NULL DEFAULT 0,
		name varchar(191) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		state varchar(20) NOT NULL DEFAULT '',
		tagline text NOT NULL,
		phone varchar(40) NOT NULL DEFAULT '',
		address text NOT NULL,
		areas text NOT NULL,
		about text NOT NULL,
		hero_image varchar(500) NOT NULL DEFAULT '',
		photo varchar(500) NOT NULL DEFAULT '',
		lat varchar(32) NOT NULL DEFAULT '',
		lng varchar(32) NOT NULL DEFAULT '',
		path varchar(191) NOT NULL DEFAULT '',
		url varchar(500) NOT NULL DEFAULT '',
		webchat_snippet longtext NOT NULL,
		lead_form_snippet longtext NOT NULL,
		webchat_enabled tinyint(1) NOT NULL DEFAULT 1,
		lead_form_enabled tinyint(1) NOT NULL DEFAULT 1,
		tracking_enabled tinyint(1) NOT NULL DEFAULT 1,
		tracking_scripts longtext NOT NULL,
		publish_status varchar(20) NOT NULL DEFAULT 'published',
		redirect_url varchar(500) NOT NULL DEFAULT '/',
		menu_order int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY location_num (location_num)
	) {$charset};";

	dbDelta( $sql );
	dte_locations_ensure_widget_columns();
	update_option( 'dte_locations_db_version', DTE_LOCATIONS_DB );
	dte_locations_backfill_places();
	dte_locations_repair_cities();

	if ( get_option( 'dte_locations_seeded' ) ) {
		dte_locations_ensure_missing_markets();
		return;
	}

	$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	if ( 0 === $count ) {
		$samples = array(
			array( 5, 'Dog Training Elite Gilbert', 'Gilbert', 'AZ', 'In-home and facility training for every dog and every owner.', '3853 E Derringer Way , Gilbert, AZ 85248', "Queen Creek\nChandler\nMesa\nSan Tan Valley", '/gilbert', 'https://dogtrainingelite.com/gilbert' ),
			array( 13, 'Dog Training Elite Mesa', 'Mesa', 'AZ', 'In-home and facility training for every dog and every owner.', '2909 S Dobson Rd Suite 15, Mesa, AZ 85202', "Gilbert\nTempe\nChandler\nApache Junction", '/mesa', 'https://dogtrainingelite.com/mesa' ),
			array( 2, 'Dog Training Elite Phoenix', 'Phoenix', 'AZ', "Arizona's leading dog trainers!", '20 E Thomas Road. Suite 2200, Phoenix, AZ 85012', "Ahwatukee\nScottsdale\nTempe\nChandler\nGlendale\nPeoria\nCave Creek\nParadise Valley", '/phoenix', 'https://dogtrainingelite.com/phoenix' ),
		);

		foreach ( $samples as $index => $row ) {
			$wpdb->insert(
				$table,
				array(
					'location_num' => $row[0],
					'name'         => $row[1],
					'city'         => $row[2],
					'state'        => $row[3],
					'tagline'      => $row[4],
					'address'      => $row[5],
					'areas'        => $row[6],
					'path'         => $row[7],
					'url'          => $row[8],
					'menu_order'   => $index + 1,
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
			);
		}
	}

	update_option( 'dte_locations_seeded', 1 );
	dte_locations_repair_market_cities();
	dte_locations_ensure_missing_markets();
	dte_locations_seed_new_mexico_widgets();
}

/**
 * Public market labels that differ from the studio name or street address.
 *
 * @return array<string, string> Path slug => market city.
 */
function dte_location_known_market_cities() {
	return array(
		'albuquerque' => 'Albuquerque / Santa Fe',
	);
}

/**
 * True when a city value is only a US state name.
 *
 * @param string $city City label.
 * @return bool
 */
function dte_location_city_is_state_name( $city ) {
	$city = strtolower( trim( (string) $city ) );
	$states = array(
		'alabama', 'alaska', 'arizona', 'arkansas', 'california', 'colorado', 'connecticut', 'delaware',
		'florida', 'georgia', 'hawaii', 'idaho', 'illinois', 'indiana', 'iowa', 'kansas', 'kentucky',
		'louisiana', 'maine', 'maryland', 'massachusetts', 'michigan', 'minnesota', 'mississippi',
		'missouri', 'montana', 'nebraska', 'nevada', 'new hampshire', 'new jersey', 'new mexico',
		'new york', 'north carolina', 'north dakota', 'ohio', 'oklahoma', 'oregon', 'pennsylvania',
		'rhode island', 'south carolina', 'south dakota', 'tennessee', 'texas', 'utah', 'vermont',
		'virginia', 'washington', 'west virginia', 'wisconsin', 'wyoming',
	);

	return in_array( $city, $states, true );
}

/**
 * Fix market city labels so page headings match the live studio names.
 */
function dte_locations_repair_market_cities() {
	if ( get_option( 'dte_locations_market_cities_v1' ) === '1' ) {
		return;
	}

	global $wpdb;

	$table     = dte_locations_table();
	$rows      = $wpdb->get_results( "SELECT id, name, city, state, path FROM {$table}", ARRAY_A );
	$overrides = dte_location_known_market_cities();
	if ( ! is_array( $rows ) ) {
		return;
	}

	foreach ( $rows as $row ) {
		$slug  = trim( (string) $row['path'], '/' );
		$city  = trim( html_entity_decode( (string) $row['city'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$city  = preg_replace( '/\x{FEFF}/u', '', $city );
		$city  = trim( preg_replace( '/\s+/', ' ', (string) $city ) );
		$next  = $city;

		if ( isset( $overrides[ $slug ] ) ) {
			$next = $overrides[ $slug ];
		} elseif ( preg_match( '/^(.+?)\s+-\s+(.+)$/', $city, $match ) ) {
			$tail = trim( $match[2] );
			if ( $tail !== '' && ( sanitize_title( $tail ) === $slug || sanitize_title( $tail ) === sanitize_title( str_replace( array( ' / ', '/' ), ' ', $tail ) ) ) ) {
				$next = $tail;
			}
		}

		if ( dte_location_city_is_state_name( $next ) && ! isset( $overrides[ $slug ] ) ) {
			$from_name = dte_location_city_from_name( $row['name'] );
			if ( $from_name !== '' && ! dte_location_city_is_state_name( $from_name ) ) {
				$next = $from_name;
			} elseif ( $slug !== '' ) {
				$next = ucwords( str_replace( '-', ' ', $slug ) );
			}
		}

		if ( $next === $city ) {
			continue;
		}

		$wpdb->update(
			$table,
			array( 'city' => $next ),
			array( 'id' => (int) $row['id'] ),
			array( '%s' ),
			array( '%d' )
		);
	}

	update_option( 'dte_locations_market_cities_v1', '1' );
}

/**
 * Seed the New Mexico test widgets onto Albuquerque when that row has none yet.
 */
function dte_locations_seed_new_mexico_widgets() {
	if ( get_option( 'dte_locations_nm_widgets' ) === '1' ) {
		return;
	}

	global $wpdb;

	dte_locations_ensure_widget_columns();
	$table = dte_locations_table();
	$row   = $wpdb->get_row(
		"SELECT id, webchat_snippet, lead_form_snippet FROM {$table} WHERE path IN ('/albuquerque','albuquerque') OR location_num = 105 LIMIT 1",
		ARRAY_A
	);
	if ( ! is_array( $row ) ) {
		return;
	}

	$chat = dte_location_normalize_webchat_snippet(
		'<script src="https://cdn.apigateway.co/webchat-client..prod/sdk.js" data-widget-id="81fe460c-ddb1-11ef-a651-f6144e0769de" defer></script>'
	);
	$form = dte_location_normalize_lead_form_snippet(
		'<script async data-crm-form-widget src="https://www.cdnstyles.com/static/custom_form_widget/v1/custom_form.widget.js" data="eyJiYWNrZ3JvdW5kQ29sb3IiOiIjZmZmZmZmIiwiYmFzZVVSTCI6Imh0dHBzOi8vZm9ybXMtcHJvZC5hcGlnYXRld2F5LmNvIiwiYm9yZGVyQ29sb3IiOiIjZTFlNWU5IiwiYm9yZGVyUmFkaXVzIjoiOHB4IiwiYm9yZGVyU3R5bGUiOiJzb2xpZCIsImJvcmRlcldpZHRoIjoiMXB4IiwiZm9ybUlkIjoiRm9ybUNvbmZpZ0lELTM2NDE5YTI2LWNmYTEtNGYxNy1hMTY5LTNiYmY0Mjc3ODQ4MyIsInBhZGRpbmciOiIyNHB4IiwicHJpbWFyeUNvbG9yIjoiIzI4YTc0NSIsInByaW1hcnlGb250Q29sb3IiOiIjMzMzMzMzIiwid2lkdGgiOiIxMDAlIn0="></script>'
	);
	if ( is_wp_error( $chat ) || is_wp_error( $form ) ) {
		return;
	}

	$fields = array();
	if ( trim( (string) $row['webchat_snippet'] ) === '' ) {
		$fields['webchat_snippet'] = $chat;
	}
	if ( trim( (string) $row['lead_form_snippet'] ) === '' ) {
		$fields['lead_form_snippet'] = $form;
	}
	if ( $fields ) {
		$wpdb->update( $table, $fields, array( 'id' => (int) $row['id'] ) );
	}

	update_option( 'dte_locations_nm_widgets', '1' );
}

/**
 * Add Vendasta widget columns when an older table is still missing them.
 */
function dte_locations_ensure_widget_columns() {
	global $wpdb;

	$table = dte_locations_table();
	$cols  = $wpdb->get_col( "DESCRIBE {$table}", 0 );
	if ( ! is_array( $cols ) ) {
		return;
	}

	if ( ! in_array( 'webchat_snippet', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN webchat_snippet longtext NOT NULL AFTER url" );
	}
	if ( ! in_array( 'lead_form_snippet', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN lead_form_snippet longtext NOT NULL AFTER webchat_snippet" );
	}
	if ( ! in_array( 'webchat_enabled', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN webchat_enabled tinyint(1) NOT NULL DEFAULT 1 AFTER lead_form_snippet" );
	}
	if ( ! in_array( 'lead_form_enabled', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN lead_form_enabled tinyint(1) NOT NULL DEFAULT 1 AFTER webchat_enabled" );
	}
	if ( ! in_array( 'tracking_enabled', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN tracking_enabled tinyint(1) NOT NULL DEFAULT 1 AFTER lead_form_enabled" );
	}
	if ( ! in_array( 'tracking_scripts', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN tracking_scripts longtext NULL AFTER tracking_enabled" );
	}
	// Existing rows stay published; Draft only after an admin saves that status.
	if ( ! in_array( 'publish_status', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN publish_status varchar(20) NOT NULL DEFAULT 'published' AFTER tracking_scripts" );
	}
	if ( ! in_array( 'redirect_url', $cols, true ) ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN redirect_url varchar(500) NOT NULL DEFAULT '/' AFTER publish_status" );
	}
}

/**
 * Management menu with a Location screen.
 */
function dte_locations_admin_menu() {
	add_menu_page(
		__( 'Management', 'dogtrainingelite' ),
		__( 'Management', 'dogtrainingelite' ),
		'manage_options',
		'dte-locations',
		'dte_locations_admin_page',
		'dashicons-location-alt',
		58
	);

	add_submenu_page(
		'dte-locations',
		__( 'Location', 'dogtrainingelite' ),
		__( 'Location', 'dogtrainingelite' ),
		'manage_options',
		'dte-locations',
		'dte_locations_admin_page'
	);
}

/**
 * Styles and script for the Location screen only.
 *
 * @param string $hook Current admin page hook.
 */
function dte_locations_admin_assets( $hook ) {
	if ( 'toplevel_page_dte-locations' !== $hook ) {
		return;
	}

	$fonts = 'assets/fonts/fonts.css';
	$css   = 'assets/css/admin-locations.css';
	$js    = 'assets/js/admin-locations.js';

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
		'dte-admin-locations',
		get_template_directory_uri() . '/' . $js,
		array( 'jquery', 'media-editor' ),
		(string) filemtime( get_template_directory() . '/' . $js ),
		true
	);

	wp_localize_script(
		'dte-admin-locations',
		'dteLocations',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'dte_locations' ),
			'items'   => dte_get_locations(),
		)
	);
}

/**
 * Location management screen.
 */
function dte_locations_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="dte-app" id="dte-app">
		<header class="dte-top">
			<div>
				<p class="dte-kicker"><?php esc_html_e( 'Management', 'dogtrainingelite' ); ?></p>
				<h1><?php esc_html_e( 'Locations', 'dogtrainingelite' ); ?></h1>
				<p class="dte-lead"><?php esc_html_e( 'Each row is one studio. Its public URL, phone, address, map, and Cities We Serve list come from this screen. Pages and URLs that already exist stay in place.', 'dogtrainingelite' ); ?></p>
			</div>
			<div class="dte-top-actions">
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-export"><?php esc_html_e( 'Export CSV', 'dogtrainingelite' ); ?></button>
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-import-tracking"><?php esc_html_e( 'Import tracking CSV', 'dogtrainingelite' ); ?></button>
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-import-phones"><?php esc_html_e( 'Import phones CSV', 'dogtrainingelite' ); ?></button>
				<button type="button" class="dte-btn dte-btn-primary" id="dte-add"><?php esc_html_e( 'Add location', 'dogtrainingelite' ); ?></button>
			</div>
		</header>

		<section class="dte-drop" id="dte-drop">
			<input type="file" id="dte-csv" accept=".csv,text/csv" hidden>
			<input type="file" id="dte-tracking-csv" accept=".csv,text/csv" hidden>
			<input type="file" id="dte-phones-csv" accept=".csv,text/csv" hidden>
			<div>
				<strong><?php esc_html_e( 'Upload a CSV', 'dogtrainingelite' ); ?></strong>
				<p><?php esc_html_e( 'Location rows: location_num, name, address, path, url. Tracking: slug or url plus tracking_scripts. Phones: name or slug plus phone. Phone and tracking imports match URL, slug, or name and only update that field. Unmatched rows are listed for a manual paste.', 'dogtrainingelite' ); ?></p>
			</div>
			<button type="button" class="dte-btn dte-btn-ghost" id="dte-browse"><?php esc_html_e( 'Choose file', 'dogtrainingelite' ); ?></button>
		</section>

		<section class="dte-panel">
			<div class="dte-toolbar">
				<label class="dte-check-all">
					<input type="checkbox" id="dte-check-all" aria-label="<?php esc_attr_e( 'Select all locations', 'dogtrainingelite' ); ?>">
				</label>
				<label class="dte-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search locations', 'dogtrainingelite' ); ?></span>
					<input type="search" id="dte-search" placeholder="<?php esc_attr_e( 'Search by name, city, path, or number', 'dogtrainingelite' ); ?>">
				</label>
				<label class="dte-filter">
					<span class="screen-reader-text"><?php esc_html_e( 'Filter widgets', 'dogtrainingelite' ); ?></span>
					<select id="dte-filter">
						<option value=""><?php esc_html_e( 'All locations', 'dogtrainingelite' ); ?></option>
						<option value="chat-on"><?php esc_html_e( 'Chat on', 'dogtrainingelite' ); ?></option>
						<option value="chat-off"><?php esc_html_e( 'Chat off', 'dogtrainingelite' ); ?></option>
						<option value="form-on"><?php esc_html_e( 'Form on', 'dogtrainingelite' ); ?></option>
						<option value="form-off"><?php esc_html_e( 'Form off', 'dogtrainingelite' ); ?></option>
						<option value="tracking-on"><?php esc_html_e( 'Tracking on', 'dogtrainingelite' ); ?></option>
						<option value="tracking-off"><?php esc_html_e( 'Tracking off', 'dogtrainingelite' ); ?></option>
						<option value="published"><?php esc_html_e( 'Published', 'dogtrainingelite' ); ?></option>
						<option value="draft"><?php esc_html_e( 'Draft', 'dogtrainingelite' ); ?></option>
					</select>
				</label>
				<div class="dte-bulk">
					<label class="dte-filter">
						<span class="screen-reader-text"><?php esc_html_e( 'Bulk action', 'dogtrainingelite' ); ?></span>
						<select id="dte-bulk-action">
							<option value=""><?php esc_html_e( 'Bulk action', 'dogtrainingelite' ); ?></option>
							<option value="webchat_enabled:0"><?php esc_html_e( 'Disable web chat', 'dogtrainingelite' ); ?></option>
							<option value="webchat_enabled:1"><?php esc_html_e( 'Enable web chat', 'dogtrainingelite' ); ?></option>
							<option value="lead_form_enabled:0"><?php esc_html_e( 'Disable lead form', 'dogtrainingelite' ); ?></option>
							<option value="lead_form_enabled:1"><?php esc_html_e( 'Enable lead form', 'dogtrainingelite' ); ?></option>
							<option value="tracking_enabled:0"><?php esc_html_e( 'Disable tracking', 'dogtrainingelite' ); ?></option>
							<option value="tracking_enabled:1"><?php esc_html_e( 'Enable tracking', 'dogtrainingelite' ); ?></option>
							<option value="publish_status:published"><?php esc_html_e( 'Set Published', 'dogtrainingelite' ); ?></option>
							<option value="publish_status:draft"><?php esc_html_e( 'Set Draft', 'dogtrainingelite' ); ?></option>
						</select>
					</label>
					<button type="button" class="dte-btn dte-btn-primary" id="dte-bulk-apply" disabled><?php esc_html_e( 'Apply', 'dogtrainingelite' ); ?></button>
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
							<th><?php esc_html_e( 'No.', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Name', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Address', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Path', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'URL', 'dogtrainingelite' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody id="dte-rows"></tbody>
				</table>
			</div>
			<p class="dte-empty" id="dte-empty" hidden><?php esc_html_e( 'No locations yet. Add one, or drop in a CSV.', 'dogtrainingelite' ); ?></p>
			<details class="dte-name-match">
				<summary><?php esc_html_e( 'Select locations by name', 'dogtrainingelite' ); ?></summary>
				<p><?php esc_html_e( 'Paste one studio name per line, then select the matches. Bulk action only changes the switch. Snippets stay saved.', 'dogtrainingelite' ); ?></p>
				<textarea id="dte-name-list" rows="6" placeholder="Dog Training Elite West Houston&#10;Dog Training Elite Augusta"></textarea>
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-name-select"><?php esc_html_e( 'Select matches', 'dogtrainingelite' ); ?></button>
			</details>
		</section>

		<div class="dte-modal" id="dte-modal" hidden>
			<div class="dte-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-modal-title">
				<header>
					<h2 id="dte-modal-title"><?php esc_html_e( 'Add location', 'dogtrainingelite' ); ?></h2>
					<button type="button" class="dte-icon" id="dte-close" aria-label="<?php esc_attr_e( 'Close', 'dogtrainingelite' ); ?>">&times;</button>
				</header>
				<form id="dte-form">
					<input type="hidden" id="dte-id" value="">
					<label>
						<span><?php esc_html_e( 'Location number', 'dogtrainingelite' ); ?></span>
						<input type="number" id="dte-num" min="1" step="1" required>
					</label>
					<label>
						<span><?php esc_html_e( 'Name', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-name" required>
					</label>
					<div class="dte-split">
						<label>
							<span><?php esc_html_e( 'City', 'dogtrainingelite' ); ?></span>
							<input type="text" id="dte-city" placeholder="Phoenix">
						</label>
						<label>
							<span><?php esc_html_e( 'State', 'dogtrainingelite' ); ?></span>
							<input type="text" id="dte-state" maxlength="20" placeholder="AZ">
						</label>
					</div>
					<label>
						<span><?php esc_html_e( 'Tagline', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-tagline" placeholder="Arizona's leading dog trainers!">
					</label>
					<label>
						<span><?php esc_html_e( 'Phone', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-phone" placeholder="480-277-6659">
					</label>
					<div class="dte-images">
						<div class="dte-image">
							<span><?php esc_html_e( 'Hero image', 'dogtrainingelite' ); ?></span>
							<button type="button" class="dte-image-btn" data-input="dte-hero"><?php esc_html_e( 'Choose image', 'dogtrainingelite' ); ?></button>
							<input type="hidden" id="dte-hero" value="">
						</div>
						<div class="dte-image">
							<span><?php esc_html_e( 'Location photo', 'dogtrainingelite' ); ?></span>
							<button type="button" class="dte-image-btn" data-input="dte-photo"><?php esc_html_e( 'Choose image', 'dogtrainingelite' ); ?></button>
							<input type="hidden" id="dte-photo" value="">
						</div>
					</div>
					<label>
						<span><?php esc_html_e( 'Address', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-address" required>
					</label>
					<label>
						<span><?php esc_html_e( 'Path', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-path" placeholder="/phoenix" required>
					</label>
					<label>
						<span><?php esc_html_e( 'URL', 'dogtrainingelite' ); ?></span>
						<input type="url" id="dte-url" placeholder="https://dogtrainingelite.com/phoenix">
					</label>
					<div class="dte-split">
						<label>
							<span><?php esc_html_e( 'Status', 'dogtrainingelite' ); ?></span>
							<select id="dte-publish-status">
								<option value="published"><?php esc_html_e( 'Published', 'dogtrainingelite' ); ?></option>
								<option value="draft"><?php esc_html_e( 'Draft', 'dogtrainingelite' ); ?></option>
							</select>
						</label>
						<label id="dte-redirect-wrap">
							<span><?php esc_html_e( 'Redirect URL', 'dogtrainingelite' ); ?></span>
							<input type="text" id="dte-redirect-url" value="/" placeholder="/">
							<small><?php esc_html_e( 'When Draft, every page under this location (home, about, reviews, and the rest) 301s here. Default is the homepage (/). Live pages stay unchanged until you switch a location to Draft.', 'dogtrainingelite' ); ?></small>
						</label>
					</div>
					<label>
						<span><?php esc_html_e( 'Surrounding areas', 'dogtrainingelite' ); ?></span>
						<textarea id="dte-areas" placeholder="Scottsdale&#10;Tempe&#10;Chandler"></textarea>
						<small><?php esc_html_e( 'One city per line (commas also work). When this field has cities, it fully controls the Surrounding Areas list on the site. A city that already has a page keeps that URL.', 'dogtrainingelite' ); ?></small>
					</label>
					<label>
						<span><?php esc_html_e( 'Local note', 'dogtrainingelite' ); ?></span>
						<textarea id="dte-about" placeholder="<?php esc_attr_e( 'Optional. Leave blank to use the shared studio story.', 'dogtrainingelite' ); ?>"></textarea>
					</label>
					<div class="dte-widget-block">
						<p class="dte-widget-kicker"><?php esc_html_e( 'Vendasta / AscendPro widgets', 'dogtrainingelite' ); ?></p>
						<p class="dte-widget-help"><?php esc_html_e( 'Paste the snippets for this studio only. Floating web chat appears on every page under this location. The lead form replaces the assessment forms on those pages. Disable a widget to turn it off without deleting the snippet.', 'dogtrainingelite' ); ?></p>
						<label class="dte-toggle-row">
							<input type="checkbox" id="dte-webchat-enabled" value="1" checked>
							<span><?php esc_html_e( 'Enable web chat for this location', 'dogtrainingelite' ); ?></span>
						</label>
						<label>
							<span><?php esc_html_e( 'Web chat snippet', 'dogtrainingelite' ); ?></span>
							<textarea id="dte-webchat" class="dte-snippet" rows="6" placeholder='&lt;script src="https://cdn.apigateway.co/webchat-client..prod/sdk.js" data-widget-id="…" data-widget-type="group" defer&gt;&lt;/script&gt;'></textarea>
							<small><?php esc_html_e( 'Paste the web chat script. The widget ID and data-widget-type are kept. A group widget needs data-widget-type="group" or the chat will not start.', 'dogtrainingelite' ); ?></small>
						</label>
						<label class="dte-toggle-row">
							<input type="checkbox" id="dte-lead-form-enabled" value="1" checked>
							<span><?php esc_html_e( 'Enable lead form for this location', 'dogtrainingelite' ); ?></span>
						</label>
						<label>
							<span><?php esc_html_e( 'Lead form snippet', 'dogtrainingelite' ); ?></span>
							<textarea id="dte-lead-form" class="dte-snippet" rows="6" placeholder='&lt;script async data-crm-form-widget src="https://www.cdnstyles.com/static/custom_form_widget/v1/custom_form.widget.js" data="…"&gt;&lt;/script&gt;'></textarea>
							<small><?php esc_html_e( 'Paste the Vendasta lead form embed for this studio.', 'dogtrainingelite' ); ?></small>
						</label>
					</div>
					<div class="dte-widget-block">
						<p class="dte-widget-kicker"><?php esc_html_e( 'Tracking', 'dogtrainingelite' ); ?></p>
						<p class="dte-widget-help"><?php esc_html_e( 'Scripts saved here load on this studio’s pages only: the location home and every page under it, such as training, blog, and cities. Other locations and the rest of the site are unchanged. Disable tracking to stop those scripts without deleting them.', 'dogtrainingelite' ); ?></p>
						<label class="dte-toggle-row">
							<input type="checkbox" id="dte-tracking-enabled" value="1" checked>
							<span><?php esc_html_e( 'Enable tracking for this location', 'dogtrainingelite' ); ?></span>
						</label>
						<div class="dte-code-field">
							<span class="dte-code-label"><?php esc_html_e( 'Tracking scripts', 'dogtrainingelite' ); ?></span>
							<div class="dte-code" id="dte-tracking-editor">
								<pre class="dte-code-gutter" aria-hidden="true">1</pre>
								<textarea id="dte-tracking" class="dte-code-input" spellcheck="false" wrap="off" autocomplete="off" autocorrect="off" autocapitalize="off" placeholder="<?php echo esc_attr( "<script async src=\"https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXX\"></script>\n<script>\n  gtag('config', 'G-XXXXXXXX');\n</script>\n\n<script>\n  fbq('init', '000000000000000');\n  fbq('track', 'PageView');\n</script>" ); ?>"></textarea>
							</div>
							<small><?php esc_html_e( 'Paste several script tags, one after another. A measurement ID on its own line (G-, AW-, GTM-, or UA-) works too. A script already on the page is not added again.', 'dogtrainingelite' ); ?></small>
						</div>
					</div>
					<p class="dte-form-error" id="dte-form-error" hidden></p>
					<footer>
						<button type="button" class="dte-btn dte-btn-ghost" id="dte-cancel"><?php esc_html_e( 'Cancel', 'dogtrainingelite' ); ?></button>
						<button type="submit" class="dte-btn dte-btn-primary" id="dte-save"><?php esc_html_e( 'Save location', 'dogtrainingelite' ); ?></button>
					</footer>
				</form>
			</div>
		</div>

		<div class="dte-toast" id="dte-toast" hidden></div>

		<div class="dte-modal" id="dte-progress" hidden>
			<div class="dte-dialog dte-progress-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-progress-title">
				<p class="dte-kicker"><?php esc_html_e( 'Import', 'dogtrainingelite' ); ?></p>
				<h2 id="dte-progress-title"><?php esc_html_e( 'Adding locations', 'dogtrainingelite' ); ?></h2>
				<p class="dte-progress-num" id="dte-progress-done">0</p>
				<p class="dte-progress-label" id="dte-progress-label"><?php esc_html_e( 'locations added', 'dogtrainingelite' ); ?></p>
				<div class="dte-progress-track" aria-hidden="true"><span id="dte-progress-bar"></span></div>
				<p class="dte-progress-meta" id="dte-progress-meta"></p>
				<div class="dte-progress-report" id="dte-progress-report" hidden>
					<div>
						<p class="dte-progress-kicker"><?php esc_html_e( 'Updated', 'dogtrainingelite' ); ?></p>
						<ul id="dte-progress-updated"></ul>
					</div>
					<div>
						<p class="dte-progress-kicker"><?php esc_html_e( 'Needs manual', 'dogtrainingelite' ); ?></p>
						<ul id="dte-progress-manual"></ul>
					</div>
				</div>
				<button type="button" class="dte-btn dte-btn-primary" id="dte-progress-close" hidden><?php esc_html_e( 'Done', 'dogtrainingelite' ); ?></button>
			</div>
		</div>

		<div class="dte-modal" id="dte-confirm" hidden>
			<div class="dte-dialog dte-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-confirm-title">
				<h2 id="dte-confirm-title"><?php esc_html_e( 'Delete locations', 'dogtrainingelite' ); ?></h2>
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
 * Ajax handler for list changes. The screen never reloads.
 */
function dte_locations_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You cannot manage locations.', 'dogtrainingelite' ) ), 403 );
	}

	check_ajax_referer( 'dte_locations', 'nonce' );

	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';

	if ( 'save' === $op ) {
		$raw    = isset( $_POST['item'] ) ? json_decode( wp_unslash( $_POST['item'] ), true ) : null;
		$result = dte_locations_save( is_array( $raw ) ? $raw : array() );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'locations' => dte_get_locations(),
				'message'   => __( 'Location saved.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'delete' === $op ) {
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		dte_locations_delete( $id );
		wp_send_json_success(
			array(
				'locations' => dte_get_locations(),
				'message'   => __( 'Location removed.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'bulk_widgets' === $op ) {
		$ids = isset( $_POST['ids'] ) ? json_decode( wp_unslash( $_POST['ids'] ), true ) : array();
		$ids = is_array( $ids ) ? array_values( array_filter( array_map( 'intval', $ids ) ) ) : array();
		$field   = isset( $_POST['field'] ) ? sanitize_key( wp_unslash( $_POST['field'] ) ) : '';
		$enabled = isset( $_POST['enabled'] ) && (string) wp_unslash( $_POST['enabled'] ) === '1' ? 1 : 0;
		$value   = isset( $_POST['value'] ) ? sanitize_key( wp_unslash( $_POST['value'] ) ) : '';
		$result  = dte_locations_set_widget_flags( $ids, $field, $enabled, $value );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'locations' => dte_get_locations(),
				'updated'   => (int) $result,
				'message'   => sprintf(
					/* translators: %d: number of locations updated */
					_n( 'Updated %d location.', 'Updated %d locations.', (int) $result, 'dogtrainingelite' ),
					(int) $result
				),
			)
		);
	}

	if ( 'delete_selected' === $op ) {
		$ids = isset( $_POST['ids'] ) ? json_decode( wp_unslash( $_POST['ids'] ), true ) : array();
		$ids = is_array( $ids ) ? array_values( array_filter( array_map( 'intval', $ids ) ) ) : array();
		if ( ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'Select at least one location.', 'dogtrainingelite' ) ), 400 );
		}
		$removed = dte_locations_delete_ids( $ids );
		wp_send_json_success(
			array(
				'locations' => dte_get_locations(),
				'message'   => sprintf(
					/* translators: %d: number removed */
					_n( '%d location removed.', '%d locations removed.', $removed, 'dogtrainingelite' ),
					$removed
				),
			)
		);
	}

	if ( 'delete_all' === $op ) {
		$removed = dte_locations_delete_ids( array(), true );
		wp_send_json_success(
			array(
				'locations' => dte_get_locations(),
				'message'   => sprintf(
					/* translators: %d: number removed */
					_n( '%d location removed.', '%d locations removed.', $removed, 'dogtrainingelite' ),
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

		$result = dte_locations_import_rows( $rows );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$payload = array(
			'added'   => (int) $result['added'],
			'updated' => (int) $result['updated'],
		);
		if ( ! empty( $_POST['finish'] ) ) {
			$payload['locations'] = dte_get_locations();
		}
		wp_send_json_success( $payload );
	}

	if ( 'import_tracking_batch' === $op ) {
		$rows = isset( $_POST['rows'] ) ? json_decode( wp_unslash( $_POST['rows'] ), true ) : null;
		if ( ! is_array( $rows ) ) {
			wp_send_json_error( array( 'message' => __( 'The CSV rows could not be read.', 'dogtrainingelite' ) ), 400 );
		}

		$result = dte_locations_import_tracking_rows( $rows );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$payload = $result;
		if ( ! empty( $_POST['finish'] ) ) {
			$payload['locations'] = dte_get_locations();
		}
		wp_send_json_success( $payload );
	}

	if ( 'import_phone_batch' === $op ) {
		$rows = isset( $_POST['rows'] ) ? json_decode( wp_unslash( $_POST['rows'] ), true ) : null;
		if ( ! is_array( $rows ) ) {
			wp_send_json_error( array( 'message' => __( 'The CSV rows could not be read.', 'dogtrainingelite' ) ), 400 );
		}

		$result = dte_locations_import_phone_rows( $rows );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$payload = $result;
		if ( ! empty( $_POST['finish'] ) ) {
			$payload['locations'] = dte_get_locations();
		}
		wp_send_json_success( $payload );
	}

	if ( 'import' === $op ) {
		if ( empty( $_FILES['csv']['tmp_name'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Choose a CSV file first.', 'dogtrainingelite' ) ), 400 );
		}

		$file = $_FILES['csv'];
		if ( ! empty( $file['error'] ) ) {
			wp_send_json_error( array( 'message' => __( 'The file could not be uploaded.', 'dogtrainingelite' ) ), 400 );
		}

		$result = dte_locations_import_file( $file['tmp_name'] );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'locations' => dte_get_locations(),
				'message'   => sprintf(
					/* translators: 1: rows added, 2: rows updated */
					__( 'CSV imported. %1$d added, %2$d updated.', 'dogtrainingelite' ),
					(int) $result['added'],
					(int) $result['updated']
				),
			)
		);
	}

	wp_send_json_error( array( 'message' => __( 'Unknown request.', 'dogtrainingelite' ) ), 400 );
}

/**
 * Locations in menu order.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_get_locations() {
	global $wpdb;

	dte_locations_install();

	$table = dte_locations_table();
	dte_locations_ensure_widget_columns();
	$cols          = $wpdb->get_col( "DESCRIBE {$table}", 0 );
	$tracking_sql  = is_array( $cols ) && in_array( 'tracking_scripts', $cols, true ) ? ', tracking_scripts' : '';
	$enabled_sql   = '';
	if ( is_array( $cols ) && in_array( 'webchat_enabled', $cols, true ) ) {
		$enabled_sql .= ', webchat_enabled';
	}
	if ( is_array( $cols ) && in_array( 'lead_form_enabled', $cols, true ) ) {
		$enabled_sql .= ', lead_form_enabled';
	}
	if ( is_array( $cols ) && in_array( 'tracking_enabled', $cols, true ) ) {
		$enabled_sql .= ', tracking_enabled';
	}
	$status_sql = '';
	if ( is_array( $cols ) && in_array( 'publish_status', $cols, true ) ) {
		$status_sql .= ', publish_status';
	}
	if ( is_array( $cols ) && in_array( 'redirect_url', $cols, true ) ) {
		$status_sql .= ', redirect_url';
	}
	$rows = $wpdb->get_results( "SELECT id, location_num, name, city, state, tagline, phone, address, areas, about, hero_image, photo, lat, lng, path, url, webchat_snippet, lead_form_snippet{$enabled_sql}{$tracking_sql}{$status_sql} FROM {$table} ORDER BY menu_order ASC, name ASC", ARRAY_A );

	if ( ! is_array( $rows ) ) {
		return array();
	}

	$locations = array();
	foreach ( $rows as $row ) {
		$status = isset( $row['publish_status'] ) ? strtolower( trim( (string) $row['publish_status'] ) ) : 'published';
		if ( 'draft' !== $status ) {
			$status = 'published';
		}
		$redirect = isset( $row['redirect_url'] ) ? trim( (string) $row['redirect_url'] ) : '/';
		if ( '' === $redirect ) {
			$redirect = '/';
		}
		$locations[] = array(
			'id'                => (int) $row['id'],
			'location_num'      => (int) $row['location_num'],
			'name'              => (string) $row['name'],
			'city'              => (string) $row['city'],
			'state'             => (string) $row['state'],
			'tagline'           => (string) $row['tagline'],
			'phone'             => (string) $row['phone'],
			'address'           => (string) $row['address'],
			'areas'             => (string) $row['areas'],
			'about'             => (string) $row['about'],
			'hero_image'        => (string) $row['hero_image'],
			'photo'             => (string) $row['photo'],
			'lat'               => (string) $row['lat'],
			'lng'               => (string) $row['lng'],
			'path'              => (string) $row['path'],
			'url'               => (string) $row['url'],
			'webchat_snippet'   => isset( $row['webchat_snippet'] ) ? (string) $row['webchat_snippet'] : '',
			'lead_form_snippet' => isset( $row['lead_form_snippet'] ) ? (string) $row['lead_form_snippet'] : '',
			'webchat_enabled'   => array_key_exists( 'webchat_enabled', $row ) ? (int) $row['webchat_enabled'] : 1,
			'lead_form_enabled' => array_key_exists( 'lead_form_enabled', $row ) ? (int) $row['lead_form_enabled'] : 1,
			'tracking_enabled'  => array_key_exists( 'tracking_enabled', $row ) ? (int) $row['tracking_enabled'] : 1,
			'tracking_scripts'  => isset( $row['tracking_scripts'] ) ? (string) $row['tracking_scripts'] : '',
			'publish_status'    => $status,
			'redirect_url'      => $redirect,
		);
	}

	return $locations;
}

/**
 * Look up coordinates for an address. Results are stored on the location row.
 *
 * @param string $address Street address.
 * @param string $city    City.
 * @param string $state   State.
 * @return array{lat:string,lng:string}|null
 */
function dte_location_geocode( $address, $city, $state ) {
	$query = preg_replace( '/\b(suite|ste|unit|apt)\s*#?\s*[\w-]+/i', '', (string) $address );
	$query = trim( preg_replace( '/\s+/', ' ', (string) $query ), " ,." );
	if ( '' === $query ) {
		$query = trim( $city . ' ' . $state );
	}

	$response = wp_remote_get(
		'https://photon.komoot.io/api/?limit=1&q=' . rawurlencode( $query ),
		array(
			'timeout' => 12,
			'headers' => array(
				'User-Agent' => 'DogTrainingEliteTheme/1.0',
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return null;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $data['features'][0]['geometry']['coordinates'] ) && '' !== trim( $city . $state ) ) {
		$response = wp_remote_get(
			'https://photon.komoot.io/api/?limit=1&q=' . rawurlencode( trim( $city . ' ' . $state . ' USA' ) ),
			array(
				'timeout' => 12,
				'headers' => array(
					'User-Agent' => 'DogTrainingEliteTheme/1.0',
				),
			)
		);
		if ( ! is_wp_error( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
		}
	}
	if ( empty( $data['features'][0]['geometry']['coordinates'] ) ) {
		return null;
	}

	$pair = $data['features'][0]['geometry']['coordinates'];

	return array(
		'lat' => (string) $pair[1],
		'lng' => (string) $pair[0],
	);
}

/**
 * Fill missing map coordinates, a few rows at a time.
 *
 * @param int $limit How many rows to look up.
 * @return int
 */
function dte_locations_geocode_pending( $limit = 6 ) {
	global $wpdb;

	dte_locations_install();

	$table = dte_locations_table();
	$limit = max( 1, (int) $limit );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, address, city, state FROM {$table} WHERE lat = '' ORDER BY id ASC LIMIT %d", $limit ), ARRAY_A );

	$done = 0;
	foreach ( (array) $rows as $row ) {
		$point = dte_location_geocode( $row['address'], $row['city'], $row['state'] );
		$wpdb->update(
			$table,
			array(
				'lat' => $point ? $point['lat'] : '0',
				'lng' => $point ? $point['lng'] : '0',
			),
			array( 'id' => (int) $row['id'] ),
			array( '%s', '%s' ),
			array( '%d' )
		);
		++$done;
		usleep( 120000 );
	}

	return $done;
}

/**
 * Store map coordinates for one location.
 *
 * @param int  $id    Row id.
 * @param bool $force Look up again even when coordinates already exist.
 */
function dte_location_refresh_coords( $id, $force = false ) {
	global $wpdb;

	$id = (int) $id;
	if ( $id < 1 ) {
		return;
	}

	$table = dte_locations_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT address, city, state, lat FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	if ( ! is_array( $row ) ) {
		return;
	}

	if ( ! $force && '' !== $row['lat'] && '0' !== $row['lat'] ) {
		return;
	}

	$point = dte_location_geocode( $row['address'], $row['city'], $row['state'] );
	$wpdb->update(
		$table,
		array(
			'lat' => $point ? $point['lat'] : '0',
			'lng' => $point ? $point['lng'] : '0',
		),
		array( 'id' => $id ),
		array( '%s', '%s' ),
		array( '%d' )
	);
}

/**
 * Validate one location.
 *
 * @param array<string, mixed> $raw Raw fields.
 * @return array<string, mixed>|WP_Error
 */
function dte_locations_sanitize( $raw ) {
	$num        = isset( $raw['location_num'] ) ? (int) $raw['location_num'] : 0;
	$name       = isset( $raw['name'] ) ? sanitize_text_field( $raw['name'] ) : '';
	$address    = isset( $raw['address'] ) ? sanitize_text_field( $raw['address'] ) : '';
	$path       = isset( $raw['path'] ) ? dte_location_slug( $raw['path'] ) : '';
	$url        = isset( $raw['url'] ) ? esc_url_raw( $raw['url'] ) : '';
	$city       = isset( $raw['city'] ) ? sanitize_text_field( $raw['city'] ) : '';
	$state      = isset( $raw['state'] ) ? strtoupper( sanitize_text_field( $raw['state'] ) ) : '';
	$tagline    = isset( $raw['tagline'] ) ? sanitize_text_field( $raw['tagline'] ) : '';
	$phone      = isset( $raw['phone'] ) ? sanitize_text_field( $raw['phone'] ) : '';
	$areas_raw = isset( $raw['areas'] ) ? (string) $raw['areas'] : '';
	$areas_raw = preg_replace( '/\s*[|,]\s*/', "\n", $areas_raw );
	$areas     = sanitize_textarea_field( is_string( $areas_raw ) ? $areas_raw : '' );
	$about      = isset( $raw['about'] ) ? sanitize_textarea_field( $raw['about'] ) : '';
	$hero_image = isset( $raw['hero_image'] ) ? esc_url_raw( $raw['hero_image'] ) : '';
	$photo      = isset( $raw['photo'] ) ? esc_url_raw( $raw['photo'] ) : '';
	$webchat    = isset( $raw['webchat_snippet'] ) ? dte_location_normalize_webchat_snippet( $raw['webchat_snippet'] ) : '';
	$lead_form  = isset( $raw['lead_form_snippet'] ) ? dte_location_normalize_lead_form_snippet( $raw['lead_form_snippet'] ) : '';
	$tracking   = array_key_exists( 'tracking_scripts', $raw ) ? dte_location_normalize_tracking_scripts( $raw['tracking_scripts'] ) : '';
	// Missing flags default on so legacy saves/CSV rows keep current live widgets.
	$webchat_enabled = array_key_exists( 'webchat_enabled', $raw )
		? ( ! empty( $raw['webchat_enabled'] ) && (string) $raw['webchat_enabled'] !== '0' ? 1 : 0 )
		: 1;
	$lead_form_enabled = array_key_exists( 'lead_form_enabled', $raw )
		? ( ! empty( $raw['lead_form_enabled'] ) && (string) $raw['lead_form_enabled'] !== '0' ? 1 : 0 )
		: 1;
	$tracking_enabled = array_key_exists( 'tracking_enabled', $raw )
		? ( ! empty( $raw['tracking_enabled'] ) && (string) $raw['tracking_enabled'] !== '0' ? 1 : 0 )
		: 1;
	// Missing status stays published so CSV/legacy saves never draft a live studio.
	$publish_status = isset( $raw['publish_status'] ) ? strtolower( sanitize_key( (string) $raw['publish_status'] ) ) : 'published';
	if ( 'draft' !== $publish_status ) {
		$publish_status = 'published';
	}
	$redirect_url = dte_locations_sanitize_redirect_url( isset( $raw['redirect_url'] ) ? $raw['redirect_url'] : '/' );

	if ( is_wp_error( $webchat ) ) {
		return $webchat;
	}
	if ( is_wp_error( $lead_form ) ) {
		return $lead_form;
	}
	if ( is_wp_error( $tracking ) ) {
		return $tracking;
	}

	if ( $num < 1 ) {
		return new WP_Error( 'dte_location', __( 'Location number must be 1 or greater.', 'dogtrainingelite' ) );
	}
	if ( '' === $name || '' === $address || '' === $path ) {
		return new WP_Error( 'dte_location', __( 'Name, address, and path are required.', 'dogtrainingelite' ) );
	}
	if ( '' !== $url && ! preg_match( '#^https?://#i', $url ) ) {
		return new WP_Error( 'dte_location', __( 'URL must start with http:// or https://.', 'dogtrainingelite' ) );
	}
	if ( in_array( $path, dte_location_reserved_slugs(), true ) ) {
		return new WP_Error( 'dte_location', __( 'That path is already used by the site.', 'dogtrainingelite' ) );
	}

	if ( '' === $city ) {
		$city = dte_location_city_from_name( $name );
	}
	$city = trim( html_entity_decode( $city, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$city = preg_replace( '/\x{FEFF}/u', '', $city );
	$city = is_string( $city ) ? trim( preg_replace( '/\s+/', ' ', $city ) ) : '';
	$known = dte_location_known_market_cities();
	if ( isset( $known[ $path ] ) ) {
		$city = $known[ $path ];
	} elseif ( preg_match( '/^(.+?)\s+-\s+(.+)$/', $city, $city_match ) ) {
		$tail = trim( $city_match[2] );
		if ( $tail !== '' && sanitize_title( $tail ) === $path ) {
			$city = $tail;
		}
	}
	if ( dte_location_city_is_state_name( $city ) && isset( $known[ $path ] ) ) {
		$city = $known[ $path ];
	} elseif ( dte_location_city_is_state_name( $city ) ) {
		$from_name = dte_location_city_from_name( $name );
		$city      = ( $from_name !== '' && ! dte_location_city_is_state_name( $from_name ) )
			? $from_name
			: ucwords( str_replace( '-', ' ', $path ) );
	}
	if ( '' === $state && preg_match( '/\b([A-Z]{2})\s+\d{5}\b/', $address, $match ) ) {
		$state = $match[1];
	}
	if ( '' === $tagline && ! array_key_exists( 'tagline', $raw ) ) {
		$tagline = __( 'In-home and facility training for every dog and every owner.', 'dogtrainingelite' );
	}
	if ( '' === $url ) {
		$url = home_url( '/' . $path . '/' );
	}

	return array(
		'id'           => isset( $raw['id'] ) ? (int) $raw['id'] : 0,
		'location_num' => $num,
		'name'         => $name,
		'city'         => $city,
		'state'        => $state,
		'tagline'      => $tagline,
		'phone'        => $phone,
		'address'      => $address,
		'areas'        => $areas,
		'about'             => $about,
		'hero_image'        => $hero_image,
		'photo'             => $photo,
		'path'              => '/' . $path,
		'url'               => $url,
		'webchat_snippet'   => $webchat,
		'lead_form_snippet' => $lead_form,
		'webchat_enabled'   => $webchat_enabled,
		'lead_form_enabled' => $lead_form_enabled,
		'tracking_enabled'  => $tracking_enabled,
		'tracking_scripts'  => $tracking,
		'publish_status'    => $publish_status,
		'redirect_url'      => $redirect_url,
	);
}

/**
 * Normalize a draft redirect target to a site-relative path.
 *
 * @param mixed $raw Raw redirect value.
 * @return string Path such as "/" or "/locations".
 */
function dte_locations_sanitize_redirect_url( $raw ) {
	$value = trim( (string) $raw );
	if ( '' === $value ) {
		return '/';
	}

	$home = untrailingslashit( home_url( '/' ) );
	if ( 0 === stripos( $value, $home ) ) {
		$value = substr( $value, strlen( $home ) );
		$value = ( false === $value || '' === $value ) ? '/' : $value;
	}

	if ( preg_match( '#^https?://#i', $value ) || 0 === strpos( $value, '//' ) ) {
		return '/';
	}

	if ( '#' === $value[0] || '?' === $value[0] ) {
		return '/';
	}

	if ( '/' !== $value[0] ) {
		$value = '/' . $value;
	}

	$path = wp_parse_url( $value, PHP_URL_PATH );
	if ( ! is_string( $path ) || '' === $path ) {
		return '/';
	}

	$path = '/' . trim( $path, '/' );
	if ( '/' !== $path ) {
		$path = untrailingslashit( $path );
	}

	$query = wp_parse_url( $value, PHP_URL_QUERY );
	if ( is_string( $query ) && '' !== $query ) {
		$path .= '?' . $query;
	}

	return $path;
}

/**
 * Insert or update one location.
 *
 * @param array<string, mixed> $raw Raw fields.
 * @return int|WP_Error
 */
function dte_locations_save( $raw ) {
	global $wpdb;

	$data = dte_locations_sanitize( $raw );
	if ( is_wp_error( $data ) ) {
		return $data;
	}

	$table = dte_locations_table();
	dte_locations_ensure_widget_columns();
	$owner = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE location_num = %d", $data['location_num'] ) );

	if ( $owner && $owner !== $data['id'] ) {
		return new WP_Error( 'dte_location', __( 'That location number is already used.', 'dogtrainingelite' ) );
	}

	$fields  = array(
		'location_num'      => $data['location_num'],
		'name'              => $data['name'],
		'city'              => $data['city'],
		'state'             => $data['state'],
		'tagline'           => $data['tagline'],
		'phone'             => $data['phone'],
		'address'           => $data['address'],
		'areas'             => $data['areas'],
		'about'             => $data['about'],
		'hero_image'        => $data['hero_image'],
		'photo'             => $data['photo'],
		'path'              => $data['path'],
		'url'               => $data['url'],
		'webchat_snippet'   => $data['webchat_snippet'],
		'lead_form_snippet' => $data['lead_form_snippet'],
		'webchat_enabled'   => $data['webchat_enabled'],
		'lead_form_enabled' => $data['lead_form_enabled'],
		'tracking_enabled'  => $data['tracking_enabled'],
		'tracking_scripts'  => $data['tracking_scripts'],
		'publish_status'    => $data['publish_status'],
		'redirect_url'      => $data['redirect_url'],
	);
	$formats = array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s' );

	$path_owner = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE path = %s", $data['path'] ) );
	if ( $path_owner && $path_owner !== $data['id'] ) {
		return new WP_Error( 'dte_location', __( 'That path is already used by another location.', 'dogtrainingelite' ) );
	}

	if ( $data['id'] ) {
		$previous = $wpdb->get_row( $wpdb->prepare( "SELECT address, city, state, publish_status, path, phone FROM {$table} WHERE id = %d", $data['id'] ), ARRAY_A );
		$updated  = $wpdb->update( $table, $fields, array( 'id' => $data['id'] ), $formats, array( '%d' ) );
		if ( false === $updated ) {
			return new WP_Error( 'dte_location', __( 'The location could not be saved.', 'dogtrainingelite' ) );
		}
		$moved = ! is_array( $previous )
			|| $previous['address'] !== $data['address']
			|| $previous['city'] !== $data['city']
			|| $previous['state'] !== $data['state'];
		if ( ! array_key_exists( 'geocode', $raw ) || $raw['geocode'] ) {
			dte_location_refresh_coords( $data['id'], $moved );
		}
		$was_draft = is_array( $previous ) && isset( $previous['publish_status'] ) && 'draft' === strtolower( (string) $previous['publish_status'] );
		if ( 'draft' === $data['publish_status'] && ! $was_draft ) {
			dte_locations_purge_location_urls( $data['path'] );
		}
		// Logged-in editors see fresh PHP; anonymous traffic can keep a Nitro/Varnish
		// copy with the old header phone until these URLs are purged.
		$phone_changed = ! is_array( $previous ) || (string) $previous['phone'] !== (string) $data['phone'];
		$path_changed  = is_array( $previous ) && isset( $previous['path'] ) && (string) $previous['path'] !== (string) $data['path'];
		if ( $phone_changed || $path_changed ) {
			dte_locations_purge_location_urls( $data['path'] );
			if ( $path_changed && is_array( $previous ) && ! empty( $previous['path'] ) ) {
				dte_locations_purge_location_urls( (string) $previous['path'] );
			}
		}
		return $data['id'];
	}

	$max                  = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" );
	$fields['menu_order'] = $max + 1;
	$formats[]            = '%d';
	$inserted             = $wpdb->insert( $table, $fields, $formats );

	if ( ! $inserted ) {
		return new WP_Error( 'dte_location', __( 'The location could not be saved.', 'dogtrainingelite' ) );
	}

	$new_id = (int) $wpdb->insert_id;
	if ( ! array_key_exists( 'geocode', $raw ) || $raw['geocode'] ) {
		dte_location_refresh_coords( $new_id, true );
	}
	if ( function_exists( 'dte_blog_posts_grant_location' ) ) {
		$created = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $new_id ), ARRAY_A );
		if ( is_array( $created ) ) {
			dte_blog_posts_grant_location( $created, true );
			if ( function_exists( 'dte_blog_wp_grant_location' ) ) {
				dte_blog_wp_grant_location( $created );
			}
			if ( function_exists( 'dte_location_pages_grant' ) ) {
				dte_location_pages_grant( $created );
			}
		}
	}

	return $new_id;
}

/**
 * Set one widget switch or publish status on the selected location rows.
 *
 * @param int[]  $ids     Location row ids.
 * @param string $field   webchat_enabled, lead_form_enabled, tracking_enabled, or publish_status.
 * @param int    $enabled 1 or 0 for widget flags.
 * @param string $value   Status value when field is publish_status.
 * @return int|WP_Error
 */
function dte_locations_set_widget_flags( $ids, $field, $enabled, $value = '' ) {
	$allowed = array( 'webchat_enabled', 'lead_form_enabled', 'tracking_enabled', 'publish_status' );
	if ( ! in_array( $field, $allowed, true ) ) {
		return new WP_Error( 'dte_location', __( 'That bulk action is not available.', 'dogtrainingelite' ) );
	}

	$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
	if ( ! $ids ) {
		return new WP_Error( 'dte_location', __( 'Select at least one location.', 'dogtrainingelite' ) );
	}

	global $wpdb;

	dte_locations_ensure_widget_columns();
	$table = dte_locations_table();
	$in    = implode( ',', $ids );

	if ( 'publish_status' === $field ) {
		$status = ( 'draft' === $value ) ? 'draft' : 'published';
		if ( 'draft' === $status ) {
			$paths = $wpdb->get_col( "SELECT path FROM {$table} WHERE id IN ({$in}) AND (publish_status IS NULL OR publish_status <> 'draft')" );
			$wpdb->query(
				"UPDATE {$table} SET publish_status = 'draft', redirect_url = CASE WHEN redirect_url = '' OR redirect_url IS NULL THEN '/' ELSE redirect_url END WHERE id IN ({$in})"
			);
			if ( is_array( $paths ) ) {
				foreach ( $paths as $path ) {
					dte_locations_purge_draft_urls( $path );
				}
			}
		} else {
			$wpdb->query( "UPDATE {$table} SET publish_status = 'published' WHERE id IN ({$in})" );
		}

		return count( $ids );
	}

	$flag = $enabled ? 1 : 0;
	$wpdb->query( "UPDATE {$table} SET {$field} = {$flag} WHERE id IN ({$in})" );

	return count( $ids );
}

/**
 * Remove one location.
 *
 * @param int $id Row id.
 */
function dte_locations_delete( $id ) {
	global $wpdb;

	if ( $id < 1 ) {
		return;
	}

	$wpdb->delete( dte_locations_table(), array( 'id' => $id ), array( '%d' ) );
}

/**
 * Remove selected rows, or every location when $all is true.
 *
 * @param int[] $ids Row ids.
 * @param bool  $all Delete the whole table.
 * @return int
 */
function dte_locations_delete_ids( $ids, $all = false ) {
	global $wpdb;

	$table = dte_locations_table();

	if ( $all ) {
		$removed = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		$wpdb->query( "DELETE FROM {$table}" );
		return $removed;
	}

	$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
	if ( ! $ids ) {
		return 0;
	}

	$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	$removed      = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$placeholders})", $ids ) );

	return $removed;
}

/**
 * Import already-parsed CSV rows.
 *
 * @param array<int, array<string, mixed>> $rows Location rows.
 * @return array<string, int>|WP_Error
 */
function dte_locations_import_rows( $rows ) {
	dte_locations_ensure_widget_columns();

	$added   = 0;
	$updated = 0;

	foreach ( $rows as $assoc ) {
		if ( ! is_array( $assoc ) ) {
			continue;
		}

		$blank = true;
		foreach ( $assoc as $cell ) {
			if ( '' !== trim( (string) $cell ) ) {
				$blank = false;
				break;
			}
		}
		if ( $blank ) {
			continue;
		}

		global $wpdb;
		$table    = dte_locations_table();
		$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE location_num = %d", isset( $assoc['location_num'] ) ? (int) $assoc['location_num'] : 0 ) );
		if ( $existing ) {
			$current = $wpdb->get_row( $wpdb->prepare( "SELECT city, state, tagline, phone, areas, about, hero_image, photo, url, webchat_snippet, lead_form_snippet, webchat_enabled, lead_form_enabled, tracking_enabled, tracking_scripts, publish_status, redirect_url FROM {$table} WHERE id = %d", $existing ), ARRAY_A );
			if ( is_array( $current ) ) {
				foreach ( $current as $key => $value ) {
					if ( ! array_key_exists( $key, $assoc ) || '' === trim( (string) $assoc[ $key ] ) ) {
						$assoc[ $key ] = $value;
					}
				}
			}
		}

		$data = dte_locations_sanitize( $assoc );
		if ( is_wp_error( $data ) ) {
			$name = isset( $assoc['name'] ) ? sanitize_text_field( $assoc['name'] ) : '';
			return new WP_Error(
				'dte_location',
				$name
					? sprintf(
						/* translators: %s: location name */
						__( '%s could not be imported. Check the number, name, address, path, and URL.', 'dogtrainingelite' ),
						$name
					)
					: __( 'A row could not be imported. Check the number, name, address, path, and URL.', 'dogtrainingelite' )
			);
		}

		$data['id'] = $existing;
		$saved      = dte_locations_save( $data );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		if ( $existing ) {
			++$updated;
		} else {
			++$added;
		}
	}

	return array(
		'added'   => $added,
		'updated' => $updated,
	);
}

/**
 * Merge a CSV into the location table. Matching location numbers are updated.
 *
 * @param string $path Temporary file path.
 * @return array<string, int>|WP_Error
 */
function dte_locations_import_file( $path ) {
	dte_locations_ensure_widget_columns();

	$handle = fopen( $path, 'r' );
	if ( ! $handle ) {
		return new WP_Error( 'dte_location', __( 'The CSV could not be read.', 'dogtrainingelite' ) );
	}

	$header = fgetcsv( $handle );
	if ( ! is_array( $header ) ) {
		fclose( $handle );
		return new WP_Error( 'dte_location', __( 'The CSV is empty.', 'dogtrainingelite' ) );
	}

	$header = array_map(
		static function ( $column ) {
			$column = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $column );
			return strtolower( trim( $column ) );
		},
		$header
	);

	$needed = array( 'location_num', 'name', 'address', 'path', 'url' );
	foreach ( $needed as $column ) {
		if ( ! in_array( $column, $header, true ) ) {
			fclose( $handle );
			return new WP_Error( 'dte_location', __( 'The CSV must include location_num, name, address, path, and url.', 'dogtrainingelite' ) );
		}
	}

	$added   = 0;
	$updated = 0;
	$line    = 1;

	while ( ( $row = fgetcsv( $handle ) ) !== false ) {
		++$line;
		if ( count( array_filter( $row, static function ( $cell ) { return '' !== trim( (string) $cell ); } ) ) === 0 ) {
			continue;
		}

		$assoc = array();
		foreach ( $header as $index => $column ) {
			$assoc[ $column ] = isset( $row[ $index ] ) ? $row[ $index ] : '';
		}

		global $wpdb;
		$table    = dte_locations_table();
		$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE location_num = %d", isset( $assoc['location_num'] ) ? (int) $assoc['location_num'] : 0 ) );
		if ( $existing ) {
			$current = $wpdb->get_row( $wpdb->prepare( "SELECT city, state, tagline, phone, areas, about, hero_image, photo, url, webchat_snippet, lead_form_snippet, webchat_enabled, lead_form_enabled, tracking_enabled, tracking_scripts, publish_status, redirect_url FROM {$table} WHERE id = %d", $existing ), ARRAY_A );
			if ( is_array( $current ) ) {
				foreach ( $current as $key => $value ) {
					if ( ! array_key_exists( $key, $assoc ) || '' === trim( (string) $assoc[ $key ] ) ) {
						$assoc[ $key ] = $value;
					}
				}
			}
		}

		$data = dte_locations_sanitize( $assoc );
		if ( is_wp_error( $data ) ) {
			fclose( $handle );
			return new WP_Error(
				'dte_location',
				sprintf(
					/* translators: %d: CSV line number */
					__( 'Row %d could not be imported. Check the number, name, address, path, and URL.', 'dogtrainingelite' ),
					$line
				)
			);
		}

		$data['id'] = $existing;
		$saved      = dte_locations_save( $data );
		if ( is_wp_error( $saved ) ) {
			fclose( $handle );
			return $saved;
		}
		if ( $existing ) {
			++$updated;
		} else {
			++$added;
		}
	}

	fclose( $handle );

	if ( 0 === $added && 0 === $updated ) {
		return new WP_Error( 'dte_location', __( 'The CSV has no location rows.', 'dogtrainingelite' ) );
	}

	return array(
		'added'   => $added,
		'updated' => $updated,
	);
}

/**
 * Host + path used to match a public location URL.
 *
 * @param string $url Location or CSV URL.
 * @return string
 */
function dte_location_public_url_key( $url ) {
	$url = trim( (string) $url );
	if ( $url === '' ) {
		return '';
	}

	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
		$parts = wp_parse_url( 'https://' . ltrim( $url, '/' ) );
	}
	if ( ! is_array( $parts ) ) {
		return '';
	}

	$host = isset( $parts['host'] ) ? preg_replace( '/^www\./i', '', strtolower( (string) $parts['host'] ) ) : '';
	$path = isset( $parts['path'] ) ? strtolower( untrailingslashit( (string) $parts['path'] ) ) : '';

	return $host !== '' ? $host . $path : ltrim( $path, '/' );
}

/**
 * First path segment from a URL, path, or slug cell.
 *
 * @param string $value URL or slug.
 * @return string
 */
function dte_location_match_slug( $value ) {
	$value = trim( (string) $value );
	if ( $value === '' ) {
		return '';
	}

	if ( preg_match( '#^https?://#i', $value ) || strpos( $value, '/' ) !== false ) {
		$parts = wp_parse_url( $value );
		if ( ! is_array( $parts ) || empty( $parts['path'] ) ) {
			$parts = wp_parse_url( preg_match( '#^https?://#i', $value ) ? $value : 'https://dogtrainingelite.com/' . ltrim( $value, '/' ) );
		}
		$path = is_array( $parts ) && isset( $parts['path'] ) ? (string) $parts['path'] : $value;
		$seg  = explode( '/', trim( $path, '/' ) );
		$value = isset( $seg[0] ) ? $seg[0] : '';
	}

	return dte_location_slug( $value );
}

/**
 * Tracking script text from a CSV row.
 *
 * @param array<string, mixed> $row CSV cells.
 * @return string
 */
function dte_location_tracking_from_import_row( $row ) {
	$script = isset( $row['tracking_scripts'] ) ? (string) $row['tracking_scripts'] : '';
	if ( trim( $script ) === '' && ! empty( $row['measurement_id'] ) ) {
		$script = trim( (string) $row['measurement_id'] );
	}

	return $script;
}

/**
 * Find one location by public URL, then by slug/path.
 *
 * @param array<string, mixed> $row CSV cells.
 * @return array<string, mixed>|null|false Matched row, null if none, false if more than one.
 */
function dte_locations_match_tracking_row( $row ) {
	$locations = dte_get_locations();
	$url_key   = '';
	if ( ! empty( $row['url'] ) ) {
		$url_key = dte_location_public_url_key( (string) $row['url'] );
	}

	if ( $url_key !== '' ) {
		$hits = array();
		foreach ( $locations as $location ) {
			$location_key = dte_location_public_url_key( isset( $location['url'] ) ? (string) $location['url'] : '' );
			if ( $location_key !== '' && $location_key === $url_key ) {
				$hits[] = $location;
			}
		}
		if ( count( $hits ) === 1 ) {
			return $hits[0];
		}
		if ( count( $hits ) > 1 ) {
			return false;
		}
	}

	$slugs = array();
	foreach ( array( 'slug', 'path' ) as $field ) {
		if ( empty( $row[ $field ] ) ) {
			continue;
		}
		$slug = dte_location_match_slug( (string) $row[ $field ] );
		if ( $slug !== '' ) {
			$slugs[] = $slug;
		}
	}
	if ( $url_key !== '' ) {
		$from_url = dte_location_match_slug( (string) $row['url'] );
		if ( $from_url !== '' ) {
			$slugs[] = $from_url;
		}
	}
	$slugs = array_values( array_unique( $slugs ) );
	if ( ! $slugs ) {
		return null;
	}

	$hits = array();
	foreach ( $locations as $location ) {
		$location_slug = dte_location_slug( isset( $location['path'] ) ? (string) $location['path'] : '' );
		if ( $location_slug === '' ) {
			continue;
		}
		$keys = function_exists( 'dte_location_slug_keys' ) ? dte_location_slug_keys( $location_slug ) : array( $location_slug );
		if ( array_intersect( $slugs, $keys ) ) {
			$hits[] = $location;
		}
	}

	$hits = array_values(
		array_reduce(
			$hits,
			static function ( $carry, $location ) {
				$id = isset( $location['id'] ) ? (int) $location['id'] : 0;
				if ( $id && ! isset( $carry[ $id ] ) ) {
					$carry[ $id ] = $location;
				}
				return $carry;
			},
			array()
		)
	);

	if ( count( $hits ) === 1 ) {
		return $hits[0];
	}
	if ( count( $hits ) > 1 ) {
		return false;
	}

	return null;
}

/**
 * Update tracking_scripts for CSV rows matched by URL or slug.
 *
 * @param array<int, array<string, mixed>> $rows CSV rows.
 * @return array<string, mixed>
 */
function dte_locations_import_tracking_rows( $rows ) {
	global $wpdb;

	dte_locations_ensure_widget_columns();
	$table = dte_locations_table();

	$updated   = array();
	$unmatched = array();

	foreach ( $rows as $assoc ) {
		if ( ! is_array( $assoc ) ) {
			continue;
		}

		$blank = true;
		foreach ( $assoc as $cell ) {
			if ( '' !== trim( (string) $cell ) ) {
				$blank = false;
				break;
			}
		}
		if ( $blank ) {
			continue;
		}

		$label = '';
		foreach ( array( 'name', 'slug', 'path', 'url' ) as $field ) {
			if ( ! empty( $assoc[ $field ] ) ) {
				$label = sanitize_text_field( (string) $assoc[ $field ] );
				break;
			}
		}
		if ( $label === '' ) {
			$label = __( 'Untitled row', 'dogtrainingelite' );
		}

		$script = dte_location_tracking_from_import_row( $assoc );
		if ( trim( $script ) === '' ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => __( 'No tracking script in the CSV.', 'dogtrainingelite' ),
			);
			continue;
		}

		$match = dte_locations_match_tracking_row( $assoc );
		if ( $match === false ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => __( 'Matched more than one location. Update this one by hand.', 'dogtrainingelite' ),
			);
			continue;
		}
		if ( ! is_array( $match ) || empty( $match['id'] ) ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => __( 'No location with this URL or slug.', 'dogtrainingelite' ),
			);
			continue;
		}

		$normalized = dte_location_normalize_tracking_scripts( $script );
		if ( is_wp_error( $normalized ) ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => $normalized->get_error_message(),
			);
			continue;
		}

		$saved = $wpdb->update(
			$table,
			array( 'tracking_scripts' => $normalized ),
			array( 'id' => (int) $match['id'] ),
			array( '%s' ),
			array( '%d' )
		);
		if ( false === $saved ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => __( 'The tracking script could not be saved.', 'dogtrainingelite' ),
			);
			continue;
		}

		$updated[] = array(
			'name' => isset( $match['name'] ) && $match['name'] !== '' ? (string) $match['name'] : $label,
			'slug' => dte_location_slug( isset( $match['path'] ) ? (string) $match['path'] : '' ),
			'url'  => isset( $match['url'] ) ? (string) $match['url'] : '',
		);
	}

	return array(
		'updated'   => $updated,
		'unmatched' => $unmatched,
		'updated_count'   => count( $updated ),
		'unmatched_count' => count( $unmatched ),
	);
}

/**
 * Normalize a CallRail / CTM market name for matching.
 *
 * @param string $name Raw name.
 * @return string
 */
function dte_location_phone_name_key( $name ) {
	$name = strtolower( html_entity_decode( (string) $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$name = preg_replace( '/^dog training elite(?: of)?\s+/', '', $name );
	$name = str_replace( array( '&', '/' ), ' ', $name );
	$name = preg_replace( '/[^a-z0-9]+/', ' ', $name );
	return trim( preg_replace( '/\s+/', ' ', (string) $name ) );
}

/**
 * Format a US routing number as 555-555-5555.
 *
 * @param string $raw Pasted phone.
 * @return string
 */
function dte_location_format_phone( $raw ) {
	$raw    = trim( (string) $raw );
	$digits = preg_replace( '/\D+/', '', $raw );
	if ( strlen( $digits ) === 11 && $digits[0] === '1' ) {
		$digits = substr( $digits, 1 );
	}
	if ( strlen( $digits ) === 10 ) {
		return substr( $digits, 0, 3 ) . '-' . substr( $digits, 3, 3 ) . '-' . substr( $digits, 6 );
	}

	return $raw;
}

/**
 * Phone value from a CSV row.
 *
 * @param array<string, mixed> $row CSV cells.
 * @return string
 */
function dte_location_phone_from_import_row( $row ) {
	foreach ( array( 'phone', 'target_number', 'call_routing_number', 'target_call_routing_number' ) as $field ) {
		if ( ! empty( $row[ $field ] ) ) {
			return dte_location_format_phone( (string) $row[ $field ] );
		}
	}

	return '';
}

/**
 * Find a location by URL, slug, then unique name/city.
 *
 * @param array<string, mixed> $row CSV cells.
 * @return array<string, mixed>|null|false
 */
function dte_locations_match_phone_row( $row ) {
	if ( ! empty( $row['url'] ) || ! empty( $row['slug'] ) || ! empty( $row['path'] ) ) {
		$match = dte_locations_match_tracking_row( $row );
		if ( is_array( $match ) || $match === false ) {
			return $match;
		}
	}

	$label = '';
	foreach ( array( 'name', 'location', 'dte_location' ) as $field ) {
		if ( ! empty( $row[ $field ] ) ) {
			$label = dte_location_phone_name_key( (string) $row[ $field ] );
			break;
		}
	}
	if ( $label === '' ) {
		return null;
	}

	$hits = array();
	foreach ( dte_get_locations() as $location ) {
		$city = dte_location_phone_name_key( isset( $location['city'] ) ? (string) $location['city'] : '' );
		$name = dte_location_phone_name_key( isset( $location['name'] ) ? dte_location_city_from_name( (string) $location['name'] ) : '' );
		$slug = dte_location_slug( isset( $location['path'] ) ? (string) $location['path'] : '' );
		$slug_key = dte_location_phone_name_key( str_replace( '-', ' ', $slug ) );
		if ( $label === $city || $label === $name || $label === $slug_key ) {
			$hits[ (int) $location['id'] ] = $location;
		}
	}
	$hits = array_values( $hits );
	if ( count( $hits ) === 1 ) {
		return $hits[0];
	}
	if ( count( $hits ) > 1 ) {
		return false;
	}

	return null;
}

/**
 * Update phone for CSV rows matched by URL, slug, or name.
 *
 * @param array<int, array<string, mixed>> $rows CSV rows.
 * @return array<string, mixed>
 */
function dte_locations_import_phone_rows( $rows ) {
	global $wpdb;

	dte_locations_ensure_widget_columns();
	$table     = dte_locations_table();
	$updated   = array();
	$unmatched = array();
	$seen      = array();

	foreach ( $rows as $assoc ) {
		if ( ! is_array( $assoc ) ) {
			continue;
		}

		$blank = true;
		foreach ( $assoc as $cell ) {
			if ( '' !== trim( (string) $cell ) ) {
				$blank = false;
				break;
			}
		}
		if ( $blank ) {
			continue;
		}

		$label = '';
		foreach ( array( 'name', 'location', 'dte_location', 'slug', 'path', 'url' ) as $field ) {
			if ( ! empty( $assoc[ $field ] ) ) {
				$label = sanitize_text_field( (string) $assoc[ $field ] );
				break;
			}
		}
		if ( $label === '' ) {
			$label = __( 'Untitled row', 'dogtrainingelite' );
		}

		$phone = dte_location_phone_from_import_row( $assoc );
		if ( $phone === '' ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => __( 'No phone number in the CSV.', 'dogtrainingelite' ),
			);
			continue;
		}

		$match = dte_locations_match_phone_row( $assoc );
		if ( $match === false ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => __( 'Matched more than one location (extra CTM package). Update this number by hand.', 'dogtrainingelite' ),
			);
			continue;
		}
		if ( ! is_array( $match ) || empty( $match['id'] ) ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => __( 'No location with this name, URL, or slug.', 'dogtrainingelite' ),
			);
			continue;
		}

		$id = (int) $match['id'];
		$key = $id . '|' . $phone;
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;

		$saved = $wpdb->update(
			$table,
			array( 'phone' => $phone ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
		if ( false === $saved ) {
			$unmatched[] = array(
				'name'   => $label,
				'reason' => __( 'The phone number could not be saved.', 'dogtrainingelite' ),
			);
			continue;
		}

		$path = isset( $match['path'] ) ? (string) $match['path'] : '';
		if ( $path !== '' ) {
			dte_locations_purge_location_urls( $path );
		}

		$studio = isset( $match['name'] ) && $match['name'] !== '' ? (string) $match['name'] : $label;
		$updated[] = array(
			'name' => $studio . ' · ' . $phone,
			'slug' => dte_location_slug( $path ),
			'url'  => isset( $match['url'] ) ? (string) $match['url'] : '',
		);
	}

	return array(
		'updated'         => $updated,
		'unmatched'       => $unmatched,
		'updated_count'   => count( $updated ),
		'unmatched_count' => count( $unmatched ),
	);
}

/**
 * Market name from a studio title, such as "Salt Lake City" or "Des Moines".
 *
 * @param string $name Studio name.
 * @return string
 */
function dte_location_city_from_name( $name ) {
	$name = str_replace( "\xEF\xBB\xBF", '', (string) $name );
	$name = str_replace( '&#65279;', '', $name );
	$name = trim( preg_replace( '/\s+/', ' ', $name ) );
	$name = preg_replace( '/^Dog Training Elite of /i', '', $name );
	$name = preg_replace( '/^Dog Training Elite /i', '', $name );

	return trim( $name );
}

/**
 * Correct cities that were stored as only the last word of the studio name.
 */
function dte_locations_repair_cities() {
	if ( get_option( 'dte_locations_cities_repaired' ) ) {
		return;
	}

	global $wpdb;

	$table = dte_locations_table();
	$rows  = $wpdb->get_results( "SELECT id, name, city, state FROM {$table}", ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return;
	}

	foreach ( $rows as $row ) {
		$name  = str_replace( "\xEF\xBB\xBF", '', (string) $row['name'] );
		$name  = str_replace( '&#65279;', '', $name );
		$name  = trim( preg_replace( '/\s+/', ' ', $name ) );
		$city  = dte_location_city_from_name( $name );
		$state = strtoupper( (string) $row['state'] );
		if ( '' !== $state && preg_match( '/\s' . preg_quote( $state, '/' ) . '$/', $city ) ) {
			$city = trim( preg_replace( '/\s' . preg_quote( $state, '/' ) . '$/', '', $city ) );
		}
		if ( '' === $city ) {
			$city = (string) $row['city'];
		}

		$wpdb->update(
			$table,
			array(
				'name' => $name,
				'city' => $city,
			),
			array( 'id' => (int) $row['id'] ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	update_option( 'dte_locations_cities_repaired', 1 );
}

/**
 * Fill city, state, and tagline when older rows do not have them yet.
 */
function dte_locations_backfill_places() {
	global $wpdb;

	$table = dte_locations_table();
	$rows  = $wpdb->get_results( "SELECT id, name, address, city, state, tagline, areas FROM {$table}", ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return;
	}

	foreach ( $rows as $row ) {
		$city    = (string) $row['city'];
		$state   = (string) $row['state'];
		$tagline = (string) $row['tagline'];
		$areas   = (string) $row['areas'];

		if ( '' === $city ) {
			$city = dte_location_city_from_name( $row['name'] );
		}
		if ( '' === $state && preg_match( '/\b([A-Z]{2})\s+\d{5}\b/', $row['address'], $match ) ) {
			$state = $match[1];
		}
		if ( '' === $tagline ) {
			$tagline = ( 'Phoenix' === $city ) ? "Arizona's leading dog trainers!" : 'In-home and facility training for every dog and every owner.';
		}
		if ( '' === $areas && 'Phoenix' === $city ) {
			$areas = "Ahwatukee\nScottsdale\nTempe\nChandler\nGlendale\nPeoria\nCave Creek\nParadise Valley";
		}
		if ( '' === $areas && 'Gilbert' === $city ) {
			$areas = "Queen Creek\nChandler\nMesa\nSan Tan Valley";
		}
		if ( '' === $areas && 'Mesa' === $city ) {
			$areas = "Gilbert\nTempe\nChandler\nApache Junction";
		}

		if ( $city === $row['city'] && $state === $row['state'] && $tagline === $row['tagline'] && $areas === $row['areas'] ) {
			continue;
		}

		$wpdb->update(
			$table,
			array(
				'city'    => $city,
				'state'   => $state,
				'tagline' => $tagline,
				'areas'   => $areas,
			),
			array( 'id' => (int) $row['id'] ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
	}
}

/**
 * Path segment used in the public URL.
 *
 * @param string $path Stored path or raw input.
 * @return string
 */
function dte_location_slug( $path ) {
	$path = trim( (string) $path, "/ \t\n\r\0\x0B" );
	return sanitize_title( $path );
}

/**
 * Slugs that must stay available for WordPress and the main pages.
 *
 * @return string[]
 */
function dte_location_reserved_slugs() {
	$slugs = array(
		'wp-admin',
		'wp-content',
		'wp-includes',
		'wp-json',
		'training-programs',
		'puppy-training',
		'behavior-solutions',
		'locations',
		'feed',
		'comments',
		'page',
	);

	if ( function_exists( 'dte_template_paths' ) ) {
		foreach ( dte_template_paths() as $path ) {
			$slug = dte_location_slug( $path );
			if ( '' !== $slug ) {
				$slugs[] = $slug;
			}
		}
	}

	return array_values( array_unique( $slugs ) );
}

/**
 * Find a location by its public path.
 *
 * @param string $path Request path, such as /gilbert.
 * @return array<string, mixed>|null
 */
function dte_get_location_by_path( $path ) {
	$segments = array_values( array_filter( explode( '/', (string) $path ), 'strlen' ) );
	if ( $segments === array() ) {
		return null;
	}

	if ( count( $segments ) === 1 ) {
		return dte_get_location_by_slug( $segments[0] );
	}

	$match = function_exists( 'dte_match_location_prefix' ) ? dte_match_location_prefix( $path ) : null;

	return $match ? $match['location'] : null;
}

/**
 * Public URL slug for a location. /austintx is advertised as /austin.
 *
 * @param array<string, mixed>|string $location Location row or stored path.
 * @return string
 */
function dte_location_public_slug( $location ) {
	$path = is_array( $location ) ? ( isset( $location['path'] ) ? $location['path'] : '' ) : $location;
	$slug = dte_location_slug( $path );
	if ( function_exists( 'dte_slug_aliases' ) ) {
		$aliases = dte_slug_aliases();
		if ( isset( $aliases[ $slug ] ) ) {
			return $aliases[ $slug ];
		}
	}

	return $slug;
}

/**
 * Find a location by a public or stored slug, including aliases.
 *
 * @param string $slug Path segment such as austin or austintx.
 * @return array<string, mixed>|null
 */
/**
 * Shared-metro hubs. Several studios keep one public URL; Oak picks the
 * franchise with ?location={member-slug}.
 *
 * @return array<string, string[]>
 */
function dte_shared_hubs() {
	return array(
		'austin'       => array( 'austintx', 'hillcountry' ),
		'boston'       => array( 'southie' ),
		'chicago'      => array( 'chitown', 'chicagoland' ),
		'cleveland'    => array( 'northeast-ohio' ),
		'houston'      => array( 'west-houston', 'north-east-houston', 'south-houston' ),
		'orlando'      => array( 'orlando-fl', 'north-orlando' ),
		'philadelphia' => array( 'greater-philadelphia', 'west-philadelphia' ),
		'tampa'        => array( 'greater-tampa-south-hillsborough' ),
	);
}

/**
 * Whether a slug is a member of a shared hub (not the hub URL itself).
 *
 * @param string $slug Path segment.
 * @return bool
 */
function dte_is_shared_hub_member( $slug ) {
	$slug = sanitize_title( $slug );
	foreach ( dte_shared_hubs() as $members ) {
		if ( in_array( $slug, $members, true ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Hub slug for a member, or empty when the slug is not in a shared metro.
 *
 * @param string $slug Path segment.
 * @return string
 */
function dte_shared_hub_for_member( $slug ) {
	$slug = sanitize_title( $slug );
	foreach ( dte_shared_hubs() as $hub => $members ) {
		if ( in_array( $slug, $members, true ) ) {
			return $hub;
		}
	}

	return '';
}

/**
 * Member slug from ?location= when it belongs to this hub.
 *
 * @param string $hub Hub slug such as cleveland.
 * @return string
 */
function dte_requested_hub_member( $hub ) {
	$hub = sanitize_title( $hub );
	$hubs = dte_shared_hubs();
	if ( ! isset( $hubs[ $hub ] ) ) {
		return '';
	}

	$raw = isset( $_GET['location'] ) ? sanitize_title( wp_unslash( (string) $_GET['location'] ) ) : '';
	if ( $raw !== '' && in_array( $raw, $hubs[ $hub ], true ) ) {
		return $raw;
	}

	// Bare hub URLs stay unpicked so the zip wall stays visible (old shared-city UX).
	// Sole members (cleveland → northeast-ohio, tampa → greater-tampa) must not auto-select.

	return '';
}

/**
 * Location row for a shared hub URL, using ?location= when present.
 *
 * @param string $hub Hub slug such as cleveland.
 * @return array<string, mixed>|null
 */
function dte_shared_hub_location( $hub ) {
	$hub  = sanitize_title( $hub );
	$hubs = dte_shared_hubs();
	if ( ! isset( $hubs[ $hub ] ) ) {
		return null;
	}

	$members = $hubs[ $hub ];
	$pick    = dte_requested_hub_member( $hub );
	$order   = $pick !== '' ? array_merge( array( $pick ), $members ) : $members;
	$seen    = array();
	foreach ( $order as $member ) {
		if ( isset( $seen[ $member ] ) ) {
			continue;
		}
		$seen[ $member ] = true;
		$row = dte_get_location_by_exact_slug( $member );
		if ( $row ) {
			return $row;
		}
	}

	return dte_get_location_by_exact_slug( $hub );
}

/**
 * Location whose stored path slug matches exactly.
 *
 * @param string $slug Path segment.
 * @return array<string, mixed>|null
 */
function dte_get_location_by_exact_slug( $slug ) {
	$slug = sanitize_title( $slug );
	if ( $slug === '' ) {
		return null;
	}

	foreach ( dte_get_locations() as $location ) {
		if ( dte_location_slug( $location['path'] ) === $slug ) {
			return $location;
		}
	}

	return null;
}

function dte_get_location_by_slug( $slug ) {
	$slug = sanitize_title( $slug );
	if ( '' === $slug ) {
		return null;
	}

	$exact = dte_get_location_by_exact_slug( $slug );
	if ( $exact ) {
		return $exact;
	}

	$hub = dte_shared_hub_location( $slug );
	if ( $hub ) {
		return $hub;
	}

	if ( function_exists( 'dte_slug_aliases' ) && ! dte_is_shared_hub_member( $slug ) ) {
		$aliases = dte_slug_aliases();
		if ( isset( $aliases[ $slug ] ) && $aliases[ $slug ] !== $slug ) {
			return dte_get_location_by_exact_slug( $aliases[ $slug ] );
		}
	}

	return null;
}

/**
 * Location records that were on the live site but missing from the new directory.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_restored_market_rows() {
	return array(
		array(
			'location_num' => 133,
			'name'         => 'Dog Training Elite Colorado',
			'city'         => 'Denver',
			'state'        => 'CO',
			'tagline'      => 'Serving the Greater Denver Area',
			'phone'        => '720-689-0720',
			'address'      => 'Denver, CO 80204',
			'areas'        => "Arvada\nAurora\nBerthoud\nBoulder\nBrighton\nCastle Rock\nCentennial\nCherry Creek\nColorado Springs\nCommerce City\nDacono\nDerby\nDouglas County\nEldorado Springs\nEnglewood\nErie\nFirestone\nFort Collins\nFort Lupton\nFoxfield\nFrederick\nGolden\nGreeley\nGreen Valley Ranch\nGreenwood Village\nHighlands Ranch\nJefferson County\nLafayette\nLakewood\nLittleton\nLochbuie\nLone Tree\nLongmont\nLoveland\nMead\nMilliken\nMontclair\nNiwot\nParker\nPlatteville\nSeverance\nSuperior\nThornton\nTimnath\nWestminster\nWindsor",
			'path'         => '/denver',
			'url'          => 'https://dogtrainingelite.com/denver',
		),
		array(
			'location_num' => 134,
			'name'         => 'Dog Training Elite Montgomery County',
			'city'         => 'Montgomery County',
			'state'        => 'MD',
			'tagline'      => 'In-home dog training for Montgomery County, MD',
			'phone'        => '227-529-1464',
			'address'      => '18546 Clovercrest Cir, Olney, MD 20832',
			'areas'        => "Ashton\nBethesda\nBrookeville\nCabin John\nDarnestown\nGarrett Park\nGlen Echo\nKensington\nMartin's Additions\nNorth Bethesda\nOlney\nRockville\nSandy Spring",
			'path'         => '/montgomery-county',
			'url'          => 'https://dogtrainingelite.com/montgomery-county',
		),
	);
}

/**
 * Add Denver and Montgomery County when they are not already in the table.
 */
function dte_locations_ensure_missing_markets() {
	static $running = false;

	if ( $running || get_option( 'dte_locations_restored_markets' ) === '1' ) {
		return;
	}
	$running = true;

	global $wpdb;

	$table = dte_locations_table();
	foreach ( dte_restored_market_rows() as $row ) {
		$path = '/' . dte_location_slug( $row['path'] );
		$exists = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE path = %s OR location_num = %d",
				$path,
				(int) $row['location_num']
			)
		);
		if ( $exists ) {
			continue;
		}

		$saved = dte_locations_save( $row );
		if ( is_wp_error( $saved ) ) {
			return;
		}
	}

	update_option( 'dte_locations_restored_markets', '1' );
}

/**
 * Match a request to a location prefix, such as /denver/training/puppy.
 *
 * @param string $path Request path.
 * @return array{location: array<string, mixed>, rest: string}|null
 */
function dte_match_location_prefix( $path ) {
	$segments = array_values( array_filter( explode( '/', (string) $path ), 'strlen' ) );
	if ( ! $segments ) {
		return null;
	}

	$slug = sanitize_title( $segments[0] );
	if ( '' === $slug ) {
		return null;
	}

	$location = dte_get_location_by_exact_slug( $slug );
	if ( ! $location ) {
		$location = dte_shared_hub_location( $slug );
	}
	if ( ! $location ) {
		$location = dte_get_location_by_slug( $slug );
	}
	if ( ! $location ) {
		return null;
	}

	return array(
		'location' => $location,
		'rest'     => implode( '/', array_slice( $segments, 1 ) ),
	);
}

/**
 * City and state as shown in the page heading.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_place( $location ) {
	$place = trim( (string) $location['city'] );
	$state = trim( (string) $location['state'] );
	if ( '' !== $state ) {
		$place .= ( '' !== $place ? ', ' : '' ) . $state;
	}

	return $place;
}

/**
 * City and state for the page heading.
 *
 * Uses the market city from the location record. The street address city is
 * only a fallback when the market city is empty.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_heading_place( $location ) {
	$city = trim( html_entity_decode( (string) $location['city'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( $city !== '' ) {
		$copy               = $location;
		$copy['city']       = $city;
		return dte_location_place( $copy );
	}

	$address = (string) $location['address'];
	if ( preg_match( '/,\s*([^,]+),\s*([A-Z]{2})\s+\d{5}\b/', $address, $match ) ) {
		return trim( $match[1] ) . ', ' . $match[2];
	}

	return dte_location_place( $location );
}

/**
 * Public place name from the mirrored studio homepage.
 *
 * The directory city is often a market nickname. The live heading is the
 * title already stored on the mirrored homepage, such as "Austin, TX".
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_public_place( $location ) {
	static $cache = array();

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' ) {
		return dte_location_heading_place( $location );
	}
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}

	$place = '';
	if ( function_exists( 'dte_mirror_fetch_html' ) ) {
		$html = dte_mirror_fetch_html( $slug . '/index.html' );
		if ( is_string( $html ) && preg_match( '#<title>\s*Dog Training in\s+([^<]+?)\s*</title>#i', $html, $match ) ) {
			$place = trim( html_entity_decode( $match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}
	}
	if ( $place === '' ) {
		$place = dte_location_heading_place( $location );
	}

	$cache[ $slug ] = $place;

	return $place;
}

/**
 * Coordinates worth putting on a map.
 *
 * @param array<string, mixed> $location Location row.
 * @return array{lat:string,lng:string}|null
 */
function dte_location_point( $location ) {
	$slug = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
	$facility = function_exists( 'dte_location_public_facility_address' ) ? dte_location_public_facility_address( $location ) : '';
	if ( $facility !== '' && function_exists( 'dte_location_facility_pin_directory' ) ) {
		$pins = dte_location_facility_pin_directory();
		if ( isset( $pins[ $facility ] ) ) {
			return $pins[ $facility ];
		}
	}
	if ( $slug === 'albuquerque' && $facility === '' ) {
		return array(
			'lat' => '35.0844',
			'lng' => '-106.6504',
		);
	}

	$lat = isset( $location['lat'] ) ? trim( (string) $location['lat'] ) : '';
	$lng = isset( $location['lng'] ) ? trim( (string) $location['lng'] ) : '';
	if ( '' === $lat || '' === $lng || '0' === $lat || '0' === $lng ) {
		return null;
	}
	if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
		return null;
	}

	return array(
		'lat' => $lat,
		'lng' => $lng,
	);
}

/**
 * Map embed for this location's stored coordinates.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_map_embed( $location ) {
	$query = dte_location_public_map_query( $location );

	return 'https://maps.google.com/maps?q=' . rawurlencode( $query ) . '&z=15&output=embed';
}

/**
 * Directions link for this location's stored coordinates.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_directions_url( $location ) {
	$query = dte_location_public_map_query( $location );

	return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $query );
}

/**
 * Point menu and footer Blog links on location pages to the national /blog.
 *
 * Location HTML still stores studio paths such as /phoenix/blog. Those pages
 * are not kept in sync, so chrome should send visitors to /blog instead.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_national_blog_links( $html ) {
	if ( ! is_string( $html ) || $html === '' || ! function_exists( 'dte_match_location_prefix' ) || ! function_exists( 'dte_request_path' ) ) {
		return $html;
	}

	$match = dte_match_location_prefix( dte_request_path() );
	if ( ! $match ) {
		return $html;
	}

	// Sarasota and Northeast Wisconsin keep studio blog links per franchisee request.
	if ( function_exists( 'dte_location_is_sarasota_market' ) && dte_location_is_sarasota_market( $match['location'] ) ) {
		return $html;
	}
	if ( function_exists( 'dte_location_is_green_bay_market' ) && dte_location_is_green_bay_market( $match['location'] ) ) {
		return $html;
	}

	$fix = static function ( $chunk ) {
		$region = preg_replace(
			'#(\shref=)(["\'])/(?:[A-Za-z0-9][A-Za-z0-9-]*)/blog/?\2#',
			'$1$2/blog$2',
			$chunk
		);

		return is_string( $region ) ? $region : $chunk;
	};

	foreach ( array( 'header', 'footer' ) as $tag ) {
		$offset = 0;
		$guard  = 0;
		$open   = '<' . $tag;
		$close  = '</' . $tag . '>';
		while ( $guard < 4 && false !== ( $start = stripos( $html, $open, $offset ) ) ) {
			++$guard;
			$end = stripos( $html, $close, $start );
			if ( false === $end || ( $end - $start ) > 200000 ) {
				$offset = $start + strlen( $open );
				continue;
			}
			$length = $end + strlen( $close ) - $start;
			$slice  = substr( $html, $start, $length );
			$fixed  = $fix( $slice );
			$html   = substr( $html, 0, $start ) . $fixed . substr( $html, $start + $length );
			$offset = $start + strlen( $fixed );
		}
	}

	return $html;
}

/**
 * Normalize curly quotes and whitespace in a pasted vendor snippet.
 *
 * @param string $raw Pasted HTML or ID.
 * @return string
 */
function dte_location_snippet_clean( $raw ) {
	$text = (string) $raw;
	$text = str_replace(
		array( "\xE2\x80\x9C", "\xE2\x80\x9D", "\xE2\x80\x98", "\xE2\x80\x99", '“', '”', '‘', '’' ),
		array( '"', '"', "'", "'", '"', '"', "'", "'" ),
		$text
	);

	return trim( $text );
}

/**
 * Turn a pasted web chat script (or bare widget ID) into a stored floating snippet.
 *
 * @param string $raw Pasted snippet or widget ID.
 * @return string|WP_Error
 */
function dte_location_normalize_webchat_snippet( $raw ) {
	$text = dte_location_snippet_clean( $raw );
	if ( $text === '' ) {
		return '';
	}

	$widget_id = '';
	if ( preg_match( '/data-widget-id\s*=\s*["\']([0-9a-f-]{36})["\']/i', $text, $match ) ) {
		$widget_id = strtolower( $match[1] );
	} elseif ( preg_match( '/\b([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})\b/i', $text, $match ) ) {
		$widget_id = strtolower( $match[1] );
	}

	if ( $widget_id === '' ) {
		return new WP_Error( 'dte_location', __( 'The web chat snippet needs a Vendasta data-widget-id.', 'dogtrainingelite' ) );
	}

	return dte_location_webchat_script( $widget_id, dte_location_webchat_widget_type( $text ) );
}

/**
 * Safe data-widget-type from a pasted or stored web chat snippet.
 *
 * @param string $text Snippet HTML.
 * @return string
 */
function dte_location_webchat_widget_type( $text ) {
	if ( preg_match( '/data-widget-type\s*=\s*["\']([a-z][a-z0-9_-]{0,31})["\']/i', (string) $text, $match ) ) {
		return strtolower( $match[1] );
	}

	return '';
}

/**
 * Canonical Vendasta web chat tag for a widget ID and optional type.
 *
 * @param string $widget_id   Widget UUID.
 * @param string $widget_type Optional type, such as group.
 * @return string
 */
function dte_location_webchat_script( $widget_id, $widget_type = '' ) {
	$type = $widget_type !== '' ? ' data-widget-type="' . esc_attr( $widget_type ) . '"' : '';

	return '<script src="https://cdn.apigateway.co/webchat-client..prod/sdk.js" data-widget-id="' . esc_attr( $widget_id ) . '"' . $type . ' defer></script>';
}

/**
 * Turn a pasted lead form script into a stored snippet.
 *
 * @param string $raw Pasted snippet or data payload.
 * @return string|WP_Error
 */
function dte_location_normalize_lead_form_snippet( $raw ) {
	$text = dte_location_snippet_clean( $raw );
	if ( $text === '' ) {
		return '';
	}

	$data = '';
	if ( preg_match( '/\bdata\s*=\s*["\']([A-Za-z0-9+\/=]+)["\']/', $text, $match ) ) {
		$data = $match[1];
	} elseif ( preg_match( '/^[A-Za-z0-9+\/=]{40,}$/', $text ) ) {
		$data = $text;
	}

	if ( $data === '' ) {
		return new WP_Error( 'dte_location', __( 'The lead form snippet needs the Vendasta data="…" payload.', 'dogtrainingelite' ) );
	}

	$decoded = base64_decode( $data, true );
	if ( ! is_string( $decoded ) || $decoded === '' || strpos( $decoded, 'formId' ) === false ) {
		return new WP_Error( 'dte_location', __( 'That lead form data payload could not be read.', 'dogtrainingelite' ) );
	}

	return '<script async data-crm-form-widget src="https://www.cdnstyles.com/static/custom_form_widget/v1/custom_form.widget.js" data="' . esc_attr( $data ) . '"></script>';
}

/**
 * Widget ID from a stored web chat snippet.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_webchat_widget_id( $location ) {
	$snippet = isset( $location['webchat_snippet'] ) ? (string) $location['webchat_snippet'] : '';
	if ( preg_match( '/data-widget-id\s*=\s*["\']([0-9a-f-]{36})["\']/i', $snippet, $match ) ) {
		return strtolower( $match[1] );
	}

	return '';
}

/**
 * Whether a location widget flag is on. Missing keys stay enabled for legacy rows.
 *
 * @param array<string, mixed> $location Location row.
 * @param string               $key      webchat_enabled or lead_form_enabled.
 * @return bool
 */
function dte_location_widget_is_enabled( $location, $key ) {
	if ( ! is_array( $location ) || ! array_key_exists( $key, $location ) ) {
		return true;
	}

	$value = $location[ $key ];
	if ( is_bool( $value ) ) {
		return $value;
	}

	return (string) $value !== '0' && (int) $value !== 0;
}

/**
 * Floating web chat markup for this studio.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_webchat_markup( $location ) {
	if ( ! dte_location_widget_is_enabled( $location, 'webchat_enabled' ) ) {
		return '';
	}

	$snippet = isset( $location['webchat_snippet'] ) ? (string) $location['webchat_snippet'] : '';
	$id      = dte_location_webchat_widget_id( $location );
	if ( $id === '' ) {
		return '';
	}

	return dte_location_webchat_script( $id, dte_location_webchat_widget_type( $snippet ) );
}

/**
 * Lead form markup for this studio.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_lead_form_markup( $location ) {
	if ( ! dte_location_widget_is_enabled( $location, 'lead_form_enabled' ) ) {
		return '';
	}

	$snippet = isset( $location['lead_form_snippet'] ) ? trim( (string) $location['lead_form_snippet'] ) : '';
	if ( $snippet === '' ) {
		return '';
	}

	$normalized = dte_location_normalize_lead_form_snippet( $snippet );
	return is_wp_error( $normalized ) ? '' : $normalized;
}

/**
 * Remove prior Vendasta chat/form embeds so only this studio's widgets remain.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_strip_vendor_widgets( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	// Leave-a-review injects the studio lead form inside .wi-leave-a-review-thumbs.
	// Protect that block — a later strip pass was emptying thumbs-down.
	$token   = '<!--DTE_LEAVE_REVIEW_THUMBS-->';
	$saved   = '';
	$marker  = 'wi-leave-a-review-thumbs';
	$mark_at = strpos( $html, $marker );
	if ( false !== $mark_at && function_exists( 'dte_html_div_span' ) ) {
		$open = strrpos( substr( $html, 0, $mark_at ), '<div' );
		if ( false !== $open ) {
			$span = dte_html_div_span( $html, $open );
			if ( $span ) {
				$close_end = $span[1] + 6;
				$saved     = substr( $html, $open, $close_end - $open );
				$html      = substr( $html, 0, $open ) . $token . substr( $html, $close_end );
			}
		}
	}

	$patterns = array(
		'#<script\b[^>]*(?:cdn\.apigateway\.co/webchat-client|nitrocdn\.com/[^>]*webchat-client)[^>]*>\s*</script>#i',
		'#<script\b[^>]*data-crm-form-widget[^>]*>\s*</script>#i',
		'#<script\b[^>]*(?:custom_form\.widget\.js|nitrocdn\.com/[^>]*custom_form\.widget)[^>]*>\s*</script>#i',
		// NitroPack rewrites vendor embeds into NPRL.registerScript(...) instead of raw <script> tags.
		'#NPRL\.registerScript\(\s*["\'][^"\']*webchat-client[^"\']*["\']\s*,\s*["\'][^"\']*["\']\s*,\s*["\'][^"\']*["\']\s*\)\s*;?#i',
		'#NPRL\.registerScript\(\s*["\'][^"\']*custom_form\.widget[^"\']*["\']\s*,\s*["\'][^"\']*["\']\s*,\s*["\'][^"\']*["\']\s*\)\s*;?#i',
		'#<div\b[^>]*\bid=["\']embedded-widget-container["\'][^>]*>.*?</div>#is',
		'#<div\b[^>]*\bclass=["\'][^"\']*\bdte-vendasta-form\b[^"\']*["\'][^>]*>.*?</div>#is',
	);

	foreach ( $patterns as $pattern ) {
		$updated = preg_replace( $pattern, '', $html );
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}

	if ( $saved !== '' ) {
		$html = str_replace( $token, $saved, $html );
	}

	return $html;
}

/**
 * Put the Vendasta lead form inside each assessment form wrapper.
 *
 * @param string $html    Page HTML.
 * @param string $markup  Lead form script markup.
 * @return string
 */
function dte_location_replace_lead_forms( $html, $markup ) {
	if ( $markup === '' || ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	$needle = 'oak_contact_form_wrapper';
	$offset = 0;
	$guard  = 0;
	while ( $guard < 20 ) {
		++$guard;
		$at = stripos( $html, $needle, $offset );
		if ( false === $at ) {
			break;
		}
		$open = strrpos( substr( $html, 0, $at ), '<div' );
		if ( false === $open ) {
			$offset = $at + strlen( $needle );
			continue;
		}
		$span = dte_html_div_span( $html, $open );
		if ( ! $span ) {
			$offset = $at + strlen( $needle );
			continue;
		}
		$inner = '<div class="dte-vendasta-form">' . $markup . '</div>';
		$html  = substr( $html, 0, $span[0] ) . $inner . substr( $html, $span[1] );
		$offset = $span[0] + strlen( $inner );
	}

	return $html;
}

/**
 * Measurement IDs accepted on their own line in the tracking field.
 *
 * @param string $id Candidate ID.
 * @return bool
 */
function dte_location_tracking_id_is_valid( $id ) {
	return (bool) preg_match( '/^(?:G-[A-Z0-9]{4,}|AW-\d{6,}|GTM-[A-Z0-9]{4,}|UA-\d{4,}-\d{1,})$/i', $id );
}

/**
 * Split a tracking field into pasted tags and bare measurement IDs.
 *
 * @param mixed $raw Textarea value.
 * @return array{scripts: string, ids: string[]}|WP_Error
 */
function dte_location_tracking_parts( $raw ) {
	$text = is_string( $raw ) ? str_replace( "\0", '', $raw ) : '';
	$text = trim( str_replace( array( "\r\n", "\r" ), "\n", $text ) );
	if ( $text === '' ) {
		return array(
			'scripts' => '',
			'ids'     => array(),
		);
	}
	if ( strlen( $text ) > 50000 ) {
		return new WP_Error( 'dte_location', __( 'Tracking scripts are too long. Keep them under 50 KB.', 'dogtrainingelite' ) );
	}
	if ( preg_match( '/<\?(?:php|=)?/i', $text ) ) {
		return new WP_Error( 'dte_location', __( 'Tracking scripts cannot include PHP.', 'dogtrainingelite' ) );
	}

	$scripts = array();
	$pattern = '#(?:<!--.*?-->|<(script|noscript)\b[^>]*>.*?</\1\s*>)#is';
	if ( preg_match_all( $pattern, $text, $matches ) ) {
		foreach ( $matches[0] as $chunk ) {
			if ( preg_match( '/\s(?:src|href)\s*=\s*(["\'])(.*?)\1/i', $chunk, $src ) ) {
				$url = trim( $src[2] );
				if ( $url !== '' && ! preg_match( '#^(https?:)?//#i', $url ) ) {
					return new WP_Error( 'dte_location', __( 'Tracking script addresses must start with https://.', 'dogtrainingelite' ) );
				}
			}
			$scripts[] = trim( $chunk );
		}
	}

	$rest = trim( (string) preg_replace( $pattern, '', $text ) );
	$ids  = array();
	if ( $rest !== '' ) {
		$parts = preg_split( '/[\s,|]+/', $rest );
		foreach ( (array) $parts as $part ) {
			$part = trim( (string) $part );
			if ( $part === '' ) {
				continue;
			}
			if ( ! dte_location_tracking_id_is_valid( $part ) ) {
				return new WP_Error( 'dte_location', __( 'Tracking must be script tags or one measurement ID per line, such as G-XXXXXXXXXX, AW-XXXXXXXXX, or GTM-XXXXXXX.', 'dogtrainingelite' ) );
			}
			$ids[] = strtoupper( $part );
		}
	}

	if ( ! $scripts && ! $ids ) {
		return new WP_Error( 'dte_location', __( 'Add a tracking script or measurement ID.', 'dogtrainingelite' ) );
	}

	return array(
		'scripts' => implode( "\n", $scripts ),
		'ids'     => array_values( array_unique( $ids ) ),
	);
}

/**
 * Store tracking scripts for one location.
 *
 * @param mixed $raw Textarea value.
 * @return string|WP_Error
 */
function dte_location_normalize_tracking_scripts( $raw ) {
	$parts = dte_location_tracking_parts( $raw );
	if ( is_wp_error( $parts ) ) {
		return $parts;
	}
	if ( $parts['scripts'] !== '' && ! current_user_can( 'unfiltered_html' ) ) {
		return new WP_Error( 'dte_location', __( 'Your account cannot save tracking scripts.', 'dogtrainingelite' ) );
	}

	$lines = array();
	if ( $parts['scripts'] !== '' ) {
		$lines[] = $parts['scripts'];
	}
	if ( $parts['ids'] ) {
		$lines[] = implode( "\n", $parts['ids'] );
	}

	return implode( "\n", $lines );
}

/**
 * Google tag and Tag Manager markup for bare measurement IDs.
 *
 * @param string[] $ids Measurement IDs.
 * @return string
 */
function dte_location_tracking_markup_for_ids( $ids ) {
	$gtag = array();
	$gtm  = array();
	foreach ( $ids as $id ) {
		if ( strpos( $id, 'GTM-' ) === 0 ) {
			$gtm[] = $id;
		} else {
			$gtag[] = $id;
		}
	}

	$html = '';
	if ( $gtag ) {
		$configs = '';
		foreach ( $gtag as $id ) {
			$configs .= "gtag('config', '" . esc_js( $id ) . "');\n";
		}
		$html .= '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr( $gtag[0] ) . '"></script>' . "\n";
		$html .= "<script>\nwindow.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\ngtag('js', new Date());\n" . $configs . '</script>' . "\n";
	}
	foreach ( $gtm as $id ) {
		$html .= "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js( $id ) . "');</script>\n";
		$html .= '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $id ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
	}

	return $html;
}

/**
 * True when this page already loads the measurement ID.
 *
 * @param string $html Page HTML.
 * @param string $id   Measurement ID.
 * @return bool
 */
function dte_location_tracking_id_present( $html, $id ) {
	if ( $id === '' || ! is_string( $html ) || $html === '' ) {
		return false;
	}

	$quoted = preg_quote( $id, '/' );
	return (bool) preg_match(
		'/gtag\(\s*[\'"]config[\'"]\s*,\s*[\'"]' . $quoted . '[\'"]|googletagmanager\.com\/(?:gtag\/js|gtm\.js|ns\.html)\?[^"\']*id=' . $quoted . '|fbq\(\s*[\'"]init[\'"]\s*,\s*[\'"]' . $quoted . '[\'"]/i',
		$html
	);
}

/**
 * Insert this location's tracking into the document head and body.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_apply_location_tracking( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	if ( function_exists( 'dte_location_widget_is_enabled' ) && ! dte_location_widget_is_enabled( $location, 'tracking_enabled' ) ) {
		return $html;
	}
	if ( strpos( $html, 'dte-location-tracking' ) !== false ) {
		return $html;
	}

	$stored = isset( $location['tracking_scripts'] ) ? (string) $location['tracking_scripts'] : '';
	if ( trim( $stored ) === '' ) {
		return $html;
	}

	$parts = dte_location_tracking_parts( $stored );
	if ( is_wp_error( $parts ) ) {
		return $html;
	}

	$chunks = array();
	if ( $parts['scripts'] !== '' && preg_match_all( '#(?:<!--.*?-->|<(script|noscript)\b[^>]*>.*?</\1\s*>)#is', $parts['scripts'], $found ) ) {
		foreach ( $found[0] as $chunk ) {
			$chunk = trim( $chunk );
			if ( function_exists( 'dte_analytics_markup_is_blocked' ) && dte_analytics_markup_is_blocked( $chunk ) ) {
				continue;
			}
			if ( strpos( $html, $chunk ) !== false ) {
				continue;
			}
			if ( preg_match_all( '/\b((?:G-|GTM-|AW-|UA-)[A-Z0-9-]+)/i', $chunk, $found_ids ) ) {
				$already = true;
				foreach ( $found_ids[1] as $id ) {
					if ( ! dte_location_tracking_id_present( $html, strtoupper( (string) $id ) ) ) {
						$already = false;
						break;
					}
				}
				if ( $already ) {
					continue;
				}
			}
			$chunks[] = $chunk;
		}
	}

	$ids = array();
	foreach ( $parts['ids'] as $id ) {
		if ( function_exists( 'dte_analytics_id_is_blocked' ) && dte_analytics_id_is_blocked( $id ) ) {
			continue;
		}
		if ( ! dte_location_tracking_id_present( $html, $id ) && ! dte_location_tracking_id_present( implode( "\n", $chunks ), $id ) ) {
			$ids[] = $id;
		}
	}
	if ( $ids ) {
		$generated = dte_location_tracking_markup_for_ids( $ids );
		if ( preg_match_all( '#<(script|noscript)\b[^>]*>.*?</\1\s*>#is', $generated, $found ) ) {
			foreach ( $found[0] as $chunk ) {
				$chunks[] = trim( $chunk );
			}
		}
	}

	if ( ! $chunks ) {
		return $html;
	}

	$head = array();
	$body = array();
	foreach ( $chunks as $chunk ) {
		if ( stripos( $chunk, '<noscript' ) === 0 ) {
			$body[] = $chunk;
		} else {
			$head[] = $chunk;
		}
	}

	if ( $head ) {
		$block = "\n<!-- dte-location-tracking -->\n" . implode( "\n", $head ) . "\n";
		if ( preg_match( '#</head>#i', $html ) ) {
			$html = preg_replace( '#</head>#i', $block . '</head>', $html, 1 );
		} elseif ( preg_match( '#</body\s*>#i', $html ) ) {
			$html = preg_replace( '#</body\s*>#i', $block . '</body>', $html, 1 );
		} else {
			$html .= $block;
		}
	}
	if ( $body ) {
		$block = "\n<!-- dte-location-tracking-body -->\n" . implode( "\n", $body ) . "\n";
		$with  = preg_replace( '#<body\b[^>]*>#i', '$0' . $block, $html, 1, $count );
		$html  = $count ? $with : $html . $block;
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Add the current request's location tracking, when the URL is under a studio.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_apply_location_tracking_request( $html ) {
	if ( ! function_exists( 'dte_match_location_prefix' ) || ! function_exists( 'dte_request_path' ) ) {
		return $html;
	}

	$match = dte_match_location_prefix( dte_request_path() );
	if ( ! $match || empty( $match['location'] ) ) {
		return $html;
	}

	return dte_apply_location_tracking( $html, $match['location'] );
}

/**
 * Inject this studio's Vendasta web chat and lead form.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_apply_location_widgets( $html, $location ) {
	$chat = dte_location_webchat_markup( $location );
	$form = dte_location_lead_form_markup( $location );

	// When a widget is explicitly disabled, still strip baked-in / Nitro embeds.
	// Previously an empty chat+form early-return left the page chat in place.
	$force_strip = false;
	if ( is_array( $location ) ) {
		if ( array_key_exists( 'webchat_enabled', $location ) && ! dte_location_widget_is_enabled( $location, 'webchat_enabled' ) ) {
			$force_strip = true;
		}
		if ( array_key_exists( 'lead_form_enabled', $location ) && ! dte_location_widget_is_enabled( $location, 'lead_form_enabled' ) ) {
			$force_strip = true;
		}
	}

	// Leave-a-review Yes/No sits under the floating chat prompt; strip chat so thumbs stay clickable.
	$path = function_exists( 'dte_request_path' ) ? (string) dte_request_path() : '';
	if ( $path !== '' && function_exists( 'dte_path_is_leave_review' ) && dte_path_is_leave_review( $path ) ) {
		$chat        = '';
		$force_strip = true;
	}

	// Careers pages need an application path, not the client lead form.
	$is_careers = (bool) preg_match( '#(?:^|/)about/careers/?$#', $path );
	if ( $is_careers ) {
		$form        = '';
		$force_strip = true;
	}

	if ( $chat === '' && $form === '' && ! $force_strip ) {
		return $html;
	}

	$html = dte_location_strip_vendor_widgets( $html );

	if ( $is_careers && function_exists( 'dte_html_div_span' ) ) {
		$needle = 'oak_contact_form_wrapper';
		$guard  = 0;
		while ( $guard < 8 && false !== ( $at = strpos( $html, $needle ) ) ) {
			++$guard;
			$open = strrpos( substr( $html, 0, $at ), '<div' );
			if ( false === $open ) {
				break;
			}
			$span = dte_html_div_span( $html, $open );
			if ( ! $span ) {
				break;
			}
			$html = substr( $html, 0, $span[0] ) . substr( $html, $span[1] + 6 );
		}
	}

	if ( $form !== '' && ! $is_careers ) {
		$html = dte_location_replace_lead_forms( $html, $form );
		if ( strpos( $html, 'data-crm-form-widget' ) === false ) {
			$mount = '<div class="dte-vendasta-form dte-vendasta-form--footer">' . $form . '</div>';
			if ( preg_match( '#</body\s*>#i', $html ) ) {
				$html = preg_replace( '#</body\s*>#i', $mount . "\n</body>", $html, 1 );
			} else {
				$html .= "\n" . $mount;
			}
		}
	}

	if ( $chat !== '' ) {
		if ( preg_match( '#</body\s*>#i', $html ) ) {
			$html = preg_replace( '#</body\s*>#i', $chat . "\n</body>", $html, 1 );
		} else {
			$html .= "\n" . $chat;
		}
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Fill a mirrored location page from the location record.
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
function dte_apply_location_frontend( $html, $path ) {
	$location = dte_get_location_by_path( $path );
	if ( ! $location ) {
		return $html;
	}

	$name    = (string) $location['name'];
	$tagline = (string) $location['tagline'];
	$address = dte_location_public_listing_line( $location );
	$phone   = trim( (string) $location['phone'] );

	$html = dte_location_fill_schema( $html, $location );
	$html = dte_location_inject_public_facility( $html, $location );
	if ( function_exists( 'dte_location_apply_phone' ) ) {
		$html = dte_location_apply_phone( $html, $location );
	}
	if ( function_exists( 'dte_location_fill_service_cities' ) ) {
		$html = dte_location_fill_service_cities( $html, $location );
	}

	$pattern = '#<section>\s*<div class="container">\s*<div class="row wi-location-landing">.*?</section>#s';
	if ( preg_match( $pattern, $html, $match ) ) {
		$section = dte_location_fill_card( $match[0], $location, $name, $tagline, $address, $phone );
		$html    = substr_replace( $html, $section, strpos( $html, $match[0] ), strlen( $match[0] ) );
	}

	$html = dte_location_strip_unpublished_street( $html, $location );
	if ( function_exists( 'dte_location_apply_suncoast_fixes' ) ) {
		$rest = '';
		if ( function_exists( 'dte_request_path' ) ) {
			$path = '/' . trim( (string) dte_request_path(), '/' );
			$rest = preg_replace( '#^/suncoast/?#', '', $path );
			$rest = is_string( $rest ) ? trim( $rest, '/' ) : '';
		}
		$html = dte_location_apply_suncoast_fixes( $html, $location, $rest );
	}
	if ( function_exists( 'dte_location_apply_west_houston_packages' ) ) {
		$html = dte_location_apply_west_houston_packages( $html, $location );
	}

	return $html;
}

/**
 * Print a confirmed facility street when Oak omitted the location card.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_inject_public_facility( $html, $location ) {
	$facility = dte_location_public_facility_address( $location );
	if ( $facility !== '' && strpos( $html, 'dte-facility-address' ) === false ) {
		$block   = '<p class="dte-facility-address mb-3">' . esc_html( $facility ) . '</p>';
		$count   = 0;
		$updated = preg_replace(
			'#(<h[1-6][^>]*>\s*Visit Our Facility\s*</h[1-6]>)#i',
			'$1' . $block,
			$html,
			1,
			$count
		);
		if ( is_string( $updated ) && $count > 0 ) {
			$html = $updated;
		} else {
			$updated = preg_replace( '#(<h1\b[^>]*>.*?</h1>)#is', '$1' . $block, $html, 1 );
			if ( is_string( $updated ) ) {
				$html = $updated;
			}
		}
	}

	// Hero address sits on dark photo overlays — force light text there only.
	return dte_location_style_facility_address( $html );
}

/**
 * Keep .dte-facility-address readable on dark hero banners (all location pages).
 * Does not change address color outside .hero-section (e.g. facility content columns).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_style_facility_address( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, 'dte-facility-address' ) ) {
		return $html;
	}
	if ( false !== strpos( $html, 'id="dte-facility-address-style"' ) ) {
		return $html;
	}

	$style   = '<style id="dte-facility-address-style">.hero-section .dte-facility-address{color:var(--light,#fff)!important}</style>';
	$updated = preg_replace( '#</head>#i', $style . '</head>', $html, 1 );
	return is_string( $updated ) ? $updated : $html;
}

/**
 * Point the LocalBusiness schema at this location record.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_fill_schema( $html, $location ) {
	$orig   = $html;
	$public = dte_location_public_facility_address( $location );
	$zip    = '';
	if ( $public !== '' && preg_match_all( '/\b(\d{5})(?:-\d{4})?\b/', $public, $matches ) ) {
		$zip = (string) end( $matches[1] );
	}

	$html = preg_replace( '#"name":\s*"[^"]*"#', '"name": ' . wp_json_encode( (string) $location['name'] ), $html, 1 );
	$html = preg_replace( '#"telephone":\s*"[^"]*"#', '"telephone": ' . wp_json_encode( trim( (string) $location['phone'] ) ), $html, 1 );
	$html = preg_replace( '#"streetAddress":\s*"[^"]*"#', '"streetAddress": ' . wp_json_encode( $public ), $html );
	$html = preg_replace( '#"addressLocality":\s*"[^"]*"#', '"addressLocality": ' . wp_json_encode( (string) $location['city'] ), $html, 1 );
	$html = preg_replace( '#"addressRegion":\s*"[^"]*"#', '"addressRegion": ' . wp_json_encode( (string) $location['state'] ), $html, 1 );
	if ( '' !== $zip ) {
		$html = preg_replace( '#"postalCode":\s*"[^"]*"#', '"postalCode": ' . wp_json_encode( $zip ), $html );
	} elseif ( $public === '' ) {
		$html = preg_replace( '#"postalCode":\s*"[^"]*"#', '"postalCode": ""', $html );
	}

	$point = dte_location_point( $location );
	if ( $point ) {
		$html = preg_replace( '#"latitude":\s*"[^"]*"#', '"latitude": ' . wp_json_encode( $point['lat'] ), $html );
		$html = preg_replace( '#"longitude":\s*"[^"]*"#', '"longitude": ' . wp_json_encode( $point['lng'] ), $html );
	}

	return is_string( $html ) ? $html : $orig;
}

/**
 * Replace the studio card with the stored name, address, phone, photo, and map pin.
 *
 * @param string $section Card section.
 * @param array  $location Location row.
 * @param string $name Name.
 * @param string $tagline Tagline.
 * @param string $address Address.
 * @param string $phone Phone.
 * @return string
 */
function dte_location_fill_card( $section, $location, $name, $tagline, $address, $phone ) {
	$section = preg_replace(
		'#(<h2 class="h6 text-primary mb-3 text-center text-lg-start">)[^<]*(</h2>)#',
		'$1 ' . esc_html( $name ) . ' $2',
		$section,
		1
	);

	if ( '' !== $tagline ) {
		$section = preg_replace(
			'#(<div class="details-header text-center text-lg-start mb-lg-5">)[^<]*(</div>)#',
			'$1 ' . esc_html( $tagline ) . ' $2',
			$section,
			1
		);
	}

	$section = preg_replace(
		'#<div class="mb-5 text-tertiary">.*?<div class="flex-grow-1#s',
		'<div class="mb-5 text-tertiary"> ' . esc_html( $address ) . ' </div> <div class="flex-grow-1',
		$section,
		1
	);

	$phone_html = '';
	$tel        = preg_replace( '/[^\d+]/', '', $phone );
	if ( '' !== $phone && '' !== $tel ) {
		$label      = esc_html( $phone );
		$href       = esc_attr( 'tel:' . $tel );
		$phone_html = '<a class="btn btn-secondary phone-btn w-lg-100 d-lg-inline-block d-none " href="' . $href . '"><span class="phone-btn-call d-lg-none">Call</span> <span class="d-lg-inline d-none phone-btn-number">' . $label . '</span></a> <div class="btns-col d-lg-none" style="gap:1rem"> <a class="btn btn-secondary   " href="' . $href . '"><span class="d-inline d-lg-none">Call</span> <span class="d-none d-lg-inline">' . $label . '</span></a> </div>';
	}
	$section = preg_replace(
		'#(<div class="flex-grow-1 text-center justify-content-center d-flex align-items-end">).*?(</div>\s*</div>\s*</div>\s*<div class="col-lg col-12">\s*<div class="image">)#s',
		'$1 ' . $phone_html . ' $2',
		$section,
		1
	);

	// Prefer Location photo, then hero image. If neither is set, keep the
	// mirrored <picture>. If the column is already empty (old strip / bad
	// mirror), restore the same facility image production uses so the middle
	// column is never a blank white box (CSS min-height: 17rem).
	$photo = trim( (string) ( $location['photo'] ?? '' ) );
	if ( '' === $photo ) {
		$photo = trim( (string) ( $location['hero_image'] ?? '' ) );
	}
	$has_media = (bool) preg_match( '#<div class="image">\s*(?:<picture\b|<img\b)#is', $section );
	if ( '' === $photo && ! $has_media ) {
		$media = function_exists( 'dte_media_base' ) ? rtrim( (string) dte_media_base(), '/' ) : '';
		$slug  = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
		// Salt Lake: never fall back to Dallas facility stock.
		if ( in_array( $slug, array( 'salt-lake-city', 'slc' ), true ) ) {
			$slc = '/oak/files/images/team/locations/salt-lake-city/DTE-SLC-About.jpg';
			$photo = ( '' !== $media ) ? ( $media . $slc ) : $slc;
		} elseif ( '' !== $media ) {
			$photo = $media . '/oak/files/images/facilities/dallas/dallas-facility-35.jpg';
		} else {
			$photo = '/oak/files/images/facilities/dallas/dallas-facility-35.jpg';
		}
	}
	if ( '' !== $photo ) {
		$url     = esc_url( $photo );
		$section = preg_replace( '#(<div class="image">).*?(</div>\s*</div>\s*<div class="col-lg-4)#s', '$1 <img alt="' . esc_attr( $name ) . '" src="' . $url . '" /> $2', $section, 1 );
	}

	$map   = esc_url( dte_location_map_embed( $location ) );
	$direct = esc_url( dte_location_directions_url( $location ) );
	$section = preg_replace(
		'#<iframe\b[^>]*>#',
		'<iframe style="border:0" width="100%" height="100%" allowfullscreen referrerpolicy="no-referrer-when-downgrade" src="' . $map . '" title="' . esc_attr( $name ) . '">',
		$section,
		1
	);
	$section = preg_replace(
		'#<a href="https://www\.google\.com/maps/dir/\?[^"]*"#',
		'<a href="' . $direct . '"',
		$section,
		1
	);
	$section = preg_replace(
		'#data-google-directions-link="[^"]*"#',
		'data-google-directions-link="' . esc_attr( $address ) . '"',
		$section,
		1
	);
	$section = preg_replace(
		'#(<img\b[^>]*\balt=")[^"]*"#',
		'$1' . esc_attr( $name ) . '"',
		$section
	);

	return $section;
}

/**
 * Public IP for the current visitor, when the request exposes one.
 *
 * @return string
 */
function dte_near_public_ip() {
	$direct = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP' );
	foreach ( $direct as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}
		$ip = trim( (string) $_SERVER[ $header ] );
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return $ip;
		}
	}

	if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
		foreach ( explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'] ) as $part ) {
			$ip = trim( $part );
			if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return $ip;
			}
		}
	}

	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	if ( filter_var( $remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		return $remote;
	}

	return '';
}

/**
 * City label from a geolocation payload.
 *
 * @param string $city   City name.
 * @param string $region Region code or name.
 * @return string
 */
function dte_near_place_label( $city, $region ) {
	$city   = trim( $city );
	$region = trim( $region );
	if ( $city !== '' && $region !== '' ) {
		return $city . ', ' . $region;
	}

	return $city !== '' ? $city : $region;
}

/**
 * Coordinates already supplied by the host (Cloudflare or the platform).
 *
 * @return array{lat:float,lng:float,label:string}|null
 */
function dte_near_header_point() {
	$sets = array(
		array( 'HTTP_CF_IPLATITUDE', 'HTTP_CF_IPLONGITUDE', 'HTTP_CF_IPCITY', 'HTTP_CF_REGION_CODE' ),
		array( 'GEOIP_LATITUDE', 'GEOIP_LONGITUDE', 'GEOIP_CITY', 'GEOIP_REGION' ),
		array( 'HTTP_GEOIP_LATITUDE', 'HTTP_GEOIP_LONGITUDE', 'HTTP_GEOIP_CITY', 'HTTP_GEOIP_REGION' ),
	);

	foreach ( $sets as $set ) {
		$lat = isset( $_SERVER[ $set[0] ] ) ? $_SERVER[ $set[0] ] : '';
		$lng = isset( $_SERVER[ $set[1] ] ) ? $_SERVER[ $set[1] ] : '';
		if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
			continue;
		}
		$lat = (float) $lat;
		$lng = (float) $lng;
		if ( abs( $lat ) < 0.01 && abs( $lng ) < 0.01 ) {
			continue;
		}
		if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
			continue;
		}

		$city   = isset( $_SERVER[ $set[2] ] ) ? rawurldecode( (string) $_SERVER[ $set[2] ] ) : '';
		$region = isset( $_SERVER[ $set[3] ] ) ? rawurldecode( (string) $_SERVER[ $set[3] ] ) : '';

		return array(
			'lat'   => $lat,
			'lng'   => $lng,
			'label' => dte_near_place_label( $city, $region ),
		);
	}

	return null;
}

/**
 * Read a lat/lng pair out of an IP-geolocation JSON body.
 *
 * @param array<string, mixed> $data Provider payload.
 * @param string               $kind Provider key.
 * @return array{lat:float,lng:float,label:string}|null
 */
function dte_near_parse_point( $data, $kind ) {
	if ( 'ipwho' === $kind && isset( $data['success'] ) && ! $data['success'] ) {
		return null;
	}

	$lat = isset( $data['latitude'] ) ? $data['latitude'] : null;
	$lng = isset( $data['longitude'] ) ? $data['longitude'] : null;
	if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
		return null;
	}

	$lat = (float) $lat;
	$lng = (float) $lng;
	if ( ( abs( $lat ) < 0.01 && abs( $lng ) < 0.01 ) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
		return null;
	}

	$city   = isset( $data['city'] ) ? (string) $data['city'] : '';
	$region = isset( $data['region_code'] ) ? (string) $data['region_code'] : '';
	if ( '' === $region && isset( $data['region'] ) ) {
		$region = (string) $data['region'];
	}

	return array(
		'lat'   => $lat,
		'lng'   => $lng,
		'label' => dte_near_place_label( $city, $region ),
	);
}

/**
 * Approximate coordinates for this visitor. Never returns the IP itself.
 *
 * @return array{lat:float,lng:float,label:string}|null
 */
function dte_near_ip_point() {
	$header = dte_near_header_point();
	if ( $header ) {
		return $header;
	}

	$ip  = dte_near_public_ip();
	$key = 'dte_near_ip_' . md5( $ip !== '' ? $ip : 'outbound' );
	$cached = get_transient( $key );
	if ( is_array( $cached ) && isset( $cached['lat'], $cached['lng'] ) ) {
		return $cached;
	}

	$targets = array();
	if ( $ip !== '' ) {
		$targets[] = array( 'https://ipwho.is/' . rawurlencode( $ip ), 'ipwho' );
		$targets[] = array( 'https://reallyfreegeoip.org/json/' . rawurlencode( $ip ), 'freegeo' );
	} else {
		$targets[] = array( 'https://ipwho.is/', 'ipwho' );
		$targets[] = array( 'https://reallyfreegeoip.org/json/', 'freegeo' );
	}

	foreach ( $targets as $target ) {
		$response = wp_remote_get(
			$target[0],
			array(
				'timeout'     => 4,
				'redirection' => 2,
				'headers'     => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			continue;
		}
		$data  = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$point = dte_near_parse_point( is_array( $data ) ? $data : array(), $target[1] );
		if ( ! $point ) {
			continue;
		}
		set_transient( $key, $point, 12 * HOUR_IN_SECONDS );
		return $point;
	}

	return null;
}

/**
 * Resolve a US zip code to lat/lng for the locations map finder.
 *
 * @param string $zip Five-digit zip.
 * @return array{lat:float,lng:float,label:string}|null
 */
function dte_zip_to_point( $zip ) {
	$zip = preg_replace( '/\D+/', '', (string) $zip );
	if ( ! preg_match( '/^\d{5}$/', $zip ) ) {
		return null;
	}

	$key   = 'dte_zip_pt_' . $zip;
	$cached = get_transient( $key );
	if ( is_array( $cached ) && isset( $cached['lat'], $cached['lng'] ) ) {
		return $cached;
	}

	$response = wp_remote_get(
		'https://api.zippopotam.us/us/' . rawurlencode( $zip ),
		array(
			'timeout' => 12,
			'headers' => array(
				'Accept'     => 'application/json',
				'User-Agent' => 'DogTrainingEliteTheme/1.0',
			),
		)
	);

	if ( ! is_wp_error( $response ) && (int) wp_remote_retrieve_response_code( $response ) === 200 ) {
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $data['places'][0]['latitude'] ) && ! empty( $data['places'][0]['longitude'] ) ) {
			$place = $data['places'][0];
			$point = array(
				'lat'   => (float) $place['latitude'],
				'lng'   => (float) $place['longitude'],
				'label' => trim(
					( isset( $place['place name'] ) ? (string) $place['place name'] : '' ) . ', ' .
					( isset( $place['state abbreviation'] ) ? (string) $place['state abbreviation'] : '' ) . ' ' . $zip,
					" ,\t"
				),
			);
			set_transient( $key, $point, WEEK_IN_SECONDS );
			return $point;
		}
	}

	$fallback = dte_location_geocode( $zip, '', 'USA' );
	if ( ! $fallback ) {
		$fallback = dte_location_geocode( $zip . ' United States', '', '' );
	}
	if ( ! $fallback ) {
		return null;
	}

	$point = array(
		'lat'   => (float) $fallback['lat'],
		'lng'   => (float) $fallback['lng'],
		'label' => $zip,
	);
	set_transient( $key, $point, DAY_IN_SECONDS );
	return $point;
}

/**
 * AJAX: zip code → coordinates used to rank nearest admin studios.
 */
function dte_zip_location_ajax() {
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
		wp_send_json_error( array( 'message' => 'Zip lookup requires POST.' ), 405 );
	}

	$zip = isset( $_POST['zip'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['zip'] ) ) : '';
	$zip = preg_replace( '/\D+/', '', $zip );
	if ( ! preg_match( '/^\d{5}$/', $zip ) ) {
		wp_send_json_error( array( 'message' => 'Enter a valid 5-digit zip code.' ), 400 );
	}

	$ip    = dte_near_public_ip();
	$limit = 'dte_zip_rl_' . md5( ( $ip !== '' ? $ip : 'anon' ) . '_' . gmdate( 'YmdH' ) );
	$count = (int) get_transient( $limit );
	if ( $count > 60 ) {
		wp_send_json_error( array( 'message' => 'Too many zip searches. Try again shortly.' ), 429 );
	}
	set_transient( $limit, $count + 1, HOUR_IN_SECONDS );

	$point = dte_zip_to_point( $zip );
	if ( ! $point ) {
		wp_send_json_error( array( 'message' => 'We could not find that zip code.' ), 404 );
	}

	wp_send_json_success(
		array(
			'lat'   => $point['lat'],
			'lng'   => $point['lng'],
			'label' => $point['label'],
			'zip'   => $zip,
		)
	);
}

/**
 * Approximate location for the Near Me fallback. Precise GPS stays in the browser.
 */
function dte_near_location_ajax() {
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
		wp_send_json_error( array( 'message' => 'Approximate location is unavailable.' ), 405 );
	}

	$ip    = dte_near_public_ip();
	$limit = 'dte_near_rl_' . md5( $ip !== '' ? $ip : 'anon' );
	$count = (int) get_transient( $limit );
	if ( $count > 30 ) {
		wp_send_json_error( array( 'message' => 'Approximate location is unavailable.' ), 429 );
	}
	set_transient( $limit, $count + 1, HOUR_IN_SECONDS );

	$point = dte_near_ip_point();
	if ( ! $point ) {
		wp_send_json_error( array( 'message' => 'Approximate location is unavailable.' ), 404 );
	}

	wp_send_json_success(
		array(
			'lat'   => $point['lat'],
			'lng'   => $point['lng'],
			'label' => $point['label'],
		)
	);
}

/**
 * Styles for the Near Me result on the locations finder.
 *
 * @return string
 */
function dte_near_finder_css() {
	return <<<'CSS'
<style id="dte-near-css">
.wi-map-full-3 .location-boxes-map{position:relative}
.wi-map-full-3 .near-me button{position:relative;transition:transform .2s ease,box-shadow .2s ease}
.wi-map-full-3 .near-me button:hover{transform:translateY(-1px)}
.wi-map-full-3 .near-me button.is-locating{pointer-events:none}
.wi-map-full-3 .near-me button.is-locating i{display:inline-block;animation:dte-near-spin .8s linear infinite}
.dte-near-note{margin:.7rem 0 0;color:rgba(255,255,255,.88);font-family:Montserrat,Arial,sans-serif;font-size:.84rem;letter-spacing:.01em;line-height:1.4}
.dte-near-note[hidden]{display:none !important}
.dte-you.leaflet-div-icon,.dte-radar.leaflet-div-icon{background:transparent;border:0}
.dte-you{position:relative;width:18px;height:18px}
.dte-you-dot{position:absolute;left:4px;top:4px;width:10px;height:10px;border-radius:50%;background:#0762ab;border:2px solid #fff;box-shadow:0 0 0 1px rgba(7,98,171,.35);z-index:2}
.dte-you-ring{position:absolute;left:0;top:0;width:18px;height:18px;border-radius:50%;border:2px solid rgba(7,98,171,.55);animation:dte-near-pulse 1.8s ease-out infinite}
.dte-you-ring-2{animation-delay:.6s}
.dte-radar{position:relative;width:120px;height:120px;pointer-events:none}
.dte-radar-sweep{position:absolute;left:0;top:0;width:120px;height:120px;border-radius:50%;background:conic-gradient(from 0deg,rgba(7,98,171,0) 0deg,rgba(7,98,171,.28) 55deg,rgba(7,98,171,0) 95deg);animation:dte-radar-spin 2.2s linear infinite;-webkit-mask:radial-gradient(farthest-side,transparent 14%,#000 15%);mask:radial-gradient(farthest-side,transparent 14%,#000 15%)}
.dte-radar-ring{position:absolute;left:50%;top:50%;border:1.5px solid rgba(7,98,171,.35);border-radius:50%;transform:translate(-50%,-50%);animation:dte-radar-ring 2.4s ease-out infinite}
.dte-radar-ring-a{width:42px;height:42px}
.dte-radar-ring-b{width:78px;height:78px;animation-delay:.4s}
.dte-radar-ring-c{width:114px;height:114px;animation-delay:.8s}
.dte-radar-core{position:absolute;left:50%;top:50%;width:14px;height:14px;margin:-7px 0 0 -7px;border-radius:50%;background:#0762ab;border:2px solid #fff;box-shadow:0 0 0 3px rgba(7,98,171,.18);z-index:2}
.leaflet-popup.dte-hit-popup{margin-bottom:18px}
.leaflet-popup.dte-hit-popup .leaflet-popup-content-wrapper{background:#fff;color:#102033;border:0;border-radius:18px;box-shadow:0 16px 36px rgba(8,37,65,.28);padding:0;overflow:hidden}
.leaflet-popup.dte-hit-popup .leaflet-popup-content{margin:0;width:268px!important;font-family:Montserrat,Arial,sans-serif;line-height:1.35}
.leaflet-popup.dte-hit-popup .leaflet-popup-tip-container{margin-top:-1px}
.leaflet-popup.dte-hit-popup .leaflet-popup-tip{background:#fff;box-shadow:none;width:14px;height:14px}
.leaflet-popup.dte-hit-popup a.leaflet-popup-close-button{display:none}
.dte-hit-card{padding:16px 16px 14px}
.dte-hit-top{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px}
.dte-hit-kicker{margin:0;color:#0762ab;font-size:.68rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase}
.dte-hit-miles{flex:0 0 auto;background:#e8f2fb;color:#0762ab;border-radius:999px;padding:.28rem .55rem;font-size:.68rem;font-weight:700;letter-spacing:.02em;white-space:nowrap}
.dte-hit-name{margin:0;color:#0a3157;font-size:1.12rem;font-weight:700;line-height:1.25;letter-spacing:-.01em}
.dte-hit-meta{margin:.4rem 0 0;color:#5a6b7b;font-size:.78rem;line-height:1.4}
.dte-hit-actions{margin-top:14px}
.dte-hit-go{display:flex!important;align-items:center;justify-content:center;width:100%;min-height:2.5rem;padding:.7rem 1rem;border-radius:10px;background:#0a3157!important;border-color:#0a3157!important;color:#fff!important;font-size:.82rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;text-decoration:none!important;box-shadow:none}
.dte-hit-go:hover{background:#0762ab!important;border-color:#0762ab!important;color:#fff!important}
.dte-hit-also{display:flex;flex-direction:column;gap:0;margin:12px -16px -14px;padding:0;border-top:1px solid #e6eef5;background:#f6f9fc}
.dte-hit-also button{appearance:none;border:0;border-bottom:1px solid #e6eef5;background:transparent;color:#0a3157;text-align:left;padding:.7rem 16px;font-family:Montserrat,Arial,sans-serif;font-size:.72rem;font-weight:600;line-height:1.3;cursor:pointer;transition:background .15s ease}
.dte-hit-also button:last-child{border-bottom:0}
.dte-hit-also button:hover{background:#eaf2f9}
.dte-hit-also strong{display:block;font-size:.74rem;font-weight:700;color:#0a3157}
.dte-hit-also span{display:block;margin-top:.15rem;color:#6a7b8c;font-weight:500}
.dte-beam{stroke:#0762ab;stroke-width:3;stroke-linecap:round;stroke-dasharray:10 10;animation:dte-beam-run 1s linear infinite}
.leaflet-marker-icon.dte-pin-hot{filter:drop-shadow(0 0 8px rgba(7,98,171,.95))}
@keyframes dte-near-spin{to{transform:rotate(360deg)}}
@keyframes dte-radar-spin{to{transform:rotate(360deg)}}
@keyframes dte-radar-ring{0%{opacity:.7;transform:translate(-50%,-50%) scale(.35)}100%{opacity:0;transform:translate(-50%,-50%) scale(1)}}
@keyframes dte-near-pulse{0%{transform:scale(.55);opacity:.75}100%{transform:scale(2.5);opacity:0}}
@keyframes dte-beam-run{to{stroke-dashoffset:-20}}
@media (prefers-reduced-motion:reduce){
.dte-radar-sweep,.dte-radar-ring,.dte-you-ring,.dte-beam,.wi-map-full-3 .near-me button.is-locating i{animation:none}
.wi-map-full-3 .near-me button:hover{transform:none}
}
</style>
CSS;
}

/**
 * Purge Nitro/Varnish for one location tree only (admin save). Never site-wide.
 *
 * @param string $path Location path such as /fitchburg.
 */
function dte_locations_purge_location_urls( $path ) {
	$slug = dte_location_slug( $path );
	if ( '' === $slug ) {
		return;
	}

	$slugs = array( $slug );
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$public = dte_location_public_slug( array( 'path' => '/' . $slug ) );
		if ( $public !== '' && $public !== $slug ) {
			$slugs[] = $public;
		}
	}
	if ( function_exists( 'dte_shared_hub_for_member' ) ) {
		$hub = dte_shared_hub_for_member( $slug );
		if ( $hub !== '' ) {
			$slugs[] = $hub;
		}
	}
	$slugs = array_values( array_unique( array_filter( $slugs ) ) );

	$suffixes = array(
		'',
		'/',
		'/about',
		'/about/',
		'/about/reviews',
		'/about/reviews/',
		'/training',
		'/training/',
		'/pricing',
		'/pricing/',
		'/contact',
		'/contact/',
		'/get-started',
		'/get-started/',
		'/blog',
		'/blog/',
		'/cities-we-serve',
		'/cities-we-serve/',
		'/facility-training',
		'/facility-training/',
	);

	$hosts = array_unique(
		array_filter(
			array(
				untrailingslashit( home_url( '/' ) ),
				'https://www.dogtrainingelite.com',
				'https://dogtrainingelite.com',
			)
		)
	);

	foreach ( $hosts as $host ) {
		foreach ( $slugs as $one ) {
			foreach ( $suffixes as $suffix ) {
				$url = $host . '/' . $one . $suffix;
				if ( function_exists( 'nitropack_sdk_purge_url' ) ) {
					nitropack_sdk_purge_url( $url );
				}
				if ( function_exists( 'nitropack_sdk_invalidate_url' ) ) {
					nitropack_sdk_invalidate_url( $url );
				}
				do_action( 'nitropack_integration_purge_url', $url );
				do_action( 'nitropack_cache_invalidate_url', $url );
			}
			// Shared-hub member pages also cache with ?location= (often ignoring other query args).
			if ( function_exists( 'dte_shared_hub_for_member' ) ) {
				$hub = dte_shared_hub_for_member( $one );
				if ( $hub !== '' && $hub !== $one ) {
					$hub_paths = array(
						'/' . $hub,
						'/' . $hub . '/',
						'/' . $hub . '/pricing',
						'/' . $hub . '/pricing/',
						'/' . $hub . '/contact',
						'/' . $hub . '/contact/',
						'/' . $hub . '/get-started',
						'/' . $hub . '/get-started/',
					);
					foreach ( $hub_paths as $hub_path ) {
						foreach ( array( $one, rawurlencode( $one ) ) as $loc_q ) {
							$url = $host . $hub_path . '?location=' . $loc_q;
							if ( function_exists( 'nitropack_sdk_purge_url' ) ) {
								nitropack_sdk_purge_url( $url );
							}
							if ( function_exists( 'nitropack_sdk_invalidate_url' ) ) {
								nitropack_sdk_invalidate_url( $url );
							}
							do_action( 'nitropack_integration_purge_url', $url );
							do_action( 'nitropack_cache_invalidate_url', $url );
						}
					}
				}
			}
		}
	}
}

/**
 * @deprecated Use dte_locations_purge_location_urls().
 * @param string $path Location path.
 */
function dte_locations_purge_draft_urls( $path ) {
	dte_locations_purge_location_urls( $path );
}

/**
 * True when Management marked this studio as Draft.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_draft( $location ) {
	$status = isset( $location['publish_status'] ) ? strtolower( trim( (string) $location['publish_status'] ) ) : 'published';

	return 'draft' === $status;
}

/**
 * Site-relative redirect target for a draft location (default homepage).
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_redirect_target( $location ) {
	$raw = isset( $location['redirect_url'] ) ? $location['redirect_url'] : '/';

	return dte_locations_sanitize_redirect_url( $raw );
}

/**
 * True when this studio should leave public directories (hub, forms, zip).
 * Draft locations always leave. Hardcoded home redirects still count too.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_redirects_home( $location ) {
	if ( dte_location_is_draft( $location ) ) {
		return true;
	}

	$slug = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	if ( $slug === '' || ! function_exists( 'dte_resolve_redirect' ) ) {
		return false;
	}

	return dte_resolve_redirect( '/' . $slug ) === '/';
}

/**
 * Public streets for names on John's Facility Locations sheet only.
 * Anything not on that list must not publish an address.
 * San Francisco is on the sheet with a blank address, so it stays hidden.
 *
 * @return array<string, string> Slug => address.
 */
function dte_location_facility_directory() {
	static $map = null;
	if ( is_array( $map ) ) {
		return $map;
	}

	$dfw = '4747 4th Army Dr Suite 600, Frisco, TX 75034; 2150 W Northwest Hwy #114-1127, Grapevine, TX 76051';
	$rows = array(
		array( '2909 S Dobson Rd Unit 15, Mesa, AZ 85202', array( 'gilbert', 'gilbertaz', 'phoenix', 'phoenixaz', 'mesa', 'mesaaz' ) ),
		array( '78 River St, Fitchburg, MA 01420', array( 'fitchburg', 'worcester', 'north-shore', 'central-mass', 'central-massachusetts' ) ),
		array( $dfw, array( 'dallas', 'dallas-fort-worth', 'dallas-fort-worth-tx', 'dallasfortworth', 'dfw', 'frisco', 'fort-worth' ) ),
		array( '8801 University Ave, Suite D-22, Clive, IA 50325', array( 'des-moines', 'des-moines-ia' ) ),
		array( '107 W. 23rd Street, Suite W-6, Panama City, FL 32405', array( 'panama-city', 'emerald-coast', 'emeraldcoast' ) ),
		array( '23150 Lorain Rd, North Olmsted, OH 44070', array( 'greater-cleveland' ) ),
		array( '6119 Highland Rd, Highland Heights, OH 44143', array( 'northeast-ohio', 'neohio', 'northeastohio' ) ),
		array( '10971 County Line Rd, Madison County, AL 35758', array( 'huntsville', 'huntsville-al' ) ),
		array( '468 Gradle Drive, Suite 100, Carmel, IN 46032', array( 'indianapolis', 'indianapolis-in', 'carmel', 'fishers', 'carmel-fishers', 'carmel-fishers-in' ) ),
		array( '625 Shropshire Dr, West Chester, PA 19382', array( 'west-philadelphia', 'main-line' ) ),
		array( '605 W Edison Rd, Ste. K, Mishawaka, IN 46545', array( 'south-bend', 'michiana' ) ),
		array( '2000 W Bender Rd, Glendale, WI 53209', array( 'milwaukee', 'milwaukee-wi', 'madison', 'madison-wi' ) ),
		array( '2004 Commercial Way, Green Bay, WI 54311', array( 'green-bay', 'northeast-wisconsin', 'gb-appleton' ) ),
		array( '625 N 1250 W, Centerville, UT 84014', array( 'davis-weber-county', 'northern-utah', 'park-city', 'park-city-ut' ) ),
		array( '6839 E 40th St, Tulsa, OK 74145', array( 'tulsa', 'oklahoma' ) ),
		array( '622 Virginia Drive, Orlando, FL 32803', array( 'orlando', 'orlando-fl' ) ),
		array( '8147 Staples Mill Road, Henrico, VA 23228', array( 'richmond', 'richmond-va' ) ),
		array( '9441 S Union Square, Sandy, UT 84070', array( 'salt-lake-city', 'slc' ) ),
		array( '2411 NE Loop 410 Ste. 126, San Antonio, TX 78217', array( 'san-antonio', 'sanantonio' ) ),
		array( '1470 New State Highway, Raynham, MA 02767', array( 'southie', 'south-boston' ) ),
		array( '1562 S Tamiami Trail, Unit 4, Venice, FL 34293', array( 'sarasota', 'southwest-florida', 'swfl', 'venice', 'sarasota-venice' ) ),
		array( '740 W College St, Springfield, MO 65806', array( 'springfield', 'springfield-mo' ) ),
		array( '13380 Manchester Rd, Des Peres, MO 63131', array( 'st-louis', 'stlouis' ) ),
		array( '28921 US Hwy 19N, Clearwater, FL 33761', array( 'suncoast', 'st-petersburg', 'st-petersburg-fl' ) ),
		array( '4104 Okeechobee Rd, Ft. Pierce, FL 34957', array( 'port-st-lucie', 'treasure-coast', 'treasurecoast' ) ),
		array( '2514 River Rd #109, Piedmont, SC 29673', array( 'greenville', 'upstate-sc', 'upstatesc' ) ),
		array( '180 Apple White Drive, Katy, TX 77450', array( 'west-houston', 'katy', 'katy-tx', 'the-woodlands', 'the-woodlands-tx', 'woodlands' ) ),
		array( '1488 Bond Street Suite 101, Naperville, IL 60563', array( 'naperville', 'naperville-il', 'western-chicago' ) ),
	);

	$map = array();
	foreach ( $rows as $row ) {
		foreach ( $row[1] as $slug ) {
			$map[ $slug ] = $row[0];
		}
	}

	return $map;
}

/**
 * Map pins for published facility streets.
 *
 * Admin lat/lng is often the franchisee mailing / home line. When a studio
 * has a public facility, the locations map and schema must use that pin.
 * Coordinates come from the Oak GMB facility embeds (not the territory center).
 *
 * @return array<string, array{lat:string,lng:string}> Facility address => pin.
 */
function dte_location_facility_pin_directory() {
	static $map = null;
	if ( is_array( $map ) ) {
		return $map;
	}

	$map = array(
		'6119 Highland Rd, Highland Heights, OH 44143'             => array( 'lat' => '41.552763', 'lng' => '-81.458618' ),
		'28921 US Hwy 19N, Clearwater, FL 33761'                   => array( 'lat' => '28.0356663', 'lng' => '-82.7376011' ),
		'468 Gradle Drive, Suite 100, Carmel, IN 46032'            => array( 'lat' => '39.9287687', 'lng' => '-86.0952946' ),
		'2004 Commercial Way, Green Bay, WI 54311'                 => array( 'lat' => '44.4696725', 'lng' => '-87.9833371' ),
		'180 Apple White Drive, Katy, TX 77450'                    => array( 'lat' => '29.7826781', 'lng' => '-95.7551516' ),
		'605 W Edison Rd, Ste. K, Mishawaka, IN 46545'             => array( 'lat' => '41.6938874', 'lng' => '-86.1905682' ),
		'1488 Bond Street Suite 101, Naperville, IL 60563'         => array( 'lat' => '41.7941111', 'lng' => '-88.2014884' ),
		'6839 E 40th St, Tulsa, OK 74145'                          => array( 'lat' => '36.106622', 'lng' => '-95.8994884' ),
		'622 Virginia Drive, Orlando, FL 32803'                    => array( 'lat' => '28.5639587', 'lng' => '-81.3691529' ),
		'8147 Staples Mill Road, Henrico, VA 23228'                => array( 'lat' => '37.43503245', 'lng' => '-77.62007755' ),
		'1470 New State Highway, Raynham, MA 02767'                => array( 'lat' => '41.9048355', 'lng' => '-71.0111723' ),
		'740 W College St, Springfield, MO 65806'                  => array( 'lat' => '37.208159', 'lng' => '-93.3001646' ),
		'1562 S Tamiami Trail, Unit 4, Venice, FL 34293'           => array( 'lat' => '27.0757127', 'lng' => '-82.4272181' ),
		'1562 S Tamiami Trail, Venice, FL 34293'                   => array( 'lat' => '27.0757127', 'lng' => '-82.4272181' ),
		'4104 Okeechobee Rd, Ft. Pierce, FL 34957'                 => array( 'lat' => '27.4275653', 'lng' => '-80.368284' ),
		'2514 River Rd Ste 108 & 109, Piedmont, SC 29673'          => array( 'lat' => '34.7642947', 'lng' => '-82.4747445' ),
	);

	return $map;
}

/**
 * Slugs to match this location against the facility sheet.
 *
 * @param array<string, mixed> $location Location row.
 * @return string[]
 */
function dte_location_facility_lookup_slugs( $location ) {
	$slugs = array();
	$add   = static function ( $slug ) use ( &$slugs ) {
		$slug = sanitize_title( (string) $slug );
		if ( $slug !== '' && ! in_array( $slug, $slugs, true ) ) {
			$slugs[] = $slug;
		}
	};

	$stored = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : $stored;
	if ( $public !== '' && function_exists( 'dte_requested_hub_member' ) ) {
		$add( dte_requested_hub_member( $public ) );
	}
	$add( $stored );

	return $slugs;
}

/**
 * Confirmed public training facilities only. Admin "address" is often a
 * franchisee mailing / home line and must not be published.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_public_facility_address( $location ) {
	$directory = dte_location_facility_directory();
	foreach ( dte_location_facility_lookup_slugs( $location ) as $slug ) {
		if ( isset( $directory[ $slug ] ) ) {
			return $directory[ $slug ];
		}
	}

	return '';
}

/**
 * Map / directions query: facility street, otherwise city and state.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_public_map_query( $location ) {
	$facility = dte_location_public_facility_address( $location );
	if ( $facility !== '' ) {
		return $facility;
	}

	$city  = trim( (string) ( isset( $location['city'] ) ? $location['city'] : '' ) );
	$state = trim( (string) ( isset( $location['state'] ) ? $location['state'] : '' ) );

	return trim( $city . ( $city !== '' && $state !== '' ? ', ' : '' ) . $state );
}

/**
 * Studios that actually run a training facility (page, camps, in-facility pricing).
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_offers_facility( $location ) {
	return dte_location_public_facility_address( $location ) !== '';
}

/**
 * Drop unpublished franchisee streets from HTML (schema, copy, map queries).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_strip_unpublished_street( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$facility = dte_location_public_facility_address( $location );
	$stored   = trim( (string) ( isset( $location['address'] ) ? $location['address'] : '' ) );
	$needles  = array();
	if ( $stored !== '' && ( $facility === '' || strcasecmp( $stored, $facility ) !== 0 ) ) {
		$needles[] = $stored;
		if ( preg_match( '/^(\d{2,6}\s+[^,]+)/', $stored, $match ) ) {
			$needles[] = $match[1];
		}
	}
	if ( $facility === '' ) {
		$needles[] = '3853 E Derringer Way';
		$needles[] = '2361 Green Lake Rd';
	}

	foreach ( array_unique( $needles ) as $needle ) {
		$needle = trim( (string) $needle );
		if ( strlen( $needle ) < 10 ) {
			continue;
		}
		if ( $facility !== '' && stripos( $facility, $needle ) !== false ) {
			continue;
		}
		// Keep A2P Privacy "How to Contact Us" mailing line (Twilio reviewers require it).
		if ( false !== stripos( $html, 'dte-a2p-mailing-address' ) && false !== stripos( $html, $needle ) ) {
			$parts = preg_split( '#(<span\b[^>]*\bdte-a2p-mailing-address\b[^>]*>.*?</span>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
			if ( is_array( $parts ) ) {
				foreach ( $parts as $i => $part ) {
					if ( $i % 2 === 1 ) {
						continue; // protected span
					}
					$parts[ $i ] = str_ireplace( $needle, '', $part );
				}
				$html = implode( '', $parts );
				continue;
			}
		}
		$html = str_ireplace( $needle, '', $html );
	}

	$html = preg_replace( '#2361\s*Green Lake Rd\.?\s*NE[^"<]*#i', '', $html );
	$html = preg_replace( '#Green Lake Rd\.?\s*NE#i', '', $html );
	$embed   = dte_location_map_embed( $location );
	$updated = preg_replace(
		'#https://(?:www\.|maps\.)?google\.com/maps[^"\']*(?:Green(?:\+|%20|\s)?Lake|2361|Derringer)[^"\']*#i',
		$embed,
		$html
	);

	return is_string( $updated ) ? $updated : $html;
}

/**
 * Public service-area line for map cards and the locations directory.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_map_blurb( $location ) {
	$tagline = trim( (string) ( isset( $location['tagline'] ) ? $location['tagline'] : '' ) );
	$generic = 'In-home and facility training for every dog and every owner.';
	$slug    = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';
	if ( $slug === '' && function_exists( 'dte_location_slug' ) ) {
		$slug = sanitize_title( (string) dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) );
	}
	// OKC audit: corporate directory must not claim facility training.
	if ( in_array( $slug, array( 'oklahoma-city', 'oklahomacity', 'okc' ), true )
		|| ( ! empty( $location['city'] ) && false !== stripos( (string) $location['city'], 'oklahoma city' ) )
	) {
		if ( $tagline === '' || strcasecmp( $tagline, $generic ) === 0 || false !== stripos( $tagline, 'facility' ) ) {
			return 'In-home dog training serving Oklahoma City and surrounding areas.';
		}
	}
	if ( $tagline !== '' && strcasecmp( $tagline, $generic ) !== 0 ) {
		return $tagline;
	}

	$city = trim( (string) ( isset( $location['city'] ) ? $location['city'] : '' ) );
	if ( $city !== '' ) {
		return 'Serving the ' . $city . ' area';
	}

	return $tagline;
}

/**
 * Copy shown on public maps and location finder cards.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_public_listing_line( $location ) {
	$facility = dte_location_public_facility_address( $location );
	if ( $facility !== '' ) {
		return $facility;
	}

	return dte_location_map_blurb( $location );
}

/**
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_map_address( $location ) {
	return dte_location_public_listing_line( $location );
}

/**
 * Replace the locations finder with the stored studios and their map pins.
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
function dte_apply_locations_hub( $html, $path ) {
	if ( '/locations' !== $path ) {
		return $html;
	}

	dte_locations_import_directory( $html );

	$locations = dte_get_locations();
	$cards     = '';
	$pins      = array();
	$groups    = array();

	foreach ( $locations as $location ) {
		$num   = (int) $location['location_num'];
		$slug  = dte_location_slug( $location['path'] );
		if ( dte_location_redirects_home( $location ) ) {
			continue;
		}
		$point = dte_location_point( $location );
		$label = trim( (string) $location['city'] );
		if ( '' === $label ) {
			$label = (string) $location['name'];
		}
		if ( $slug === 'sarasota' ) {
			$label = 'Southwest Florida';
		}
		$map_line = dte_location_public_listing_line( $location );
		$hub_slug    = function_exists( 'dte_shared_hub_for_member' ) ? dte_shared_hub_for_member( $slug ) : '';
		$select_href = $hub_slug !== '' ? '/' . $hub_slug . '?location=' . rawurlencode( $slug ) : '/' . $slug;
		$pin_name    = trim( (string) $location['name'] );
		if ( $pin_name === '' ) {
			$pin_name = $label;
		}

		$cards .= '<div id="location-box-' . $num . '" class="location-box-wrapper"> <div data-location-num="' . $num . '" class="location-box"> <h6 class="name"> ' . esc_html( $label ) . ' </h6> <div class="address"> ' . esc_html( $map_line ) . ' </div> <div class="btns-col justify-content-center" style="gap:.875rem"> <a class="btn btn-senary" href="' . esc_url( $select_href ) . '">Select</a> </div> </div> </div>';

		$state = strtoupper( trim( (string) $location['state'] ) );
		if ( '' !== $state ) {
			$groups[ $state ][] = $location;
		}

		if ( ! $point ) {
			continue;
		}

		$pins[] = array(
			'id'                     => $num,
			'status_type'            => 'on',
			'statuses'               => array( 'on' ),
			'map_latitude'           => $point['lat'],
			'map_longitude'          => $point['lng'],
			'fran_latitude'          => $point['lat'],
			'fran_longitude'         => $point['lng'],
			'zipcodes'               => '',
			'zipcodes_geojson'       => '',
			'fran_zipcode_map_color' => '',
			'alias'                  => $slug,
			'home_territory_shared'  => $hub_slug !== '' ? '1' : '0',
			'territory_home_alias'   => $hub_slug !== '' ? $hub_slug : $slug,
			'fran_phone'             => (string) $location['phone'],
			'fran_service_area'      => dte_location_map_blurb( $location ),
			'fran_facility_address'  => dte_location_public_facility_address( $location ),
			'fran_dba'               => $pin_name,
		);
	}

	$open  = '<div class="location-boxes">';
	$start = strpos( $html, $open );
	$end   = false === $start ? false : strpos( $html, '<div class="no-locations-found"', $start );
	if ( false !== $start && false !== $end ) {
		$html = substr( $html, 0, $start + strlen( $open ) ) . ' ' . $cards . ' ' . substr( $html, $end );
	}

	$html = dte_locations_replace_div_inner( $html, '<div class="group-list">', dte_locations_directory_html( $groups ) );

	if ( $groups ) {
		$options = '<option value="">Select a state to see locations</option>';
		foreach ( array_keys( $groups ) as $state ) {
			$options .= ' <option value="' . esc_attr( strtolower( $state ) ) . '">' . esc_html( $state ) . '</option>';
		}
		$html = preg_replace(
			'#(<select>\s*)<option value="">Select a state to see locations</option>.*?(</select>)#s',
			'$1' . $options . ' $2',
			$html,
			1
		);
	}

	$html = preg_replace(
		'#\s*data-init-map=(["\'])map_full_3\1#i',
		'',
		$html
	);
	$html = str_replace(
		'id="map_full_3" style="height:100%"',
		'id="map_full_3" style="height:34.375rem;width:100%"',
		$html
	);
	$html = preg_replace(
		'#<script[^>]+src=["\'][^"\']*map-full-3[^"\']*["\'][^>]*>\s*</script>#i',
		'',
		$html
	);
	$html = preg_replace(
		'#NPRL\.registerScript\(\s*["\'][^"\']*map-full-3[^"\']*["\'][\s\S]*?\);#i',
		'',
		$html
	);

	$approx = function_exists( 'dte_near_ip_point' ) ? dte_near_ip_point() : null;
	$zip_dir = function_exists( 'dte_oak_zip_directory' ) ? dte_oak_zip_directory() : array();
	$script  = '<script>window.DTE_ZIP_DIR=' . wp_json_encode( $zip_dir ) . ';var locations_js=' . wp_json_encode( $pins ) . ';var dteNear=' . wp_json_encode(
		array(
			'ajax'   => '/wp-admin/admin-ajax.php',
			'approx' => $approx ? array(
				'lat'   => (float) $approx['lat'],
				'lng'   => (float) $approx['lng'],
				'label' => (string) $approx['label'],
			) : null,
		)
	) . ';window.map_full_3=window.map_full_3||function(){};</script>';
	$boot   = '<style id="dte-locations-map-boot">'
		. '.wi-map-full-3 .location-boxes-map,.wi-map-full-3 .location-boxes-map .map,#map_full_3{display:block;height:550px!important;min-height:550px;width:100%!important}'
		. '.wi-map-full-3 .location-boxes-wrapper{display:none!important}'
		. '.wi-map-full-3 .num-locations-wrapper{display:none!important}'
		. '</style>';
	$boot  .= dte_near_finder_css();
	if ( stripos( $html, 'leaflet.min.css' ) === false ) {
		$boot = '<link rel="stylesheet" href="https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/themes/dog_training_elite_24/vendors/leaflet/leaflet.min.css" />'
			. $boot;
	}
	$map_js = get_template_directory() . '/assets/js/locations-map.js';
	$run    = '<script src="https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/themes/dog_training_elite_24/vendors/leaflet/nitro-min-leaflet.min.js"></script>'
		. '<script src="' . esc_url( get_template_directory_uri() . '/assets/js/locations-map.js?v=' . ( file_exists( $map_js ) ? filemtime( $map_js ) : '1' ) ) . '"></script>';
	if ( stripos( $html, '</head>' ) !== false ) {
		$html = preg_replace( '#</head>#i', $script . $boot . '</head>', $html, 1 );
	} else {
		$html = $script . $boot . $html;
	}
	if ( stripos( $html, '</body>' ) !== false ) {
		$html = preg_replace( '#</body>#i', $run . '</body>', $html, 1 );
	} else {
		$html .= $run;
	}

	return $html;
}

/**
 * Location directory and form choices on assessment, pricing, facility, and contact pages.
 *
 * @param string $html Mirrored page HTML.
 * @param string $path Request path.
 * @return string
 */
function dte_apply_get_started_locations( $html, $path ) {
	if ( ! in_array( $path, array( '/get-started', '/pricing', '/facility-training', '/contact' ), true ) ) {
		return $html;
	}

	// Strip leftover Oak template tags under testimonials (OKC audit / corporate contact).
	$html = preg_replace( '#\{loop:item\}.*?\{/loop:item\}#is', '', $html );
	$html = is_string( $html ) ? $html : '';
	$html = str_ireplace( array( '{item}', '{loop:item}', '{/loop:item}' ), '', $html );

	$groups = array();
	foreach ( dte_get_locations() as $location ) {
		$state = strtoupper( trim( (string) $location['state'] ) );
		if ( '' === $state || dte_location_redirects_home( $location ) ) {
			continue;
		}
		$groups[ $state ][] = $location;
	}
	ksort( $groups );

	$html = dte_locations_replace_div_inner( $html, '<div class="group-list">', dte_locations_directory_html( $groups, $path ) );

	$states = '<option value="">Select a state to see locations</option>';
	foreach ( array_keys( $groups ) as $state ) {
		$states .= ' <option value="' . esc_attr( strtolower( $state ) ) . '">' . esc_html( $state ) . '</option>';
	}
	$html = preg_replace(
		'#(<select\b[^>]*>\s*)<option value="">Select a state to see locations</option>.*?(</select>)#s',
		'$1' . $states . '$2',
		$html,
		1
	);

	return dte_apply_location_selects( $html );
}

/**
 * Fill every assessment "Select Location" dropdown from the location table.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_apply_location_selects( $html ) {
	if ( false === strpos( $html, 'fran_selected_location_id' ) ) {
		return $html;
	}

	$groups = array();
	foreach ( dte_get_locations() as $location ) {
		$state = strtoupper( trim( (string) $location['state'] ) );
		if ( '' === $state || dte_location_redirects_home( $location ) ) {
			continue;
		}
		$groups[ $state ][] = $location;
	}
	ksort( $groups );

	$choices = '<option value="0">Select Location...</option>';
	foreach ( $groups as $state => $rows ) {
		$choices .= '<optgroup label="' . esc_attr( $state ) . '">';
		foreach ( $rows as $location ) {
			$label = trim( (string) $location['city'] );
			if ( '' === $label ) {
				$label = (string) $location['name'];
			}
			$choices .= '<option value="' . (int) $location['location_num'] . '">' . esc_html( $label ) . '</option>';
		}
		$choices .= '</optgroup>';
	}

	$offset = 0;
	$needle = 'id="fran_selected_location_id';
	while ( false !== ( $at = strpos( $html, $needle, $offset ) ) ) {
		$open_end = strpos( $html, '>', $at );
		$close    = false === $open_end ? false : stripos( $html, '</select>', $open_end );
		if ( false === $open_end || false === $close ) {
			break;
		}
		$html   = substr( $html, 0, $open_end + 1 ) . $choices . substr( $html, $close );
		$offset = $open_end + 1 + strlen( $choices );
	}

	return $html;
}

/**
 * Replace the options inside one select.
 *
 * @param string $html Page HTML.
 * @param string $id Select id attribute.
 * @param string $inner New options.
 * @return string
 */
function dte_replace_select_inner( $html, $id, $inner ) {
	$at = strpos( $html, 'id="' . $id . '"' );
	if ( false === $at ) {
		return $html;
	}

	$open_end = strpos( $html, '>', $at );
	$close    = false === $open_end ? false : stripos( $html, '</select>', $open_end );
	if ( false === $open_end || false === $close ) {
		return $html;
	}

	return substr( $html, 0, $open_end + 1 ) . $inner . substr( $html, $close );
}

/**
 * Directory grouped the same way as the locations page.
 *
 * @param array<string, array<int, array<string, mixed>>> $groups Locations by state.
 * @param string                                           $link_suffix Path added after the location slug.
 * @return string
 */
function dte_locations_directory_html( $groups, $link_suffix = '' ) {
	$html = '';
	foreach ( $groups as $state => $rows ) {
		$body = '';
		foreach ( $rows as $location ) {
			$label = trim( (string) $location['city'] );
			if ( '' === $label ) {
				$label = (string) $location['name'];
			}
			$href    = esc_url( '/' . dte_location_slug( $location['path'] ) . $link_suffix );
			$phone   = trim( (string) $location['phone'] );
			$tel     = preg_replace( '/[^\d+]/', '', $phone );
			$serving = trim( (string) $location['tagline'] );
			$links   = '';
			if ( '' !== $phone && '' !== $tel ) {
				$links .= '<a href="tel:' . esc_attr( $tel ) . '"><i class="fa-sharp fa-solid fa-mobile-screen-button"></i> <span>' . esc_html( $phone ) . '</span></a> ';
			}
			$links .= '<a href="' . $href . '"><i class="fa-sharp fa-solid fa-location-dot"></i> <span>Website</span></a>';
			$body  .= '<div class="location"> <a class="name" href="' . $href . '"> ' . esc_html( $label ) . ' </a> <div class="serving"> ' . esc_html( $serving ) . ' </div> <div class="location-links"> ' . $links . ' </div> </div>';
		}
		$html .= '<div class="group-card" id="location-group-' . esc_attr( strtolower( $state ) ) . '"> <div class="header"> ' . esc_html( $state ) . ' </div> <div class="body"> ' . $body . ' </div> </div>';
	}

	return $html;
}

/**
 * Replace the inner HTML of the first matching div.
 *
 * @param string $html Page HTML.
 * @param string $open Opening tag to find.
 * @param string $inner New inner HTML.
 * @return string
 */
function dte_locations_replace_div_inner( $html, $open, $inner ) {
	$at = strpos( $html, $open );
	if ( false === $at ) {
		return $html;
	}

	$span = dte_html_div_span( $html, $at );
	if ( ! $span ) {
		return $html;
	}

	return substr( $html, 0, $span[0] ) . $inner . substr( $html, $span[1] );
}

/**
 * Inner start and closing-tag offset for a div that begins at $open_at.
 *
 * @param string $html Page HTML.
 * @param int    $open_at Offset of the opening tag.
 * @return array{0:int,1:int}|null
 */
function dte_html_div_span( $html, $open_at ) {
	if ( ! preg_match( '/<div\b[^>]*>/', $html, $open, PREG_OFFSET_CAPTURE, $open_at ) ) {
		return null;
	}

	$inner = $open[0][1] + strlen( $open[0][0] );
	$depth = 1;
	$pos   = $inner;
	$len   = strlen( $html );

	while ( $pos < $len && $depth > 0 ) {
		$next_open  = stripos( $html, '<div', $pos );
		$next_close = stripos( $html, '</div>', $pos );
		if ( false === $next_close ) {
			return null;
		}
		if ( false !== $next_open && $next_open < $next_close ) {
			++$depth;
			$pos = $next_open + 4;
			continue;
		}
		--$depth;
		if ( 0 === $depth ) {
			return array( $inner, $next_close );
		}
		$pos = $next_close + 6;
	}

	return null;
}

/**
 * Copy the mirrored directory into the location table once.
 *
 * @param string $html Locations page HTML that still contains the static directory.
 */
function dte_locations_import_directory( $html ) {
	if ( get_option( 'dte_locations_directory_synced' ) ) {
		return;
	}

	$at = strpos( $html, '<div class="group-list">' );
	if ( false === $at ) {
		return;
	}

	$span = dte_html_div_span( $html, $at );
	if ( ! $span ) {
		return;
	}

	$list = substr( $html, $span[0], $span[1] - $span[0] );
	$csv  = dte_locations_csv_index();
	$rows = dte_locations_parse_directory( $list );
	if ( ! $rows ) {
		return;
	}

	global $wpdb;
	$table = dte_locations_table();
	$order = 0;

	foreach ( $rows as $row ) {
		++$order;
		$slug  = dte_location_slug( $row['path'] );
		$match = null;
		foreach ( dte_location_slug_keys( $slug ) as $key ) {
			if ( isset( $csv[ $key ] ) ) {
				$match = $csv[ $key ];
				break;
			}
		}

		$existing = 0;
		if ( $match ) {
			$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE location_num = %d", (int) $match['location_num'] ) );
		}
		if ( ! $existing ) {
			$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE path = %s", '/' . $slug ) );
		}

		$saved = dte_locations_save(
			array(
				'id'           => $existing,
				'geocode'      => false,
				'location_num' => $match ? (int) $match['location_num'] : $order + 1000,
				'name'         => $match ? $match['name'] : $row['label'],
				'city'         => $row['label'],
				'state'        => $row['state'],
				'tagline'      => $row['tagline'],
				'phone'        => $row['phone'],
				'address'      => $match && '' !== $match['address'] ? $match['address'] : $row['label'] . ', ' . $row['state'],
				'path'         => $row['path'],
				'url'          => $match && '' !== $match['url'] ? $match['url'] : home_url( $row['path'] ),
			)
		);
		if ( is_wp_error( $saved ) ) {
			continue;
		}
		$wpdb->update(
			$table,
			array( 'menu_order' => $order ),
			array( 'id' => (int) $saved ),
			array( '%d' ),
			array( '%d' )
		);
	}

	update_option( 'dte_locations_directory_synced', 1 );
}

/**
 * @return array<string, array<string, string>>
 */
function dte_locations_csv_index() {
	$path = get_template_directory() . '/extracted_locations.csv';
	if ( ! is_readable( $path ) ) {
		return array();
	}

	$handle = fopen( $path, 'r' );
	if ( ! $handle ) {
		return array();
	}

	$header = fgetcsv( $handle );
	if ( ! is_array( $header ) ) {
		fclose( $handle );
		return array();
	}
	$header = array_map(
		static function ( $column ) {
			return strtolower( trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $column ) ) );
		},
		$header
	);

	$index = array();
	while ( ( $row = fgetcsv( $handle ) ) !== false ) {
		$assoc = array();
		foreach ( $header as $i => $column ) {
			$assoc[ $column ] = isset( $row[ $i ] ) ? trim( (string) $row[ $i ] ) : '';
		}
		if ( '' === $assoc['path'] ) {
			continue;
		}
		foreach ( dte_location_slug_keys( dte_location_slug( $assoc['path'] ) ) as $key ) {
			$index[ $key ] = $assoc;
		}
	}
	fclose( $handle );

	return $index;
}

/**
 * Slug plus known aliases, so /austin can match a CSV row stored as /austintx.
 *
 * @param string $slug Path segment.
 * @return string[]
 */
function dte_location_slug_keys( $slug ) {
	$keys = array( $slug );
	if ( function_exists( 'dte_slug_aliases' ) ) {
		foreach ( dte_slug_aliases() as $from => $to ) {
			if ( $to === $slug ) {
				$keys[] = $from;
			}
			if ( $from === $slug ) {
				$keys[] = $to;
			}
		}
	}

	return array_values( array_unique( $keys ) );
}

/**
 * Read the static state directory.
 *
 * @param string $list Inner HTML of .group-list.
 * @return array<int, array<string, string>>
 */
function dte_locations_parse_directory( $list ) {
	$rows = array();
	$pos  = 0;
	while ( ( $at = strpos( $list, '<div class="group-card"', $pos ) ) !== false ) {
		$span = dte_html_div_span( $list, $at );
		if ( ! $span ) {
			break;
		}
		$card = substr( $list, $span[0], $span[1] - $span[0] );
		$pos  = $span[1] + 6;
		if ( ! preg_match( '#<div class="header">\s*([A-Z]{2})\s*</div>#', $card, $state ) ) {
			continue;
		}
		$cursor = 0;
		while ( ( $loc_at = strpos( $card, '<div class="location">', $cursor ) ) !== false ) {
			$loc_span = dte_html_div_span( $card, $loc_at );
			if ( ! $loc_span ) {
				break;
			}
			$block  = substr( $card, $loc_span[0], $loc_span[1] - $loc_span[0] );
			$cursor = $loc_span[1] + 6;
			if ( ! preg_match( '#<a class="name" href="([^"]+)">\s*([^<]*?)\s*</a>#', $block, $name ) ) {
				continue;
			}
			$serving = '';
			if ( preg_match( '#<div class="serving">\s*([^<]*?)\s*</div>#', $block, $serve ) ) {
				$serving = trim( $serve[1] );
			}
			$phone = '';
			if ( preg_match( '#<a href="tel:[^"]+">.*?<span>\s*([^<]*?)\s*</span>#s', $block, $tel ) ) {
				$phone = trim( $tel[1] );
			}
			$rows[] = array(
				'state'   => $state[1],
				'label'   => trim( $name[2] ),
				'path'    => trim( $name[1] ),
				'tagline' => $serving,
				'phone'   => $phone,
			);
		}
	}

	return $rows;
}
