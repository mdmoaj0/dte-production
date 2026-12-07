<?php

namespace admin;

use models\Database;

class SubmissionsPage {
    const PER_PAGE = 20;

    public function register() {
        $db = new Database();
        $count = $db->countSubmissions();
        $title = 'Assessments';
        if ($count > 0) {
            $title .= sprintf(
                ' <span class="awaiting-mod"><span class="pending-count">%s</span></span>',
                number_format_i18n($count)
            );
        }

        add_menu_page(
            'Assessment Requests',
            $title,
            'manage_options',
            'dte-form-submissions',
            array($this, 'render'),
            'dashicons-email-alt',
            26
        );
    }

    public function render() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to view assessment requests.', 'dogtrainingelite'));
        }

        $db = new Database();
        $submission_id = isset($_GET['submission']) ? absint($_GET['submission']) : 0;
        if ($submission_id > 0) {
            $this->renderDetail($db, $submission_id);
            return;
        }

        $this->renderList($db);
    }

    private function renderList(Database $db) {
        $page = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $total = $db->countSubmissions();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
        }
        $rows = $db->listSubmissions(self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        echo '<div class="wrap">';
        echo '<h1>Assessment Requests</h1>';
        echo '<p>Request Free Assessment submissions from the public site.</p>';

        if ($rows === array() || $rows === null) {
            echo '<p>No assessment requests yet.</p></div>';
            return;
        }

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>Received</th><th>Name</th><th>Email</th><th>Phone</th><th>Zipcode</th><th>Training goals</th><th>Text opt-in</th><th>Page</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $url = admin_url('admin.php?page=dte-form-submissions&submission=' . (int) $row['id']);
            $name = trim($row['first_name'] . ' ' . $row['last_name']);
            echo '<tr>';
            echo '<td>' . esc_html($this->when($row['created_at'])) . '</td>';
            echo '<td><a href="' . esc_url($url) . '">' . esc_html($name) . '</a></td>';
            echo '<td><a href="mailto:' . esc_attr($row['email']) . '">' . esc_html($row['email']) . '</a></td>';
            echo '<td>' . esc_html($row['phone']) . '</td>';
            echo '<td>' . esc_html($row['zipcode']) . '</td>';
            echo '<td>' . esc_html(wp_html_excerpt($row['message'], 80, '…')) . '</td>';
            echo '<td>' . ($row['text_opt_in'] ? 'Yes' : 'No') . '</td>';
            echo '<td>' . esc_html($row['page_url']) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        if ($pages > 1) {
            echo '<div class="tablenav"><div class="tablenav-pages">';
            echo paginate_links(
                array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'current' => $page,
                    'total' => $pages,
                )
            );
            echo '</div></div>';
        }

        echo '</div>';
    }

    private function renderDetail(Database $db, $id) {
        $row = $db->findSubmission($id);
        $back = admin_url('admin.php?page=dte-form-submissions');

        echo '<div class="wrap">';
        echo '<h1>Assessment Request</h1>';
        echo '<p><a href="' . esc_url($back) . '">&larr; All requests</a></p>';

        if (!$row) {
            echo '<div class="notice notice-error"><p>That submission was not found.</p></div></div>';
            return;
        }

        $fields = array(
            'Received' => $this->when($row['created_at']),
            'First name' => $row['first_name'],
            'Last name' => $row['last_name'],
            'Phone' => $row['phone'],
            'Email' => $row['email'],
            'Zipcode' => $row['zipcode'],
            'Training goals' => $row['message'],
            'Text opt-in' => $row['text_opt_in'] ? 'Yes' : 'No',
            'Page' => $row['page_url'],
            'Location id' => $row['fran_selected_location_id'],
        );

        echo '<table class="widefat striped" style="max-width:860px">';
        foreach ($fields as $label => $value) {
            echo '<tr><th style="width:180px">' . esc_html($label) . '</th><td>' . nl2br(esc_html((string) $value)) . '</td></tr>';
        }
        echo '</table></div>';
    }

    private function when($mysql) {
        return mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $mysql);
    }
}
