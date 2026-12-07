<?php
/**
 * One physical record for every live location page.
 *
 * The records live under Management. Each public address keeps the current
 * page until an editor saves a different canonical for that record.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_LOCATION_PAGES_DB = '4';

add_action( 'init', 'dte_managed_pages_install' );
add_action( 'admin_menu', 'dte_location_pages_admin_menu' );
add_action( 'admin_enqueue_scripts', 'dte_location_pages_admin_assets' );
add_action( 'wp_ajax_dte_location_pages', 'dte_location_pages_ajax' );

/**
 * Table of location page records.
 *
 * @return string
 */
function dte_location_pages_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_page_locations';
}

/**
 * Create the table and the live page records once.
 */
function dte_managed_pages_install() {
	if ( get_option( 'dte_location_pages_db' ) === DTE_LOCATION_PAGES_DB ) {
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table = dte_location_pages_table();
	$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	if ( $found === $table ) {
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
		if ( ! is_array( $columns ) || ! in_array( 'path', $columns, true ) ) {
			$wpdb->query( "DROP TABLE {$table}" );
		}
	}

	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		location_slug varchar(191) NOT NULL DEFAULT '',
		path varchar(191) NOT NULL DEFAULT '',
		rest varchar(191) NOT NULL DEFAULT '',
		title varchar(191) NOT NULL DEFAULT '',
		canonical_mode varchar(20) NOT NULL DEFAULT 'self',
		canonical_url varchar(500) NOT NULL DEFAULT '',
		seo_hash varchar(64) NOT NULL DEFAULT '',
		customized tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY path (path),
		KEY location_slug (location_slug)
	) {$charset};";

	dbDelta( $sql );
	dte_location_pages_ensure_seo_columns();

	if ( ! dte_location_pages_seed() ) {
		return;
	}

	dte_location_pages_fill_canonicals();
	update_option( 'dte_location_pages_db', DTE_LOCATION_PAGES_DB );
}

/**
 * Add the search fields on a table created before they existed.
 */
function dte_location_pages_ensure_seo_columns() {
	global $wpdb;

	$table   = dte_location_pages_table();
	$columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
	if ( ! is_array( $columns ) ) {
		return;
	}

	$add = array(
		'seo_title'        => 'text NULL',
		'meta_description' => 'text NULL',
		'meta_keywords'    => 'text NULL',
		'og_title'         => 'text NULL',
		'og_description'   => 'text NULL',
		'seo_hash'         => "varchar(64) NOT NULL DEFAULT ''",
	);
	foreach ( $add as $name => $definition ) {
		if ( in_array( $name, $columns, true ) ) {
			continue;
		}
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN {$name} {$definition}" );
	}
}

/**
 * The canonical address this page uses on the live site.
 *
 * @param string $path Public path.
 * @return string
 */
function dte_location_pages_self_canonical( $path ) {
	$path = '/' . trim( (string) $path, '/' );
	if ( $path !== '/' ) {
		$path = untrailingslashit( $path );
	}

	return 'https://dogtrainingelite.com' . $path;
}

/**
 * Catalog of the pages confirmed on the live site.
 *
 * @return array<string, string[]>
 */
function dte_location_pages_catalog() {
	static $catalog = null;
	if ( $catalog !== null ) {
		return $catalog;
	}

	$file = get_template_directory() . '/inc/data/location-pages.json';
	$read = is_readable( $file ) ? file_get_contents( $file ) : '';
	$data = is_string( $read ) ? json_decode( $read, true ) : null;
	$catalog = is_array( $data ) ? $data : array();

	return $catalog;
}

/**
 * Page titles from the national page list.
 *
 * @return array<string, string>
 */
function dte_location_pages_title_map() {
	static $map = null;
	if ( $map !== null ) {
		return $map;
	}

	$map  = array();
	$file = get_template_directory() . '/pages.csv';
	if ( function_exists( 'dte_records_read_csv' ) && is_readable( $file ) ) {
		foreach ( dte_records_read_csv( $file ) as $row ) {
			$path = isset( $row['path'] ) ? (string) $row['path'] : '';
			if ( $path !== '' && ! empty( $row['title'] ) ) {
				$map[ $path ] = (string) $row['title'];
			}
		}
	}

	return $map;
}

/**
 * Readable name for one page path.
 *
 * @param string $rest Path after the location, or empty for the home page.
 * @return string
 */
function dte_location_pages_title( $rest ) {
	if ( $rest === '' ) {
		return 'Home';
	}
	if ( $rest === 'cities-we-serve' ) {
		return 'Cities We Serve';
	}
	if ( $rest === 'es' ) {
		return 'Spanish';
	}
	if ( $rest === 'es/consulta' ) {
		return 'Spanish Consultation';
	}
	if ( strpos( $rest, 'cities-we-serve/' ) === 0 ) {
		$slug  = substr( $rest, strlen( 'cities-we-serve/' ) );
		$name  = preg_replace( '/^dog-training-/', '', $slug );
		$parts = explode( '-', is_string( $name ) ? $name : $slug );
		$last  = array_pop( $parts );
		$words = array();
		foreach ( $parts as $part ) {
			if ( $part !== '' ) {
				$words[] = ucwords( $part );
			}
		}
		if ( is_string( $last ) && strlen( $last ) === 2 ) {
			$place = trim( implode( ' ', $words ) );

			return 'Cities We Serve: ' . ( $place === '' ? strtoupper( $last ) : $place . ', ' . strtoupper( $last ) );
		}
		if ( is_string( $last ) && $last !== '' ) {
			$words[] = ucwords( $last );
		}

		return 'Cities We Serve: ' . trim( implode( ' ', $words ) );
	}

	$titles = dte_location_pages_title_map();
	$path   = '/' . $rest;
	if ( isset( $titles[ $path ] ) ) {
		return $titles[ $path ];
	}

	$bit = basename( $rest );

	return ucwords( str_replace( '-', ' ', $bit ) );
}

/**
 * National address for the same page, when one exists.
 *
 * @param string $rest Path after the location.
 * @return string
 */
function dte_location_pages_main_path( $rest ) {
	if ( $rest === '' ) {
		return '/';
	}
	if ( $rest === 'cities-we-serve' || strpos( $rest, 'cities-we-serve/' ) === 0 || $rest === 'es' || $rest === 'es/consulta' ) {
		return '';
	}

	$path = '/' . $rest;
	$titles = dte_location_pages_title_map();

	return isset( $titles[ $path ] ) ? $path : '';
}

/**
 * Public path for a location page.
 *
 * @param string $slug Location slug.
 * @param string $rest Path after the location.
 * @return string
 */
function dte_location_pages_public_path( $slug, $rest ) {
	if ( $rest === '' ) {
		return '/' . $slug;
	}

	return '/' . $slug . '/' . ltrim( $rest, '/' );
}

/**
 * Insert any catalog pages that are not already stored.
 *
 * @return bool
 */
function dte_location_pages_seed() {
	$catalog = dte_location_pages_catalog();
	if ( ! $catalog ) {
		return false;
	}

	global $wpdb;

	@set_time_limit( 180 );

	$table    = dte_location_pages_table();
	$existing = $wpdb->get_col( "SELECT path FROM {$table}" );
	$have     = array();
	if ( is_array( $existing ) ) {
		foreach ( $existing as $path ) {
			$have[ (string) $path ] = true;
		}
	}

	$rows = array();
	foreach ( $catalog as $slug => $rests ) {
		$slug = sanitize_title( (string) $slug );
		if ( $slug === '' || ! is_array( $rests ) ) {
			continue;
		}
		foreach ( $rests as $rest ) {
			$rest = trim( (string) $rest, '/' );
			$path = dte_location_pages_public_path( $slug, $rest );
			if ( isset( $have[ $path ] ) ) {
				continue;
			}
			$have[ $path ] = true;
			$rows[]        = array( $slug, $path, $rest, dte_location_pages_title( $rest ) );
		}
	}

	foreach ( array_chunk( $rows, 200 ) as $chunk ) {
		$values = array();
		foreach ( $chunk as $row ) {
			$values[] = $wpdb->prepare( '(%s,%s,%s,%s,%s,%s,%d)', $row[0], $row[1], $row[2], $row[3], 'self', '', 0 );
		}
		$inserted = $wpdb->query( "INSERT INTO {$table} (location_slug, path, rest, title, canonical_mode, canonical_url, customized) VALUES " . implode( ',', $values ) );
		if ( false === $inserted ) {
			return false;
		}
	}

	$presence = array();
	$kept     = 0;
	foreach ( $catalog as $rests ) {
		if ( ! is_array( $rests ) ) {
			continue;
		}
		$kept++;
		$local = array();
		foreach ( $rests as $rest ) {
			$local[ trim( (string) $rest, '/' ) ] = true;
		}
		foreach ( array_keys( $local ) as $rest ) {
			if ( ! isset( $presence[ $rest ] ) ) {
				$presence[ $rest ] = 0;
			}
			$presence[ $rest ]++;
		}
	}
	$shared = array();
	foreach ( $presence as $rest => $count ) {
		if ( $count === $kept && strpos( (string) $rest, 'cities-we-serve/' ) !== 0 ) {
			$shared[] = $rest;
		}
	}
	update_option( 'dte_location_pages_shared', $shared );
	dte_location_pages_refresh_city_titles();

	return true;
}

/**
 * Give neighborhood pages a readable city and state name.
 */
function dte_location_pages_refresh_city_titles() {
	global $wpdb;

	$table = dte_location_pages_table();
	$rows  = $wpdb->get_results( "SELECT id, rest FROM {$table} WHERE rest LIKE 'cities-we-serve/%'", ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return;
	}

	foreach ( $rows as $row ) {
		$wpdb->update(
			$table,
			array( 'title' => dte_location_pages_title( (string) $row['rest'] ) ),
			array( 'id' => (int) $row['id'] ),
			array( '%s' ),
			array( '%d' )
		);
	}
}

/**
 * Add the shared pages when a new location is created.
 *
 * Neighborhood pages stay off until that location has them on the live site.
 *
 * @param array<string, mixed> $location Location row.
 */
function dte_location_pages_grant( $location ) {
	if ( ! function_exists( 'dte_location_public_slug' ) ) {
		return;
	}

	$slug = dte_location_public_slug( $location );
	if ( $slug === '' ) {
		return;
	}

	dte_managed_pages_install();
	$shared = get_option( 'dte_location_pages_shared', array() );
	if ( ! is_array( $shared ) || ! $shared ) {
		return;
	}

	global $wpdb;

	$table = dte_location_pages_table();
	foreach ( $shared as $rest ) {
		$rest = trim( (string) $rest, '/' );
		$path = dte_location_pages_public_path( $slug, $rest );
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (location_slug, path, rest, title, canonical_mode, canonical_url, customized) VALUES (%s,%s,%s,%s,'self','',0) ON DUPLICATE KEY UPDATE path = path",
				$slug,
				$path,
				$rest,
				dte_location_pages_title( $rest )
			)
		);
	}
}

/**
 * Location names keyed by public slug.
 *
 * @return array<string, string>
 */
function dte_location_pages_names() {
	$names = array();
	if ( ! function_exists( 'dte_get_locations' ) || ! function_exists( 'dte_location_public_slug' ) ) {
		return $names;
	}

	foreach ( dte_get_locations() as $location ) {
		$slug = dte_location_public_slug( $location );
		if ( $slug === '' || isset( $names[ $slug ] ) ) {
			continue;
		}
		$label = trim( (string) $location['name'] );
		if ( $label === '' ) {
			$label = trim( (string) $location['city'] );
		}
		$names[ $slug ] = $label !== '' ? $label : $slug;
	}

	return $names;
}

/**
 * Pages item under Management.
 */
function dte_location_pages_admin_menu() {
	add_submenu_page(
		'dte-locations',
		__( 'Pages', 'dogtrainingelite' ),
		__( 'Pages', 'dogtrainingelite' ),
		'manage_options',
		'dte-location-pages',
		'dte_location_pages_admin_page'
	);
}

/**
 * Styles and script for the Pages screen.
 *
 * @param string $hook Current admin page hook.
 */
function dte_location_pages_admin_assets( $hook ) {
	if ( 'management_page_dte-location-pages' !== $hook ) {
		return;
	}

	$fonts = 'assets/fonts/fonts.css';
	$css   = 'assets/css/admin-locations.css';
	$js    = 'assets/js/admin-location-pages.js';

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
	wp_enqueue_script(
		'dte-admin-location-pages',
		get_template_directory_uri() . '/' . $js,
		array(),
		(string) filemtime( get_template_directory() . '/' . $js ),
		true
	);

	wp_localize_script(
		'dte-admin-location-pages',
		'dteLocationPages',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'dte_location_pages' ),
		)
	);
}

/**
 * Location pages screen.
 */
function dte_location_pages_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	dte_managed_pages_install();

	global $wpdb;

	$table  = dte_location_pages_table();
	$counts = $wpdb->get_results( "SELECT location_slug, COUNT(*) AS total FROM {$table} GROUP BY location_slug", ARRAY_A );
	$by_slug = array();
	$total   = 0;
	if ( is_array( $counts ) ) {
		foreach ( $counts as $row ) {
			$by_slug[ (string) $row['location_slug'] ] = (int) $row['total'];
			$total += (int) $row['total'];
		}
	}

	$places = array();
	foreach ( dte_location_pages_names() as $slug => $name ) {
		if ( empty( $by_slug[ $slug ] ) ) {
			continue;
		}
		$places[] = array(
			'slug'  => $slug,
			'name'  => $name,
			'total' => $by_slug[ $slug ],
		);
	}
	usort(
		$places,
		static function ( $a, $b ) {
			return strcasecmp( $a['name'], $b['name'] );
		}
	);
	?>
	<div class="dte-app" id="dte-app">
		<header class="dte-top">
			<div>
				<p class="dte-kicker"><?php esc_html_e( 'Management', 'dogtrainingelite' ); ?></p>
				<h1><?php esc_html_e( 'Pages', 'dogtrainingelite' ); ?></h1>
				<p class="dte-lead"><?php echo esc_html( sprintf( /* translators: 1: page count, 2: location count */ __( '%1$s pages across %2$s locations. Each row is one public page. Search fields start as they are on the live site, and the page stays that way until you change them.', 'dogtrainingelite' ), number_format_i18n( $total ), number_format_i18n( count( $places ) ) ) ); ?></p>
			</div>
		</header>

		<section class="dte-panel">
			<div class="dte-toolbar">
				<label class="dte-search" for="dte-place">
					<span class="screen-reader-text"><?php esc_html_e( 'Location', 'dogtrainingelite' ); ?></span>
					<select id="dte-place">
						<option value=""><?php echo esc_html( sprintf( /* translators: %s: page count */ __( 'All locations (%s)', 'dogtrainingelite' ), number_format_i18n( $total ) ) ); ?></option>
						<?php foreach ( $places as $place ) : ?>
							<option value="<?php echo esc_attr( $place['slug'] ); ?>"><?php echo esc_html( $place['name'] . ' (' . number_format_i18n( $place['total'] ) . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="dte-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search pages', 'dogtrainingelite' ); ?></span>
					<input type="search" id="dte-search" placeholder="<?php esc_attr_e( 'Search by page or address', 'dogtrainingelite' ); ?>">
				</label>
				<p class="dte-count" id="dte-count"></p>
			</div>
			<div class="dte-table-wrap" id="dte-table-wrap">
				<div class="dte-loader" id="dte-loader" role="status" hidden>
					<span class="dte-loader-spin" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Loading pages', 'dogtrainingelite' ); ?></span>
				</div>
				<table class="dte-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Location', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Page', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Public address', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Canonical', 'dogtrainingelite' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody id="dte-rows"></tbody>
				</table>
			</div>
			<p class="dte-empty" id="dte-empty" hidden><?php esc_html_e( 'No pages match that search.', 'dogtrainingelite' ); ?></p>
			<div class="dte-pager" id="dte-pager" hidden></div>
		</section>

		<div class="dte-modal" id="dte-modal" hidden>
			<div class="dte-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-modal-title">
				<header>
					<h2 id="dte-modal-title"><?php esc_html_e( 'Search settings', 'dogtrainingelite' ); ?></h2>
					<button type="button" class="dte-icon" id="dte-close" aria-label="<?php esc_attr_e( 'Close', 'dogtrainingelite' ); ?>">&times;</button>
				</header>
				<form id="dte-form">
					<input type="hidden" id="dte-id" value="">
					<p id="dte-page-label"></p>
					<p><a id="dte-page-url" href="#" target="_blank" rel="noopener noreferrer"></a></p>
					<label>
						<span><?php esc_html_e( 'SEO title', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-seo-title">
					</label>
					<label>
						<span><?php esc_html_e( 'Meta description', 'dogtrainingelite' ); ?></span>
						<textarea id="dte-meta-description" rows="3"></textarea>
					</label>
					<label>
						<span><?php esc_html_e( 'Meta keywords', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-meta-keywords">
					</label>
					<label>
						<span><?php esc_html_e( 'OG title', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-og-title">
					</label>
					<label>
						<span><?php esc_html_e( 'OG description', 'dogtrainingelite' ); ?></span>
						<textarea id="dte-og-description" rows="3"></textarea>
					</label>
					<label>
						<span><?php esc_html_e( 'Canonical URL', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-canonical" required>
					</label>
					<p class="dte-help"><?php esc_html_e( 'These start as the live page has them now. The public page stays the same until you change a field and save.', 'dogtrainingelite' ); ?></p>
					<p class="dte-form-error" id="dte-form-error" hidden></p>
					<footer>
						<button type="button" class="dte-btn dte-btn-ghost" id="dte-cancel"><?php esc_html_e( 'Cancel', 'dogtrainingelite' ); ?></button>
						<button type="submit" class="dte-btn dte-btn-primary" id="dte-save"><?php esc_html_e( 'Save', 'dogtrainingelite' ); ?></button>
					</footer>
				</form>
			</div>
		</div>
		<div class="dte-toast" id="dte-toast" hidden></div>
	</div>
	<style>
		.dte-table-wrap{position:relative}
		.dte-loader{position:absolute;inset:0;z-index:2;display:flex;align-items:center;justify-content:center;gap:10px;background:rgba(255,255,255,.86);color:#04233a;font-weight:600}
		.dte-loader[hidden]{display:none}
		.dte-loader-spin{width:22px;height:22px;border:3px solid #d5dde6;border-top-color:#0762a8;border-radius:50%;animation:dte-spin .7s linear infinite}
		@keyframes dte-spin{to{transform:rotate(360deg)}}
		#dte-modal .dte-dialog{width:min(720px,100%)}
		.dte-pager{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding:12px 16px}
		#dte-place{min-width:240px;height:42px;border:1px solid #d5dde6;border-radius:8px;padding:0 12px;background:#fff}
		.dte-help{color:#5c6b7a}
	</style>
	<?php
}

/**
 * List and save location pages.
 */
function dte_location_pages_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You cannot edit these pages.', 'dogtrainingelite' ) ), 403 );
	}
	check_ajax_referer( 'dte_location_pages', 'nonce' );

	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
	if ( 'list' === $op ) {
		wp_send_json_success( dte_location_pages_query() );
	}
	if ( 'live' === $op ) {
		$result = dte_location_pages_read_live( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success( array( 'item' => $result ) );
	}
	if ( 'save' === $op ) {
		$result = dte_location_pages_save();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'message' => __( 'Saved. The public page changes only where these fields differ from the live page.', 'dogtrainingelite' ),
				'item'    => $result,
			)
		);
	}

	wp_send_json_error( array( 'message' => __( 'Unknown request.', 'dogtrainingelite' ) ), 400 );
}

/**
 * One page of location records.
 *
 * @return array<string, mixed>
 */
function dte_location_pages_query() {
	global $wpdb;

	dte_managed_pages_install();

	$table = dte_location_pages_table();
	$place = isset( $_POST['place'] ) ? sanitize_title( wp_unslash( $_POST['place'] ) ) : '';
	$q     = isset( $_POST['q'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['q'] ) ) ) : '';
	$page  = isset( $_POST['page'] ) ? max( 1, (int) $_POST['page'] ) : 1;
	$per   = 40;
	$where = array( '1=1' );
	$args  = array();

	if ( $place !== '' ) {
		$where[] = 'location_slug = %s';
		$args[]  = $place;
	}
	if ( $q !== '' ) {
		$like    = '%' . $wpdb->esc_like( $q ) . '%';
		$where[] = '(title LIKE %s OR path LIKE %s)';
		$args[]  = $like;
		$args[]  = $like;
	}

	$sql = "FROM {$table} WHERE " . implode( ' AND ', $where );
	if ( $args ) {
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) {$sql}", $args ) );
	} else {
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) {$sql}" );
	}

	$pages  = max( 1, (int) ceil( $total / $per ) );
	$page   = min( $page, $pages );
	$offset = ( $page - 1 ) * $per;
	$list   = array_merge( $args, array( $per, $offset ) );
	$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * {$sql} ORDER BY location_slug ASC, path ASC LIMIT %d OFFSET %d", $list ), ARRAY_A );
	$names  = dte_location_pages_names();
	$items  = array();
	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$items[] = dte_location_pages_item( $row, $names );
		}
	}

	return array(
		'items' => $items,
		'total' => $total,
		'pages' => $pages,
		'page'  => $page,
	);
}

/**
 * Save one page's canonical.
 *
 * @return array<string, mixed>|WP_Error
 */
function dte_location_pages_save() {
	global $wpdb;

	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	$table = dte_location_pages_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	if ( ! is_array( $row ) ) {
		return new WP_Error( 'dte_location_pages', __( 'That page could not be found.', 'dogtrainingelite' ) );
	}

	$fields = array(
		'seo_title'        => isset( $_POST['seo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['seo_title'] ) ) : '',
		'meta_description' => isset( $_POST['meta_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['meta_description'] ) ) : '',
		'meta_keywords'    => isset( $_POST['meta_keywords'] ) ? sanitize_text_field( wp_unslash( $_POST['meta_keywords'] ) ) : '',
		'og_title'         => isset( $_POST['og_title'] ) ? sanitize_text_field( wp_unslash( $_POST['og_title'] ) ) : '',
		'og_description'   => isset( $_POST['og_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['og_description'] ) ) : '',
	);
	$entered = isset( $_POST['canonical'] ) ? trim( (string) wp_unslash( $_POST['canonical'] ) ) : '';
	if ( $entered === '' ) {
		return new WP_Error( 'dte_location_pages', __( 'The canonical URL is required.', 'dogtrainingelite' ) );
	}
	if ( ! preg_match( '#^https?://#i', $entered ) ) {
		$entered = home_url( '/' . ltrim( $entered, '/' ) );
	}

	$self     = dte_location_pages_self_canonical( (string) $row['path'] );
	$is_self  = dte_location_pages_same_address( $entered, (string) $row['path'] );
	$mode     = $is_self ? 'self' : 'custom';
	$stored   = $is_self ? $self : $entered;
	$hash     = dte_location_pages_seo_hash( $fields, $stored );
	$current  = array(
		'seo_title'        => isset( $row['seo_title'] ) ? (string) $row['seo_title'] : '',
		'meta_description' => isset( $row['meta_description'] ) ? (string) $row['meta_description'] : '',
		'meta_keywords'    => isset( $row['meta_keywords'] ) ? (string) $row['meta_keywords'] : '',
		'og_title'         => isset( $row['og_title'] ) ? (string) $row['og_title'] : '',
		'og_description'   => isset( $row['og_description'] ) ? (string) $row['og_description'] : '',
	);
	$baseline = (string) $row['seo_hash'];
	if ( $baseline === '' || $baseline === 'retry' || $baseline === 'miss' ) {
		$baseline = dte_location_pages_seo_hash( $current, (string) $row['canonical_url'] !== '' ? (string) $row['canonical_url'] : $self );
	}
	$changed = ! hash_equals( $baseline, $hash );

	$wpdb->update(
		$table,
		array(
			'seo_title'        => $fields['seo_title'],
			'meta_description' => $fields['meta_description'],
			'meta_keywords'    => $fields['meta_keywords'],
			'og_title'         => $fields['og_title'],
			'og_description'   => $fields['og_description'],
			'canonical_mode'   => $mode,
			'canonical_url'    => $stored,
			'customized'       => $changed ? 1 : 0,
		),
		array( 'id' => $id ),
		array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ),
		array( '%d' )
	);

	$saved = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );

	return dte_location_pages_item( is_array( $saved ) ? $saved : $row, dte_location_pages_names() );
}

/**
 * One record prepared for the screen.
 *
 * @param array<string, mixed> $row   Database row.
 * @param array<string, string> $names Location names.
 * @return array<string, mixed>
 */
function dte_location_pages_item( $row, $names ) {
	$slug = (string) $row['location_slug'];
	$mode = (string) $row['canonical_mode'];
	$path = (string) $row['path'];
	$canonical = (string) $row['canonical_url'];
	if ( $canonical === '' || ( (int) $row['customized'] !== 1 && $mode !== 'custom' ) ) {
		$canonical = dte_location_pages_self_canonical( $path );
	}

	return array(
		'id'               => (int) $row['id'],
		'location'         => isset( $names[ $slug ] ) ? $names[ $slug ] : $slug,
		'title'            => (string) $row['title'],
		'path'             => $path,
		'url'              => home_url( $path ),
		'canonical'        => $canonical,
		'mode'             => in_array( $mode, array( 'self', 'national', 'custom' ), true ) ? $mode : 'self',
		'applied'          => (int) $row['customized'],
		'seo_title'        => isset( $row['seo_title'] ) ? (string) $row['seo_title'] : '',
		'meta_description' => isset( $row['meta_description'] ) ? (string) $row['meta_description'] : '',
		'meta_keywords'    => isset( $row['meta_keywords'] ) ? (string) $row['meta_keywords'] : '',
		'og_title'         => isset( $row['og_title'] ) ? (string) $row['og_title'] : '',
		'og_description'   => isset( $row['og_description'] ) ? (string) $row['og_description'] : '',
		'ready'            => isset( $row['seo_hash'] ) && ! in_array( (string) $row['seo_hash'], array( '', 'retry', 'miss' ), true ),
	);
}

/**
 * Store the live search fields for one page when they are not stored yet.
 *
 * @param int $id Page record ID.
 * @return array<string, mixed>|WP_Error
 */
function dte_location_pages_read_live( $id ) {
	global $wpdb;

	$table = dte_location_pages_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	if ( ! is_array( $row ) ) {
		return new WP_Error( 'dte_location_pages', __( 'That page could not be found.', 'dogtrainingelite' ) );
	}
	$hash = isset( $row['seo_hash'] ) ? (string) $row['seo_hash'] : '';
	if ( (int) $row['customized'] === 1 || ( $hash !== '' && ! in_array( $hash, array( 'retry', 'miss' ), true ) ) ) {
		return dte_location_pages_item( $row, dte_location_pages_names() );
	}

	$url = 'https://dogtrainingelite.com' . $row['path'] . '?nonitro=1';
	$ch  = curl_init( $url );
	curl_setopt_array(
		$ch,
		array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_TIMEOUT        => 40,
			CURLOPT_USERAGENT      => 'Mozilla/5.0 DogTrainingElitePages',
		)
	);
	$body  = curl_exec( $ch );
	$code  = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
	$final = (string) curl_getinfo( $ch, CURLINFO_EFFECTIVE_URL );
	curl_close( $ch );

	$seo = array();
	if ( $code === 200 && dte_location_pages_address_path( $final ) === dte_location_pages_address_path( (string) $row['path'] ) && is_string( $body ) ) {
		$seo = dte_location_pages_extract_seo( $body );
	}
	if ( empty( $seo['seo_title'] ) ) {
		return dte_location_pages_item( $row, dte_location_pages_names() );
	}

	$canonical = dte_location_pages_self_canonical( (string) $row['path'] );
	$wpdb->update(
		$table,
		array(
			'seo_title'        => $seo['seo_title'],
			'meta_description' => $seo['meta_description'],
			'meta_keywords'    => $seo['meta_keywords'],
			'og_title'         => $seo['og_title'],
			'og_description'   => $seo['og_description'],
			'canonical_url'    => $canonical,
			'canonical_mode'   => 'self',
			'seo_hash'         => dte_location_pages_seo_hash( $seo, $canonical ),
			'customized'       => 0,
		),
		array(
			'id'         => (int) $row['id'],
			'customized' => 0,
		),
		array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ),
		array( '%d', '%d' )
	);
	$saved = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );

	return dte_location_pages_item( is_array( $saved ) ? $saved : $row, dte_location_pages_names() );
}

/**
 * Canonical saved for this request, after an editor changes it.
 *
 * An unchanged page returns an empty string so the current address stays.
 *
 * @param string $path Request path.
 * @return string
 */
function dte_page_locations_canonical( $path ) {
	$path = '/' . trim( (string) $path, '/' );
	if ( $path !== '/' ) {
		$path = untrailingslashit( $path );
	}
	if ( ! function_exists( 'dte_match_location_prefix' ) || ! dte_match_location_prefix( $path ) ) {
		return '';
	}

	global $wpdb;

	$table = dte_location_pages_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT rest, canonical_mode, canonical_url, customized FROM {$table} WHERE path = %s", $path ), ARRAY_A );
	if ( ! is_array( $row ) || (int) $row['customized'] !== 1 ) {
		return '';
	}

	if ( $row['canonical_mode'] === 'custom' && $row['canonical_url'] !== '' ) {
		$url = (string) $row['canonical_url'];
		if ( preg_match( '#^https?://#i', $url ) ) {
			return $url;
		}
		return home_url( '/' . ltrim( $url, '/' ) );
	}
	if ( $row['canonical_mode'] === 'national' ) {
		$main = dte_location_pages_main_path( (string) $row['rest'] );
		if ( $main !== '' ) {
			return home_url( $main );
		}
	}

	return '';
}

/**
 * Write the live self canonical onto rows that do not have one yet.
 */
function dte_location_pages_fill_canonicals() {
	global $wpdb;

	$table = dte_location_pages_table();
	$wpdb->query( "UPDATE {$table} SET canonical_url = CONCAT('https://dogtrainingelite.com', path), canonical_mode = 'self' WHERE customized = 0 AND canonical_url = ''" );
}

/**
 * Whether two addresses point at the same page path.
 *
 * @param string $url       Address or path.
 * @param string $page_path Page path.
 * @return bool
 */
function dte_location_pages_same_address( $url, $page_path ) {
	return dte_location_pages_address_path( $url ) === dte_location_pages_address_path( $page_path );
}

/**
 * Path portion of an address.
 *
 * @param string $url Address or path.
 * @return string
 */
function dte_location_pages_address_path( $url ) {
	if ( preg_match( '#^https?://#i', $url ) ) {
		$path = parse_url( $url, PHP_URL_PATH );
		$url  = is_string( $path ) && $path !== '' ? $path : '/';
	}
	$url = '/' . trim( (string) $url, '/' );

	return $url === '/' ? '/' : untrailingslashit( $url );
}

/**
 * Fingerprint of the search fields and canonical path.
 *
 * @param array<string, string> $fields    Search fields.
 * @param string                $canonical Canonical address.
 * @return string
 */
function dte_location_pages_seo_hash( $fields, $canonical ) {
	return md5(
		implode(
			"\n",
			array(
				$fields['seo_title'],
				$fields['meta_description'],
				$fields['meta_keywords'],
				$fields['og_title'],
				$fields['og_description'],
				dte_location_pages_address_path( $canonical ),
			)
		)
	);
}

/**
 * Read the search tags from a live page.
 *
 * @param string $html Document HTML.
 * @return array<string, string>
 */
function dte_location_pages_extract_seo( $html ) {
	$seo = array(
		'seo_title'        => '',
		'meta_description' => '',
		'meta_keywords'    => '',
		'og_title'         => '',
		'og_description'   => '',
	);
	if ( preg_match( '#<title>(.*?)</title>#is', $html, $match ) ) {
		$seo['seo_title'] = html_entity_decode( trim( wp_strip_all_tags( $match[1] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
	if ( ! preg_match_all( '#<meta\b[^>]*>#i', $html, $tags ) ) {
		return $seo;
	}
	foreach ( $tags[0] as $tag ) {
		$name = '';
		if ( preg_match( '#\bname=(["\'])(.*?)\1#i', $tag, $match ) ) {
			$name = strtolower( $match[2] );
		} elseif ( preg_match( '#\bproperty=(["\'])(.*?)\1#i', $tag, $match ) ) {
			$name = strtolower( $match[2] );
		}
		if ( ! preg_match( '#\bcontent=(["\'])(.*?)\1#i', $tag, $match ) ) {
			continue;
		}
		$content = html_entity_decode( $match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( 'description' === $name ) {
			$seo['meta_description'] = $content;
		} elseif ( 'keywords' === $name ) {
			$seo['meta_keywords'] = $content;
		} elseif ( 'og:title' === $name ) {
			$seo['og_title'] = $content;
		} elseif ( 'og:description' === $name ) {
			$seo['og_description'] = $content;
		}
	}

	return $seo;
}

/**
 * Copy the current live search fields onto pages that have not been edited.
 *
 * @param int $limit How many pages to read this pass.
 * @return array{filled:int,missed:int,left:int}
 */
function dte_location_pages_preload( $limit = 24 ) {
	global $wpdb;

	dte_managed_pages_install();
	$table = dte_location_pages_table();
	$limit = max( 1, (int) $limit );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, path FROM {$table} WHERE customized = 0 AND seo_hash = '' ORDER BY id ASC LIMIT %d", $limit ), ARRAY_A );
	if ( ! is_array( $rows ) || ! $rows ) {
		return array(
			'filled' => 0,
			'missed' => 0,
			'left'   => 0,
		);
	}

	$multi   = curl_multi_init();
	$handles = array();
	foreach ( $rows as $index => $row ) {
		$url = 'https://dogtrainingelite.com' . $row['path'] . '?nonitro=1';
		$ch  = curl_init( $url );
		curl_setopt_array(
			$ch,
			array(
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_MAXREDIRS      => 4,
				CURLOPT_TIMEOUT        => 60,
				CURLOPT_CONNECTTIMEOUT => 12,
				CURLOPT_USERAGENT      => 'Mozilla/5.0 DogTrainingElitePages',
			)
		);
		curl_multi_add_handle( $multi, $ch );
		$handles[ $index ] = $ch;
	}
	do {
		$status = curl_multi_exec( $multi, $running );
		if ( $running ) {
			curl_multi_select( $multi, 1.0 );
		}
	} while ( $running && $status === CURLM_OK );

	$filled = 0;
	$missed = 0;
	foreach ( $rows as $index => $row ) {
		$ch    = $handles[ $index ];
		$body  = curl_multi_getcontent( $ch );
		$code  = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$final = (string) curl_getinfo( $ch, CURLINFO_EFFECTIVE_URL );
		curl_multi_remove_handle( $multi, $ch );
		curl_close( $ch );

		$final_path = dte_location_pages_address_path( $final );
		$seo        = ( $code === 200 && $final_path === dte_location_pages_address_path( (string) $row['path'] ) && is_string( $body ) ) ? dte_location_pages_extract_seo( $body ) : array();
		if ( empty( $seo['seo_title'] ) ) {
			$wpdb->update(
				$table,
				array( 'seo_hash' => 'retry' ),
				array(
					'id'         => (int) $row['id'],
					'customized' => 0,
				),
				array( '%s' ),
				array( '%d', '%d' )
			);
			$missed++;
			continue;
		}
		$canonical = dte_location_pages_self_canonical( (string) $row['path'] );
		$wpdb->update(
			$table,
			array(
				'seo_title'        => $seo['seo_title'],
				'meta_description' => $seo['meta_description'],
				'meta_keywords'    => $seo['meta_keywords'],
				'og_title'         => $seo['og_title'],
				'og_description'   => $seo['og_description'],
				'canonical_url'    => $canonical,
				'canonical_mode'   => 'self',
				'seo_hash'         => dte_location_pages_seo_hash( $seo, $canonical ),
				'customized'       => 0,
			),
			array(
				'id'         => (int) $row['id'],
				'customized' => 0,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ),
			array( '%d', '%d' )
		);
		$filled++;
	}
	curl_multi_close( $multi );

	$left = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE customized = 0 AND seo_hash = ''" );

	return array(
		'filled' => $filled,
		'missed' => $missed,
		'left'   => $left,
	);
}

/**
 * Apply saved search fields only after an editor changes them.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_location_pages_apply_seo( $html ) {
	if ( ! is_string( $html ) || $html === '' || ! function_exists( 'dte_request_path' ) ) {
		return $html;
	}

	$path = dte_request_path();
	if ( ! function_exists( 'dte_match_location_prefix' ) || ! dte_match_location_prefix( $path ) ) {
		return $html;
	}

	global $wpdb;

	$table = dte_location_pages_table();
	$clean = dte_location_pages_address_path( $path );
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT seo_title, meta_description, meta_keywords, og_title, og_description, customized FROM {$table} WHERE path = %s", $clean ), ARRAY_A );
	if ( ! is_array( $row ) || (int) $row['customized'] !== 1 ) {
		return $html;
	}

	if ( $row['seo_title'] !== '' ) {
		$replaced = preg_replace( '#<title>.*?</title>#is', '<title>' . esc_html( (string) $row['seo_title'] ) . '</title>', $html, 1 );
		if ( is_string( $replaced ) ) {
			$html = $replaced;
		}
	}
	$html = dte_location_pages_meta_tag( $html, 'name', 'description', (string) $row['meta_description'] );
	$html = dte_location_pages_meta_tag( $html, 'name', 'keywords', (string) $row['meta_keywords'] );
	$html = dte_location_pages_meta_tag( $html, 'property', 'og:title', (string) $row['og_title'] );
	$html = dte_location_pages_meta_tag( $html, 'property', 'og:description', (string) $row['og_description'] );

	return $html;
}

/**
 * Replace one meta tag, or add it when the page does not have it.
 *
 * @param string $html  Document HTML.
 * @param string $attr  name or property.
 * @param string $key   Attribute value.
 * @param string $value New content.
 * @return string
 */
function dte_location_pages_meta_tag( $html, $attr, $key, $value ) {
	if ( $value === '' ) {
		return $html;
	}

	$pattern = '#<meta\b[^>]*\b' . preg_quote( $attr, '#' ) . '=(["\'])' . preg_quote( $key, '#' ) . '\1[^>]*>#i';
	$tag     = '<meta ' . $attr . '="' . esc_attr( $key ) . '" content="' . esc_attr( $value ) . '" />';
	if ( preg_match( $pattern, $html ) ) {
		$replaced = preg_replace( $pattern, $tag, $html, 1 );
		return is_string( $replaced ) ? $replaced : $html;
	}
	$replaced = preg_replace( '#</head>#i', $tag . '</head>', $html, 1 );

	return is_string( $replaced ) ? $replaced : $html;
}
