<?php

function dte_galpg_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-gallery-fields.php';
    }
    return $fields;
}

function dte_galpg_sections() {
    return array(
        'header'                        => 'Header and menu',
        'hero'                          => 'Hero',
        'gallery-photos'                => 'Gallery Photos',
        'instagram-feed'                => 'Find Us On Instagram',
        'get-your-free-assessment'      => 'Get Your Free Assessment',
        'about-dog-training-elite'      => 'About Dog Training Elite',
        'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
        'hear-from-our-customers'       => 'Hear From Our Customers',
        'footer'                        => 'Footer',
    );
}

function dte_galpg_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_galpg',
        'Gallery',
        'Edit the gallery page. Text, links, and images update in the preview.',
        230,
        dte_galpg_sections(),
        dte_galpg_fields()
    );
}

function dte_galpg_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/about/gallery')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_galpg_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/about/gallery')) {
        return $template;
    }
    return get_template_directory() . '/about-gallery.php';
}

add_action('customize_register', 'dte_galpg_customize_register');
add_action('template_redirect', 'dte_galpg_prepare_request', 1);
add_filter('template_include', 'dte_galpg_template', 99);
