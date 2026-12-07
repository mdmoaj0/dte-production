<?php

function dte_group_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/group-classes-fields.php';
    }
    return $fields;
}

function dte_group_sections() {
    return array(
        'header'                                  => 'Header and menu',
        'hero'                                    => 'Hero',
        'expert-group-training-classes'           => 'Expert Group Training Classes',
        'are-dog-training-group-classes-necessary' => 'Are Dog Training Group Classes Necessary?',
        'get-your-free-assessment'                => 'Get Your Free Assessment',
        'hear-from-our-customers'                 => 'Hear From Our Customers',
        'building-social-skills-and-community'    => 'Building Social Skills and Community',
        'signs-your-dog-is-ready-for-training'    => 'Signs Your Dog is Ready for Training',
        'additional-training-programs'            => 'Additional Training Programs',
        'group-dog-training'                      => 'The DTE Difference',
        'educate-empower-elevate-elite'           => 'Educate, Empower, Elevate, Elite',
        'benefits-of-group-classes'               => 'Benefits of Group Classes',
        'footer'                                  => 'Footer',
    );
}

function dte_group_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_group',
        'Group classes',
        'Edit the group classes training page. Text, links, and images update in the preview.',
        80,
        dte_group_sections(),
        dte_group_fields()
    );
}

function dte_group_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/training/group-classes')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_group_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/training/group-classes')) {
        return $template;
    }
    return get_template_directory() . '/training-group-classes.php';
}

add_action('customize_register', 'dte_group_customize_register');
add_action('template_redirect', 'dte_group_prepare_request', 1);
add_filter('template_include', 'dte_group_template', 99);
