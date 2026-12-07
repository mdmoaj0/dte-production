<?php

function dte_military_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-in-the-community-military-fields.php';
    }
    return $fields;
}

function dte_military_sections() {
    return array(
        'header'                                                 => 'Header and menu',
        'hero'                                                   => 'Hero',
        'arrow-separator'                                        => 'Arrow Separator',
        'military-veteran-service-dog-training'                  => 'Military Veteran Service Dog Training',
        'why-we-offer-service-dog-training-for-military-veterans' => 'Why We Offer Service Dog Training for Military Veterans',
        'popular-service-dog-breeds'                             => 'Popular Service Dog Breeds',
        'get-your-free-assessment'                               => 'Get Your Free Assessment',
        'photo-gallery'                                          => 'Photo Gallery',
        'our-veteran-service-dog-training'                       => 'Our Veteran Service Dog Training',
        'veteran-service-dog-training'                           => 'Veteran Service Dog Training',
        'hear-from-our-customers'                                => 'Hear From Our Customers',
        'footer'                                                 => 'Footer',
    );
}

function dte_military_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_military',
        'Military / Retired Vet Programs',
        'Edit the military / retired vet programs page. Text, links, and images update in the preview.',
        270,
        dte_military_sections(),
        dte_military_fields()
    );
}

function dte_military_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/about/in-the-community/military-retired-vet-programs')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_military_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/about/in-the-community/military-retired-vet-programs')) {
        return $template;
    }
    return get_template_directory() . '/about-in-the-community-military-retired-vet-programs.php';
}

add_action('customize_register', 'dte_military_customize_register');
add_action('template_redirect', 'dte_military_prepare_request', 1);
add_filter('template_include', 'dte_military_template', 99);
