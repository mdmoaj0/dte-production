<?php

function dte_staying_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/staying-and-coming-fields.php';
    }
    return $fields;
}

function dte_staying_sections() {
    return array(
        'header'                        => 'Header and menu',
        'hero'                          => 'Hero',
        'staying-and-coming-training'   => 'Staying and Coming Training',
        'get-your-free-assessment'      => 'Get Your Free Assessment',
        'staying-and-coming'            => 'Additional Behavioral Training',
        'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
        'hear-from-our-customers'       => 'Hear From Our Customers',
        'footer'                        => 'Footer',
    );
}

function dte_staying_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_staying',
        'Staying and coming training',
        'Edit the staying and coming dog training page. Text, links, and images update in the preview.',
        130,
        dte_staying_sections(),
        dte_staying_fields()
    );
}

function dte_staying_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/behavior-solutions/staying-and-coming')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_staying_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/behavior-solutions/staying-and-coming')) {
        return $template;
    }
    return get_template_directory() . '/behavior-solutions-staying-and-coming.php';
}

add_action('customize_register', 'dte_staying_customize_register');
add_action('template_redirect', 'dte_staying_prepare_request', 1);
add_filter('template_include', 'dte_staying_template', 99);
