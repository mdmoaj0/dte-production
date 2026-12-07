<?php

/**
 * Landing page only. Header, main, and footer are the original homepage
 * markup. Asset URLs and lead scripts are applied at render time.
 */

function dte_front_page_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/')) {
        return $template;
    }

    return get_template_directory() . '/front-page.php';
}

