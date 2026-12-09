<?php
/**
 * One-off: import a reviews CSV into wp_dte_reviews (replace-per-page).
 *
 * Prefer the fresh Places export:
 *   php tools/gbp-reviews/_import_fresh_direct.php
 *   (or _import_fresh.php when full WP bootstrap works)
 *
 * This script defaults to review/gbp_sync.csv for small syncs.
 * Usage: php tools/gbp-reviews/_import_csv.php
 */
$wp = 'd:/Klizos/laragon/www/wp-load.php';
if ( ! is_readable( $wp ) ) {
	fwrite( STDERR, "wp-load missing\n" );
	exit( 1 );
}
require $wp;

if ( ! function_exists( 'dte_reviews_import_file' ) ) {
	fwrite( STDERR, "dte_reviews_import_file missing — wrong theme active?\n" );
	exit( 1 );
}

$csv = get_template_directory() . '/review/gbp_sync.csv';
if ( ! is_readable( $csv ) ) {
	$csv = dirname( __DIR__, 2 ) . '/review/gbp_sync.csv';
}
if ( ! is_readable( $csv ) ) {
	fwrite( STDERR, "CSV missing: {$csv}\n" );
	exit( 1 );
}

global $wpdb;
$table = dte_reviews_table();

// Drop prior rows for pages in this sync so public pages show fresh GBP/Places set.
$pages = array();
if ( ( $fh = fopen( $csv, 'r' ) ) ) {
	$header = fgetcsv( $fh );
	$idx    = is_array( $header ) ? array_search( 'seen_on_page', $header, true ) : false;
	while ( false !== ( $row = fgetcsv( $fh ) ) ) {
		if ( false === $idx || ! isset( $row[ $idx ] ) ) {
			continue;
		}
		$page = trim( (string) $row[ $idx ] );
		if ( $page !== '' ) {
			$pages[ $page ] = true;
		}
	}
	fclose( $fh );
}

foreach ( array_keys( $pages ) as $page ) {
	$deleted = $wpdb->delete( $table, array( 'seen_on_page' => $page ), array( '%s' ) );
	echo "cleared {$page}: {$deleted}\n";
}

$result = dte_reviews_import_file( $csv );
if ( is_wp_error( $result ) ) {
	fwrite( STDERR, $result->get_error_message() . "\n" );
	exit( 1 );
}

echo 'imported added=' . (int) $result['added'] . ' updated=' . (int) $result['updated'] . "\n";
foreach ( array_keys( $pages ) as $page ) {
	$count = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE seen_on_page = %s AND rating = 5", $page )
	);
	echo "{$page} five-star rows={$count}\n";
}
