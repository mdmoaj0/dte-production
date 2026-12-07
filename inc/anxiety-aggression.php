<?php

function dte_anxiety_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/anxiety-aggression-fields.php';
    }
    return $fields;
}

function dte_anxiety_sections() {
    return array(
        'header'                                            => 'Header and menu',
        'hero'                                              => 'Hero',
        'aggressive-dog-training-benefits'                  => 'Helping Dogs Feel Calm & Confident',
        'understanding-aggressive-behaviors-in-dogs'        => 'Understanding Aggressive Behaviors in Dogs',
        'get-your-free-assessment'                          => 'Get Your Free Assessment',
        'hear-from-our-customers'                           => 'Hear From Our Customers',
        'our-personalized-aggressive-dog-behavior-training' => 'Our Personalized Aggressive Dog Behavior Training',
        'additional-training-programs'                      => 'Additional Training Programs',
        'why-choose-dog-training-elite'                     => 'Why Choose Dog Training Elite?',
        'educate-empower-elevate-elite'                     => 'Educate, Empower, Elevate, Elite',
        'aggressive-dog-training'                           => 'Take the First Step Today',
        'footer'                                            => 'Footer',
    );
}

function dte_anxiety_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_anxiety',
        'Anxiety & aggression training',
        'Edit the anxiety and aggression training page. Text, links, and images update in the preview.',
        50,
        dte_anxiety_sections(),
        dte_anxiety_fields()
    );
}

function dte_anxiety_is_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return false;
    }
    if (!function_exists('dte_request_path')) {
        return false;
    }

    $path = dte_request_path();
    if ($path === '/training/anxiety-aggression/aggressive-dog-training') {
        return true;
    }

    return function_exists('dte_pages_request_is') && dte_pages_request_is('/training/anxiety-aggression');
}

function dte_anxiety_prepare_request() {
    if (!dte_anxiety_is_request()) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_anxiety_template($template) {
    if (!dte_anxiety_is_request()) {
        return $template;
    }
    return get_template_directory() . '/training-anxiety-aggression.php';
}

add_action('customize_register', 'dte_anxiety_customize_register');
add_action('template_redirect', 'dte_anxiety_prepare_request', 1);
add_filter('template_include', 'dte_anxiety_template', 99);
