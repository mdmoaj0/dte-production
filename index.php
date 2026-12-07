<?php
/**
 * Required theme template. Public HTML is sent from template_redirect
 * before WordPress reaches this file.
 */

if (function_exists('dte_render_not_found')) {
    dte_render_not_found();
}

status_header(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><body style="font-family:system-ui;padding:2rem"><h1>Page not found</h1></body></html>';
