<?php

function dte_pupcls_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/classes-puppy-fields.php';
    }
    return $fields;
}

function dte_pupcls_sections() {
    return array(
        'header'                                       => 'Header and menu',
        'hero'                                         => 'Hero',
        'professional-training-with-dog-training-elite' => 'Professional Training with Dog Training Elite',
        'get-your-free-assessment'                     => 'Get Your Free Assessment',
        'the-benefits-of-puppy-training'               => 'The Benefits of Puppy Training',
        'puppy-training-class-prices'                  => 'Puppy Training Class Prices',
        'more-classes-we-offer'                        => 'More Classes We Offer',
        'hear-from-our-customers'                      => 'Hear From Our Customers',
        'training-essentials-for-your-puppy'           => 'Training Essentials for Your Puppy',
        'educate-empower-elevate-elite'                => 'Educate, Empower, Elevate, Elite',
        'start-training-today'                         => 'Start Training Today',
        'footer'                                       => 'Footer',
    );
}

function dte_pupcls_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_pupcls',
        'Puppy Classes',
        'Edit the puppy classes page. Text, links, and images update in the preview.',
        300,
        dte_pupcls_sections(),
        dte_pupcls_fields()
    );
}

function dte_pupcls_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/classes/puppy')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_pupcls_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/classes/puppy')) {
        return $template;
    }
    return get_template_directory() . '/classes-puppy.php';
}

add_action('customize_register', 'dte_pupcls_customize_register');
add_action('template_redirect', 'dte_pupcls_prepare_request', 1);
add_filter('template_include', 'dte_pupcls_template', 99);
