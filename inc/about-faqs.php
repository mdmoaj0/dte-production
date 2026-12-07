<?php

function dte_faqs_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-faqs-fields.php';
    }
    return $fields;
}

function dte_faqs_sections() {
    return array (
  'header' => 'Header and menu',
  'hero' => 'Hero',
  'main-faqs' => 'Frequently Asked Questions',
  'get-your-free-assessment' => 'Get Your Free Assessment',
  'about-dog-training-elite' => 'About Dog Training Elite',
  'hear-from-our-customers' => 'Hear From Our Customers',
  'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
  'photo-gallery' => 'Photo Gallery',
  'footer' => 'Footer',
);
}

function dte_faqs_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_faqs',
        'FAQs',
        'Edit the FAQs page. Text, links, and images update in the preview.',
        200,
        dte_faqs_sections(),
        dte_faqs_fields()
    );
}

function dte_faqs_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/about/faqs')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_faqs_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/about/faqs')) {
        return $template;
    }
    return get_template_directory() . '/about-faqs.php';
}

add_action('customize_register', 'dte_faqs_customize_register');
add_action('template_redirect', 'dte_faqs_prepare_request', 1);
add_filter('template_include', 'dte_faqs_template', 99);
