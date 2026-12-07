<?php

function dte_ecollar_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-in-the-community-e-collar-fields.php';
    }
    return $fields;
}

function dte_ecollar_sections() {
    return array(
        'header'                                  => 'Header and menu',
        'hero'                                    => 'Hero',
        'arrow-separator'                         => 'Arrow Separator',
        'e-collar-dog-training'                   => 'E-Collar Dog Training',
        'shock-collars-vs-electronic-dog-collars' => 'Shock Collars vs. Electronic Dog Collars',
        'get-your-free-assessment'                => 'Get Your Free Assessment',
        'photo-gallery'                           => 'Photo Gallery',
        'the-role-of-positive-reinforcement'      => 'The Role of Positive Reinforcement',
        'the-dog-training-elite-difference'       => 'The Dog Training Elite Difference',
        'hear-from-our-customers'                 => 'Hear From Our Customers',
        'footer'                                  => 'Footer',
    );
}

function dte_ecollar_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_ecollar',
        'E-Collar in Dog Training',
        'Edit the e-collar in dog training page. Text, links, and images update in the preview.',
        260,
        dte_ecollar_sections(),
        dte_ecollar_fields()
    );
}

function dte_ecollar_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/about/in-the-community/e-collar-dog-training')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_ecollar_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/about/in-the-community/e-collar-dog-training')) {
        return $template;
    }
    return get_template_directory() . '/about-in-the-community-e-collar-dog-training.php';
}

add_action('customize_register', 'dte_ecollar_customize_register');
add_action('template_redirect', 'dte_ecollar_prepare_request', 1);
add_filter('template_include', 'dte_ecollar_template', 99);
