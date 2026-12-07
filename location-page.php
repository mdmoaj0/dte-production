<?php
/**
 * Template Name: Location Page
 *
 * Renders a downloaded Denver or Montgomery County page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$path = function_exists( 'dte_request_path' ) ? dte_request_path() : '/';
$html = function_exists( 'dte_location_page_html' ) ? dte_location_page_html( $path ) : '';
if ( $html === '' ) {
	if ( function_exists( 'dte_render_not_found' ) ) {
		dte_render_not_found();
	}
	status_header( 404 );
	exit;
}

if ( function_exists( 'dte_enhance_html' ) ) {
	$html = dte_enhance_html( $html );
}
if ( function_exists( 'dte_apply_location_tracking_request' ) ) {
	$html = dte_apply_location_tracking_request( $html );
}
if ( function_exists( 'dte_inject_admin_bar' ) && ! is_customize_preview() ) {
	$html = dte_inject_admin_bar( $html );
}

echo $html;
