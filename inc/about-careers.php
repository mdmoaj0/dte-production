<?php

function dte_careers_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-careers-fields.php';
    }
    return $fields;
}

function dte_careers_sections() {
    return array(
        'header'                            => 'Header and menu',
        'hero'                              => 'Hero',
        'looking-for-an-exceptional-career' => 'Looking for an Exceptional Career?',
        'about-dog-training-elite'          => 'About Dog Training Elite',
        'hear-from-our-customers'           => 'Hear From Our Customers',
        'educate-empower-elevate-elite'     => 'Educate, Empower, Elevate, Elite',
        'photo-gallery'                     => 'Photo Gallery',
        'partner-badges'                    => 'Partner Badges',
        'footer'                            => 'Footer',
    );
}

function dte_careers_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_careers',
        'Careers',
        'Edit the careers page. Text, links, and images update in the preview.',
        240,
        dte_careers_sections(),
        dte_careers_fields()
    );
}

function dte_careers_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/about/careers')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_careers_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/about/careers')) {
        return $template;
    }
    return get_template_directory() . '/about-careers.php';
}

add_action('customize_register', 'dte_careers_customize_register');
add_action('template_redirect', 'dte_careers_prepare_request', 1);
add_filter('template_include', 'dte_careers_template', 99);
