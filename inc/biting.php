<?php

function dte_biting_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/biting-fields.php';
    }
    return $fields;
}

function dte_biting_sections() {
    return array(
        'header'                                => 'Header and menu',
        'hero'                                  => 'Hero',
        'dog-and-puppy-biting-training'         => 'Dog & Puppy Biting Training',
        'get-your-free-assessment'              => 'Get Your Free Assessment',
        'how-to-get-a-puppy-to-stop-biting'     => 'Teach them that Biting Hurts',
        'obedience-dog-training'                => 'Take it to the Next Level',
        'biting-training'                       => 'Additional Behavioral Training',
        'hear-from-our-customers'               => 'Hear From Our Customers',
        'what-to-avoid'                         => 'What to Avoid',
        'educate-empower-elevate-elite'         => 'Educate, Empower, Elevate, Elite',
        'contact-us-today-and-stop-puppy-biting' => 'Contact Us Today and Stop Puppy Biting',
        'footer'                                => 'Footer',
    );
}

function dte_biting_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_biting',
        'Biting behavior training',
        'Edit the dog biting behavior training page. Text, links, and images update in the preview.',
        100,
        dte_biting_sections(),
        dte_biting_fields()
    );
}

function dte_biting_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/behavior-solutions/biting')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_biting_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/behavior-solutions/biting')) {
        return $template;
    }
    return get_template_directory() . '/behavior-solutions-biting.php';
}

add_action('customize_register', 'dte_biting_customize_register');
add_action('template_redirect', 'dte_biting_prepare_request', 1);
add_filter('template_include', 'dte_biting_template', 99);
