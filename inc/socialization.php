<?php

function dte_social_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/socialization-fields.php';
    }
    return $fields;
}

function dte_social_sections() {
    return array(
        'header'                         => 'Header and menu',
        'hero'                           => 'Hero',
        'dog-socialization-classes'      => 'Dog Socialization Classes',
        'get-your-free-assessment'       => 'Get Your Free Assessment',
        'when-to-socialize-your-puppy'   => 'When to Socialize Your Puppy',
        'obedience-dog-training'         => 'What Do Our Dog Socialization Classes Look Like?',
        'additional-behavioral-training' => 'Additional Behavioral Training',
        'socialization-classes'          => 'Discover the Benefits of Socialization Classes Today',
        'educate-empower-elevate-elite'  => 'Educate, Empower, Elevate, Elite',
        'hear-from-our-customers'        => 'Hear From Our Customers',
        'footer'                         => 'Footer',
    );
}

function dte_social_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_social',
        'Socialization training',
        'Edit the dog socialization training page. Text, links, and images update in the preview.',
        90,
        dte_social_sections(),
        dte_social_fields()
    );
}

function dte_social_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/behavior-solutions/socialization')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_social_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/behavior-solutions/socialization')) {
        return $template;
    }
    return get_template_directory() . '/behavior-solutions-socialization.php';
}

add_action('customize_register', 'dte_social_customize_register');
add_action('template_redirect', 'dte_social_prepare_request', 1);
add_filter('template_include', 'dte_social_template', 99);
