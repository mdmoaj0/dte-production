<?php

function dte_pupsoc_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/classes-puppy-socialization-fields.php';
    }
    return $fields;
}

function dte_pupsoc_sections() {
    return array(
        'header'                                         => 'Header and menu',
        'hero'                                           => 'Hero',
        'arrow-separator'                                => 'Hero Separator',
        'puppy-socialization-classes'                    => 'Puppy Socialization Classes',
        'the-importance-of-puppy-socialization'          => 'The Importance of Puppy Socialization',
        'get-your-free-assessment'                       => 'Get Your Free Assessment',
        'photo-gallery'                                  => 'Photo Gallery',
        'benefits-of-early-puppy-socialization-sessions' => 'Benefits of Early Puppy Socialization Sessions',
        'hear-from-our-customers'                        => 'Hear From Our Customers',
        'footer'                                         => 'Footer',
    );
}

function dte_pupsoc_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_pupsoc',
        'Puppy Socialization Classes',
        'Edit the puppy socialization classes page. Text, links, and images update in the preview.',
        310,
        dte_pupsoc_sections(),
        dte_pupsoc_fields()
    );
}

function dte_pupsoc_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/classes/puppy/socialization')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_pupsoc_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/classes/puppy/socialization')) {
        return $template;
    }
    return get_template_directory() . '/classes-puppy-socialization.php';
}

add_action('customize_register', 'dte_pupsoc_customize_register');
add_action('template_redirect', 'dte_pupsoc_prepare_request', 1);
add_filter('template_include', 'dte_pupsoc_template', 99);
