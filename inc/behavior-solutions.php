<?php

function dte_behave_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/behavior-solutions-fields.php';
    }
    return $fields;
}

function dte_behave_sections() {
    return array (
  'header' => 'Header and menu',
  'hero' => 'Hero',
  'dog-behavior-training' => 'Dog Behavior Training',
  'training-programs' => 'Our Behavioral Solution Programs',
  'get-your-free-assessment' => 'Get Your Free Assessment',
  'what-is-behavioral-training' => 'What is Behavioral Training?',
  'hear-from-our-customers' => 'Hear From Our Customers',
  'photo-gallery' => 'Photo Gallery',
  'behavior-training-techniques' => 'Behavior Training Techniques',
  'classical-conditioning' => 'Classical Conditioning, or the Pavlovian Model',
  'dog-behavior-training-2' => 'Your Expert Dog Behaviorist',
  'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
  'why-choose-dog-training-elite' => 'Why Choose Dog Training Elite?',
  'footer' => 'Footer',
);
}

function dte_behave_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_behave',
        'Behavior solutions',
        'Edit the behavior solutions page. Text, links, and images update in the preview.',
        160,
        dte_behave_sections(),
        dte_behave_fields()
    );
}

function dte_behave_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/behavior-solutions')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_behave_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/behavior-solutions')) {
        return $template;
    }
    return get_template_directory() . '/behavior-solutions.php';
}

add_action('customize_register', 'dte_behave_customize_register');
add_action('template_redirect', 'dte_behave_prepare_request', 1);
add_filter('template_include', 'dte_behave_template', 99);
