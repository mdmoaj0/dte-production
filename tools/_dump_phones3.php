<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$slugs = array( 'murfreesboro', 'nashville', 'montgomery-county', 'howard-county' );
foreach ( $slugs as $slug ) {
	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT location_num, name, city, path, phone FROM {$table} WHERE path = %s LIMIT 1",
			'/' . $slug
		),
		ARRAY_A
	);
	if ( ! $row ) {
		echo $slug . " => NOT FOUND\n";
		continue;
	}
	echo $slug
		. ' | #' . $row['location_num']
		. ' | ' . $row['name']
		. ' | city=' . $row['city']
		. ' | phone=' . $row['phone']
		. "\n";
}
