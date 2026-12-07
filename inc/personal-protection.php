<?php

function dte_protect_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/personal-protection-fields.php';
    }
    return $fields;
}

function dte_protect_sections() {
    return array(
        'header'                                    => 'Header and menu',
        'hero'                                      => 'Hero',
        'protection-dog-training-benefits'          => 'Feel Safer with Professional Training from DTE',
        'we-focus-on-protection-not-aggression'     => 'We Focus on Protection, Not Aggression',
        'get-your-free-assessment'                  => 'Get Your Free Assessment',
        'hear-from-our-customers'                   => 'Hear From Our Customers',
        'how-we-train-personal-protection-dogs'     => 'How We Train Personal Protection Dogs',
        'additional-training-programs'              => 'Additional Training Programs',
        'why-choose-dte-for-protection-dog-training' => 'Why Choose DTE for Protection Dog Training?',
        'educate-empower-elevate-elite'             => 'Educate, Empower, Elevate, Elite',
        'protection-dog-training'                   => 'Start Training Your Protection Dog Today',
        'footer'                                    => 'Footer',
    );
}

function dte_protect_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_protect',
        'Personal protection dog training',
        'Edit the personal protection dog training page. Text, links, and images update in the preview.',
        70,
        dte_protect_sections(),
        dte_protect_fields()
    );
}

function dte_protect_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/training/personal-protection')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_protect_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/training/personal-protection')) {
        return $template;
    }
    return get_template_directory() . '/training-personal-protection.php';
}

add_action('customize_register', 'dte_protect_customize_register');
add_action('template_redirect', 'dte_protect_prepare_request', 1);
add_filter('template_include', 'dte_protect_template', 99);
