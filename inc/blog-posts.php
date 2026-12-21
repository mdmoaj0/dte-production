<?php
/**
 * Location blog posts for Management.
 *
 * Stored pages keep working until an editor changes that post. A new
 * location receives the shared posts, with its own canonical choice.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_BLOG_POSTS_DB = '1';

add_action( 'init', 'dte_blog_posts_install' );
add_action( 'admin_menu', 'dte_blog_posts_admin_menu' );
add_action( 'admin_enqueue_scripts', 'dte_blog_posts_admin_assets' );
add_action( 'wp_ajax_dte_blog_posts', 'dte_blog_posts_ajax' );

/**
 * Table name.
 *
 * @return string
 */
function dte_blog_posts_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_blog_posts';
}

/**
 * Create the table. Loading the stored HTML files happens from the screen.
 */
function dte_blog_posts_install() {
	if ( get_option( 'dte_blog_posts_db_version' ) === DTE_BLOG_POSTS_DB ) {
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = dte_blog_posts_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		slug varchar(191) NOT NULL DEFAULT '',
		location_slug varchar(191) NOT NULL DEFAULT '',
		source_slug varchar(191) NOT NULL DEFAULT '',
		title text NOT NULL,
		excerpt text NOT NULL,
		body longtext NOT NULL,
		image varchar(500) NOT NULL DEFAULT '',
		post_date varchar(40) NOT NULL DEFAULT '',
		canonical_mode varchar(20) NOT NULL DEFAULT 'self',
		canonical_url varchar(500) NOT NULL DEFAULT '',
		customized tinyint(1) NOT NULL DEFAULT 0,
		menu_order int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY slug_location (slug, location_slug)
	) {$charset};";

	dbDelta( $sql );
	update_option( 'dte_blog_posts_db_version', DTE_BLOG_POSTS_DB );
}

/**
 * Blog posts item under Management.
 */
function dte_blog_posts_admin_menu() {
	add_submenu_page(
		'dte-locations',
		__( 'Blog posts', 'dogtrainingelite' ),
		__( 'Blog posts', 'dogtrainingelite' ),
		'manage_options',
		'dte-blog-posts',
		'dte_blog_posts_admin_page'
	);
}

/**
 * Styles and script for the Blog posts screen.
 *
 * @param string $hook Current admin page hook.
 */
function dte_blog_posts_admin_assets( $hook ) {
	if ( 'management_page_dte-blog-posts' !== $hook ) {
		return;
	}

	if ( ! get_option( 'dte_blog_posts_imported' ) ) {
		dte_blog_posts_import_stored();
		update_option( 'dte_blog_posts_imported', 1, false );
	}

	$fonts = 'assets/fonts/fonts.css';
	$css   = 'assets/css/admin-locations.css';
	$js    = 'assets/js/admin-blog-pages.js';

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
		'dte-admin-blog-pages',
		get_template_directory_uri() . '/' . $js,
		array(),
		(string) filemtime( get_template_directory() . '/' . $js ),
		true
	);

	wp_localize_script(
		'dte-admin-blog-pages',
		'dteBlogPages',
		array(
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( 'dte_blog_pages' ),
			'listModes' => function_exists( 'dte_blog_list_modes' ) ? dte_blog_list_modes() : array(),
		)
	);
}

/**
 * Blog posts screen.
 */
function dte_blog_posts_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( function_exists( 'dte_blog_pages_admin_page' ) ) {
		dte_blog_pages_admin_page();
		return;
	}
	?>
	<div class="dte-app" id="dte-app">
		<header class="dte-top">
			<div>
				<p class="dte-kicker"><?php esc_html_e( 'Management', 'dogtrainingelite' ); ?></p>
				<h1><?php esc_html_e( 'Blog posts', 'dogtrainingelite' ); ?></h1>
				<p class="dte-lead"><?php esc_html_e( 'Published blogs are the live articles. Location blogs are the ones on a city’s blog. Independent blogs stay on the main blog. A public page stays as it is until its story is edited.', 'dogtrainingelite' ); ?></p>
			</div>
			<div class="dte-top-actions">
				<a class="dte-btn dte-btn-primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'Add post', 'dogtrainingelite' ); ?></a>
				<a class="dte-btn dte-btn-ghost" id="dte-open-posts" href="<?php echo esc_url( admin_url( 'edit.php?dte_blog_kind=published' ) ); ?>"><?php esc_html_e( 'Open in Posts', 'dogtrainingelite' ); ?></a>
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-import"><?php esc_html_e( 'Load stored posts', 'dogtrainingelite' ); ?></button>
			</div>
		</header>

		<section class="dte-panel">
			<div class="dte-toolbar">
				<label class="dte-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Blog list', 'dogtrainingelite' ); ?></span>
					<select id="dte-kind">
						<option value="published"><?php esc_html_e( 'Published blogs', 'dogtrainingelite' ); ?></option>
						<option value="location"><?php esc_html_e( 'Location blogs', 'dogtrainingelite' ); ?></option>
						<option value="independent"><?php esc_html_e( 'Independent blogs', 'dogtrainingelite' ); ?></option>
					</select>
				</label>
				<label class="dte-search" id="dte-place-wrap" hidden>
					<span class="screen-reader-text"><?php esc_html_e( 'Choose a location', 'dogtrainingelite' ); ?></span>
					<select id="dte-place">
						<option value=""><?php esc_html_e( 'Choose a location', 'dogtrainingelite' ); ?></option>
					</select>
				</label>
				<label class="dte-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search posts', 'dogtrainingelite' ); ?></span>
					<input type="search" id="dte-search" placeholder="<?php esc_attr_e( 'Search by title', 'dogtrainingelite' ); ?>">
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
							<th><?php esc_html_e( 'Title', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Shown on', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Public address', 'dogtrainingelite' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody id="dte-rows"></tbody>
				</table>
			</div>
			<p class="dte-empty" id="dte-empty" hidden><?php esc_html_e( 'No posts in this list.', 'dogtrainingelite' ); ?></p>
			<div class="dte-pager" id="dte-pager" hidden></div>
		</section>

		<div class="dte-toast" id="dte-toast" hidden></div>
	</div>
	<style>
		.dte-table-wrap{position:relative}
		.dte-loader{position:absolute;inset:0;z-index:2;display:flex;align-items:center;justify-content:center;gap:10px;background:rgba(255,255,255,.86);color:#04233a;font-weight:600}
		.dte-loader[hidden]{display:none}
		.dte-loader-spin{width:22px;height:22px;border:3px solid #d5dde6;border-top-color:#0762a8;border-radius:50%;animation:dte-spin .7s linear infinite}
		@keyframes dte-spin{to{transform:rotate(360deg)}}
		.dte-pager{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding:12px 16px}
	</style>
	<?php
}

/**
 * Ajax for the Blog posts screen.
 */
function dte_blog_posts_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You cannot manage blog posts.', 'dogtrainingelite' ) ), 403 );
	}

	check_ajax_referer( 'dte_blog_posts', 'nonce' );
	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';

	if ( 'list' === $op ) {
		$kind   = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : 'published';
		$place  = isset( $_POST['location'] ) ? sanitize_title( wp_unslash( $_POST['location'] ) ) : '';
		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$page   = isset( $_POST['page'] ) ? (int) $_POST['page'] : 1;
		wp_send_json_success( dte_blog_posts_admin_list( $kind, $place, $search, $page ) );
	}

	if ( 'get' === $op ) {
		$row = dte_blog_posts_get_by_id( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => __( 'That post could not be found.', 'dogtrainingelite' ) ), 404 );
		}
		wp_send_json_success( array( 'item' => $row ) );
	}

	if ( 'save' === $op ) {
		$raw    = isset( $_POST['item'] ) ? json_decode( wp_unslash( $_POST['item'] ), true ) : null;
		$result = dte_blog_posts_save( is_array( $raw ) ? $raw : array() );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'message' => __( 'Post saved.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'delete' === $op ) {
		dte_blog_posts_delete( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		wp_send_json_success(
			array(
				'message' => __( 'Post removed from this screen. The saved page file was left in place.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'import' === $op ) {
		$result = dte_blog_posts_import_stored();
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: rows added, 2: rows left unchanged */
					__( 'Stored posts loaded. %1$d added, %2$d left unchanged.', 'dogtrainingelite' ),
					(int) $result['added'],
					(int) $result['skipped']
				),
			)
		);
	}

	if ( 'grant' === $op ) {
		$slug     = isset( $_POST['location'] ) ? sanitize_title( wp_unslash( $_POST['location'] ) ) : '';
		$location = dte_blog_posts_location( $slug );
		if ( ! $location ) {
			wp_send_json_error( array( 'message' => __( 'Choose a location first.', 'dogtrainingelite' ) ), 400 );
		}
		$added = dte_blog_posts_grant_location( $location, false );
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

	if ( 'list_mode' === $op ) {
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
 * One page of published, location, or independent blogs.
 *
 * @param string $kind   published, location, or independent.
 * @param string $place  Location slug.
 * @param string $search Title search.
 * @param int    $page   Page number.
 * @return array<string, mixed>
 */
function dte_blog_posts_admin_list( $kind, $place, $search, $page ) {
	$kind   = in_array( $kind, array( 'published', 'location', 'independent' ), true ) ? $kind : 'published';
	$place  = sanitize_title( $place );
	$search = sanitize_text_field( $search );
	$page   = max( 1, (int) $page );
	$empty  = array(
		'items'          => array(),
		'total'          => 0,
		'page'           => 1,
		'pages'          => 0,
		'needs_location' => false,
	);
	if ( 'location' === $kind && $place === '' ) {
		$empty['needs_location'] = true;
		return $empty;
	}
	if ( ! function_exists( 'dte_blog_wp_admin_args' ) || ! function_exists( 'dte_blog_wp_assignment_label' ) || ! function_exists( 'dte_blog_wp_public_path' ) ) {
		return $empty;
	}

	$query = new WP_Query( dte_blog_wp_admin_args( $kind, $place, $search, $page, 40 ) );
	$items = array();
	foreach ( $query->posts as $post ) {
		$address = dte_blog_wp_public_path( $post->ID, 'location' === $kind ? $place : '' );
		$items[] = array(
			'id'      => (int) $post->ID,
			'title'   => html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'shown'   => dte_blog_wp_assignment_label( $post->ID ),
			'address' => $address,
			'edit'    => get_edit_post_link( $post->ID, 'raw' ),
		);
	}
	wp_reset_postdata();

	return array(
		'items'          => $items,
		'total'          => (int) $query->found_posts,
		'page'           => max( 1, (int) $query->get( 'paged' ) ),
		'pages'          => (int) $query->max_num_pages,
		'needs_location' => false,
	);
}

/**
 * Rows for the list, without the article HTML.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_blog_posts_summaries() {
	global $wpdb;

	dte_blog_posts_install();
	$table = dte_blog_posts_table();
	$rows  = $wpdb->get_results( "SELECT id, slug, location_slug, title, post_date, canonical_mode, canonical_url, customized FROM {$table} ORDER BY location_slug ASC, menu_order ASC, title ASC", ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$items = array();
	foreach ( $rows as $row ) {
		$items[] = array(
			'id'             => (int) $row['id'],
			'slug'           => (string) $row['slug'],
			'location_slug'  => (string) $row['location_slug'],
			'title'          => (string) $row['title'],
			'post_date'      => (string) $row['post_date'],
			'canonical_mode' => (string) $row['canonical_mode'],
			'canonical_url'  => (string) $row['canonical_url'],
			'customized'     => (int) $row['customized'],
		);
	}

	return $items;
}

/**
 * One stored post.
 *
 * @param int $id Row id.
 * @return array<string, mixed>|null
 */
function dte_blog_posts_get_by_id( $id ) {
	global $wpdb;

	$id = (int) $id;
	if ( $id < 1 ) {
		return null;
	}

	$table = dte_blog_posts_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );

	return is_array( $row ) ? dte_blog_posts_shape( $row ) : null;
}

/**
 * One post by article slug and location slug. An empty location slug is the shared post.
 *
 * @param string $slug          Article slug.
 * @param string $location_slug Location slug, or empty.
 * @return array<string, mixed>|null
 */
function dte_blog_posts_get( $slug, $location_slug ) {
	global $wpdb;

	$slug = sanitize_title( $slug );
	$location_slug = sanitize_title( $location_slug );
	if ( $slug === '' ) {
		return null;
	}

	dte_blog_posts_install();
	$table = dte_blog_posts_table();
	$row   = $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s AND location_slug = %s", $slug, $location_slug ),
		ARRAY_A
	);

	return is_array( $row ) ? dte_blog_posts_shape( $row ) : null;
}

/**
 * Cast a database row.
 *
 * @param array<string, mixed> $row Raw row.
 * @return array<string, mixed>
 */
function dte_blog_posts_shape( $row ) {
	return array(
		'id'             => (int) $row['id'],
		'slug'           => (string) $row['slug'],
		'location_slug'  => (string) $row['location_slug'],
		'source_slug'    => (string) $row['source_slug'],
		'title'          => (string) $row['title'],
		'excerpt'        => (string) $row['excerpt'],
		'body'           => (string) $row['body'],
		'image'          => (string) $row['image'],
		'post_date'      => (string) $row['post_date'],
		'canonical_mode' => (string) $row['canonical_mode'],
		'canonical_url'  => (string) $row['canonical_url'],
		'customized'     => (int) $row['customized'],
	);
}

/**
 * Location row for a public slug.
 *
 * @param string $slug Location slug.
 * @return array<string, mixed>|null
 */
function dte_blog_posts_location( $slug ) {
	$slug = sanitize_title( $slug );
	if ( $slug === '' || ! function_exists( 'dte_get_location_by_slug' ) ) {
		return null;
	}

	return dte_get_location_by_slug( $slug );
}

/**
 * Save a post. An edited row is the one the public page uses.
 *
 * @param array<string, mixed> $raw Form fields.
 * @return int|WP_Error
 */
function dte_blog_posts_save( $raw ) {
	global $wpdb;

	dte_blog_posts_install();
	$id       = isset( $raw['id'] ) ? (int) $raw['id'] : 0;
	$title    = isset( $raw['title'] ) ? sanitize_text_field( $raw['title'] ) : '';
	$body     = isset( $raw['body'] ) ? wp_kses_post( $raw['body'] ) : '';
	$date     = isset( $raw['post_date'] ) ? sanitize_text_field( $raw['post_date'] ) : '';
	$place    = isset( $raw['location_slug'] ) ? sanitize_title( $raw['location_slug'] ) : '';
	$mode     = isset( $raw['canonical_mode'] ) ? sanitize_key( $raw['canonical_mode'] ) : 'self';
	$custom   = isset( $raw['canonical_url'] ) ? trim( (string) $raw['canonical_url'] ) : '';
	$copy_all = ! empty( $raw['copy_all'] );

	if ( $title === '' || $body === '' ) {
		return new WP_Error( 'dte_blog_post', __( 'A title and a story are required.', 'dogtrainingelite' ) );
	}
	if ( ! in_array( $mode, array( 'self', 'national', 'custom' ), true ) ) {
		$mode = 'self';
	}
	if ( 'custom' === $mode && $custom === '' ) {
		return new WP_Error( 'dte_blog_post', __( 'Enter the address search engines should keep.', 'dogtrainingelite' ) );
	}
	if ( $place !== '' && ! dte_blog_posts_location( $place ) ) {
		return new WP_Error( 'dte_blog_post', __( 'That location is not on the site.', 'dogtrainingelite' ) );
	}
	if ( $custom !== '' && ! preg_match( '#^https?://#i', $custom ) ) {
		$custom = '/' . ltrim( $custom, '/' );
	}

	$existing = $id ? dte_blog_posts_get_by_id( $id ) : null;
	$slug     = $existing ? $existing['slug'] : sanitize_title( isset( $raw['slug'] ) && $raw['slug'] !== '' ? $raw['slug'] : $title );
	if ( $slug === '' ) {
		return new WP_Error( 'dte_blog_post', __( 'The title needs letters or numbers so the address can be built.', 'dogtrainingelite' ) );
	}

	$excerpt = wp_trim_words( wp_strip_all_tags( $body ), 40, '...' );
	$fields  = array(
		'slug'           => $slug,
		'location_slug'  => $place,
		'source_slug'    => $existing ? $existing['source_slug'] : $place,
		'title'          => $title,
		'excerpt'        => $excerpt,
		'body'           => $body,
		'post_date'      => $date,
		'canonical_mode' => $mode,
		'canonical_url'  => 'custom' === $mode ? $custom : '',
		'customized'     => 1,
	);

	$table = dte_blog_posts_table();
	$owner = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s AND location_slug = %s", $slug, $place ) );
	if ( $owner && $owner !== $id ) {
		return new WP_Error( 'dte_blog_post', __( 'That post is already on this place. Open the existing row to change it.', 'dogtrainingelite' ) );
	}

	if ( $id ) {
		$updated = $wpdb->update( $table, $fields, array( 'id' => $id ) );
		if ( false === $updated ) {
			return new WP_Error( 'dte_blog_post', __( 'The post could not be saved.', 'dogtrainingelite' ) );
		}
		return $id;
	}

	$max                  = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" );
	$fields['menu_order'] = $max + 1;
	$inserted             = $wpdb->insert( $table, $fields );
	if ( ! $inserted ) {
		return new WP_Error( 'dte_blog_post', __( 'The post could not be saved.', 'dogtrainingelite' ) );
	}

	$new_id = (int) $wpdb->insert_id;
	if ( $place === '' && $copy_all && function_exists( 'dte_get_locations' ) ) {
		$master = dte_blog_posts_get_by_id( $new_id );
		foreach ( dte_get_locations() as $location ) {
			dte_blog_posts_copy_onto( $master, $location );
		}
	}

	return $new_id;
}

/**
 * Remove the editable row. Cached page files are not deleted.
 *
 * @param int $id Row id.
 */
function dte_blog_posts_delete( $id ) {
	global $wpdb;

	$id = (int) $id;
	if ( $id < 1 ) {
		return;
	}

	$wpdb->delete( dte_blog_posts_table(), array( 'id' => $id ), array( '%d' ) );
}

/**
 * Read one stored article file into fields.
 *
 * @param string $html Full page HTML.
 * @return array<string, string>
 */
function dte_blog_posts_extract( $html ) {
	$title = '';
	if ( preg_match( '#<h3 class="heading\s*">\s*(.*?)\s*</h3>#is', $html, $match ) ) {
		$title = trim( wp_strip_all_tags( $match[1] ) );
	} elseif ( preg_match( '#<title>\s*(.*?)\s*</title>#is', $html, $match ) ) {
		$title = trim( wp_strip_all_tags( $match[1] ) );
	}

	$date = '';
	if ( preg_match( '#<h4 class="sub subheading[^"]*">\s*(.*?)\s*</h4>#is', $html, $match ) ) {
		$date = trim( wp_strip_all_tags( $match[1] ) );
	}

	$excerpt = '';
	if ( preg_match( '#<div class="details">\s*<p>\s*(.*?)\s*</p>#is', $html, $match ) ) {
		$excerpt = trim( wp_strip_all_tags( $match[1] ) );
	}

	$body  = '';
	$start = strpos( $html, 'wi-blog-long-post' );
	if ( false !== $start ) {
		$start = strrpos( substr( $html, 0, $start ), '<section' );
	}
	$end = false === $start ? false : strpos( $html, 'Back to All Posts', $start );
	if ( false !== $start && false !== $end ) {
		$end = strpos( $html, '</a>', $end );
		if ( false !== $end ) {
			$body = trim( substr( $html, $start, $end + 4 - $start ) );
		}
	}
	if ( $body === '' ) {
		$body = '<p>' . esc_html( $excerpt !== '' ? $excerpt : $title ) . '</p>';
	}

	$image = '';
	if ( preg_match( '#<img\b[^>]*\bsrc=(["\'])([^"\']+)\1#i', $body, $match ) ) {
		$image = $match[2];
	}

	return array(
		'title'   => $title,
		'date'    => $date,
		'excerpt' => $excerpt,
		'body'    => $body,
		'image'   => $image,
	);
}

/**
 * Load article files already saved under site/cache/blog.
 *
 * Existing rows are left unchanged, including edits.
 *
 * @return array{added:int,skipped:int}
 */
function dte_blog_posts_import_stored() {
	global $wpdb;

	dte_blog_posts_install();
	$root    = get_template_directory() . '/site/cache/blog';
	$added   = 0;
	$skipped = 0;
	$counts  = array();
	$table   = dte_blog_posts_table();

	if ( ! is_dir( $root ) ) {
		return array(
			'added'   => 0,
			'skipped' => 0,
		);
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 120 );
	}

	foreach ( scandir( $root ) as $dir ) {
		if ( $dir === '.' || $dir === '..' || ! is_dir( $root . '/' . $dir ) ) {
			continue;
		}
		$location_slug = $dir === 'national' ? '' : sanitize_title( $dir );
		if ( $location_slug !== '' && ! dte_blog_posts_location( $location_slug ) ) {
			continue;
		}
		$files = glob( $root . '/' . $dir . '/*.html' );
		if ( ! is_array( $files ) ) {
			continue;
		}
		foreach ( $files as $file ) {
			$name = basename( $file, '.html' );
			if ( strpos( $name, 'page-' ) === 0 || ! function_exists( 'dte_blog_slug_ok' ) || ! dte_blog_slug_ok( $name ) ) {
				continue;
			}
			$counts[ $name ] = isset( $counts[ $name ] ) ? $counts[ $name ] + 1 : 1;
			if ( dte_blog_posts_get( $name, $location_slug ) ) {
				++$skipped;
				continue;
			}
			$html = file_get_contents( $file );
			if ( ! is_string( $html ) || $html === '' ) {
				continue;
			}
			$fields = dte_blog_posts_extract( $html );
			if ( $fields['title'] === '' ) {
				$fields['title'] = ucwords( str_replace( '-', ' ', $name ) );
			}
			$max = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" );
			$ok  = $wpdb->insert(
				$table,
				array(
					'slug'           => $name,
					'location_slug'  => $location_slug,
					'source_slug'    => $location_slug === '' ? 'national' : $location_slug,
					'title'          => $fields['title'],
					'excerpt'        => $fields['excerpt'],
					'body'           => wp_kses_post( $fields['body'] ),
					'image'          => esc_url_raw( $fields['image'] ),
					'post_date'      => $fields['date'],
					'canonical_mode' => 'self',
					'customized'     => 0,
					'menu_order'     => $max + 1,
				)
			);
			if ( $ok ) {
				++$added;
			}
		}
	}

	foreach ( $counts as $slug => $count ) {
		if ( dte_blog_posts_get( $slug, '' ) ) {
			continue;
		}
		if ( $count < 2 && ! dte_blog_posts_get( $slug, '' ) ) {
			continue;
		}
		$source = dte_blog_posts_preferred_source( $slug );
		if ( ! $source ) {
			continue;
		}
		$max = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" );
		$ok  = $wpdb->insert(
			$table,
			array(
				'slug'           => $slug,
				'location_slug'  => '',
				'source_slug'    => $source['source_slug'],
				'title'          => $source['title'],
				'excerpt'        => $source['excerpt'],
				'body'           => $source['body'],
				'image'          => $source['image'],
				'post_date'      => $source['post_date'],
				'canonical_mode' => 'national',
				'customized'     => 0,
				'menu_order'     => $max + 1,
			)
		);
		if ( $ok ) {
			++$added;
		}
	}

	return array(
		'added'   => $added,
		'skipped' => $skipped,
	);
}

/**
 * A location copy to use as the shared story for an article.
 *
 * @param string $slug Article slug.
 * @return array<string, mixed>|null
 */
function dte_blog_posts_preferred_source( $slug ) {
	foreach ( array( 'phoenix', 'austin', 'mesa', 'boston' ) as $candidate ) {
		$row = dte_blog_posts_get( $slug, $candidate );
		if ( $row ) {
			return $row;
		}
	}

	global $wpdb;
	$table = dte_blog_posts_table();
	$row   = $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s AND location_slug <> '' ORDER BY location_slug ASC LIMIT 1", $slug ),
		ARRAY_A
	);

	return is_array( $row ) ? dte_blog_posts_shape( $row ) : null;
}

/**
 * Copy shared posts onto a location. Missing posts are added. Edited posts stay.
 *
 * @param array<string, mixed> $location    Location row.
 * @param bool                 $switch_list Use the assigned list on a brand-new location.
 * @return int Posts added.
 */
function dte_blog_posts_grant_location( $location, $switch_list = false ) {
	if ( ! is_array( $location ) ) {
		return 0;
	}

	dte_blog_posts_install();
	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' ) {
		return 0;
	}

	global $wpdb;
	$table   = dte_blog_posts_table();
	$masters = $wpdb->get_results( "SELECT * FROM {$table} WHERE location_slug = ''", ARRAY_A );
	$added   = 0;
	if ( is_array( $masters ) ) {
		foreach ( $masters as $master ) {
			if ( dte_blog_posts_copy_onto( dte_blog_posts_shape( $master ), $location ) ) {
				++$added;
			}
		}
	}

	if ( $switch_list && $added > 0 ) {
		$modes = dte_blog_list_modes();
		if ( ! isset( $modes[ $slug ] ) ) {
			dte_blog_list_mode_set( $slug, 'assigned' );
		}
	}

	return $added;
}

/**
 * Copy one shared post onto a location when that location does not have it yet.
 *
 * @param array<string, mixed> $master   Shared row.
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_blog_posts_copy_onto( $master, $location ) {
	global $wpdb;

	if ( ! is_array( $master ) || ! is_array( $location ) ) {
		return false;
	}
	$place = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $place === '' || dte_blog_posts_get( $master['slug'], $place ) ) {
		return false;
	}

	$table = dte_blog_posts_table();
	$max   = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" );

	return (bool) $wpdb->insert(
		$table,
		array(
			'slug'           => $master['slug'],
			'location_slug'  => $place,
			'source_slug'    => $master['source_slug'] !== '' ? $master['source_slug'] : 'national',
			'title'          => $master['title'],
			'excerpt'        => $master['excerpt'],
			'body'           => $master['body'],
			'image'          => $master['image'],
			'post_date'      => $master['post_date'],
			'canonical_mode' => 'self',
			'customized'     => 0,
			'menu_order'     => $max + 1,
		)
	);
}

/**
 * Saved choice for a location blog list.
 *
 * @return array<string, string>
 */
function dte_blog_list_modes() {
	$modes = get_option( 'dte_blog_list_modes', array() );

	return is_array( $modes ) ? $modes : array();
}

/**
 * Remember whether a location blog shows the mirrored list or the assigned posts.
 *
 * @param string $slug Location slug.
 * @param string $mode mirror or assigned.
 */
function dte_blog_list_mode_set( $slug, $mode ) {
	$modes          = dte_blog_list_modes();
	$modes[ $slug ] = $mode;
	update_option( 'dte_blog_list_modes', $modes, false );
}

/**
 * True when this location's blog page should list the posts chosen in admin.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_blog_location_list_is_assigned( $location ) {
	$slug = is_array( $location ) && function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' ) {
		return false;
	}
	if ( $slug === 'kansas-city' ) {
		return true;
	}
	$modes = dte_blog_list_modes();

	return isset( $modes[ $slug ] ) && $modes[ $slug ] === 'assigned';
}

/**
 * Post row for this request. A location copy wins over the shared post.
 *
 * @param array<string, mixed>|null $location Location row, or null for /blog.
 * @param string                    $slug     Article slug.
 * @return array<string, mixed>|null
 */
function dte_blog_posts_match( $location, $slug ) {
	$place = is_array( $location ) && function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $place !== '' ) {
		$row = dte_blog_posts_get( $slug, $place );
		if ( $row ) {
			return $row;
		}
	}

	return dte_blog_posts_get( $slug, '' );
}

/**
 * Public article when an edited copy, or a new location without a saved file, should be shown.
 *
 * An unedited post that already has a saved page file returns nothing, so that file stays.
 *
 * @param array<string, mixed>|null $location Location row.
 * @param string                    $slug     Article slug.
 * @param string                    $shell    Blog page HTML.
 * @return string
 */
function dte_blog_managed_document( $location, $slug, $shell ) {
	$row = dte_blog_posts_match( $location, $slug );
	if ( ! $row || $row['body'] === '' ) {
		return '';
	}

	$place = is_array( $location ) && function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : 'national';
	$cache = $place !== '' && function_exists( 'dte_blog_cache_read' ) ? dte_blog_cache_read( $place, $slug ) : '';
	if ( (int) $row['customized'] === 0 && $cache !== '' ) {
		return '';
	}
	if ( ! is_string( $shell ) || $shell === '' ) {
		return '';
	}

	return dte_blog_posts_fill( $shell, $row, $location );
}

/**
 * Put the stored story into the blog page shell.
 *
 * @param string                    $html     Page HTML.
 * @param array<string, mixed>      $row      Post row.
 * @param array<string, mixed>|null $location Location row.
 * @return string
 */
function dte_blog_posts_fill( $html, $row, $location ) {
	$title = dte_blog_posts_present_text( $row['title'], $row, $location );
	$body  = dte_blog_posts_present_text( $row['body'], $row, $location );
	$base  = dte_blog_posts_base( $location );
	$date  = ! empty( $row['post_date'] ) ? mysql2date( 'F j, Y', $row['post_date'] ) : '';
	$image = ! empty( $row['image'] ) ? $row['image'] : '';
	$excerpt = ! empty( $row['excerpt'] ) ? wp_strip_all_tags( $row['excerpt'] ) : '';

	if ( function_exists( 'dte_blog_apply_oak_single' ) ) {
		$html = dte_blog_apply_oak_single( $html, $title, $date, $excerpt, $image, $title, $body, home_url( $base ) );
	} else {
		$marker = strpos( $html, 'id="blog-posts"' );
		if ( false !== $marker ) {
			$open = strrpos( substr( $html, 0, $marker ), '<section' );
			$end  = false !== $open && function_exists( 'dte_matching_close' ) ? dte_matching_close( $html, $open, 'section' ) : false;
			if ( false !== $open && false !== $end ) {
				$html = substr( $html, 0, $open ) . $body . substr( $html, $end );
			}
		}
		$html = preg_replace( '#<title>.*?</title>#is', '<title>' . esc_html( $title ) . '</title>', $html, 1 );
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Swap a shared story onto the location being viewed.
 *
 * @param string                    $text     Title or article HTML.
 * @param array<string, mixed>      $row      Post row.
 * @param array<string, mixed>|null $location Location row.
 * @return string
 */
function dte_blog_posts_present_text( $text, $row, $location ) {
	if ( (int) $row['customized'] === 1 || ! is_array( $location ) ) {
		return $text;
	}

	$target = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	$source = isset( $row['source_slug'] ) ? (string) $row['source_slug'] : '';
	if ( $target !== '' && $source !== '' && $source !== 'national' && $source !== $target && function_exists( 'dte_blog_retarget_single' ) ) {
		return dte_blog_retarget_single( $text, $source, $location );
	}
	if ( function_exists( 'dte_blog_localize_single' ) ) {
		return dte_blog_localize_single( $text, $location );
	}

	return $text;
}

/**
 * Blog index path for a location or the national blog.
 *
 * @param array<string, mixed>|null $location Location row.
 * @return string
 */
function dte_blog_posts_base( $location ) {
	$slug = is_array( $location ) && function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';

	return $slug !== '' ? '/' . $slug . '/blog' : '/blog';
}

/**
 * Replace the mirrored blog list with the posts assigned to this location.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_blog_apply_assigned_list( $html, $location ) {
	$place = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $place === '' || ! function_exists( 'dte_div_open_before' ) || ! function_exists( 'dte_replace_div_inner_at' ) ) {
		return $html;
	}

	global $wpdb;
	$table = dte_blog_posts_table();
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE location_slug = %s ORDER BY menu_order ASC, title ASC", $place ), ARRAY_A );
	if ( empty( $rows ) ) {
		return $html;
	}
	if ( $place === 'kansas-city' ) {
		usort(
			$rows,
			function ( $a, $b ) {
				$ta = ! empty( $a['post_date'] ) ? (int) strtotime( (string) $a['post_date'] ) : 0;
				$tb = ! empty( $b['post_date'] ) ? (int) strtotime( (string) $b['post_date'] ) : 0;
				if ( $ta !== $tb ) {
					return $tb <=> $ta;
				}
				return (int) ( $a['menu_order'] ?? 0 ) <=> (int) ( $b['menu_order'] ?? 0 );
			}
		);
		$per_page    = function_exists( 'dte_blog_posts_per_page' ) ? max( 1, (int) dte_blog_posts_per_page() ) : 9;
		$total_pages = max( 1, (int) ceil( count( $rows ) / $per_page ) );
		$page        = function_exists( 'dte_blog_requested_page' ) ? min( $total_pages, max( 1, (int) dte_blog_requested_page() ) ) : 1;
		$rows        = array_slice( $rows, ( $page - 1 ) * $per_page, $per_page );
	}
	$cards = '';
	foreach ( (array) $rows as $row ) {
		$shaped = dte_blog_posts_shape( $row );
		$title  = esc_html( dte_blog_posts_present_text( $shaped['title'], $shaped, $location ) );
		$href   = esc_url( dte_blog_posts_base( $location ) . '?post=' . rawurlencode( $shaped['slug'] ) );
		$date   = esc_html( $shaped['post_date'] );
		$excerpt = esc_html( $shaped['excerpt'] );
		$image_url = $shaped['image'];
		if ( $image_url !== '' && function_exists( 'dte_blog_normalize_image_url' ) ) {
			$image_url = dte_blog_normalize_image_url( $image_url );
		}
		if ( $place === 'kansas-city' ) {
			$kc_fallbacks = array(
				'beach-vacation-with-your-dog'                              => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/camping.jpg',
				'keeping-your-dog-cool-this-summer'                         => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/summer-water.jpeg',
				'how-service-dogs-improve-the-lives-of-children-with-autism' => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-kids/dogs-kids-11.jpg',
				'training-a-bad-dog-real-solutions-for-behavior-struggles'  => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/naughty-dogs/dog-behaviorial-training-7.jpeg',
				'how-to-keep-your-dog-warm-outside-during-winter'           => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/winter-walk-safety.jpeg',
				'how-to-train-your-dog-for-holiday-visitors'                => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/holiday-puppy-training.jpg',
				'camping-with-your-canine-tips'                             => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/camping.jpg',
			);
			$is_broken = $image_url === '' || false !== stripos( $image_url, 'dog-training-202.jpg' ) || false !== stripos( $image_url, 'high-energy-dogs.jpg' );
			if ( $is_broken && isset( $kc_fallbacks[ $shaped['slug'] ] ) ) {
				$image_url = $kc_fallbacks[ $shaped['slug'] ];
			}
		}
		$image  = $image_url !== '' ? '<img alt="' . $title . '" src="' . esc_url( $image_url ) . '" />' : '';
		$cards .= '<div class="col-lg-4 col-md-6 col-12"> <div class="post"> <div class="img"> <picture> ' . $image . ' </picture> </div> <div class="details"> <div class="h6 title"> ' . $title . ' </div> <div class="date"> ' . $date . ' </div> <div class="short-post"> <p> ' . $excerpt . ' </p> </div> <div class="details-bottom"> <div class="read-more"> <a href="' . $href . '">Read More <i class="fa-solid fa-sharp fa-angle-right"></i></a> </div> </div> </div> </div> </div>';
	}

	$open = dte_div_open_before( $html, 'id="blog-posts"' );
	if ( false === $open ) {
		return $html;
	}

	$html = dte_replace_div_inner_at( $html, $open, $cards );
	if ( $place === 'kansas-city' && isset( $page, $total_pages ) && function_exists( 'dte_blog_pagination_html' ) ) {
		$pager_open = dte_div_open_before( $html, 'class="row wi-blog-pagination"' );
		if ( false !== $pager_open ) {
			$html = dte_replace_div_inner_at( $html, $pager_open, dte_blog_pagination_html( $page, $total_pages, '' ) );
		}
		// Unwrap #blog-posts + .wi-blog-pagination if trapped inside the hidden hero .form-col.
		$hero_pos  = strpos( $html, 'nv3-hero-primary-cluster' );
		$posts_pos = strpos( $html, 'id="blog-posts"' );
		if ( false !== $hero_pos && false !== $posts_pos && function_exists( 'dte_matching_close' ) ) {
			$hero_end = dte_matching_close( $html, (int) strrpos( substr( $html, 0, $hero_pos ), '<section' ), 'section' );
			if ( false !== $hero_end && $posts_pos < $hero_end ) {
				$posts_div_open = dte_div_open_before( $html, 'id="blog-posts"' );
				$posts_div_end  = false !== $posts_div_open ? dte_matching_close( $html, $posts_div_open, 'div' ) : false;
				$posts_div_html = ( false !== $posts_div_open && false !== $posts_div_end ) ? substr( $html, $posts_div_open, $posts_div_end - $posts_div_open ) : '';
				if ( $posts_div_html !== '' ) {
					$html = substr( $html, 0, $posts_div_open ) . substr( $html, $posts_div_end );
					$pager_div_open = dte_div_open_before( $html, 'class="row wi-blog-pagination"' );
					$pager_div_end  = false !== $pager_div_open ? dte_matching_close( $html, $pager_div_open, 'div' ) : false;
					$pager_div_html = '';
					if ( false !== $pager_div_open && false !== $pager_div_end ) {
						$pager_div_html = substr( $html, $pager_div_open, $pager_div_end - $pager_div_open );
						$html           = substr( $html, 0, $pager_div_open ) . substr( $html, $pager_div_end );
					}
					$hero_pos2 = strpos( $html, 'nv3-hero-primary-cluster' );
					$hero_end2 = false !== $hero_pos2 ? dte_matching_close( $html, (int) strrpos( substr( $html, 0, $hero_pos2 ), '<section' ), 'section' ) : false;
					if ( false !== $hero_end2 ) {
						$blog_section = '<section class="bump-up-lg pt-lg-0 pt-section" style="--bump-up-lg:5rem"><div class="container"><div class="row"><div class="col-12"><div class="well desktop-only-1 mobile-only- box-shadow" style="--background-color:var(--light);">' . $posts_div_html . $pager_div_html . '</div></div></div></div></section>';
						$html         = substr( $html, 0, $hero_end2 ) . $blog_section . substr( $html, $hero_end2 );
					}
				}
			}
		}
	}

	return $html;
}

/**
 * Canonical chosen for this article, when a managed row exists.
 *
 * @param string $path Request path.
 * @param string $slug Article slug.
 * @return string Empty when this request should keep its previous address.
 */
function dte_blog_managed_canonical_url( $path, $slug ) {
	$location = function_exists( 'dte_match_location_prefix' ) ? dte_match_location_prefix( $path ) : null;
	$row      = dte_blog_posts_match( $location ? $location['location'] : null, $slug );
	if ( ! $row || (int) $row['customized'] !== 1 ) {
		return '';
	}

	if ( $row['canonical_mode'] === 'custom' && $row['canonical_url'] !== '' ) {
		return dte_blog_posts_absolute_url( $row['canonical_url'] );
	}
	if ( $row['canonical_mode'] === 'national' ) {
		return add_query_arg( 'post', $row['slug'], home_url( '/blog' ) );
	}

	$base = $path === '/blog' || $path === '/' ? '/blog' : $path;

	return add_query_arg( 'post', $row['slug'], home_url( $base ) );
}

/**
 * Turn a stored address into a URL on this site.
 *
 * @param string $url Path or absolute URL.
 * @return string
 */
function dte_blog_posts_absolute_url( $url ) {
	$url = trim( $url );
	if ( preg_match( '#^https?://#i', $url ) ) {
		return $url;
	}

	return home_url( '/' . ltrim( $url, '/' ) );
}

/**
 * Sitemap addresses for posts whose search address was confirmed in admin.
 *
 * Unedited copies stay out of the sitemap, so the current public list does not grow on its own.
 *
 * @return array<string, string>
 */
function dte_blog_posts_sitemap_paths() {
	global $wpdb;

	dte_blog_posts_install();
	$table = dte_blog_posts_table();
	$rows  = $wpdb->get_results( "SELECT slug, location_slug, canonical_mode, canonical_url, customized FROM {$table}", ARRAY_A );
	$paths = array();
	if ( ! is_array( $rows ) ) {
		return $paths;
	}

	foreach ( $rows as $row ) {
		$include = (string) $row['location_slug'] === '' || (int) $row['customized'] === 1;
		if ( ! $include ) {
			continue;
		}
		$path = dte_blog_posts_public_path( $row );
		if ( $path !== '' ) {
			$paths[ $path ] = '';
		}
	}

	return $paths;
}

/**
 * Public path stored for a row's canonical choice.
 *
 * @param array<string, mixed> $row Post fields.
 * @return string
 */
function dte_blog_posts_public_path( $row ) {
	$mode = isset( $row['canonical_mode'] ) ? (string) $row['canonical_mode'] : 'self';
	$slug = isset( $row['slug'] ) ? (string) $row['slug'] : '';
	if ( $slug === '' ) {
		return '';
	}
	if ( 'national' === $mode || ( 'self' === $mode && (string) $row['location_slug'] === '' ) ) {
		return '/blog?post=' . rawurlencode( $slug );
	}
	if ( 'custom' === $mode ) {
		$url = isset( $row['canonical_url'] ) ? (string) $row['canonical_url'] : '';
		if ( $url === '' ) {
			return '';
		}
		$path = preg_match( '#^https?://#i', $url ) ? (string) wp_parse_url( $url, PHP_URL_PATH ) : $url;
		$query = preg_match( '#^https?://#i', $url ) ? (string) wp_parse_url( $url, PHP_URL_QUERY ) : '';
		if ( $path === '' ) {
			return '';
		}
		if ( $path[0] !== '/' ) {
			$path = '/' . $path;
		}
		return $query !== '' ? $path . '?' . $query : $path;
	}

	$place = isset( $row['location_slug'] ) ? (string) $row['location_slug'] : '';
	if ( $place === '' ) {
		return '/blog?post=' . rawurlencode( $slug );
	}

	return '/' . rawurlencode( $place ) . '/blog?post=' . rawurlencode( $slug );
}

/**
 * Download every live location blog page and store posts that are not already saved.
 *
 * An edited row is left alone. A saved article file is not downloaded again.
 *
 * @param string $only Location slug, national, or empty for every location.
 * @return array{locations:int,posts:int,saved:int,skipped:int}
 */
function dte_blog_posts_fetch_live( $only = '' ) {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 0 );
	}

	$places = array();
	$only   = $only === 'shared' ? '' : sanitize_title( $only );
	if ( $only === '' || $only === 'national' ) {
		$places['national'] = '';
	}
	if ( function_exists( 'dte_get_locations' ) && $only !== 'national' ) {
		foreach ( dte_get_locations() as $location ) {
			$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
			if ( $slug === '' ) {
				continue;
			}
			if ( $only !== '' && $slug !== $only ) {
				continue;
			}
			$places[ $slug ] = $slug;
		}
	}

	$saved   = 0;
	$skipped = 0;
	$posts   = 0;
	foreach ( $places as $cache_slug => $db_slug ) {
		$slugs  = dte_blog_live_collect( $cache_slug );
		$posts += count( $slugs );
		dte_blog_live_log( $cache_slug . ' list ' . count( $slugs ) );
		$result  = dte_blog_live_save_articles( $cache_slug, $db_slug, $slugs );
		$saved  += $result['saved'];
		$skipped += $result['skipped'];
	}

	if ( $only === '' ) {
		dte_blog_posts_ensure_shared_templates();
	}

	return array(
		'locations' => count( $places ),
		'posts'     => $posts,
		'saved'     => $saved,
		'skipped'   => $skipped,
	);
}

/**
 * Article slugs listed on a live location blog.
 *
 * @param string $cache_slug Location slug or national.
 * @return string[]
 */
function dte_blog_live_collect( $cache_slug ) {
	$first_html = dte_blog_live_get( dte_blog_live_archive_url( $cache_slug, 1 ) );
	$first      = dte_blog_live_slugs( $first_html );
	if ( ! $first ) {
		return array();
	}

	$urls = array();
	for ( $page = 2; $page <= 12; $page++ ) {
		$urls[ $page ] = dte_blog_live_archive_url( $cache_slug, $page );
	}
	$pages = dte_blog_live_multi( $urls );
	$all   = $first;
	$seen  = array_fill_keys( $first, true );
	for ( $page = 2; $page <= 12; $page++ ) {
		$slugs = dte_blog_live_slugs( isset( $pages[ $page ] ) ? $pages[ $page ] : '' );
		if ( ! $slugs || dte_blog_live_same( $slugs, $first ) ) {
			$slugs = dte_blog_live_slugs( dte_blog_live_get( dte_blog_live_archive_url( $cache_slug, $page ) ) );
		}
		if ( ! $slugs || dte_blog_live_same( $slugs, $first ) ) {
			break;
		}
		foreach ( $slugs as $slug ) {
			if ( isset( $seen[ $slug ] ) ) {
				continue;
			}
			$seen[ $slug ] = true;
			$all[]         = $slug;
		}
	}

	return $all;
}

/**
 * Save live article HTML and a matching editable row.
 *
 * @param string   $cache_slug Cache folder.
 * @param string   $db_slug    Empty for the national blog.
 * @param string[] $slugs      Article slugs.
 * @return array{saved:int,skipped:int}
 */
function dte_blog_live_save_articles( $cache_slug, $db_slug, $slugs ) {
	$saved   = 0;
	$skipped = 0;
	$need    = array();
	foreach ( $slugs as $slug ) {
		$cached = function_exists( 'dte_blog_cache_read' ) ? dte_blog_cache_read( $cache_slug, $slug ) : '';
		if ( $cached !== '' ) {
			dte_blog_posts_remember_html( $db_slug, $slug, $cached );
			++$skipped;
			continue;
		}
		$need[] = $slug;
	}

	foreach ( array_chunk( $need, 8 ) as $batch ) {
		$urls = array();
		foreach ( $batch as $slug ) {
			$urls[ $slug ] = dte_blog_live_article_url( $cache_slug, $slug );
		}
		$bodies = dte_blog_live_multi( $urls );
		foreach ( $batch as $slug ) {
			$html = isset( $bodies[ $slug ] ) ? $bodies[ $slug ] : '';
			if ( ! is_string( $html ) || strpos( $html, 'wi-blog-long-post' ) === false ) {
				dte_blog_live_log( 'miss ' . $cache_slug . ' ' . $slug );
				continue;
			}
			if ( function_exists( 'dte_blog_cache_write' ) ) {
				dte_blog_cache_write( $cache_slug, $slug, $html );
			}
			dte_blog_posts_remember_html( $db_slug, $slug, $html );
			++$saved;
		}
		dte_blog_live_log( $cache_slug . ' saved ' . $saved . ' skipped ' . $skipped );
	}

	return array(
		'saved'   => $saved,
		'skipped' => $skipped,
	);
}

/**
 * Insert or refresh the editable copy. Edited rows are not replaced.
 *
 * @param string $db_slug Location slug, or empty for national.
 * @param string $slug    Article slug.
 * @param string $html    Full article HTML.
 */
function dte_blog_posts_remember_html( $db_slug, $slug, $html ) {
	global $wpdb;

	$existing = dte_blog_posts_get( $slug, $db_slug );
	if ( $existing && (int) $existing['customized'] === 1 ) {
		return;
	}

	$fields = dte_blog_posts_extract( $html );
	if ( $fields['title'] === '' ) {
		$fields['title'] = ucwords( str_replace( '-', ' ', $slug ) );
	}
	$data = array(
		'title'     => $fields['title'],
		'excerpt'   => $fields['excerpt'],
		'body'      => wp_kses_post( $fields['body'] ),
		'image'     => esc_url_raw( $fields['image'] ),
		'post_date' => $fields['date'],
	);
	$table = dte_blog_posts_table();
	if ( $existing ) {
		$wpdb->update( $table, $data, array( 'id' => $existing['id'] ) );
		return;
	}

	$max = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" );
	$wpdb->insert(
		$table,
		array_merge(
			$data,
			array(
				'slug'           => $slug,
				'location_slug'  => $db_slug,
				'source_slug'    => $db_slug === '' ? 'national' : $db_slug,
				'canonical_mode' => $db_slug === '' ? 'national' : 'self',
				'customized'     => 0,
				'menu_order'     => $max + 1,
			)
		)
	);
}

/**
 * One shared template for every article that appears in more than one location.
 */
function dte_blog_posts_ensure_shared_templates() {
	global $wpdb;

	$table = dte_blog_posts_table();
	$slugs = $wpdb->get_col( "SELECT slug FROM {$table} WHERE location_slug <> '' GROUP BY slug HAVING COUNT(*) >= 2" );
	if ( ! is_array( $slugs ) ) {
		return;
	}
	foreach ( $slugs as $slug ) {
		if ( dte_blog_posts_get( $slug, '' ) ) {
			continue;
		}
		$source = dte_blog_posts_preferred_source( $slug );
		if ( ! $source ) {
			continue;
		}
		$max = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" );
		$wpdb->insert(
			$table,
			array(
				'slug'           => $slug,
				'location_slug'  => '',
				'source_slug'    => $source['source_slug'],
				'title'          => $source['title'],
				'excerpt'        => $source['excerpt'],
				'body'           => $source['body'],
				'image'          => $source['image'],
				'post_date'      => $source['post_date'],
				'canonical_mode' => 'national',
				'customized'     => 0,
				'menu_order'     => $max + 1,
			)
		);
	}
}

/**
 * Live archive URL.
 *
 * @param string $cache_slug Location slug or national.
 * @param int    $page       Page number.
 * @return string
 */
function dte_blog_live_archive_url( $cache_slug, $page ) {
	$path = $cache_slug === 'national' ? 'blog' : rawurlencode( $cache_slug ) . '/blog';

	return 'https://dogtrainingelite.com/' . $path . '?nonitro=1&p=' . (int) $page;
}

/**
 * Live article URL. The national blog has no /national prefix.
 *
 * @param string $cache_slug Location slug or national.
 * @param string $slug       Article slug.
 * @return string
 */
function dte_blog_live_article_url( $cache_slug, $slug ) {
	$path = $cache_slug === 'national' ? 'blog' : rawurlencode( $cache_slug ) . '/blog';

	return 'https://dogtrainingelite.com/' . $path . '?nonitro=1&post=' . rawurlencode( $slug );
}

/**
 * Article slugs linked from one archive page.
 *
 * @param string $html Page HTML.
 * @return string[]
 */
function dte_blog_live_slugs( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return array();
	}
	preg_match_all( '/[?&]post=([a-z0-9-]{1,200})/', $html, $matches );
	$slugs = array();
	foreach ( $matches[1] as $slug ) {
		if ( function_exists( 'dte_blog_slug_ok' ) && ! dte_blog_slug_ok( $slug ) ) {
			continue;
		}
		$slugs[ $slug ] = $slug;
	}

	return array_values( $slugs );
}

/**
 * True when two archive pages list the same articles.
 *
 * @param string[] $left  Slugs.
 * @param string[] $right Slugs.
 * @return bool
 */
function dte_blog_live_same( $left, $right ) {
	sort( $left );
	sort( $right );

	return $left === $right;
}

/**
 * Download one URL.
 *
 * @param string $url URL.
 * @return string
 */
function dte_blog_live_get( $url ) {
	$found = dte_blog_live_multi( array( $url ) );

	return isset( $found[0] ) ? $found[0] : '';
}

/**
 * Download several URLs at once.
 *
 * @param array<int|string, string> $urls Keyed URLs.
 * @return array<int|string, string>
 */
function dte_blog_live_multi( $urls ) {
	if ( ! $urls || ! function_exists( 'curl_multi_init' ) ) {
		return array();
	}

	$multi   = curl_multi_init();
	$handles = array();
	foreach ( $urls as $key => $url ) {
		$ch = curl_init( $url );
		curl_setopt_array(
			$ch,
			array(
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_TIMEOUT        => 40,
				CURLOPT_CONNECTTIMEOUT => 15,
				CURLOPT_USERAGENT      => 'Mozilla/5.0',
				CURLOPT_ENCODING       => '',
			)
		);
		curl_multi_add_handle( $multi, $ch );
		$handles[ (string) $key ] = $ch;
	}

	do {
		$status = curl_multi_exec( $multi, $running );
	} while ( CURLM_CALL_MULTI_PERFORM === $status );

	while ( $running && CURLM_OK === $status ) {
		if ( curl_multi_select( $multi, 1.0 ) === -1 ) {
			usleep( 100000 );
		}
		do {
			$status = curl_multi_exec( $multi, $running );
		} while ( CURLM_CALL_MULTI_PERFORM === $status );
	}

	$out = array();
	foreach ( $handles as $key => $ch ) {
		$code = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$body = curl_multi_getcontent( $ch );
		$out[ $key ] = ( $code >= 200 && $code < 300 && is_string( $body ) ) ? $body : '';
		curl_multi_remove_handle( $multi, $ch );
		curl_close( $ch );
	}
	curl_multi_close( $multi );

	return $out;
}

/**
 * Progress line for the live fetch.
 *
 * @param string $line Message.
 */
function dte_blog_live_log( $line ) {
	$line = gmdate( 'c' ) . ' ' . $line . PHP_EOL;
	$file = get_template_directory() . '/site/cache/blog/_fetch-log.txt';
	file_put_contents( $file, $line, FILE_APPEND );
	if ( defined( 'WP_CLI' ) || ( PHP_SAPI === 'cli' ) ) {
		echo $line;
	}
}
