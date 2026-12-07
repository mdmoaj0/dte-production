<?php

function dte_comm_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-in-the-community-fields.php';
    }
    return $fields;
}

function dte_comm_sections() {
    return array(
        'header'                            => 'Header and menu',
        'hero'                              => 'Hero',
        'our-local-dog-training-could-help' => 'Our Local Dog Training Could Help',
        'get-your-free-assessment'          => 'Get Your Free Assessment',
        'hear-from-our-customers'           => 'Hear From Our Customers',
        'our-training-method'               => 'Our Training Method',
        'we-also-offer'                     => 'We Also Offer',
        'educate-empower-elevate-elite'     => 'Educate, Empower, Elevate, Elite',
        'local-dog-trainers'                => 'Local Dog Trainers',
        'footer'                            => 'Footer',
    );
}

function dte_comm_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_comm',
        'In the Community',
        'Edit the community page. Text, links, and images update in the preview.',
        250,
        dte_comm_sections(),
        dte_comm_fields()
    );
}

function dte_comm_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/about/in-the-community')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_comm_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/about/in-the-community')) {
        return $template;
    }
    return get_template_directory() . '/about-in-the-community.php';
}

add_action('customize_register', 'dte_comm_customize_register');
add_action('template_redirect', 'dte_comm_prepare_request', 1);
add_filter('template_include', 'dte_comm_template', 99);
