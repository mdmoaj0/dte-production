<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$names = array(
	'Dog Training Elite West Houston',
	'Dog Training Elite Augusta',
	'Dog Training Elite Grand Strand',
	'Dog Training Elite Richmond',
	'Dog Training Elite Savannah',
	'Dog Training Elite Annapolis',
	'Dog Training Elite Greater Cincinnati',
	'Dog Training Elite Greater Tampa',
	'Dog Training Elite NC Triangle - Durham',
	'Dog Training Elite Northeast Atlanta',
	'Dog Training Elite Pittsburgh',
	'Dog Training Elite West Michigan',
	'Dog Training Elite Baltimore',
	'Dog Training Elite Brentwood',
	'Dog Training Elite Bristol - Plymouth',
	'Dog Training Elite Carmel / Fishers',
	'Dog Training Elite Central Nashville',
	'Dog Training Elite Chattanooga',
	'Dog Training Elite Chicago',
	'Dog Training Elite Chicagoland North',
	'Dog Training Elite Clarksville',
	'Dog Training Elite Colorado',
	'Dog Training Elite Dallas',
	'Dog Training Elite Des Moines',
	'Dog Training Elite Emerald Coast',
	'Dog Training Elite First Coast',
	'Dog Training Elite Fort Worth',
	'Dog Training Elite Frisco',
	'Dog Training Elite Greater Cleveland',
	'Dog Training Elite Greater Nashville',
	'Dog Training Elite Greater New Hampshire',
	'Dog Training Elite Greater Philadelphia',
	'Dog Training Elite Hill Country',
	'Dog Training Elite Kenosha & Racine',
	'Dog Training Elite Kentuckiana',
	'Dog Training Elite Knoxville',
	'Dog Training Elite Lancaster',
	'Dog Training Elite Lexington',
	'Dog Training Elite Little Rock',
	'Dog Training Elite Louisville',
	'Dog Training Elite Michiana',
	'Dog Training Elite Mid Oregon',
	'Dog Training Elite Midlands SC',
	'Dog Training Elite New Braunfels',
	'Dog Training Elite North East Houston',
	'Dog Training Elite North Orlando',
	'Dog Training Elite Northeast Indiana',
	'Dog Training Elite Northeast Ohio',
	'Dog Training Elite Northeast Ohio Facility',
	'Dog Training Elite Northeast Wisconsin',
	'Dog Training Elite Northern Central New Jersey',
	'Dog Training Elite Oklahoma',
	'Dog Training Elite Omaha',
	'Dog Training Elite Palm Beach County',
	'Dog Training Elite Park City',
	'Dog Training Elite Pensacola',
	'Dog Training Elite Rhode Island',
	'Dog Training Elite San Francisco',
	'Dog Training Elite Southwest Florida',
	'Dog Training Elite Springfield',
	'Dog Training Elite St. Petersburg',
	'Dog Training Elite Suncoast',
	'Dog Training Elite Treasure Coast',
	'Dog Training Elite Wilmington',
	'Dog Training Elite of Indianapolis',
	'Dog Training Elite of Main Line',
	'Dog Training Elite of Northern Michigan',
	'Dog Training Elite of South Houston',
);

$rows = $wpdb->get_results( "SELECT location_num, name, path, webchat_enabled, CHAR_LENGTH(webchat_snippet) AS clen FROM {$table}", ARRAY_A );

function norm( $s ) {
	$s = html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$s = strtolower( $s );
	$s = preg_replace( '/[^a-z0-9]+/', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

$index = array();
foreach ( $rows as $row ) {
	$index[ norm( $row['name'] ) ] = $row;
}

foreach ( $names as $name ) {
	$n = norm( $name );
	$hit = isset( $index[ $n ] ) ? $index[ $n ] : null;
	if ( ! $hit ) {
		foreach ( $index as $key => $row ) {
			if ( strpos( $key, $n ) !== false || strpos( $n, $key ) !== false ) {
				$hit = $row;
				break;
			}
		}
	}
	if ( ! $hit ) {
		$tail = preg_replace( '/^dog training elite (of )?/i', '', $name );
		$t = norm( $tail );
		foreach ( $index as $key => $row ) {
			if ( strpos( $key, $t ) !== false || strpos( $t, preg_replace( '/^dog training elite /', '', $key ) ) !== false ) {
				$hit = $row;
				break;
			}
		}
	}
	if ( ! $hit ) {
		echo "NO_DB\t{$name}\n";
		continue;
	}
	$flag = ( (int) $hit['webchat_enabled'] && (int) $hit['clen'] ) ? 'DB_CHAT_ON' : 'DB_CHAT_OFF';
	echo $flag . "\t" . $hit['path'] . "\t" . $hit['name'] . "\t#" . $hit['location_num'] . "\n";
}
