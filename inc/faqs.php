<?php
/**
 * FAQ records and the Management → FAQs screen.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_FAQS_DB = '1';

add_action( 'init', 'dte_faqs_install' );
add_action( 'admin_menu', 'dte_faqs_admin_menu' );
add_action( 'admin_enqueue_scripts', 'dte_faqs_admin_assets' );
add_action( 'wp_ajax_dte_faqs', 'dte_faqs_ajax' );

/**
 * Table name.
 *
 * @return string
 */
function dte_faqs_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_faqs';
}

/**
 * Create the table and load the current FAQ page the first time it is empty.
 */
function dte_faqs_install() {
	if ( get_option( 'dte_faqs_db_version' ) === DTE_FAQS_DB && get_option( 'dte_faqs_seeded' ) ) {
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = dte_faqs_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		faq_group varchar(191) NOT NULL DEFAULT '',
		question text NOT NULL,
		answer longtext NOT NULL,
		menu_order int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY menu_order (menu_order)
	) {$charset};";

	dbDelta( $sql );
	update_option( 'dte_faqs_db_version', DTE_FAQS_DB );

	if ( get_option( 'dte_faqs_seeded' ) ) {
		return;
	}

	$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	$file  = get_template_directory() . '/template-parts/about-faqs/main-faqs.php';
	if ( 0 === $count && is_readable( $file ) ) {
		$html = file_get_contents( $file );
		dte_faqs_import_rows( dte_faqs_extract( is_string( $html ) ? $html : '' ) );
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}
	if ( 0 === $count ) {
		dte_faqs_import_rows( dte_records_read_csv( get_template_directory() . '/faqs.csv' ) );
	}

	update_option( 'dte_faqs_seeded', 1 );
}

/**
 * Read the questions currently printed on the FAQ page.
 *
 * @param string $html Section HTML.
 * @return array<int, array<string, string>>
 */
function dte_faqs_extract( $html ) {
	$rows  = array();
	$parts = preg_split( '#<h3 class="h5 filter-header">\s*#', (string) $html );
	if ( ! is_array( $parts ) ) {
		return $rows;
	}
	array_shift( $parts );
	foreach ( $parts as $part ) {
		$end   = strpos( $part, '</h3>' );
		$group = false === $end ? 'General' : trim( wp_strip_all_tags( substr( $part, 0, $end ) ) );
		if ( ! preg_match_all( '#<button class="accordion-button[^"]*" type="button"[^>]*>\s*(.*?)\s*</button>\s*</div>\s*<div id="[^"]*" class="accordion-collapse collapse[^"]*" [^>]*>\s*<div class="accordion-body">(.*?)</div>#s', $part, $matches, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $matches as $match ) {
			$rows[] = array(
				'group'    => $group,
				'question' => trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $match[1] ) ) ),
				'answer'   => trim( preg_replace( "/[ \t]+\n/", "\n", html_entity_decode( wp_strip_all_tags( $match[2] ), ENT_QUOTES, 'UTF-8' ) ) ),
			);
		}
	}

	return $rows;
}

/**
 * FAQs item under Management.
 */
function dte_faqs_admin_menu() {
	add_submenu_page(
		'dte-locations',
		__( 'FAQs', 'dogtrainingelite' ),
		__( 'FAQs', 'dogtrainingelite' ),
		'manage_options',
		'dte-faqs',
		'dte_faqs_admin_page'
	);
}

/**
 * Assets for the FAQ screen.
 *
 * @param string $hook Current admin hook.
 */
function dte_faqs_admin_assets( $hook ) {
	dte_records_enqueue(
		$hook,
		'dte-faqs',
		array(
			'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'dte_faqs' ),
			'action'         => 'dte_faqs',
			'items'          => dte_get_faqs(),
			'noun'           => 'question',
			'nouns'          => 'questions',
			'addLabel'       => __( 'Add question', 'dogtrainingelite' ),
			'editLabel'      => __( 'Edit question', 'dogtrainingelite' ),
			'filename'       => 'faqs.csv',
			'requiredColumn' => 'question',
			'search'         => array( 'group', 'question', 'answer' ),
			'csv'            => array( 'group', 'question', 'answer' ),
			'columns'        => array(
				array( 'key' => 'group', 'label' => 'Group' ),
				array( 'key' => 'question', 'label' => 'Question' ),
				array( 'key' => 'answer', 'label' => 'Answer', 'excerpt' => true ),
			),
			'fields'         => array(
				array( 'key' => 'group', 'label' => 'Group', 'type' => 'text', 'value' => 'General' ),
				array( 'key' => 'question', 'label' => 'Question', 'type' => 'text' ),
				array( 'key' => 'answer', 'label' => 'Answer', 'type' => 'textarea' ),
			),
		)
	);
}

/**
 * FAQ management screen.
 */
function dte_faqs_admin_page() {
	dte_records_screen(
		array(
			'title'        => __( 'FAQs', 'dogtrainingelite' ),
			'lead'         => __( 'Questions shown in the FAQ accordion. A blank line in the answer starts a new paragraph.', 'dogtrainingelite' ),
			'add'          => __( 'Add question', 'dogtrainingelite' ),
			'csv_help'     => __( 'Columns: group, question, answer. A matching group and question updates that FAQ.', 'dogtrainingelite' ),
			'search'       => __( 'Search by group, question, or answer', 'dogtrainingelite' ),
			'search_label' => __( 'Search questions', 'dogtrainingelite' ),
			'select_all'   => __( 'Select all questions', 'dogtrainingelite' ),
			'empty'        => __( 'No questions yet. Add one, or drop in a CSV.', 'dogtrainingelite' ),
			'columns'      => array(
				array( 'label' => __( 'Group', 'dogtrainingelite' ) ),
				array( 'label' => __( 'Question', 'dogtrainingelite' ) ),
				array( 'label' => __( 'Answer', 'dogtrainingelite' ) ),
			),
			'fields'       => array(
				array( 'key' => 'group', 'label' => __( 'Group', 'dogtrainingelite' ), 'type' => 'text' ),
				array( 'key' => 'question', 'label' => __( 'Question', 'dogtrainingelite' ), 'type' => 'text', 'required' => true ),
				array( 'key' => 'answer', 'label' => __( 'Answer', 'dogtrainingelite' ), 'type' => 'textarea', 'required' => true ),
			),
		)
	);
}

/**
 * Ajax handler.
 */
function dte_faqs_ajax() {
	dte_records_ajax( 'dte_faqs', 'dte_get_faqs', 'dte_faqs_save', 'dte_faqs_delete_ids', 'dte_faqs_import_rows' );
}

/**
 * Stored questions in display order.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_get_faqs() {
	global $wpdb;

	$rows = $wpdb->get_results( 'SELECT * FROM ' . dte_faqs_table() . ' ORDER BY menu_order ASC, id ASC', ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$items = array();
	foreach ( $rows as $row ) {
		$items[] = array(
			'id'       => (int) $row['id'],
			'group'    => (string) $row['faq_group'],
			'question' => (string) $row['question'],
			'answer'   => (string) $row['answer'],
		);
	}

	return $items;
}

/**
 * Validate one question.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return array<string, string>|WP_Error
 */
function dte_faqs_sanitize( $raw ) {
	$question = isset( $raw['question'] ) ? sanitize_text_field( (string) $raw['question'] ) : '';
	if ( '' === $question ) {
		return new WP_Error( 'dte_faq_question', __( 'Enter the question.', 'dogtrainingelite' ) );
	}

	$answer = isset( $raw['answer'] ) ? trim( (string) $raw['answer'] ) : '';
	$answer = str_replace( array( "\r\n", "\r" ), "\n", wp_strip_all_tags( $answer ) );

	return array(
		'group'    => isset( $raw['group'] ) && '' !== trim( (string) $raw['group'] ) ? sanitize_text_field( (string) $raw['group'] ) : 'General',
		'question' => $question,
		'answer'   => $answer,
	);
}

/**
 * Insert or update one question.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return int|WP_Error
 */
function dte_faqs_save( $raw ) {
	$clean = dte_faqs_sanitize( $raw );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	global $wpdb;

	$table = dte_faqs_table();
	$id    = isset( $raw['id'] ) ? (int) $raw['id'] : 0;
	$data  = array(
		'faq_group' => $clean['group'],
		'question'  => $clean['question'],
		'answer'    => $clean['answer'],
	);

	if ( $id > 0 ) {
		$wpdb->update( $table, $data, array( 'id' => $id ), array( '%s', '%s', '%s' ), array( '%d' ) );
		return $id;
	}

	$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
	$wpdb->insert( $table, $data, array( '%s', '%s', '%s', '%d' ) );

	return (int) $wpdb->insert_id;
}

/**
 * Remove selected questions, or every question.
 *
 * @param array<int, int> $ids Row ids.
 * @param bool            $all Delete every row.
 * @return int
 */
function dte_faqs_delete_ids( $ids, $all = false ) {
	global $wpdb;

	$table = dte_faqs_table();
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
 * Insert or update CSV rows. A matching group and question updates that FAQ.
 *
 * @param array<int, array<string, mixed>> $rows Rows.
 * @return array{added:int,updated:int}|WP_Error
 */
function dte_faqs_import_rows( $rows ) {
	global $wpdb;

	$added   = 0;
	$updated = 0;
	$table   = dte_faqs_table();

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$clean = dte_faqs_sanitize( $row );
		if ( is_wp_error( $clean ) ) {
			continue;
		}
		$match = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE faq_group = %s AND question = %s LIMIT 1",
				$clean['group'],
				$clean['question']
			)
		);
		$data  = array(
			'faq_group' => $clean['group'],
			'question'  => $clean['question'],
			'answer'    => $clean['answer'],
		);
		if ( $match ) {
			$wpdb->update( $table, $data, array( 'id' => $match ), array( '%s', '%s', '%s' ), array( '%d' ) );
			++$updated;
			continue;
		}
		$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
		$wpdb->insert( $table, $data, array( '%s', '%s', '%s', '%d' ) );
		++$added;
	}

	return array(
		'added'   => $added,
		'updated' => $updated,
	);
}

/**
 * Replace the FAQ accordion with the stored questions.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_apply_faqs_frontend( $html ) {
	$open = '<div class="row wi-faqs-grouped-1">';
	if ( false === strpos( $html, $open ) || ! function_exists( 'dte_locations_replace_div_inner' ) ) {
		return $html;
	}

	$grouped = array();
	foreach ( dte_get_faqs() as $faq ) {
		$grouped[ $faq['group'] ][] = $faq;
	}

	$inner = '';
	$index = 0;
	foreach ( $grouped as $group => $items ) {
		++$index;
		$slug  = sanitize_title( $group );
		$cards = '';
		$n     = 0;
		foreach ( $items as $faq ) {
			++$n;
			$heading = 'dte-faq-' . $index . '-' . $n;
			$open_class = 1 === $n ? 'accordion-collapse collapse show' : 'accordion-collapse collapse';
			$paragraphs = '';
			foreach ( preg_split( "/\n\s*\n/", (string) $faq['answer'] ) as $part ) {
				$part = trim( (string) $part );
				if ( '' === $part ) {
					continue;
				}
				$paragraphs .= nl2br( esc_html( $part ), false );
			}
			$cards .= '<div class="accordion-item" id="heading-' . esc_attr( $heading ) . '"> <div class="accordion-header"> <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-' . esc_attr( $heading ) . '" aria-expanded="' . ( 1 === $n ? 'true' : 'false' ) . '" aria-controls="collapse-' . esc_attr( $heading ) . '"> ' . esc_html( $faq['question'] ) . ' </button> </div> <div id="collapse-' . esc_attr( $heading ) . '" class="' . esc_attr( $open_class ) . '" aria-labelledby="heading-' . esc_attr( $heading ) . '" data-bs-parent="#accordion-dte-' . esc_attr( $slug ) . '"> <div class="accordion-body"> ' . $paragraphs . ' </div> </div> </div>';
		}
		$inner .= '<div class="col-12" id="faq-group-' . esc_attr( $slug ) . '"> <h3 class="h5 filter-header"> ' . esc_html( $group ) . ' </h3> <div id="accordion-dte-' . esc_attr( $slug ) . '" class="wi-accordion "> ' . $cards . ' </div> </div>';
	}

	return dte_locations_replace_div_inner( $html, $open, $inner );
}
