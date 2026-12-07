<?php

function dte_obedience_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/obedience-fields.php';
    }
    return $fields;
}

function dte_obedience_sections() {
    return array (
  'header' => 'Header and menu',
  'professional' => 'Hero',
  'dog-obedience-training' => 'Dog Obedience Training',
  'our-obedience-programs' => 'Our Obedience Programs',
  'get-your-free-assessment' => 'Get Your Free Assessment',
  'hear-from-our-customers' => 'Hear From Our Customers',
  'why-training-is-essential-for-obedience' => 'Why Training is Essential for Obedience',
  'obedience-dog-training' => 'Effective Training Through Positive Reinforcement and Classical Conditioning',
  'additional-obedience-training-info' => 'Additional Obedience Training Info',
  'what-to-expect-from-dog-training-elite-s-o' => 'What to Expect from Dog Training Elite’s Obedience Program',
  'your-dogs-future' => 'Start Your Training Today',
  'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
  'common-questions-about-obedience-training' => 'Common Questions About Obedience Training',
  'footer' => 'Footer',
);
}

function dte_obedience_part_slugs() {
    return array (
  0 => 'header',
  1 => 'main-open',
  2 => 'professional',
  3 => 'dog-obedience-training',
  4 => 'our-obedience-programs',
  5 => 'get-your-free-assessment',
  6 => 'hear-from-our-customers',
  7 => 'why-training-is-essential-for-obedience',
  8 => 'obedience-dog-training',
  9 => 'additional-obedience-training-info',
  10 => 'what-to-expect-from-dog-training-elite-s-o',
  11 => 'your-dogs-future',
  12 => 'educate-empower-elevate-elite',
  13 => 'common-questions-about-obedience-training',
  14 => 'main-close',
  15 => 'footer',
);
}

function dte_obedience_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_obey',
        'Obedience training',
        'Edit the obedience training page. Text, links, and images update in the preview.',
        20,
        dte_obedience_sections(),
        dte_obedience_fields()
    );
}

function dte_obedience_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/training/obedience')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_obedience_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/training/obedience')) {
        return $template;
    }
    return get_template_directory() . '/training-obedience.php';
}

add_action('customize_register', 'dte_obedience_customize_register');
add_action('template_redirect', 'dte_obedience_prepare_request', 1);
add_filter('template_include', 'dte_obedience_template', 99);
