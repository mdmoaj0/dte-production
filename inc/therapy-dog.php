<?php

function dte_therapy_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/therapy-dog-fields.php';
    }
    return $fields;
}

function dte_therapy_sections() {
    return array(
        'header'                             => 'Header and menu',
        'hero'                               => 'Hero',
        'what-is-a-therapy-dog'              => 'What is a Therapy Dog?',
        'how-does-a-dog-become-a-therapy-dog' => 'How Does a Dog Become a Therapy Dog?',
        'get-your-free-assessment'           => 'Get Your Free Assessment',
        'hear-from-our-customers'            => 'Hear From Our Customers',
        'benefits-of-therapy-dogs'           => 'Benefits of Therapy Dogs',
        'therapy-dog-handlers'               => 'Therapy Dog Handlers',
        'additional-training-programs'       => 'Additional Training Programs',
        'therapy-dog-trainer'                => 'Why Choose DTE for Therapy Dog Training?',
        'educate-empower-elevate-elite'      => 'Educate, Empower, Elevate, Elite',
        'esa-vs-therapy-vs-service-animals'  => 'ESA vs. Therapy vs. Service Animals',
        'footer'                             => 'Footer',
    );
}

function dte_therapy_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_therapy',
        'Therapy dog training',
        'Edit the therapy dog training page. Text, links, and images update in the preview.',
        60,
        dte_therapy_sections(),
        dte_therapy_fields()
    );
}

function dte_therapy_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/training/therapy-dog-training-program')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_therapy_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/training/therapy-dog-training-program')) {
        return $template;
    }
    return get_template_directory() . '/training-therapy-dog.php';
}

add_action('customize_register', 'dte_therapy_customize_register');
add_action('template_redirect', 'dte_therapy_prepare_request', 1);
add_filter('template_include', 'dte_therapy_template', 99);
