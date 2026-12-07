<?php

namespace models;

class Database {
    const SCHEMA_VERSION = '1';
    const VERSION_OPTION = 'dte_form_submissions_schema_version';

    public function tableName($table) {
        global $wpdb;

        return $wpdb->prefix . $table;
    }

    public function maybeInstall() {
        if (get_option(self::VERSION_OPTION) === self::SCHEMA_VERSION && $this->tableExists()) {
            return;
        }

        $this->install();
        update_option(self::VERSION_OPTION, self::SCHEMA_VERSION);
    }

    public function install() {
        global $wpdb;

        $table = $this->tableName('form_submissions');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            created_at datetime NOT NULL,
            form_id varchar(32) NOT NULL DEFAULT '',
            first_name varchar(100) NOT NULL DEFAULT '',
            last_name varchar(100) NOT NULL DEFAULT '',
            phone varchar(40) NOT NULL DEFAULT '',
            email varchar(190) NOT NULL DEFAULT '',
            zipcode varchar(10) NOT NULL DEFAULT '',
            message longtext NOT NULL,
            text_opt_in tinyint(1) NOT NULL DEFAULT 0,
            fran_selected_location_id varchar(20) NOT NULL DEFAULT '',
            page_url varchar(500) NOT NULL DEFAULT '',
            raw_payload longtext NULL,
            PRIMARY KEY  (id),
            KEY email (email),
            KEY zipcode (zipcode),
            KEY created_at (created_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public function insert($table, array $data) {
        global $wpdb;

        $allowed = array(
            'created_at' => '%s',
            'form_id' => '%s',
            'first_name' => '%s',
            'last_name' => '%s',
            'phone' => '%s',
            'email' => '%s',
            'zipcode' => '%s',
            'message' => '%s',
            'text_opt_in' => '%d',
            'fran_selected_location_id' => '%s',
            'page_url' => '%s',
            'raw_payload' => '%s',
        );

        $row = array();
        $formats = array();
        foreach ($allowed as $column => $format) {
            if (!array_key_exists($column, $data)) {
                continue;
            }
            $row[$column] = $data[$column];
            $formats[] = $format;
        }

        if ($row === array()) {
            return 0;
        }

        $ok = $wpdb->insert($this->tableName($table), $row, $formats);
        if ($ok === false) {
            return 0;
        }

        return (int) $wpdb->insert_id;
    }

    public function countSubmissions() {
        global $wpdb;

        $table = $this->tableName('form_submissions');

        return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
    }

    public function listSubmissions($limit, $offset) {
        global $wpdb;

        $table = $this->tableName('form_submissions');

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, created_at, first_name, last_name, phone, email, zipcode, message, text_opt_in, page_url, fran_selected_location_id FROM {$table} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d",
                $limit,
                $offset
            ),
            ARRAY_A
        );
    }

    public function findSubmission($id) {
        global $wpdb;

        $table = $this->tableName('form_submissions');

        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id),
            ARRAY_A
        );
    }

    private function tableExists() {
        global $wpdb;

        $table = $this->tableName('form_submissions');
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));

        return $found === $table;
    }
}
