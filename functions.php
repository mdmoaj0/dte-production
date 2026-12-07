<?php

require_once get_template_directory() . '/backend/inc/bootstrap.php';
require_once get_template_directory() . '/inc/staging.php';
// Book Online proxy — must ship with deploys. Soft-load so a missing file
// cannot take down Free Assessment / the whole theme (WP Engine fatal alert).
$dte_ajax_proxy = get_template_directory() . '/inc/ajax-proxy.php';
if ( is_readable( $dte_ajax_proxy ) ) {
	require_once $dte_ajax_proxy;
} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
	error_log( 'DTE: missing inc/ajax-proxy.php — Book Online scheduler proxy disabled.' );
}
require_once get_template_directory() . '/inc/mirror.php';
require_once get_template_directory() . '/inc/front.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/obedience.php';
require_once get_template_directory() . '/inc/puppy.php';
require_once get_template_directory() . '/inc/service-dog.php';
require_once get_template_directory() . '/inc/anxiety-aggression.php';
require_once get_template_directory() . '/inc/therapy-dog.php';
require_once get_template_directory() . '/inc/personal-protection.php';
require_once get_template_directory() . '/inc/group-classes.php';
require_once get_template_directory() . '/inc/socialization.php';
require_once get_template_directory() . '/inc/biting.php';
require_once get_template_directory() . '/inc/fear-and-reactiveness.php';
require_once get_template_directory() . '/inc/excessive-barking.php';
require_once get_template_directory() . '/inc/staying-and-coming.php';
require_once get_template_directory() . '/inc/destructive-chewing-and-digging.php';
require_once get_template_directory() . '/inc/potty-training.php';
require_once get_template_directory() . '/inc/behavior-solutions-separation-anxiety.php';
require_once get_template_directory() . '/inc/behavior-solutions.php';
require_once get_template_directory() . '/inc/training.php';
require_once get_template_directory() . '/inc/about.php';
require_once get_template_directory() . '/inc/about-reviews.php';
require_once get_template_directory() . '/inc/about-faqs.php';
require_once get_template_directory() . '/inc/blog-page.php';
require_once get_template_directory() . '/inc/about-meet-trainers.php';
require_once get_template_directory() . '/inc/about-gallery.php';
require_once get_template_directory() . '/inc/about-careers.php';
require_once get_template_directory() . '/inc/about-in-the-community.php';
require_once get_template_directory() . '/inc/about-in-the-community-e-collar.php';
require_once get_template_directory() . '/inc/about-in-the-community-military.php';
require_once get_template_directory() . '/inc/classes.php';
require_once get_template_directory() . '/inc/classes-puppy.php';
require_once get_template_directory() . '/inc/classes-puppy-socialization.php';
require_once get_template_directory() . '/inc/locations.php';
require_once get_template_directory() . '/inc/analytics.php';
require_once get_template_directory() . '/inc/blog-posts.php';
require_once get_template_directory() . '/inc/blog-wp.php';
require_once get_template_directory() . '/inc/blog-pages.php';
require_once get_template_directory() . '/inc/location-pages.php';
require_once get_template_directory() . '/inc/location-social.php';
require_once get_template_directory() . '/inc/reviews.php';
require_once get_template_directory() . '/inc/leave-review.php';
require_once get_template_directory() . '/inc/team.php';
require_once get_template_directory() . '/inc/records-admin.php';
require_once get_template_directory() . '/inc/faqs.php';
require_once get_template_directory() . '/inc/gallery.php';
require_once get_template_directory() . '/inc/not-found.php';
require_once get_template_directory() . '/inc/pages.php';
require_once get_template_directory() . '/inc/page-locations.php';
require_once get_template_directory() . '/inc/a2p-compliance.php';
require_once get_template_directory() . '/inc/settings.php';
require_once get_template_directory() . '/inc/sitemap.php';
