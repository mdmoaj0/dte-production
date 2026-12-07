<?php

function dte_puppy_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/puppy-fields.php';
    }
    return $fields;
}

function dte_puppy_sections() {
    return array(
        'header'                        => 'Header and menu',
        'hero'                          => 'Hero',
        'expert-puppy-trainers'         => 'Expert Puppy Trainers',
        'puppy-essentials-webinar'      => 'Puppy Essentials Webinar',
        'puppy-webinar-form'            => 'Puppy Webinar Form',
        'importance-of-puppy-training'  => 'The Importance of Puppy Training',
        'get-your-free-assessment'      => 'Get Your Free Assessment',
        'hear-from-our-customers'       => 'Hear From Our Customers',
        'in-home-puppy-training'        => 'In-Home Puppy Training',
        'start-puppy-training-early'    => 'Start Puppy Training Early',
        'additional-puppy-training-info' => 'Additional Puppy Training Info',
        'puppy-training'                => 'Puppy Trainers',
        'how-puppy-training-works'      => 'How Puppy Training Works',
        'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
        'tips-on-how-to-bond'           => 'Tips on How to Bond',
        'footer'                        => 'Footer',
    );
}

function dte_puppy_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_puppy',
        'Puppy training',
        'Edit the puppy training page. Text, links, and images update in the preview.',
        30,
        dte_puppy_sections(),
        dte_puppy_fields()
    );
}

function dte_puppy_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/training/puppy')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_puppy_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/training/puppy')) {
        return $template;
    }
    return get_template_directory() . '/training-puppy.php';
}

add_action('customize_register', 'dte_puppy_customize_register');
add_action('template_redirect', 'dte_puppy_prepare_request', 1);
add_filter('template_include', 'dte_puppy_template', 99);
