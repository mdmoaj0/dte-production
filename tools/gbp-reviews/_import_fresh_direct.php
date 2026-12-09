<?php
/**
 * LOCAL Laragon ONLY — hardcoded root@localhost MySQL.
 * On WP Engine this will fail with Access denied. Use instead:
 *   wp eval-file tools/gbp-reviews/_import_fresh.php
 *
 * Usage (local): php tools/gbp-reviews/_import_fresh_direct.php
 */
$csv = dirname( __DIR__, 2 ) . '/review/google_reviews_import_ready.csv';
if ( ! is_readable( $csv ) ) {
	fwrite( STDERR, "CSV missing: {$csv}\n" );
	exit( 1 );
}

// Refuse accidental production runs (WPE hostnames / paths).
if ( isset( $_SERVER['USER'] ) && false !== strpos( (string) $_SERVER['USER'], 'wpe' ) ) {
	fwrite( STDERR, "Refusing: use _import_fresh.php on WP Engine (wp eval-file ...)\n" );
	exit( 1 );
}
if ( is_dir( '/nas/content/live' ) ) {
	fwrite( STDERR, "Refusing: WP Engine detected. Run: wp eval-file tools/gbp-reviews/_import_fresh.php\n" );
	exit( 1 );
}

$mysqli = @new mysqli( 'localhost', 'root', '', 'dte' );
if ( $mysqli->connect_errno ) {
	fwrite( STDERR, 'DB connect failed: ' . $mysqli->connect_error . "\n" );
	fwrite( STDERR, "On WP Engine use: wp eval-file tools/gbp-reviews/_import_fresh.php\n" );
	exit( 1 );
}
$mysqli->set_charset( 'utf8mb4' );

function dte_path_norm( $value ) {
	$value = trim( (string) $value );
	$value = '/' . trim( $value, '/' );
	$value = preg_replace( '#/+#', '/', $value );
	if ( ! is_string( $value ) || '/' === $value ) {
		return '/';
	}
	return rtrim( $value, '/' );
}

$fh = fopen( $csv, 'r' );
$header = fgetcsv( $fh );
$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
$keys = array();
foreach ( $header as $i => $col ) {
	$keys[ $i ] = strtolower( trim( (string) $col ) );
}

$rows = array();
$pages = array();
$meta  = array();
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
	$page = dte_path_norm( $item['seen_on_page'] ?? '' );
	$item['seen_on_page'] = $page;
	if ( (int) ( $item['rating'] ?? 0 ) !== 5 ) {
		continue;
	}
	if ( trim( $item['author'] ?? '' ) === '' || trim( $item['body'] ?? '' ) === '' ) {
		continue;
	}
	$rows[] = $item;
	$pages[ $page ] = true;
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

echo 'rows=' . count( $rows ) . ' pages=' . count( $pages ) . "\n";

// Clear only pages present in this CSV (skipped wrong mappings keep old rows).
$del = $mysqli->prepare( 'DELETE FROM wp_dte_reviews WHERE seen_on_page = ?' );
foreach ( array_keys( $pages ) as $page ) {
	$del->bind_param( 's', $page );
	$del->execute();
	echo "cleared {$page}: " . $del->affected_rows . "\n";
}
$del->close();

$max = (int) $mysqli->query( 'SELECT COALESCE(MAX(menu_order),0) AS m FROM wp_dte_reviews' )->fetch_assoc()['m'];
$ins = $mysqli->prepare(
	'INSERT INTO wp_dte_reviews (author, rating, reviewed_at, body, seen_on_page, menu_order) VALUES (?,?,?,?,?,?)'
);
$added = 0;
foreach ( $rows as $item ) {
	++$max;
	$author = $item['author'];
	$rating = 5;
	$date   = $item['date'];
	$body   = $item['body'];
	$page   = $item['seen_on_page'];
	$ins->bind_param( 'sisssi', $author, $rating, $date, $body, $page, $max );
	if ( $ins->execute() ) {
		++$added;
	} else {
		fwrite( STDERR, 'insert fail: ' . $ins->error . "\n" );
	}
}
$ins->close();
echo "added={$added}\n";

// Merge place meta into wp_options (autoload no).
$opt_name = 'dte_reviews_place_meta';
$existing = array();
$res = $mysqli->query( "SELECT option_value FROM wp_options WHERE option_name = '" . $mysqli->real_escape_string( $opt_name ) . "' LIMIT 1" );
if ( $res && $row = $res->fetch_assoc() ) {
	$parsed = @unserialize( $row['option_value'] );
	if ( is_array( $parsed ) ) {
		$existing = $parsed;
	}
}
foreach ( $meta as $page => $m ) {
	$existing[ $page ] = $m;
}
$serialized = serialize( $existing );
$esc_name   = $mysqli->real_escape_string( $opt_name );
$esc_val    = $mysqli->real_escape_string( $serialized );
$exists     = (int) $mysqli->query( "SELECT COUNT(*) AS c FROM wp_options WHERE option_name = '{$esc_name}'" )->fetch_assoc()['c'];
if ( $exists ) {
	$mysqli->query( "UPDATE wp_options SET option_value = '{$esc_val}', autoload = 'no' WHERE option_name = '{$esc_name}'" );
} else {
	$mysqli->query( "INSERT INTO wp_options (option_name, option_value, autoload) VALUES ('{$esc_name}', '{$esc_val}', 'no')" );
}
echo 'place_meta_paths=' . count( $existing ) . "\n";

$check = array( '/carmel', '/des-moines', '/knoxville', '/scottsdale', '/tulsa', '/katy', '/murfreesboro', '/west-houston' );
foreach ( $check as $page ) {
	$stmt = $mysqli->prepare( 'SELECT COUNT(*) AS c FROM wp_dte_reviews WHERE seen_on_page = ? AND rating = 5' );
	$stmt->bind_param( 's', $page );
	$stmt->execute();
	$c = (int) $stmt->get_result()->fetch_assoc()['c'];
	$stmt->close();
	$m = $existing[ $page ] ?? array();
	$rc = $m['place_rating_count'] ?? '-';
	$pr = $m['place_rating'] ?? '-';
	echo "{$page} five-star_rows={$c} meta_count={$rc} meta_rating={$pr}\n";
}

$mysqli->close();
echo "DONE\n";
