<?php
/**
 * Template Name: Privacy Policy
 *
 * Renders the live Privacy Policy chrome and injects editable page content
 * from the WordPress editor (Pages → Privacy Policy).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

ob_start();
get_template_part( 'template-parts/privacy-policy/header' );
get_template_part( 'template-parts/privacy-policy/main-before' );

$post = get_queried_object();
$content = ( $post instanceof WP_Post ) ? (string) $post->post_content : '';
if ( trim( $content ) === '<!-- dte-page -->' ) {
	$content = '';
}

// Output saved HTML as-is so legal markup and typography match the live design.
// wpautop / wptexturize would rewrite quotes and break tables/lists.
echo $content;

get_template_part( 'template-parts/privacy-policy/main-after' );
get_template_part( 'template-parts/privacy-policy/footer' );

$html = ob_get_clean();
$html = dte_enhance_html( $html );
if ( is_customize_preview() ) {
	$html = dte_home_customizer_preview( $html );
} else {
	$html = dte_inject_admin_bar( $html );
}

echo $html;
