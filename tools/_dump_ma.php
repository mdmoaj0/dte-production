<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$slugs = array( 'fitchburg', 'lowell', 'north-boston', 'north-shore', 'worcester' );
foreach ( $slugs as $slug ) {
	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT location_num, name, city, path, phone, lead_form_snippet, webchat_snippet, lead_form_enabled, webchat_enabled FROM {$table} WHERE path = %s LIMIT 1",
			'/' . $slug
		),
		ARRAY_A
	);
	if ( ! $row ) {
		echo $slug . " => NOT FOUND\n";
		continue;
	}
	$form = (string) $row['lead_form_snippet'];
	$chat = (string) $row['webchat_snippet'];
	$form_id = '';
	if ( preg_match( '/FormConfigID-[a-z0-9-]+/i', $form, $m ) ) {
		$form_id = $m[0];
	} elseif ( preg_match( '/data="([^"]+)"/', $form, $m ) ) {
		$form_id = 'data_len=' . strlen( $m[1] );
	} elseif ( trim( $form ) !== '' ) {
		$form_id = 'non-vendasta ' . substr( preg_replace( '/\s+/', ' ', $form ), 0, 80 );
	} else {
		$form_id = 'EMPTY';
	}
	$chat_id = 'EMPTY';
	if ( preg_match( '/data-widget-id="([^"]+)"/', $chat, $m ) ) {
		$chat_id = $m[1];
	} elseif ( trim( $chat ) !== '' ) {
		$chat_id = substr( preg_replace( '/\s+/', ' ', $chat ), 0, 80 );
	}
	echo $slug
		. ' | #' . $row['location_num']
		. ' | ' . $row['name']
		. ' | phone=' . $row['phone']
		. ' | form_on=' . $row['lead_form_enabled']
		. ' | form=' . $form_id
		. ' | chat_on=' . $row['webchat_enabled']
		. ' | chat=' . $chat_id
		. "\n";
}
