<?php

function dte_blogpage_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/blog-page-fields.php';
    }
    return $fields;
}

function dte_blogpage_sections() {
    return array (
  'header' => 'Header and menu',
  'hero' => 'Hero',
  'section-2' => 'Blog posts',
  'get-your-free-assessment' => 'Get Your Free Assessment',
  'about-dog-training-elite' => 'About Dog Training Elite',
  'footer' => 'Footer',
);
}

function dte_blogpage_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_blogpg',
        'Blog',
        'Edit the blog page shell. Published posts still fill the article list.',
        210,
        dte_blogpage_sections(),
        dte_blogpage_fields()
    );
}

function dte_blogpage_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/blog')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
    if (dte_blog_query_value('post') !== '') {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        header('Cache-Control: no-cache, must-revalidate, max-age=0');
    }
}

function dte_blogpage_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/blog')) {
        return $template;
    }
    return get_template_directory() . '/blog.php';
}

add_action('customize_register', 'dte_blogpage_customize_register');
add_action('template_redirect', 'dte_blogpage_prepare_request', 1);
add_filter('template_include', 'dte_blogpage_template', 99);
