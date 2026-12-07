<?php

function dte_sepanx_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/behavior-solutions-separation-anxiety-fields.php';
    }
    return $fields;
}

function dte_sepanx_sections() {
    return array(
        'header'                               => 'Header and menu',
        'hero'                                 => 'Hero',
        'separation-anxiety-training-for-dogs' => 'Separation Anxiety Training for Dogs',
        'get-your-free-assessment'             => 'Get Your Free Assessment',
        'additional-behavioral-training'       => 'Additional Behavioral Training',
        'educate-empower-elevate-elite'        => 'Educate, Empower, Elevate, Elite',
        'hear-from-our-customers'              => 'Hear From Our Customers',
        'footer'                               => 'Footer',
    );
}

function dte_sepanx_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_sepanx',
        'Separation Anxiety',
        'Edit the separation anxiety page. Text, links, and images update in the preview.',
        280,
        dte_sepanx_sections(),
        dte_sepanx_fields()
    );
}

function dte_sepanx_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/behavior-solutions/separation-anxiety')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_sepanx_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/behavior-solutions/separation-anxiety')) {
        return $template;
    }
    return get_template_directory() . '/behavior-solutions-separation-anxiety.php';
}

add_action('customize_register', 'dte_sepanx_customize_register');
add_action('template_redirect', 'dte_sepanx_prepare_request', 1);
add_filter('template_include', 'dte_sepanx_template', 99);
