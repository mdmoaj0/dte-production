<?php
/**
 * Proxy legacy Ninthroot booking AJAX onto this WordPress install.
 *
 * Book Online (and zip → location) still call /ajax/contact/* and
 * /ajax/franchise/*. Those endpoints do not exist in WordPress. While this
 * host is not production, forward them to the live Ninthroot origin so the
 * scheduler modal works on local and WP Engine staging.
 *
 * After DNS cutover, set DTE_LEGACY_AJAX_ORIGIN in wp-config.php to a
 * preserved Ninthroot host if Book Online must keep working. Without that
 * constant on production, this proxy stays off (avoids looping to itself).
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upstream origin for legacy /ajax/* booking routes.
 *
 * @return string Absolute origin with no trailing slash, or empty to disable.
 */
function dte_legacy_ajax_origin() {
	if ( defined( 'DTE_LEGACY_AJAX_ORIGIN' ) ) {
		$origin = untrailingslashit( (string) DTE_LEGACY_AJAX_ORIGIN );
		return $origin !== '' ? $origin : '';
	}

	// Staging / local only — production would loop onto itself after cutover.
	if ( function_exists( 'dte_request_is_staging' ) && dte_request_is_staging() ) {
		return 'https://dogtrainingelite.com';
	}

	return '';
}

/**
 * Whether the current request is a legacy booking AJAX path we should proxy.
 *
 * @param string $path Normalized request path.
 * @return bool
 */
function dte_is_legacy_ajax_path( $path ) {
	$path = (string) $path;
	return (
		strpos( $path, '/ajax/contact/' ) === 0
		|| strpos( $path, '/ajax/franchise/' ) === 0
	);
}

/**
 * Forward /ajax/contact/* and /ajax/franchise/* to the Ninthroot origin.
 */
function dte_proxy_legacy_ajax() {
	if ( is_admin() || wp_doing_cron() ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}

	$path = function_exists( 'dte_request_path' ) ? dte_request_path() : '';
	if ( $path === '' || ! dte_is_legacy_ajax_path( $path ) ) {
		return;
	}

	$origin = dte_legacy_ajax_origin();
	if ( $origin === '' ) {
		status_header( 503 );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		echo wp_json_encode(
			array(
				'result' => array(
					'type'    => 'error',
					'message' => 'Booking scheduler is not available on this host.',
				),
			)
		);
		exit;
	}

	$query = isset( $_SERVER['QUERY_STRING'] ) ? (string) $_SERVER['QUERY_STRING'] : '';
	$url   = $origin . $path;
	if ( $query !== '' ) {
		$url .= '?' . $query;
	}

	$method  = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
	$headers = array(
		'Accept'           => '*/*',
		'X-Requested-With' => 'XMLHttpRequest',
		'User-Agent'       => 'DogTrainingElite-WP-AjaxProxy/1.0',
		'Referer'          => $origin . '/',
	);

	$args = array(
		'method'      => $method,
		'timeout'     => 45,
		'redirection' => 3,
		'headers'     => $headers,
		'sslverify'   => true,
	);

	if ( in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) ) {
		$raw = file_get_contents( 'php://input' );
		if ( ! is_string( $raw ) ) {
			$raw = '';
		}
		if ( $raw === '' && ! empty( $_POST ) ) {
			$args['body'] = wp_unslash( $_POST );
		} else {
			$args['body'] = $raw;
		}
		$content_type = isset( $_SERVER['CONTENT_TYPE'] ) ? (string) $_SERVER['CONTENT_TYPE'] : '';
		if ( $content_type === '' && isset( $_SERVER['HTTP_CONTENT_TYPE'] ) ) {
			$content_type = (string) $_SERVER['HTTP_CONTENT_TYPE'];
		}
		if ( $content_type !== '' ) {
			$args['headers']['Content-Type'] = $content_type;
		} elseif ( is_array( $args['body'] ) ) {
			$args['headers']['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
		}
	}

	$response = wp_remote_request( $url, $args );
	if ( is_wp_error( $response ) ) {
		status_header( 502 );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		echo wp_json_encode(
			array(
				'result' => array(
					'type'    => 'error',
					'message' => 'Unable to reach booking scheduler.',
				),
			)
		);
		exit;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code < 100 || $code > 599 ) {
		$code = 502;
	}
	status_header( $code );
	nocache_headers();

	$content_type = wp_remote_retrieve_header( $response, 'content-type' );
	if ( is_string( $content_type ) && $content_type !== '' ) {
		header( 'Content-Type: ' . $content_type );
	} else {
		header( 'Content-Type: text/plain; charset=utf-8' );
	}

	$body = wp_remote_retrieve_body( $response );
	echo is_string( $body ) ? $body : '';
	exit;
}

add_action( 'template_redirect', 'dte_proxy_legacy_ajax', -1 );
