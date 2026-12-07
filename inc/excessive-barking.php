<?php

function dte_barking_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/excessive-barking-fields.php';
    }
    return $fields;
}

function dte_barking_sections() {
    return array(
        'header'                        => 'Header and menu',
        'hero'                          => 'Hero',
        'excessive-barking-training'    => 'Excessive Barking Training',
        'get-your-free-assessment'      => 'Get Your Free Assessment',
        'excessive-barking'             => 'Additional Behavioral Training',
        'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
        'hear-from-our-customers'       => 'Hear From Our Customers',
        'footer'                        => 'Footer',
    );
}

function dte_barking_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_barking',
        'Excessive barking behavior training',
        'Edit the excessive barking behavior training page. Text, links, and images update in the preview.',
        120,
        dte_barking_sections(),
        dte_barking_fields()
    );
}

function dte_barking_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/behavior-solutions/excessive-barking')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_barking_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/behavior-solutions/excessive-barking')) {
        return $template;
    }
    return get_template_directory() . '/behavior-solutions-excessive-barking.php';
}

add_action('customize_register', 'dte_barking_customize_register');
add_action('template_redirect', 'dte_barking_prepare_request', 1);
add_filter('template_include', 'dte_barking_template', 99);
