<?php
require dirname( __DIR__, 4 ) . '/wp-load.php';

global $wpdb;
$table = $wpdb->prefix . 'dte_locations';
$slugs = array(
	'austintx',
	'austin',
	'chicagoland',
	'las-vegas',
	'north-orlando',
	'northeast-ohio',
	'south-bend',
	'south-houston',
	'suncoast',
	'tampa',
	'west-houston',
	'houston',
	'west-philadelphia',
	'hillcountry',
	'chitown',
	'orlando-fl',
	'greater-cleveland',
	'st-petersburg',
	'north-east-houston',
	'greater-philadelphia',
);

echo "Table: {$table}\n";
$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
if ( ! $exists ) {
	echo "Table missing\n";
	exit( 1 );
}

foreach ( $slugs as $slug ) {
	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, name, path, phone FROM {$table} WHERE path LIKE %s OR path = %s OR path = %s ORDER BY id ASC LIMIT 1",
			'%/' . $slug,
			'/' . $slug,
			'/' . $slug . '/'
		),
		ARRAY_A
	);
	if ( ! $row ) {
		// try url/path contains
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, name, path, phone FROM {$table} WHERE path LIKE %s OR url LIKE %s LIMIT 1",
				'%' . $slug . '%',
				'%' . $slug . '%'
			),
			ARRAY_A
		);
	}
	if ( $row ) {
		echo $slug . ' => id=' . $row['id'] . ' | ' . $row['name'] . ' | path=' . $row['path'] . ' | phone=' . $row['phone'] . "\n";
	} else {
		echo $slug . " => NOT FOUND\n";
	}
}
