<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$row = $wpdb->get_row( "SELECT * FROM {$table} WHERE path LIKE '%suncoast%' OR city LIKE '%Suncoast%' LIMIT 1", ARRAY_A );
if ( ! $row ) {
	echo "NOT FOUND\n";
	exit( 1 );
}
foreach ( $row as $k => $v ) {
	if ( in_array( $k, array( 'lead_form_snippet', 'webchat_snippet', 'tracking_scripts' ), true ) ) {
		$v = substr( (string) $v, 0, 180 ) . ( strlen( (string) $v ) > 180 ? '…' : '' );
	}
	echo $k . ': ' . str_replace( array( "\r", "\n" ), array( '', ' | ' ), (string) $v ) . "\n";
}
