<?php

function dte_potty_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/potty-training-fields.php';
    }
    return $fields;
}

function dte_potty_sections() {
    return array(
        'header'                                            => 'Header and menu',
        'hero'                                              => 'Hero',
        'dog-potty-training'                                => 'Dog Potty Training',
        'potty-training-is-where-obedience-begins'          => 'Potty Training Is Where Obedience Begins',
        'hear-from-our-customers'                           => 'Hear From Our Customers',
        'get-your-free-assessment'                          => 'Get Your Free Assessment',
        'what-works-potty-training-tips-from-real-trainers' => 'Potty Training Tips from Real Trainers',
        'how-we-help-at-dog-training-elite'                 => 'How We Help at Dog Training Elite',
        'potty-training'                                    => 'Additional Behavioral Training',
        'your-puppy-potty-trainer'                          => 'Your Puppy Potty Trainer',
        'educate-empower-elevate-elite'                     => 'Educate, Empower, Elevate, Elite',
        'footer'                                            => 'Footer',
    );
}

function dte_potty_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_potty',
        'Potty training',
        'Edit the potty training page. Text, links, and images update in the preview.',
        150,
        dte_potty_sections(),
        dte_potty_fields()
    );
}

function dte_potty_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/behavior-solutions/potty-training')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_potty_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/behavior-solutions/potty-training')) {
        return $template;
    }
    return get_template_directory() . '/behavior-solutions-potty-training.php';
}

add_action('customize_register', 'dte_potty_customize_register');
add_action('template_redirect', 'dte_potty_prepare_request', 1);
add_filter('template_include', 'dte_potty_template', 99);
