<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$rows = $wpdb->get_results(
	"SELECT location_num, name, city, path, phone FROM {$table} WHERE name LIKE '%Atlanta%' OR city LIKE '%Atlanta%' OR path LIKE '%atlanta%' ORDER BY location_num",
	ARRAY_A
);
foreach ( $rows as $row ) {
	echo '#' . $row['location_num'] . ' | ' . $row['name'] . ' | city=' . $row['city'] . ' | ' . $row['path'] . ' | ' . $row['phone'] . "\n";
}
