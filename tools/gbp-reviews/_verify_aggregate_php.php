<?php
/**
 * Stubbed unit test for AggregateRating rewrite (no WP DB needed).
 */
function dte_json_object_end( $html, $start ) {
	$length = strlen( $html );
	$depth  = 0;
	$quote  = '';
	for ( $i = $start; $i < $length; $i++ ) {
		$char = $html[ $i ];
		if ( '' !== $quote ) {
			if ( '\\' === $char ) {
				++$i;
				continue;
			}
			if ( $char === $quote ) {
				$quote = '';
			}
			continue;
		}
		if ( '"' === $char || "'" === $char ) {
			$quote = $char;
			continue;
		}
		if ( '{' === $char ) {
			++$depth;
		} elseif ( '}' === $char ) {
			--$depth;
			if ( 0 === $depth ) {
				return $i + 1;
			}
		}
	}
	return false;
}

function dte_reviews_page_path( $value ) {
	$value = '/' . trim( (string) $value, '/' );
	$value = preg_replace( '#/+#', '/', $value );
	return ( ! is_string( $value ) || '/' === $value ) ? '/' : rtrim( $value, '/' );
}

$META = array(
	'/carmel'    => array( 'place_rating' => '5', 'place_rating_count' => '164' ),
	'/knoxville' => array( 'place_rating' => '5', 'place_rating_count' => '226' ),
);

function dte_reviews_get_place_meta( $path ) {
	global $META;
	$path = dte_reviews_page_path( $path );
	return $META[ $path ] ?? array();
}

// Copied logic from clean_theme/inc/reviews.php
function dte_reviews_apply_aggregate_rating( $html, $path ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$meta = dte_reviews_get_place_meta( $path );
	if ( ! $meta ) {
		return $html;
	}
	$count  = isset( $meta['place_rating_count'] ) ? trim( (string) $meta['place_rating_count'] ) : '';
	$rating = isset( $meta['place_rating'] ) ? trim( (string) $meta['place_rating'] ) : '';
	if ( '' === $count && '' === $rating ) {
		return $html;
	}
	if ( '' !== $count && ! preg_match( '/^\d+$/', $count ) ) {
		$count = '';
	}
	if ( '' !== $rating && ! preg_match( '/^\d+(\.\d+)?$/', $rating ) ) {
		$rating = '';
	}
	if ( '' === $count && '' === $rating ) {
		return $html;
	}

	$needle = '"@type": "AggregateRating"';
	$at     = strpos( $html, $needle );
	if ( false === $at ) {
		$needle = '"@type":"AggregateRating"';
		$at     = strpos( $html, $needle );
	}
	if ( false === $at ) {
		return $html;
	}

	$start = strrpos( substr( $html, 0, $at ), '{' );
	if ( false === $start ) {
		return $html;
	}
	$end = dte_json_object_end( $html, $start );
	if ( false === $end || $end <= $start || ( $end - $start ) > 800 ) {
		$end   = min( strlen( $html ), $at + 400 );
		$start = $at;
	}

	$block = substr( $html, $start, $end - $start );
	$orig  = $block;

	if ( '' !== $rating ) {
		$block = preg_replace(
			'/"ratingValue"\s*:\s*"?[\d.]+"?/',
			'"ratingValue": ' . $rating,
			$block,
			1
		);
	}
	if ( '' !== $count ) {
		$block = preg_replace(
			'/"ratingCount"\s*:\s*"?\d+"?/',
			'"ratingCount": "' . $count . '"',
			$block,
			1
		);
	}

	if ( ! is_string( $block ) || $block === $orig ) {
		return $html;
	}

	return substr( $html, 0, $start ) . $block . substr( $html, $end );
}

$html = file_get_contents( dirname( __DIR__, 2 ) . '/_tmp_tampa.html' );
if ( ! is_string( $html ) || $html === '' ) {
	fwrite( STDERR, "sample HTML missing\n" );
	exit( 1 );
}

$out = dte_reviews_apply_aggregate_rating( $html, '/carmel' );
if ( false === strpos( $out, '"ratingCount": "164"' ) ) {
	fwrite( STDERR, "FAIL carmel count not rewritten\n" );
	exit( 1 );
}
if ( substr_count( $out, 'AggregateRating' ) !== substr_count( $html, 'AggregateRating' ) ) {
	fwrite( STDERR, "FAIL AggregateRating block count changed\n" );
	exit( 1 );
}

$out2 = dte_reviews_apply_aggregate_rating( $html, '/knoxville' );
if ( false === strpos( $out2, '"ratingCount": "226"' ) ) {
	fwrite( STDERR, "FAIL knoxville count not rewritten\n" );
	exit( 1 );
}

$out3 = dte_reviews_apply_aggregate_rating( $html, '/scottsdale' );
if ( $out3 !== $html ) {
	fwrite( STDERR, "FAIL scottsdale should leave schema untouched (no meta)\n" );
	exit( 1 );
}

echo "AGGREGATE_PHP_VERIFY_OK\n";
