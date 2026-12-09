<?php
/**
 * Production-safe replace-per-page import of google_reviews_import_ready.csv.
 *
 * Safety:
 * - CLI / WP-CLI only (won't run if hit via browser).
 * - Dry-run by default. Real write requires: DTE_IMPORT_CONFIRM=1
 * - Does NOT truncate the whole reviews table.
 * - Deletes/reinserts ONE seen_on_page at a time (short empty window per location).
 * - Skipped wrong-mapping slugs are absent from CSV → their rows are untouched.
 * - No Varnish/Nitro/site-wide cache purge.
 * - No Google/network calls.
 *
 * WP Engine:
 *   cd ~/sites/dtelite/wp-content/themes/YOUR_THEME
 *   wp eval-file tools/gbp-reviews/_import_fresh.php
 *   DTE_IMPORT_CONFIRM=1 wp eval-file tools/gbp-reviews/_import_fresh.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	$candidates = array(
		dirname( __DIR__, 5 ) . '/wp-load.php',
		'/nas/content/live/dtelite/wp-load.php',
		'd:/Klizos/laragon/www/wp-load.php',
	);
	$wp = '';
	foreach ( $candidates as $path ) {
		if ( is_readable( $path ) ) {
			$wp = $path;
			break;
		}
	}
	if ( '' === $wp ) {
		fwrite( STDERR, "wp-load.php not found. Use: wp eval-file tools/gbp-reviews/_import_fresh.php\n" );
		exit( 1 );
	}
	require $wp;
}

echo "import_fresh v3 (production-safe / wpdb)\n";

// Never run from a web request.
if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && PHP_SAPI !== 'cli' ) {
	fwrite( STDERR, "Refusing: CLI / WP-CLI only.\n" );
	exit( 1 );
}

if ( ! function_exists( 'dte_reviews_import_file' ) || ! function_exists( 'dte_reviews_table' ) ) {
	fwrite( STDERR, "dte_reviews_* missing — wrong theme active?\n" );
	exit( 1 );
}

$confirm = ( getenv( 'DTE_IMPORT_CONFIRM' ) === '1' )
	|| ( isset( $_SERVER['DTE_IMPORT_CONFIRM'] ) && $_SERVER['DTE_IMPORT_CONFIRM'] === '1' );
$dry_run = ! $confirm;
if ( $dry_run ) {
	echo "MODE=dry-run (no DB writes). Re-run with DTE_IMPORT_CONFIRM=1 to apply.\n";
} else {
	echo "MODE=live (will write DB).\n";
}

$csv_candidates = array(
	dirname( __DIR__, 2 ) . '/review/google_reviews_import_ready.csv',
	get_template_directory() . '/review/google_reviews_import_ready.csv',
);
$csv = '';
foreach ( $csv_candidates as $path ) {
	if ( is_readable( $path ) ) {
		$csv = $path;
		break;
	}
}
if ( '' === $csv ) {
	fwrite( STDERR, "CSV missing: review/google_reviews_import_ready.csv\n" );
	exit( 1 );
}
echo "csv={$csv}\n";

global $wpdb;
$table = dte_reviews_table();

// Parse CSV into per-page buckets.
$by_page = array();
$meta    = array();
$row_n   = 0;
if ( ! ( $fh = fopen( $csv, 'r' ) ) ) {
	fwrite( STDERR, "Cannot open CSV\n" );
	exit( 1 );
}
$header = fgetcsv( $fh );
if ( ! is_array( $header ) ) {
	fclose( $fh );
	fwrite( STDERR, "Empty CSV\n" );
	exit( 1 );
}
$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
$keys      = array();
foreach ( $header as $i => $col ) {
	$keys[ $i ] = strtolower( trim( (string) $col ) );
}
$needed = array( 'author', 'rating', 'date', 'body', 'seen_on_page' );
foreach ( $needed as $col ) {
	if ( ! in_array( $col, $keys, true ) ) {
		fclose( $fh );
		fwrite( STDERR, "CSV missing column: {$col}\n" );
		exit( 1 );
	}
}
while ( false !== ( $line = fgetcsv( $fh ) ) ) {
	if ( ! is_array( $line ) || ! array_filter( $line, 'strlen' ) ) {
		continue;
	}
	$item = array();
	foreach ( $keys as $i => $col ) {
		if ( '' !== $col ) {
			$item[ $col ] = isset( $line[ $i ] ) ? (string) $line[ $i ] : '';
		}
	}
	if ( (int) ( $item['rating'] ?? 0 ) !== 5 ) {
		continue;
	}
	if ( trim( $item['author'] ?? '' ) === '' || trim( $item['body'] ?? '' ) === '' ) {
		continue;
	}
	$page = function_exists( 'dte_reviews_page_path' )
		? dte_reviews_page_path( $item['seen_on_page'] )
		: '/' . trim( $item['seen_on_page'], '/' );
	$item['seen_on_page'] = $page;
	$by_page[ $page ][]   = $item;
	++$row_n;
	$pid = trim( $item['place_id'] ?? '' );
	if ( $pid !== '' ) {
		$meta[ $page ] = array(
			'place_id'           => $pid,
			'place_title'        => trim( $item['place_title'] ?? '' ),
			'place_rating'       => trim( $item['place_rating'] ?? '' ),
			'place_rating_count' => trim( $item['place_rating_count'] ?? '' ),
		);
	}
}
fclose( $fh );

$pages = array_keys( $by_page );
sort( $pages );
echo 'pages=' . count( $pages ) . " rows={$row_n}\n";

// Guardrails: refuse tiny/corrupt CSV so we don't wipe production on bad upload.
if ( count( $pages ) < 50 || $row_n < 200 ) {
	fwrite( STDERR, "Abort: CSV too small (pages=" . count( $pages ) . " rows={$row_n}). Refusing to touch production.\n" );
	exit( 1 );
}

$before_total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
echo "db_reviews_before={$before_total}\n";

$cleared = 0;
$added   = 0;

foreach ( $pages as $i => $page ) {
	$rows = $by_page[ $page ];
	$existing = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE seen_on_page = %s", $page )
	);

	if ( ( $i + 1 ) % 25 === 0 || $i === 0 || $i === count( $pages ) - 1 ) {
		echo 'progress ' . ( $i + 1 ) . '/' . count( $pages ) . " ({$page})\n";
	}

	if ( $dry_run ) {
		continue;
	}

	// Per-page replace only — never DELETE without page filter.
	$wpdb->delete( $table, array( 'seen_on_page' => $page ), array( '%s' ) );
	$cleared += $existing;

	foreach ( $rows as $row ) {
		$clean = dte_reviews_sanitize( $row );
		if ( is_wp_error( $clean ) ) {
			fwrite( STDERR, "skip {$page}: " . $clean->get_error_message() . "\n" );
			continue;
		}
		$max = (int) $wpdb->get_var( "SELECT COALESCE(MAX(menu_order),0) FROM {$table}" );
		$ok  = $wpdb->insert(
			$table,
			array(
				'author'       => $clean['author'],
				'rating'       => $clean['rating'],
				'reviewed_at'  => $clean['date'],
				'body'         => $clean['body'],
				'seen_on_page' => $clean['seen_on_page'],
				'menu_order'   => $max + 1,
			),
			array( '%s', '%d', '%s', '%s', '%s', '%d' )
		);
		if ( $ok ) {
			++$added;
		}
	}
}

if ( ! $dry_run && function_exists( 'dte_reviews_merge_place_meta_from_rows' ) ) {
	$flat = array();
	foreach ( $by_page as $rows ) {
		foreach ( $rows as $row ) {
			$flat[] = $row;
		}
	}
	dte_reviews_merge_place_meta_from_rows( $flat );
}

$after_total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
echo "db_reviews_after={$after_total}\n";
if ( ! $dry_run ) {
	echo "cleared_old_rows≈{$cleared} inserted={$added}\n";
}

$check = array( '/carmel', '/des-moines', '/knoxville', '/scottsdale', '/tulsa', '/katy', '/murfreesboro' );
foreach ( $check as $page ) {
	$count = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE seen_on_page = %s AND rating = 5", $page )
	);
	$m  = function_exists( 'dte_reviews_get_place_meta' ) ? dte_reviews_get_place_meta( $page ) : array();
	$rc = isset( $m['place_rating_count'] ) ? $m['place_rating_count'] : '-';
	echo "{$page} five-star_rows={$count} meta_count={$rc}\n";
}

$meta_all = get_option( 'dte_reviews_place_meta', array() );
echo 'place_meta_paths=' . ( is_array( $meta_all ) ? count( $meta_all ) : 0 ) . "\n";
echo $dry_run ? "DONE dry-run — no changes written.\n" : "DONE live import.\n";
echo "NOTE: no cache purge was run. If a cached URL still shows old schema, purge THAT URL only.\n";
