<?php

function dte_classes_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/classes-fields.php';
    }
    return $fields;
}

function dte_classes_sections() {
    return array(
        'header'                                      => 'Header and menu',
        'hero'                                        => 'Hero',
        'dog-training-classes'                        => 'Dog Training Classes',
        'our-dog-training-classes'                    => 'Our Dog Training Classes',
        'get-your-free-assessment'                    => 'Get Your Free Assessment',
        'why-are-dog-training-classes-important'      => 'Why Are Dog Training Classes Important?',
        'hear-from-our-customers'                     => 'Hear From Our Customers',
        'photo-gallery'                               => 'Photo Gallery',
        'benefits-of-dog-training-classes'            => 'Benefits of Dog Training Classes',
        'positive-reinforcement-only'                 => 'Positive Reinforcement Only',
        'empowering-owners-with-dog-training-classes' => 'Empowering Owners With Dog Training Classes',
        'educate-empower-elevate-elite'               => 'Educate, Empower, Elevate, Elite',
        'dte-the-best-choice-for-dog-training-classes' => 'DTE: the Best Choice for Dog Training Classes',
        'footer'                                      => 'Footer',
    );
}

function dte_classes_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_classes',
        'Classes',
        'Edit the classes page. Text, links, and images update in the preview.',
        290,
        dte_classes_sections(),
        dte_classes_fields()
    );
}

function dte_classes_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/classes')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_classes_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/classes')) {
        return $template;
    }
    return get_template_directory() . '/classes.php';
}

add_action('customize_register', 'dte_classes_customize_register');
add_action('template_redirect', 'dte_classes_prepare_request', 1);
add_filter('template_include', 'dte_classes_template', 99);
