<?php

function dte_about_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-fields.php';
    }
    return $fields;
}

function dte_about_sections() {
    return array (
  'header' => 'Header and menu',
  'hero' => 'Hero',
  'in-home-dog-training' => 'In-Home Dog Training',
  'about-dog-training-elite' => 'About Dog Training Elite',
  'get-your-free-assessment' => 'Get Your Free Assessment',
  'our-values' => 'Our Values',
  'hear-from-our-customers' => 'Hear From Our Customers',
  'photo-gallery' => 'Photo Gallery',
  'our-balanced-methods' => 'Our Balanced Methods',
  'in-house-puppy-training' => 'In House Puppy Training',
  'benefits-of-training' => 'Benefits of Training',
  'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
  'in-home-dog-training-2' => 'Schedule Your Free Consultation with Dog Training Elite: A Company That Cares',
  'footer' => 'Footer',
);
}

function dte_about_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_about',
        'About',
        'Edit the about page. Text, links, and images update in the preview.',
        180,
        dte_about_sections(),
        dte_about_fields()
    );
}

function dte_about_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/about')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_about_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/about')) {
        return $template;
    }
    return get_template_directory() . '/about.php';
}

add_action('customize_register', 'dte_about_customize_register');
add_action('template_redirect', 'dte_about_prepare_request', 1);
add_filter('template_include', 'dte_about_template', 99);
