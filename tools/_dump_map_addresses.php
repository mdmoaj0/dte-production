<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$rows = $wpdb->get_results( "SELECT location_num, name, city, path, address FROM {$table} ORDER BY name", ARRAY_A );
foreach ( $rows as $row ) {
	echo $row['path'] . "\t" . $row['address'] . "\n";
}
