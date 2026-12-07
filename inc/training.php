<?php

function dte_train_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/training-fields.php';
    }
    return $fields;
}

function dte_train_sections() {
    return array (
  'header' => 'Header and menu',
  'hero' => 'Hero',
  'training-programs' => 'Our Training Programs',
  'k9-training' => 'K9 Training',
  'get-your-free-assessment' => 'Get Your Free Assessment',
  'positive-reinforcement-training' => 'Positive Reinforcement Training',
  'hear-from-our-customers' => 'Hear From Our Customers',
  'photo-gallery' => 'Photo Gallery',
  'our-balanced-theory' => 'Our Balanced Theory',
  'in-home-training' => 'In-Home Training',
  'off-leash-k9-training' => 'Off Leash K9 Training',
  'retired-k9-training' => 'Retired K9 Training',
  'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
  'schedule-your-free-in-home-consultation-today' => 'Schedule Your Free In-Home Consultation Today',
  'footer' => 'Footer',
);
}

function dte_train_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_train',
        'Training',
        'Edit the training page. Text, links, and images update in the preview.',
        170,
        dte_train_sections(),
        dte_train_fields()
    );
}

function dte_train_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/training')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_train_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/training')) {
        return $template;
    }
    return get_template_directory() . '/training.php';
}

add_action('customize_register', 'dte_train_customize_register');
add_action('template_redirect', 'dte_train_prepare_request', 1);
add_filter('template_include', 'dte_train_template', 99);
