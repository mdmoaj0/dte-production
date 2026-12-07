<?php
/**
 * Gallery photos, Instagram tiles, and their Management screens.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_GALLERY_DB = '1';

add_action( 'init', 'dte_gallery_install' );
add_action( 'admin_menu', 'dte_gallery_admin_menu' );
add_action( 'admin_enqueue_scripts', 'dte_gallery_admin_assets' );
add_action( 'wp_ajax_dte_gallery', 'dte_gallery_ajax' );
add_action( 'wp_ajax_dte_instagram', 'dte_instagram_ajax' );

/**
 * Gallery table.
 *
 * @return string
 */
function dte_gallery_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_gallery';
}

/**
 * Instagram table.
 *
 * @return string
 */
function dte_instagram_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_instagram';
}

/**
 * Create both tables and load the current photos the first time they are empty.
 */
function dte_gallery_install() {
	if ( get_option( 'dte_gallery_db_version' ) === DTE_GALLERY_DB && get_option( 'dte_gallery_seeded' ) ) {
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset = $wpdb->get_charset_collate();
	$gallery = dte_gallery_table();
	$instagram = dte_instagram_table();
	dbDelta(
		"CREATE TABLE {$gallery} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			image varchar(500) NOT NULL DEFAULT '',
			alt text NOT NULL,
			placement varchar(20) NOT NULL DEFAULT 'gallery',
			menu_order int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY placement (placement),
			KEY menu_order (menu_order)
		) {$charset};"
	);
	dbDelta(
		"CREATE TABLE {$instagram} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			image varchar(500) NOT NULL DEFAULT '',
			alt text NOT NULL,
			url varchar(500) NOT NULL DEFAULT '',
			menu_order int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY menu_order (menu_order)
		) {$charset};"
	);
	update_option( 'dte_gallery_db_version', DTE_GALLERY_DB );

	if ( get_option( 'dte_gallery_seeded' ) ) {
		return;
	}

	$highlight = get_template_directory() . '/template-parts/about/photo-gallery.php';
	if ( 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$gallery}" ) && is_readable( $highlight ) ) {
		$html = file_get_contents( $highlight );
		dte_gallery_import_rows( dte_gallery_extract_highlight( is_string( $html ) ? $html : '' ) );
	}
	if ( 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$gallery} WHERE placement = %s", 'gallery' ) ) ) {
		dte_gallery_import_rows( dte_records_read_csv( get_template_directory() . '/gallery.csv' ) );
	}
	if ( 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$instagram}" ) ) {
		dte_instagram_import_rows( dte_records_read_csv( get_template_directory() . '/instagram.csv' ) );
	}

	update_option( 'dte_gallery_seeded', 1 );
}

/**
 * Read the five highlight photos used across the site.
 *
 * @param string $html Highlight section HTML.
 * @return array<int, array<string, string>>
 */
function dte_gallery_extract_highlight( $html ) {
	$rows = array();
	if ( ! preg_match_all( '#<div class="item item-\d+">(.*?)</div>\s*(?=<div class="item |</div>\s*</div>\s*</div>)#s', (string) $html, $items ) ) {
		return $rows;
	}
	foreach ( $items[1] as $item ) {
		$image = '';
		$alt   = '';
		if ( preg_match( '#type="image/jpeg" nitro-lazy-srcset="([^"]+)"#', $item, $photo ) ) {
			$image = trim( $photo[1] );
		}
		if ( preg_match( '#<img\b[^>]*\balt="([^"]*)"#', $item, $alt_match ) ) {
			$alt = html_entity_decode( $alt_match[1], ENT_QUOTES, 'UTF-8' );
		}
		if ( '' === $image ) {
			continue;
		}
		$rows[] = array(
			'image'     => $image,
			'alt'       => $alt,
			'placement' => 'highlight',
		);
	}

	return $rows;
}

/**
 * Read the gallery page photos and Instagram tiles.
 *
 * @param string $html Gallery page HTML.
 * @return array{gallery:array<int, array<string, string>>,instagram:array<int, array<string, string>>}
 */
function dte_gallery_extract_page( $html ) {
	$photos = array();
	$posts  = array();
	$at     = strpos( (string) $html, 'id="gallery-photos"' );
	$open   = false === $at ? false : strpos( $html, '<div class="gallery">', $at );
	if ( false !== $open && function_exists( 'dte_html_div_span' ) ) {
		$span = dte_html_div_span( $html, $open );
		$inner = $span ? substr( $html, $span[0], $span[1] - $span[0] ) : '';
		if ( preg_match_all( '#<a href="([^"]+)" data-fancybox="images" class="item">(.*?)</a>#s', $inner, $items, PREG_SET_ORDER ) ) {
			foreach ( $items as $item ) {
				$alt = '';
				if ( preg_match( '#<img\b[^>]*\balt="([^"]*)"#', $item[2], $alt_match ) ) {
					$alt = html_entity_decode( $alt_match[1], ENT_QUOTES, 'UTF-8' );
				}
				$photos[] = array(
					'image'     => trim( html_entity_decode( $item[1], ENT_QUOTES, 'UTF-8' ) ),
					'alt'       => $alt,
					'placement' => 'gallery',
				);
			}
		}
	}

	$ig = strpos( (string) $html, 'wi-instagram-tiles-1' );
	if ( false !== $ig && function_exists( 'dte_html_div_span' ) ) {
		$start = strrpos( substr( $html, 0, $ig ), '<div' );
		$span  = false === $start ? null : dte_html_div_span( $html, $start );
		$inner = $span ? substr( $html, $span[0], $span[1] - $span[0] ) : substr( $html, $ig, 20000 );
		if ( preg_match_all( '#<a class="post" href="([^"]+)"[^>]*>\s*<img\b([^>]*)>#s', $inner, $tiles, PREG_SET_ORDER ) ) {
			foreach ( $tiles as $tile ) {
				$alt   = '';
				$image = '';
				if ( preg_match( '#\balt="([^"]*)"#', $tile[2], $alt_match ) ) {
					$alt = html_entity_decode( $alt_match[1], ENT_QUOTES, 'UTF-8' );
				}
				if ( preg_match( '#\bnitro-lazy-src="([^"]+)"#', $tile[2], $src ) || preg_match( '#\bsrc="(https?://[^"]+)"#', $tile[2], $src ) ) {
					$image = trim( html_entity_decode( $src[1], ENT_QUOTES, 'UTF-8' ) );
				}
				if ( '' === $image ) {
					continue;
				}
				$posts[] = array(
					'image' => $image,
					'alt'   => $alt,
					'url'   => trim( html_entity_decode( $tile[1], ENT_QUOTES, 'UTF-8' ) ),
				);
			}
		}
	}

	return array(
		'gallery'   => $photos,
		'instagram' => $posts,
	);
}

/**
 * Gallery and Instagram items under Management.
 */
function dte_gallery_admin_menu() {
	add_submenu_page(
		'dte-locations',
		__( 'Gallery', 'dogtrainingelite' ),
		__( 'Gallery', 'dogtrainingelite' ),
		'manage_options',
		'dte-gallery',
		'dte_gallery_admin_page'
	);
	add_submenu_page(
		'dte-locations',
		__( 'Instagram', 'dogtrainingelite' ),
		__( 'Instagram', 'dogtrainingelite' ),
		'manage_options',
		'dte-instagram',
		'dte_instagram_admin_page'
	);
}

/**
 * Assets for both media screens.
 *
 * @param string $hook Current admin hook.
 */
function dte_gallery_admin_assets( $hook ) {
	if ( 'management_page_dte-gallery' === $hook ) {
		dte_records_enqueue(
			$hook,
			'dte-gallery',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'dte_gallery' ),
				'action'         => 'dte_gallery',
				'items'          => dte_get_gallery(),
				'noun'           => 'photo',
				'nouns'          => 'photos',
				'addLabel'       => __( 'Add photo', 'dogtrainingelite' ),
				'editLabel'      => __( 'Edit photo', 'dogtrainingelite' ),
				'filename'       => 'gallery.csv',
				'requiredColumn' => 'image',
				'search'         => array( 'alt', 'image', 'placement', 'placement_label' ),
				'csv'            => array( 'image', 'alt', 'placement' ),
				'columns'        => array(
					array( 'key' => 'image', 'label' => 'Photo', 'image' => true ),
					array( 'key' => 'alt', 'label' => 'Description', 'excerpt' => true ),
					array( 'key' => 'placement_label', 'label' => 'Shows on' ),
				),
				'fields'         => array(
					array( 'key' => 'image', 'label' => 'Photo', 'type' => 'image' ),
					array( 'key' => 'alt', 'label' => 'Description', 'type' => 'text' ),
					array(
						'key'     => 'placement',
						'label'   => 'Shows on',
						'type'    => 'select',
						'value'   => 'gallery',
						'options' => array(
							'gallery'   => 'Gallery page',
							'highlight' => 'Highlight strip',
						),
					),
				),
			)
		);
	}

	if ( 'management_page_dte-instagram' === $hook ) {
		dte_records_enqueue(
			$hook,
			'dte-instagram',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'dte_instagram' ),
				'action'         => 'dte_instagram',
				'items'          => dte_get_instagram(),
				'noun'           => 'post',
				'nouns'          => 'posts',
				'addLabel'       => __( 'Add post', 'dogtrainingelite' ),
				'editLabel'      => __( 'Edit post', 'dogtrainingelite' ),
				'filename'       => 'instagram.csv',
				'requiredColumn' => 'url',
				'search'         => array( 'alt', 'url', 'image' ),
				'csv'            => array( 'image', 'alt', 'url' ),
				'columns'        => array(
					array( 'key' => 'image', 'label' => 'Photo', 'image' => true ),
					array( 'key' => 'alt', 'label' => 'Caption', 'excerpt' => true ),
					array( 'key' => 'url', 'label' => 'Link' ),
				),
				'fields'         => array(
					array( 'key' => 'image', 'label' => 'Photo', 'type' => 'image' ),
					array( 'key' => 'alt', 'label' => 'Caption', 'type' => 'text' ),
					array( 'key' => 'url', 'label' => 'Instagram link', 'type' => 'url' ),
				),
			)
		);
	}
}

/**
 * Gallery screen.
 */
function dte_gallery_admin_page() {
	dte_records_screen(
		array(
			'title'        => __( 'Gallery', 'dogtrainingelite' ),
			'lead'         => __( 'Photos for the gallery page and the highlight strip used across the site.', 'dogtrainingelite' ),
			'add'          => __( 'Add photo', 'dogtrainingelite' ),
			'csv_help'     => __( 'Columns: image, alt, placement. Placement is gallery or highlight. A matching image and placement updates that photo.', 'dogtrainingelite' ),
			'search'       => __( 'Search by description or placement', 'dogtrainingelite' ),
			'search_label' => __( 'Search photos', 'dogtrainingelite' ),
			'select_all'   => __( 'Select all photos', 'dogtrainingelite' ),
			'empty'        => __( 'No photos yet. Add one, or drop in a CSV.', 'dogtrainingelite' ),
			'columns'      => array(
				array( 'label' => __( 'Photo', 'dogtrainingelite' ) ),
				array( 'label' => __( 'Description', 'dogtrainingelite' ) ),
				array( 'label' => __( 'Shows on', 'dogtrainingelite' ) ),
			),
			'fields'       => array(
				array( 'key' => 'image', 'label' => __( 'Photo', 'dogtrainingelite' ), 'type' => 'image' ),
				array( 'key' => 'alt', 'label' => __( 'Description', 'dogtrainingelite' ), 'type' => 'text' ),
				array(
					'key'     => 'placement',
					'label'   => __( 'Shows on', 'dogtrainingelite' ),
					'type'    => 'select',
					'options' => array(
						'gallery'   => __( 'Gallery page', 'dogtrainingelite' ),
						'highlight' => __( 'Highlight strip', 'dogtrainingelite' ),
					),
				),
			),
		)
	);
}

/**
 * Instagram screen.
 */
function dte_instagram_admin_page() {
	dte_records_screen(
		array(
			'title'        => __( 'Instagram', 'dogtrainingelite' ),
			'lead'         => __( 'Tiles in the Find Us On Instagram row.', 'dogtrainingelite' ),
			'add'          => __( 'Add post', 'dogtrainingelite' ),
			'csv_help'     => __( 'Columns: image, alt, url. A matching url updates that post.', 'dogtrainingelite' ),
			'search'       => __( 'Search by caption or link', 'dogtrainingelite' ),
			'search_label' => __( 'Search posts', 'dogtrainingelite' ),
			'select_all'   => __( 'Select all posts', 'dogtrainingelite' ),
			'empty'        => __( 'No posts yet. Add one, or drop in a CSV.', 'dogtrainingelite' ),
			'columns'      => array(
				array( 'label' => __( 'Photo', 'dogtrainingelite' ) ),
				array( 'label' => __( 'Caption', 'dogtrainingelite' ) ),
				array( 'label' => __( 'Link', 'dogtrainingelite' ) ),
			),
			'fields'       => array(
				array( 'key' => 'image', 'label' => __( 'Photo', 'dogtrainingelite' ), 'type' => 'image' ),
				array( 'key' => 'alt', 'label' => __( 'Caption', 'dogtrainingelite' ), 'type' => 'text' ),
				array( 'key' => 'url', 'label' => __( 'Instagram link', 'dogtrainingelite' ), 'type' => 'url', 'required' => true ),
			),
		)
	);
}

/**
 * Gallery ajax.
 */
function dte_gallery_ajax() {
	dte_records_ajax( 'dte_gallery', 'dte_get_gallery', 'dte_gallery_save', 'dte_gallery_delete_ids', 'dte_gallery_import_rows' );
}

/**
 * Instagram ajax.
 */
function dte_instagram_ajax() {
	dte_records_ajax( 'dte_instagram', 'dte_get_instagram', 'dte_instagram_save', 'dte_instagram_delete_ids', 'dte_instagram_import_rows' );
}

/**
 * Gallery photos in display order.
 *
 * @param string $placement Optional gallery or highlight filter.
 * @return array<int, array<string, mixed>>
 */
function dte_get_gallery( $placement = '' ) {
	global $wpdb;

	$table = dte_gallery_table();
	if ( '' !== $placement ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE placement = %s ORDER BY menu_order ASC, id ASC", $placement ), ARRAY_A );
	} else {
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY menu_order ASC, id ASC", ARRAY_A );
	}
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$items = array();
	foreach ( $rows as $row ) {
		$placement = (string) $row['placement'];
		$items[]   = array(
			'id'              => (int) $row['id'],
			'image'           => (string) $row['image'],
			'alt'             => (string) $row['alt'],
			'placement'       => $placement,
			'placement_label' => 'highlight' === $placement ? 'Highlight strip' : 'Gallery page',
		);
	}

	return $items;
}

/**
 * Instagram posts in display order.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_get_instagram() {
	global $wpdb;

	$rows = $wpdb->get_results( 'SELECT * FROM ' . dte_instagram_table() . ' ORDER BY menu_order ASC, id ASC', ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$items = array();
	foreach ( $rows as $row ) {
		$items[] = array(
			'id'    => (int) $row['id'],
			'image' => (string) $row['image'],
			'alt'   => (string) $row['alt'],
			'url'   => (string) $row['url'],
		);
	}

	return $items;
}

/**
 * Validate one gallery photo.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return array<string, string>|WP_Error
 */
function dte_gallery_sanitize( $raw ) {
	$image = isset( $raw['image'] ) ? esc_url_raw( trim( (string) $raw['image'] ) ) : '';
	if ( '' === $image ) {
		return new WP_Error( 'dte_gallery_image', __( 'Choose a photo.', 'dogtrainingelite' ) );
	}
	$placement = isset( $raw['placement'] ) ? sanitize_key( (string) $raw['placement'] ) : 'gallery';
	if ( ! in_array( $placement, array( 'gallery', 'highlight' ), true ) ) {
		$placement = 'gallery';
	}

	return array(
		'image'     => $image,
		'alt'       => isset( $raw['alt'] ) ? sanitize_text_field( (string) $raw['alt'] ) : '',
		'placement' => $placement,
	);
}

/**
 * Validate one Instagram post.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return array<string, string>|WP_Error
 */
function dte_instagram_sanitize( $raw ) {
	$url = isset( $raw['url'] ) ? esc_url_raw( trim( (string) $raw['url'] ) ) : '';
	if ( '' === $url ) {
		return new WP_Error( 'dte_instagram_url', __( 'Enter the Instagram link.', 'dogtrainingelite' ) );
	}

	return array(
		'image' => isset( $raw['image'] ) ? esc_url_raw( trim( (string) $raw['image'] ) ) : '',
		'alt'   => isset( $raw['alt'] ) ? sanitize_text_field( (string) $raw['alt'] ) : '',
		'url'   => $url,
	);
}

/**
 * Insert or update one photo.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return int|WP_Error
 */
function dte_gallery_save( $raw ) {
	$clean = dte_gallery_sanitize( $raw );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	return dte_media_save_row( dte_gallery_table(), isset( $raw['id'] ) ? (int) $raw['id'] : 0, $clean, array( '%s', '%s', '%s' ) );
}

/**
 * Insert or update one Instagram post.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return int|WP_Error
 */
function dte_instagram_save( $raw ) {
	$clean = dte_instagram_sanitize( $raw );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	return dte_media_save_row( dte_instagram_table(), isset( $raw['id'] ) ? (int) $raw['id'] : 0, $clean, array( '%s', '%s', '%s' ) );
}

/**
 * Save a media row.
 *
 * @param string             $table Table name.
 * @param int                $id Existing id.
 * @param array<string, string> $data Columns.
 * @param array<int, string> $format Formats without menu order.
 * @return int
 */
function dte_media_save_row( $table, $id, $data, $format ) {
	global $wpdb;

	if ( $id > 0 ) {
		$wpdb->update( $table, $data, array( 'id' => $id ), $format, array( '%d' ) );
		return $id;
	}

	$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
	$wpdb->insert( $table, $data, array_merge( $format, array( '%d' ) ) );

	return (int) $wpdb->insert_id;
}

/**
 * Remove gallery photos.
 *
 * @param array<int, int> $ids Row ids.
 * @param bool            $all Delete every row.
 * @return int
 */
function dte_gallery_delete_ids( $ids, $all = false ) {
	return dte_media_delete_ids( dte_gallery_table(), $ids, $all );
}

/**
 * Remove Instagram posts.
 *
 * @param array<int, int> $ids Row ids.
 * @param bool            $all Delete every row.
 * @return int
 */
function dte_instagram_delete_ids( $ids, $all = false ) {
	return dte_media_delete_ids( dte_instagram_table(), $ids, $all );
}

/**
 * Delete rows from a media table.
 *
 * @param string          $table Table name.
 * @param array<int, int> $ids Row ids.
 * @param bool            $all Delete every row.
 * @return int
 */
function dte_media_delete_ids( $table, $ids, $all ) {
	global $wpdb;

	if ( $all ) {
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		$wpdb->query( "DELETE FROM {$table}" );
		return $count;
	}

	$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
	if ( ! $ids ) {
		return 0;
	}

	$in = implode( ',', $ids );
	return (int) $wpdb->query( "DELETE FROM {$table} WHERE id IN ({$in})" );
}

/**
 * Import gallery CSV rows. A matching image and placement updates that photo.
 *
 * @param array<int, array<string, mixed>> $rows Rows.
 * @return array{added:int,updated:int}
 */
function dte_gallery_import_rows( $rows ) {
	global $wpdb;

	$added  = 0;
	$updated = 0;
	$table  = dte_gallery_table();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$clean = dte_gallery_sanitize( $row );
		if ( is_wp_error( $clean ) ) {
			continue;
		}
		$match = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE image = %s AND placement = %s LIMIT 1",
				$clean['image'],
				$clean['placement']
			)
		);
		if ( $match ) {
			$wpdb->update( $table, $clean, array( 'id' => $match ), array( '%s', '%s', '%s' ), array( '%d' ) );
			++$updated;
			continue;
		}
		$clean['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
		$wpdb->insert( $table, $clean, array( '%s', '%s', '%s', '%d' ) );
		++$added;
	}

	return array(
		'added'   => $added,
		'updated' => $updated,
	);
}

/**
 * Import Instagram CSV rows. A matching url updates that post.
 *
 * @param array<int, array<string, mixed>> $rows Rows.
 * @return array{added:int,updated:int}
 */
function dte_instagram_import_rows( $rows ) {
	global $wpdb;

	$added   = 0;
	$updated = 0;
	$table   = dte_instagram_table();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$clean = dte_instagram_sanitize( $row );
		if ( is_wp_error( $clean ) ) {
			continue;
		}
		$match = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE url = %s LIMIT 1", $clean['url'] ) );
		if ( $match ) {
			$wpdb->update( $table, $clean, array( 'id' => $match ), array( '%s', '%s', '%s' ), array( '%d' ) );
			++$updated;
			continue;
		}
		$clean['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
		$wpdb->insert( $table, $clean, array( '%s', '%s', '%s', '%d' ) );
		++$added;
	}

	return array(
		'added'   => $added,
		'updated' => $updated,
	);
}

/**
 * One picture used by gallery cards.
 *
 * @param string $image Jpeg or png URL.
 * @param string $alt Alt text.
 * @return string
 */
function dte_gallery_picture_html( $image, $alt ) {
	$photo = esc_url( $image );
	$webp  = function_exists( 'dte_team_webp_from_photo' ) ? esc_url( dte_team_webp_from_photo( $image ) ) : '';
	$html  = '';
	if ( '' !== $webp ) {
		$html .= '<source type="image/webp" srcset="' . $webp . '" /> ';
	}
	$html .= '<source type="image/jpeg" srcset="' . $photo . '" /> ';
	$html .= '<img alt="' . esc_attr( $alt ) . '" src="' . $photo . '" />';

	return $html;
}

/**
 * Replace the gallery page grid and the highlight strips.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_apply_gallery_frontend( $html ) {
	if ( false !== strpos( $html, 'id="gallery-photos"' ) && function_exists( 'dte_html_div_span' ) ) {
		$section = strpos( $html, 'id="gallery-photos"' );
		$open    = strpos( $html, '<div class="gallery">', $section );
		$span    = false === $open ? null : dte_html_div_span( $html, $open );
		if ( $span ) {
			$cards = '';
			foreach ( dte_get_gallery( 'gallery' ) as $photo ) {
				$cards .= '<a href="' . esc_url( $photo['image'] ) . '" data-fancybox="images" class="item"> <picture> ' . dte_gallery_picture_html( $photo['image'], $photo['alt'] ) . ' </picture> </a> ';
			}
			$html = substr( $html, 0, $span[0] ) . $cards . substr( $html, $span[1] );
		}
	}

	$open = '<div class="gallery-highlight-preview">';
	if ( false === strpos( $html, $open ) || ! function_exists( 'dte_locations_replace_div_inner' ) ) {
		return $html;
	}

	$cards = '';
	$index = 0;
	foreach ( dte_get_gallery( 'highlight' ) as $photo ) {
		++$index;
		$cards .= '<div class="item item-' . $index . '"> <picture> ' . dte_gallery_picture_html( $photo['image'], $photo['alt'] ) . ' </picture> <a class="see-gallery" href="/about/gallery">See Gallery <i class="fa-solid fa-angle-right"></i></a> </div> ';
	}

	$offset = 0;
	while ( false !== ( $at = strpos( $html, $open, $offset ) ) ) {
		$span = dte_html_div_span( $html, $at );
		if ( ! $span ) {
			break;
		}
		$html   = substr( $html, 0, $span[0] ) . $cards . substr( $html, $span[1] );
		$offset = $span[0] + strlen( $cards );
	}

	return $html;
}

/**
 * Replace the Instagram tile row.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_apply_instagram_frontend( $html ) {
	$needle = '<div class="row wi-instagram-tiles-1">';
	if ( false === strpos( $html, $needle ) || ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	$cards = '';
	foreach ( dte_get_instagram() as $post ) {
		$cards .= '<div class="col-lg-3 col-6"> <a class="post" href="' . esc_url( $post['url'] ) . '" target="_blank" rel="nofollow"> <img data-skip-webp alt="' . esc_attr( $post['alt'] ) . '" src="' . esc_url( $post['image'] ) . '" /> </a> </div> ';
	}

	$offset = 0;
	while ( false !== ( $at = strpos( $html, $needle, $offset ) ) ) {
		$span = dte_html_div_span( $html, $at );
		if ( ! $span ) {
			break;
		}
		$html   = substr( $html, 0, $span[0] ) . $cards . substr( $html, $span[1] );
		$offset = $span[0] + strlen( $cards );
	}

	return $html;
}
