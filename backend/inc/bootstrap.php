<?php

if (defined('DTE_FORM_API_LOADED')) {
    return;
}
define('DTE_FORM_API_LOADED', true);

require_once __DIR__ . '/models/Database.php';
require_once __DIR__ . '/controllers/FormSubmission.php';
require_once __DIR__ . '/api/api.php';
require_once __DIR__ . '/admin/SubmissionsPage.php';

add_action('admin_menu', static function () {
    $page = new admin\SubmissionsPage();
    $page->register();
});

add_action('init', static function () {
    $db = new models\Database();
    $db->maybeInstall();
});

add_action('rest_api_init', static function () {
    register_rest_route(
        'dte/v1',
        '/form-submissions',
        array(
            'methods' => 'POST',
            'callback' => static function (WP_REST_Request $request) {
                $body = $request->get_json_params();
                if (!is_array($body) || $body === array()) {
                    $body = $request->get_body_params();
                }

                $api = new api\Api();
                $result = $api->handleRequest(
                    array(
                        'method' => $request->get_method(),
                        'path' => '/form-submissions',
                        'body' => $body,
                    )
                );

                return new WP_REST_Response($result['body'], $result['status']);
            },
            'permission_callback' => '__return_true',
        )
    );
});

/**
 * Legacy Next.js route used by mirrored Oak forms and older lead scripts.
 * Accept /api/leads on WordPress and store through the same FormSubmission API.
 */
add_action(
    'template_redirect',
    static function () {
        $path = isset($_SERVER['REQUEST_URI']) ? (string) wp_parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
        $path = untrailingslashit($path === null ? '' : $path);
        if ($path !== '/api/leads') {
            return;
        }

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            status_header(405);
            nocache_headers();
            header('Content-Type: application/json; charset=utf-8');
            echo wp_json_encode(array('ok' => false, 'error' => 'Method not allowed'));
            exit;
        }

        $raw = file_get_contents('php://input');
        $body = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($body) || $body === array()) {
            $body = wp_unslash($_POST);
        }
        if (!is_array($body)) {
            $body = array();
        }

        // Older lead payload shape: name/zip/page_path → assessment fields.
        if (empty($body['first_name']) && !empty($body['name'])) {
            $parts = preg_split('/\s+/', trim((string) $body['name'])) ?: array();
            $body['first_name'] = isset($parts[0]) ? $parts[0] : 'Guest';
            $body['last_name'] = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : $body['first_name'];
        }
        if (empty($body['zipcode']) && !empty($body['zip'])) {
            $body['zipcode'] = $body['zip'];
        }
        if (empty($body['url']) && !empty($body['page_path'])) {
            $body['url'] = $body['page_path'];
        }
        if (empty($body['message'])) {
            $body['message'] = 'Lead from ' . (isset($body['url']) ? $body['url'] : '/');
        }
        if (empty($body['first_name'])) {
            $body['first_name'] = 'Guest';
        }
        if (empty($body['last_name'])) {
            $body['last_name'] = $body['first_name'];
        }
        if (!empty($body['raw_payload']) && is_array($body['raw_payload'])) {
            foreach ($body['raw_payload'] as $key => $value) {
                if (!isset($body[$key]) || $body[$key] === '') {
                    $body[$key] = $value;
                }
            }
        }

        $api = new api\Api();
        $result = $api->handleRequest(
            array(
                'method' => 'POST',
                'path' => '/form-submissions',
                'body' => $body,
            )
        );

        status_header((int) $result['status']);
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        echo wp_json_encode($result['body']);
        exit;
    },
    -1
);
