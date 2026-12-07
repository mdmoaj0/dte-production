<?php

function dte_chewing_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/destructive-chewing-and-digging-fields.php';
    }
    return $fields;
}

function dte_chewing_sections() {
    return array(
        'header'                                   => 'Header and menu',
        'hero'                                     => 'Hero',
        'destructive-chewing-and-digging-training' => 'Destructive Chewing and Digging Training',
        'get-your-free-assessment'                 => 'Get Your Free Assessment',
        'destructive-training'                     => 'Additional Behavioral Training',
        'educate-empower-elevate-elite'            => 'Educate, Empower, Elevate, Elite',
        'hear-from-our-customers'                  => 'Hear From Our Customers',
        'footer'                                   => 'Footer',
    );
}

function dte_chewing_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_chewing',
        'Destructive chewing and digging training',
        'Edit the destructive chewing and digging training page. Text, links, and images update in the preview.',
        140,
        dte_chewing_sections(),
        dte_chewing_fields()
    );
}

function dte_chewing_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/behavior-solutions/destructive-chewing-and-digging')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_chewing_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/behavior-solutions/destructive-chewing-and-digging')) {
        return $template;
    }
    return get_template_directory() . '/behavior-solutions-destructive-chewing-and-digging.php';
}

add_action('customize_register', 'dte_chewing_customize_register');
add_action('template_redirect', 'dte_chewing_prepare_request', 1);
add_filter('template_include', 'dte_chewing_template', 99);
