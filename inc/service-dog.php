<?php

function dte_service_dog_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/service-dog-fields.php';
    }
    return $fields;
}

function dte_service_dog_sections() {
    return array(
        'header'                                        => 'Header and menu',
        'hero'                                          => 'Hero',
        'service-dog-training-benefits'                 => 'Service Dog Training',
        'our-positive-approach-to-service-dog-training' => 'Our Positive Approach to Service Dog Training',
        'get-your-free-assessment'                      => 'Get Your Free Assessment',
        'hear-from-our-customers'                       => 'Hear From Our Customers',
        'is-a-service-dog-the-same-as-a-therapy-dog'    => 'Is a Service Dog The Same As a Therapy Dog?',
        'what-can-service-dogs-do'                      => 'What Can Service Dogs Do?',
        'additional-obedience-training-info'            => 'Additional Service Dog Training Info',
        'service-dogs-for-anxiety-ptsd-and-autism'      => 'Service Dogs for Anxiety, PTSD, and Autism',
        'how-do-i-get-a-service-dog'                    => 'How Do I Get a Service Dog?',
        'educate-empower-elevate-elite'                 => 'Educate, Empower, Elevate, Elite',
        'service-dog-training'                          => 'Choose DTE for Service Dog Training',
        'footer'                                        => 'Footer',
    );
}

function dte_service_dog_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_service',
        'Service dog training',
        'Edit the service dog training page. Text, links, and images update in the preview.',
        40,
        dte_service_dog_sections(),
        dte_service_dog_fields()
    );
}

function dte_service_dog_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/training/service-dog')) {
        return;
    }

    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_service_dog_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/training/service-dog')) {
        return $template;
    }
    return get_template_directory() . '/training-service-dog.php';
}

add_action('customize_register', 'dte_service_dog_customize_register');
add_action('template_redirect', 'dte_service_dog_prepare_request', 1);
add_filter('template_include', 'dte_service_dog_template', 99);
