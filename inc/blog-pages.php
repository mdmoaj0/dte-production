<?php
/**
 * One admin record for each public blog address.
 *
 * The live title, description, and canonical are stored for the editor.
 * The public page stays as it is until a field is changed and saved.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_BLOG_PAGES_DB = '1';

add_action( 'init', 'dte_blog_pages_install' );
add_action( 'wp_ajax_dte_blog_pages', 'dte_blog_pages_ajax' );

/**
 * Table name.
 *
 * @return string
 */
function dte_blog_pages_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_blog_pages';
}

/**
 * Create the physical blog table and fill any missing live addresses.
 */
function dte_blog_pages_install() {
	global $wpdb;

	$table = dte_blog_pages_table();
	$ready = get_option( 'dte_blog_pages_db' ) === DTE_BLOG_PAGES_DB;
	if ( ! $ready ) {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			location_slug varchar(191) NOT NULL DEFAULT '',
			slug varchar(191) NOT NULL DEFAULT '',
			path varchar(500) NOT NULL DEFAULT '',
			title text NULL,
			canonical_mode varchar(20) NOT NULL DEFAULT 'self',
			canonical_url varchar(500) NOT NULL DEFAULT '',
			seo_hash varchar(64) NOT NULL DEFAULT '',
			customized tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY path (path),
			UNIQUE KEY place_slug (location_slug, slug),
			KEY location_slug (location_slug)
		) {$charset};";
		dbDelta( $sql );
		foreach ( array( 'seo_title', 'meta_description', 'meta_keywords', 'og_title', 'og_description' ) as $column ) {
			$found = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$table} LIKE %s", $column ) );
			if ( ! $found ) {
				$wpdb->query( "ALTER TABLE {$table} ADD COLUMN {$column} text NULL" );
			}
		}
		update_option( 'dte_blog_pages_db', DTE_BLOG_PAGES_DB, false );
	}

	$filled = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	if ( get_option( 'dte_blog_pages_seeded' ) !== '1' || $filled < 1 ) {
		dte_blog_pages_seed();
		$filled = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		if ( $filled > 0 ) {
			update_option( 'dte_blog_pages_seeded', '1', false );
		}
	}
}

/**
 * Public address for one assigned article.
 *
 * @param string $place Location slug, or national.
 * @param string $slug  Article slug.
 * @return string
 */
function dte_blog_pages_path( $place, $slug ) {
	$slug = sanitize_title( $slug );
	if ( $slug === '' ) {
		return '';
	}
	if ( $place === '' || $place === 'national' ) {
		return '/blog?post=' . $slug;
	}

	return '/' . sanitize_title( $place ) . '/blog?post=' . $slug;
}

/**
 * Live self canonical. The host is the public site.
 *
 * @param string $path Public path, including the article query.
 * @return string
 */
function dte_blog_pages_self_canonical( $path ) {
	return 'https://dogtrainingelite.com' . $path;
}

/**
 * Location labels, including the main blog.
 *
 * @return array<string, string>
 */
function dte_blog_pages_names() {
	$names = array( 'national' => __( 'Main blog', 'dogtrainingelite' ) );
	if ( function_exists( 'dte_blog_wp_place_options' ) ) {
		$names = $names + dte_blog_wp_place_options();
	}

	return $names;
}

/**
 * Insert a physical row for every blog address that is published now.
 *
 * Existing rows, including saved search fields, are left unchanged.
 *
 * @return int Rows added.
 */
function dte_blog_pages_seed() {
	global $wpdb;

	$table = dte_blog_pages_table();
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT t.slug AS place, p.post_title, p.post_name,
				(SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_dte_blog_slug' LIMIT 1) AS article_slug
			FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = %s
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'post' AND p.post_status = 'publish'
			INNER JOIN {$wpdb->postmeta} man ON man.post_id = p.ID AND man.meta_key = '_dte_managed_blog' AND man.meta_value = '1'",
			'dte_blog_place'
		),
		ARRAY_A
	);
	if ( ! is_array( $rows ) || ! $rows ) {
		return dte_blog_pages_seed_stored();
	}

	$added  = 0;
	$chunk  = array();
	$flush  = static function () use ( &$chunk, &$added, $wpdb, $table ) {
		if ( ! $chunk ) {
			return;
		}
		$inserted = $wpdb->query( "INSERT INTO {$table} (location_slug, slug, path, title, canonical_mode, canonical_url, customized) VALUES " . implode( ',', $chunk ) . ' ON DUPLICATE KEY UPDATE path = path' );
		if ( $inserted ) {
			$added += (int) $inserted;
		}
		$chunk = array();
	};
	foreach ( $rows as $row ) {
		$slug = sanitize_title( (string) ( $row['article_slug'] !== '' && $row['article_slug'] !== null ? $row['article_slug'] : $row['post_name'] ) );
		$path = dte_blog_pages_path( (string) $row['place'], $slug );
		if ( $path === '' ) {
			continue;
		}
		$place = (string) $row['place'] === 'national' ? 'national' : sanitize_title( (string) $row['place'] );
		$title = html_entity_decode( wp_strip_all_tags( (string) $row['post_title'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$chunk[] = $wpdb->prepare( '(%s,%s,%s,%s,%s,%s,0)', $place, $slug, $path, $title, 'self', dte_blog_pages_self_canonical( $path ) );
		if ( count( $chunk ) >= 80 ) {
			$flush();
		}
	}
	$flush();

	return $added;
}

/**
 * Fill the catalog from stored location posts when no WordPress posts are assigned yet.
 *
 * Existing rows, including saved search fields, are left unchanged.
 *
 * @return int Rows added.
 */
function dte_blog_pages_seed_stored() {
	global $wpdb;

	if ( ! function_exists( 'dte_blog_posts_table' ) ) {
		return 0;
	}

	$source = dte_blog_posts_table();
	$rows   = $wpdb->get_results( "SELECT slug, location_slug, title FROM {$source} WHERE slug <> ''", ARRAY_A );
	if ( ! is_array( $rows ) || ! $rows ) {
		return 0;
	}

	$table = dte_blog_pages_table();
	$added = 0;
	$chunk = array();
	$flush = static function () use ( &$chunk, &$added, $wpdb, $table ) {
		if ( ! $chunk ) {
			return;
		}
		$inserted = $wpdb->query( "INSERT INTO {$table} (location_slug, slug, path, title, canonical_mode, canonical_url, customized) VALUES " . implode( ',', $chunk ) . ' ON DUPLICATE KEY UPDATE path = path' );
		if ( $inserted ) {
			$added += (int) $inserted;
		}
		$chunk = array();
	};
	foreach ( $rows as $row ) {
		$slug = sanitize_title( (string) $row['slug'] );
		if ( $slug === '' || ( function_exists( 'dte_blog_slug_ok' ) && ! dte_blog_slug_ok( $slug ) ) ) {
			continue;
		}
		$place = (string) $row['location_slug'] === '' ? 'national' : sanitize_title( (string) $row['location_slug'] );
		$path  = dte_blog_pages_path( $place, $slug );
		if ( $path === '' ) {
			continue;
		}
		$title = html_entity_decode( wp_strip_all_tags( (string) $row['title'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( $title === '' ) {
			$title = $slug;
		}
		$chunk[] = $wpdb->prepare( '(%s,%s,%s,%s,%s,%s,0)', $place, $slug, $path, $title, 'self', dte_blog_pages_self_canonical( $path ) );
		if ( count( $chunk ) >= 80 ) {
			$flush();
		}
	}
	$flush();

	return $added;
}

/**
 * Keep one article's physical rows aligned with its city assignment.
 *
 * @param int $post_id Post id.
 */
function dte_blog_pages_sync_post( $post_id ) {
	if ( get_post_meta( $post_id, '_dte_managed_blog', true ) !== '1' || ! function_exists( 'dte_blog_wp_resolved_places' ) ) {
		return;
	}

	global $wpdb;

	dte_blog_pages_install();
	$slug = (string) get_post_meta( $post_id, '_dte_blog_slug', true );
	if ( $slug === '' ) {
		$post = get_post( $post_id );
		$slug = $post ? $post->post_name : '';
	}
	$slug = sanitize_title( $slug );
	if ( $slug === '' ) {
		return;
	}

	$title  = html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$table  = dte_blog_pages_table();
	$places = dte_blog_wp_resolved_places( $post_id );
	$keep   = array();
	foreach ( $places as $place ) {
		$place = $place === 'national' ? 'national' : sanitize_title( $place );
		$path  = dte_blog_pages_path( $place, $slug );
		if ( $path === '' ) {
			continue;
		}
		$keep[] = $place;
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (location_slug, slug, path, title, canonical_mode, canonical_url, customized) VALUES (%s,%s,%s,%s,'self',%s,0) ON DUPLICATE KEY UPDATE path = path",
				$place,
				$slug,
				$path,
				$title,
				dte_blog_pages_self_canonical( $path )
			)
		);
	}
	if ( $keep ) {
		$marks = implode( ',', array_fill( 0, count( $keep ), '%s' ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE slug = %s AND customized = 0 AND location_slug NOT IN ({$marks})", array_merge( array( $slug ), $keep ) ) );
	}
}

/**
 * Management screen for the physical blog addresses.
 */
function dte_blog_pages_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	dte_blog_pages_install();
	global $wpdb;

	$table  = dte_blog_pages_table();
	$counts = $wpdb->get_results( "SELECT location_slug, COUNT(*) AS total FROM {$table} GROUP BY location_slug", ARRAY_A );
	$by     = array();
	$total  = 0;
	foreach ( (array) $counts as $row ) {
		$by[ (string) $row['location_slug'] ] = (int) $row['total'];
		$total += (int) $row['total'];
	}
	$places = array();
	foreach ( dte_blog_pages_names() as $slug => $name ) {
		if ( empty( $by[ $slug ] ) ) {
			continue;
		}
		$places[] = array(
			'slug'  => $slug,
			'name'  => $name,
			'total' => $by[ $slug ],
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
				<h1><?php esc_html_e( 'Blog posts', 'dogtrainingelite' ); ?></h1>
				<p class="dte-lead"><?php echo esc_html( sprintf( /* translators: 1: post count, 2: blog count */ __( '%1$s blog posts across %2$s blogs. Each row is one public address. Search fields start as they are on the live site, and the page stays that way until you change them.', 'dogtrainingelite' ), number_format_i18n( $total ), number_format_i18n( count( $places ) ) ) ); ?></p>
			</div>
		</header>
		<section class="dte-panel">
			<div class="dte-toolbar">
				<label class="dte-search" for="dte-place">
					<span class="screen-reader-text"><?php esc_html_e( 'Location', 'dogtrainingelite' ); ?></span>
					<select id="dte-place">
						<option value=""><?php echo esc_html( sprintf( /* translators: %s: post count */ __( 'All locations (%s)', 'dogtrainingelite' ), number_format_i18n( $total ) ) ); ?></option>
						<?php foreach ( $places as $place ) : ?>
							<option value="<?php echo esc_attr( $place['slug'] ); ?>"><?php echo esc_html( $place['name'] . ' (' . number_format_i18n( $place['total'] ) . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="dte-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search posts', 'dogtrainingelite' ); ?></span>
					<input type="search" id="dte-search" placeholder="<?php esc_attr_e( 'Search by title or address', 'dogtrainingelite' ); ?>">
				</label>
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-grant" hidden><?php esc_html_e( 'Add shared posts to this location', 'dogtrainingelite' ); ?></button>
				<label class="dte-search" id="dte-list-wrap" hidden>
					<span class="screen-reader-text"><?php esc_html_e( 'Blog page', 'dogtrainingelite' ); ?></span>
					<select id="dte-list-mode">
						<option value="mirror"><?php esc_html_e( 'Blog page: keep the current list', 'dogtrainingelite' ); ?></option>
						<option value="assigned"><?php esc_html_e( 'Blog page: show these posts', 'dogtrainingelite' ); ?></option>
					</select>
				</label>
				<p class="dte-count" id="dte-count"></p>
			</div>
			<div class="dte-table-wrap" id="dte-table-wrap">
				<div class="dte-loader" id="dte-loader" role="status" hidden>
					<span class="dte-loader-spin" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Loading posts', 'dogtrainingelite' ); ?></span>
				</div>
				<table class="dte-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Location', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Post', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Public address', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Canonical', 'dogtrainingelite' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody id="dte-rows"></tbody>
				</table>
			</div>
			<p class="dte-empty" id="dte-empty" hidden><?php esc_html_e( 'No posts match that search.', 'dogtrainingelite' ); ?></p>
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
					<p class="dte-help"><?php esc_html_e( 'These start as the live post has them now. The public post stays the same until you change a field and save.', 'dogtrainingelite' ); ?></p>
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
 * Ajax for the physical blog screen.
 */
function dte_blog_pages_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You cannot edit these posts.', 'dogtrainingelite' ) ), 403 );
	}
	check_ajax_referer( 'dte_blog_pages', 'nonce' );

	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
	if ( 'list' === $op ) {
		wp_send_json_success( dte_blog_pages_query() );
	}
	if ( 'live' === $op ) {
		$result = dte_blog_pages_read_live( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success( array( 'item' => $result ) );
	}
	if ( 'save' === $op ) {
		$result = dte_blog_pages_save();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'message' => __( 'Saved. The public post changes only where these fields differ from the live post.', 'dogtrainingelite' ),
				'item'    => $result,
			)
		);
	}
	if ( 'grant' === $op && function_exists( 'dte_blog_posts_location' ) && function_exists( 'dte_blog_posts_grant_location' ) ) {
		$slug     = isset( $_POST['location'] ) ? sanitize_title( wp_unslash( $_POST['location'] ) ) : '';
		$location = dte_blog_posts_location( $slug );
		if ( ! $location ) {
			wp_send_json_error( array( 'message' => __( 'Choose a location first.', 'dogtrainingelite' ) ), 400 );
		}
		$added = dte_blog_posts_grant_location( $location, false );
		dte_blog_pages_seed();
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: posts added */
					_n( '%d shared post added.', '%d shared posts added.', $added, 'dogtrainingelite' ),
					$added
				),
			)
		);
	}
	if ( 'list_mode' === $op && function_exists( 'dte_blog_list_mode_set' ) && function_exists( 'dte_blog_posts_location' ) ) {
		$slug = isset( $_POST['location'] ) ? sanitize_title( wp_unslash( $_POST['location'] ) ) : '';
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'mirror';
		if ( $slug === '' || ! dte_blog_posts_location( $slug ) ) {
			wp_send_json_error( array( 'message' => __( 'Choose a location first.', 'dogtrainingelite' ) ), 400 );
		}
		dte_blog_list_mode_set( $slug, $mode === 'assigned' ? 'assigned' : 'mirror' );
		wp_send_json_success(
			array(
				'listModes' => dte_blog_list_modes(),
				'message'   => __( 'Blog page updated.', 'dogtrainingelite' ),
			)
		);
	}

	wp_send_json_error( array( 'message' => __( 'Unknown request.', 'dogtrainingelite' ) ), 400 );
}

/**
 * One page of physical blog rows.
 *
 * @return array<string, mixed>
 */
function dte_blog_pages_query() {
	global $wpdb;

	dte_blog_pages_install();
	$table = dte_blog_pages_table();
	$place = isset( $_POST['place'] ) ? sanitize_title( wp_unslash( $_POST['place'] ) ) : '';
	$search = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
	$page  = isset( $_POST['page'] ) ? max( 1, (int) $_POST['page'] ) : 1;
	$per   = 40;
	$where = '1=1';
	$args  = array();
	if ( $place !== '' ) {
		$where .= ' AND location_slug = %s';
		$args[] = $place;
	}
	if ( $search !== '' ) {
		$like   = '%' . $wpdb->esc_like( $search ) . '%';
		$where .= ' AND (title LIKE %s OR slug LIKE %s OR path LIKE %s)';
		$args[] = $like;
		$args[] = $like;
		$args[] = $like;
	}
	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
	$list_sql  = "SELECT * FROM {$table} WHERE {$where} ORDER BY title ASC, id ASC LIMIT %d OFFSET %d";
	$total     = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $count_sql, $args ) ) : $wpdb->get_var( $count_sql ) );
	$pages     = max( 1, (int) ceil( $total / $per ) );
	$page      = min( $page, $pages );
	$list_args = array_merge( $args, array( $per, ( $page - 1 ) * $per ) );
	$rows      = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_args ), ARRAY_A );
	$names     = dte_blog_pages_names();
	$items     = array();
	foreach ( (array) $rows as $row ) {
		$items[] = dte_blog_pages_item( $row, $names );
	}

	return array(
		'items' => $items,
		'total' => $total,
		'page'  => $page,
		'pages' => $pages,
	);
}

/**
 * One record for the screen.
 *
 * @param array<string, mixed>  $row   Database row.
 * @param array<string, string> $names Location names.
 * @return array<string, mixed>
 */
function dte_blog_pages_item( $row, $names ) {
	$slug      = (string) $row['location_slug'];
	$path      = (string) $row['path'];
	$canonical = (string) $row['canonical_url'];
	if ( $canonical === '' || (int) $row['customized'] !== 1 ) {
		$canonical = dte_blog_pages_self_canonical( $path );
	}
	$hash = isset( $row['seo_hash'] ) ? (string) $row['seo_hash'] : '';

	return array(
		'id'               => (int) $row['id'],
		'location'         => isset( $names[ $slug ] ) ? $names[ $slug ] : $slug,
		'title'            => (string) $row['title'],
		'path'             => $path,
		'url'              => dte_blog_pages_local_url( $path ),
		'canonical'        => $canonical,
		'applied'          => (int) $row['customized'],
		'seo_title'        => isset( $row['seo_title'] ) ? (string) $row['seo_title'] : '',
		'meta_description' => isset( $row['meta_description'] ) ? (string) $row['meta_description'] : '',
		'meta_keywords'    => isset( $row['meta_keywords'] ) ? (string) $row['meta_keywords'] : '',
		'og_title'         => isset( $row['og_title'] ) ? (string) $row['og_title'] : '',
		'og_description'   => isset( $row['og_description'] ) ? (string) $row['og_description'] : '',
		'ready'            => $hash !== '' && ! in_array( $hash, array( 'retry', 'miss' ), true ),
	);
}

/**
 * Address on this install, keeping the article query.
 *
 * @param string $path Public path.
 * @return string
 */
function dte_blog_pages_local_url( $path ) {
	$query = '';
	if ( strpos( $path, '?' ) !== false ) {
		$query = substr( $path, strpos( $path, '?' ) );
		$path  = substr( $path, 0, strpos( $path, '?' ) );
	}

	return home_url( $path === '' ? '/' : $path ) . $query;
}

/**
 * Path plus article slug, ignoring other query arguments.
 *
 * @param string $url Address or path.
 * @return string
 */
function dte_blog_pages_identity( $url ) {
	$post = '';
	if ( preg_match( '#^https?://#i', $url ) ) {
		$path  = parse_url( $url, PHP_URL_PATH );
		$query = parse_url( $url, PHP_URL_QUERY );
		$url   = is_string( $path ) && $path !== '' ? $path : '/';
		$args  = array();
		if ( is_string( $query ) ) {
			parse_str( $query, $args );
		}
		$post = isset( $args['post'] ) ? sanitize_title( (string) $args['post'] ) : '';
	} elseif ( strpos( $url, '?' ) !== false ) {
		$query = substr( $url, strpos( $url, '?' ) + 1 );
		$url   = substr( $url, 0, strpos( $url, '?' ) );
		$args  = array();
		parse_str( $query, $args );
		$post = isset( $args['post'] ) ? sanitize_title( (string) $args['post'] ) : '';
	}
	$url = '/' . trim( (string) $url, '/' );
	$url = $url === '/' ? '/' : untrailingslashit( $url );

	return $url . '?post=' . $post;
}

/**
 * Fingerprint of the search fields and the canonical article.
 *
 * @param array<string, string> $fields    Search fields.
 * @param string                $canonical Canonical address.
 * @return string
 */
function dte_blog_pages_seo_hash( $fields, $canonical ) {
	return md5(
		implode(
			"\n",
			array(
				$fields['seo_title'],
				$fields['meta_description'],
				$fields['meta_keywords'],
				$fields['og_title'],
				$fields['og_description'],
				dte_blog_pages_identity( $canonical ),
			)
		)
	);
}

/**
 * Read the live search tags for one post that has not been edited.
 *
 * @param int $id Row id.
 * @return array<string, mixed>|WP_Error
 */
function dte_blog_pages_read_live( $id ) {
	global $wpdb;

	$table = dte_blog_pages_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	if ( ! is_array( $row ) ) {
		return new WP_Error( 'dte_blog_pages', __( 'That post could not be found.', 'dogtrainingelite' ) );
	}
	$hash = isset( $row['seo_hash'] ) ? (string) $row['seo_hash'] : '';
	if ( (int) $row['customized'] === 1 || ( $hash !== '' && ! in_array( $hash, array( 'retry', 'miss' ), true ) ) ) {
		return dte_blog_pages_item( $row, dte_blog_pages_names() );
	}

	$stored = dte_blog_pages_store_live( $row, dte_blog_pages_fetch( (string) $row['path'] ) );
	$saved  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );

	return dte_blog_pages_item( is_array( $saved ) ? $saved : $row, dte_blog_pages_names() );
}

/**
 * Fetch one live article.
 *
 * @param string $path Public path.
 * @return array{code:int,final:string,body:string}
 */
function dte_blog_pages_fetch( $path ) {
	$join = strpos( $path, '?' ) === false ? '?' : '&';
	$url  = 'https://dogtrainingelite.com' . $path . $join . 'nonitro=1';
	$ch   = curl_init( $url );
	curl_setopt_array(
		$ch,
		array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 4,
			CURLOPT_TIMEOUT        => 50,
			CURLOPT_CONNECTTIMEOUT => 12,
			CURLOPT_USERAGENT      => 'Mozilla/5.0 DogTrainingEliteBlogs',
		)
	);
	$body  = curl_exec( $ch );
	$code  = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
	$final = (string) curl_getinfo( $ch, CURLINFO_EFFECTIVE_URL );
	curl_close( $ch );

	return array(
		'code'  => $code,
		'final' => $final,
		'body'  => is_string( $body ) ? $body : '',
	);
}

/**
 * Store a live snapshot without marking the post edited.
 *
 * @param array<string, mixed>          $row    Database row.
 * @param array{code:int,final:string,body:string} $fetched Live response.
 * @return bool
 */
function dte_blog_pages_store_live( $row, $fetched ) {
	if ( (int) $fetched['code'] !== 200 || dte_blog_pages_identity( $fetched['final'] ) !== dte_blog_pages_identity( (string) $row['path'] ) ) {
		return false;
	}
	$seo = function_exists( 'dte_location_pages_extract_seo' ) ? dte_location_pages_extract_seo( $fetched['body'] ) : array();
	if ( empty( $seo['seo_title'] ) ) {
		return false;
	}
	$title = (string) $row['title'];
	if ( preg_match( '#<h3 class="heading[^"]*">\s*(.*?)\s*</h3>#is', $fetched['body'], $match ) ) {
		$heading = html_entity_decode( trim( wp_strip_all_tags( $match[1] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( $heading !== '' ) {
			$title = $heading;
		}
	}
	$canonical = dte_blog_pages_self_canonical( (string) $row['path'] );

	global $wpdb;

	$wpdb->update(
		dte_blog_pages_table(),
		array(
			'title'            => $title,
			'seo_title'        => $seo['seo_title'],
			'meta_description' => $seo['meta_description'],
			'meta_keywords'    => $seo['meta_keywords'],
			'og_title'         => $seo['og_title'],
			'og_description'   => $seo['og_description'],
			'canonical_url'    => $canonical,
			'canonical_mode'   => 'self',
			'seo_hash'         => dte_blog_pages_seo_hash( $seo, $canonical ),
			'customized'       => 0,
		),
		array(
			'id'         => (int) $row['id'],
			'customized' => 0,
		),
		array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ),
		array( '%d', '%d' )
	);

	return true;
}

/**
 * Save search fields. An unchanged form does not alter the public post.
 *
 * @return array<string, mixed>|WP_Error
 */
function dte_blog_pages_save() {
	global $wpdb;

	$table = dte_blog_pages_table();
	$id    = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	if ( ! is_array( $row ) ) {
		return new WP_Error( 'dte_blog_pages', __( 'That post could not be found.', 'dogtrainingelite' ) );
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
		return new WP_Error( 'dte_blog_pages', __( 'The canonical URL is required.', 'dogtrainingelite' ) );
	}
	if ( ! preg_match( '#^https?://#i', $entered ) ) {
		$entered = dte_blog_pages_local_url( '/' . ltrim( $entered, '/' ) );
	}
	$self    = dte_blog_pages_self_canonical( (string) $row['path'] );
	$is_self = dte_blog_pages_identity( $entered ) === dte_blog_pages_identity( (string) $row['path'] );
	$stored  = $is_self ? $self : $entered;
	$hash    = dte_blog_pages_seo_hash( $fields, $stored );
	$current = array(
		'seo_title'        => isset( $row['seo_title'] ) ? (string) $row['seo_title'] : '',
		'meta_description' => isset( $row['meta_description'] ) ? (string) $row['meta_description'] : '',
		'meta_keywords'    => isset( $row['meta_keywords'] ) ? (string) $row['meta_keywords'] : '',
		'og_title'         => isset( $row['og_title'] ) ? (string) $row['og_title'] : '',
		'og_description'   => isset( $row['og_description'] ) ? (string) $row['og_description'] : '',
	);
	$baseline = (string) $row['seo_hash'];
	if ( $baseline === '' || $baseline === 'retry' || $baseline === 'miss' ) {
		$baseline = dte_blog_pages_seo_hash( $current, (string) $row['canonical_url'] !== '' ? (string) $row['canonical_url'] : $self );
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
			'canonical_mode'   => $is_self ? 'self' : 'custom',
			'canonical_url'    => $stored,
			'seo_hash'         => $changed ? $hash : $baseline,
			'customized'       => $changed ? 1 : 0,
		),
		array( 'id' => $id ),
		array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ),
		array( '%d' )
	);
	$saved = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );

	return dte_blog_pages_item( is_array( $saved ) ? $saved : $row, dte_blog_pages_names() );
}

/**
 * Canonical for a blog article after an editor changes it.
 *
 * @param string $path Request path.
 * @param string $slug Article slug.
 * @return string
 */
function dte_blog_pages_canonical( $path, $slug ) {
	$slug = sanitize_title( $slug );
	if ( $slug === '' ) {
		return '';
	}
	$base = untrailingslashit( (string) $path );
	$key  = ( $base === '/blog' || $base === '' || $base === '/' ) ? '/blog?post=' . $slug : $base . '?post=' . $slug;

	global $wpdb;

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT canonical_mode, canonical_url, customized FROM " . dte_blog_pages_table() . " WHERE path = %s", $key ), ARRAY_A );
	if ( ! is_array( $row ) || (int) $row['customized'] !== 1 || $row['canonical_mode'] !== 'custom' || $row['canonical_url'] === '' ) {
		return '';
	}
	$url = (string) $row['canonical_url'];
	if ( preg_match( '#^https?://#i', $url ) ) {
		return $url;
	}

	return dte_blog_pages_local_url( $url );
}

/**
 * Apply saved search fields only after an editor changes them.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_blog_pages_apply_seo( $html ) {
	if ( ! is_string( $html ) || $html === '' || ! function_exists( 'dte_blog_query_value' ) || ! function_exists( 'dte_request_path' ) ) {
		return $html;
	}
	$slug = dte_blog_query_value( 'post' );
	if ( $slug === '' ) {
		return $html;
	}
	$path = dte_request_path();
	$key  = ( untrailingslashit( $path ) === '/blog' || $path === '/' ) ? dte_blog_pages_path( 'national', $slug ) : untrailingslashit( $path ) . '?post=' . sanitize_title( $slug );

	global $wpdb;

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT seo_title, meta_description, meta_keywords, og_title, og_description, customized FROM " . dte_blog_pages_table() . " WHERE path = %s", $key ), ARRAY_A );
	if ( ! is_array( $row ) || (int) $row['customized'] !== 1 || ! function_exists( 'dte_location_pages_meta_tag' ) ) {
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
 * Copy live search fields onto posts that have not been edited.
 *
 * @param int $limit How many posts to read.
 * @return array{filled:int,missed:int,left:int}
 */
function dte_blog_pages_preload( $limit = 4 ) {
	global $wpdb;

	dte_blog_pages_install();
	$table = dte_blog_pages_table();
	$limit = max( 1, (int) $limit );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE customized = 0 AND seo_hash = '' ORDER BY id ASC LIMIT %d", $limit ), ARRAY_A );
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
		$join = strpos( (string) $row['path'], '?' ) === false ? '?' : '&';
		$ch   = curl_init( 'https://dogtrainingelite.com' . $row['path'] . $join . 'nonitro=1' );
		curl_setopt_array(
			$ch,
			array(
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_MAXREDIRS      => 4,
				CURLOPT_TIMEOUT        => 50,
				CURLOPT_CONNECTTIMEOUT => 12,
				CURLOPT_USERAGENT      => 'Mozilla/5.0 DogTrainingEliteBlogs',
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
		$ok = dte_blog_pages_store_live(
			$row,
			array(
				'code'  => $code,
				'final' => $final,
				'body'  => is_string( $body ) ? $body : '',
			)
		);
		if ( $ok ) {
			$filled++;
			continue;
		}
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
	}
	curl_multi_close( $multi );
	$left = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE customized = 0 AND seo_hash = ''" );

	return array(
		'filled' => $filled,
		'missed' => $missed,
		'left'   => $left,
	);
}
