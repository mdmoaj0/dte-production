<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$rows = $wpdb->get_results(
	"SELECT path, name, webchat_enabled, CHAR_LENGTH(webchat_snippet) AS clen FROM {$table} ORDER BY path",
	ARRAY_A
);
$on_snip = $on_empty = $off_snip = $off_empty = 0;
echo "path | enabled | snippet_len | name\n";
foreach ( $rows as $row ) {
	$en = (int) $row['webchat_enabled'];
	$len = (int) $row['clen'];
	if ( $en && $len ) {
		$on_snip++;
	} elseif ( $en && ! $len ) {
		$on_empty++;
	} elseif ( ! $en && $len ) {
		$off_snip++;
	} else {
		$off_empty++;
	}
	$flag = ( $en && $len ) ? 'LIVE_DB' : ( $en ? 'ON_NO_SNIP' : ( $len ? 'SNIP_DISABLED' : 'OFF' ) );
	echo $row['path'] . ' | ' . $flag . ' | en=' . $en . ' len=' . $len . ' | ' . $row['name'] . "\n";
}
echo "\nSUM on+snip=$on_snip on+empty=$on_empty off+snip=$off_snip off+empty=$off_empty total=" . count( $rows ) . "\n";
