<?php
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require 'D:/Klizos/laragon/www/wp-load.php';

global $wpdb;
$table = $wpdb->prefix . 'dte_reviews';
$counts = $wpdb->get_results( "SELECT seen_on_page, COUNT(*) c FROM {$table} GROUP BY seen_on_page ORDER BY c DESC", ARRAY_A );
echo "TABLE $table\n";
echo "TOTAL " . (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) . "\n";
echo "PAGES " . count( $counts ) . "\n";
foreach ( $counts as $row ) {
	echo str_pad( (string) $row['c'], 5 ) . ' ' . $row['seen_on_page'] . "\n";
}

$paths = array( '/', '/miami', '/las-vegas', '/greater-cleveland', '/cleveland', '/denver', '/suncoast', '/huntsville', '/annapolis', '/murfreesboro', '/hendersonville', '/nashville' );
echo "\nLOOKUP\n";
foreach ( $paths as $p ) {
	$req = dte_reviews_request_path( $p );
	$rows = dte_reviews_for_path( $req );
	$authors = array();
	foreach ( array_slice( $rows, 0, 5 ) as $r ) {
		$authors[] = $r['author'];
	}
	echo $p . ' => request=' . $req . ' count=' . count( $rows ) . ' first=' . implode( ' | ', $authors ) . "\n";
}
