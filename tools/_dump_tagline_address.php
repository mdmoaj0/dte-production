<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$rows = $wpdb->get_results( "SELECT path, city, tagline, address FROM {$table} WHERE path LIKE '%lauderdale%' OR path LIKE '%palm%' OR path LIKE '%port-st%' OR path LIKE '%tampa%' OR path LIKE '%cincinnati%' OR path LIKE '%knoxville%' OR path LIKE '%montgomery%' OR path LIKE '%henderson%' OR path LIKE '%cleveland%' OR path LIKE '%katy%' OR path LIKE '%west-houston%' OR path LIKE '%detroit%'", ARRAY_A );
foreach ( $rows as $row ) {
	echo "PATH {$row['path']}\nCITY {$row['city']}\nTAG {$row['tagline']}\nADDR {$row['address']}\n\n";
}
