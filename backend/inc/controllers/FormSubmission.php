<?php

namespace controllers;

use models\Database;

/**
 * Stores the Request Free Assessment form.
 *
 * Expected fields match the public form:
 * first_name, last_name, phone, email, zipcode, message (training goals),
 * text_opt_in, and the hidden form_id / url / location fields.
 */
class FormSubmission {
    /** @var Database */
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * @param array $data
     * @return array{status:int,body:array}
     */
    public function createFormSubmission($data) {
        if (!is_array($data)) {
            return $this->error(400, 'Invalid payload');
        }

        if ($this->honeypotTripped($data)) {
            return array(
                'status' => 200,
                'body' => array('ok' => true),
            );
        }

        $fields = $this->errors($data);
        if ($fields !== array()) {
            return array(
                'status' => 400,
                'body' => array(
                    'ok' => false,
                    'error' => 'Validation failed',
                    'fields' => $fields,
                ),
            );
        }

        $row = $this->row($data);
        $id = $this->db->insert('form_submissions', $row);
        if ($id < 1) {
            return $this->error(500, 'Failed to save submission');
        }

        return array(
            'status' => 201,
            'body' => array(
                'ok' => true,
                'id' => $id,
                'result' => array(
                    'type' => 'success',
                ),
            ),
        );
    }

    private function honeypotTripped(array $data) {
        if (!isset($data['first_name_honey'])) {
            return false;
        }

        return trim((string) $data['first_name_honey']) !== '';
    }

    private function errors(array $data) {
        $errors = array();

        $first = $this->text($data, 'first_name', 100);
        $last = $this->text($data, 'last_name', 100);
        $phone = $this->text($data, 'phone', 40);
        $email = sanitize_email($this->text($data, 'email', 190));
        $zip = preg_replace('/\D+/', '', $this->text($data, 'zipcode', 10));
        $message = $this->multiline($data, 'message', 5000);

        if ($first === '') {
            $errors['first_name'] = 'First name is required.';
        }
        if ($last === '') {
            $errors['last_name'] = 'Last name is required.';
        }
        if ($phone === '' || strlen(preg_replace('/\D+/', '', $phone)) < 7) {
            $errors['phone'] = 'A valid phone number is required.';
        }
        if ($email === '' || !is_email($email)) {
            $errors['email'] = 'A valid email is required.';
        }
        if (!preg_match('/^\d{5}$/', $zip)) {
            $errors['zipcode'] = 'A 5-digit zipcode is required.';
        }
        if ($message === '') {
            $errors['message'] = 'Training goals are required.';
        }

        return $errors;
    }

    private function row(array $data) {
        $location = $this->text($data, 'fran_selected_location_id', 20);
        if ($location === '0') {
            $location = '';
        }

        return array(
            'created_at' => current_time('mysql'),
            'form_id' => $this->text($data, 'form_id', 32),
            'first_name' => $this->text($data, 'first_name', 100),
            'last_name' => $this->text($data, 'last_name', 100),
            'phone' => $this->text($data, 'phone', 40),
            'email' => sanitize_email($this->text($data, 'email', 190)),
            'zipcode' => preg_replace('/\D+/', '', $this->text($data, 'zipcode', 10)),
            'message' => $this->multiline($data, 'message', 5000),
            'text_opt_in' => $this->optedIn(isset($data['text_opt_in']) ? $data['text_opt_in'] : null),
            'fran_selected_location_id' => $location,
            'page_url' => esc_url_raw($this->text($data, 'url', 500)),
            'raw_payload' => wp_json_encode($this->extras($data)),
        );
    }

    private function extras(array $data) {
        $keep = array(
            'redirect_to',
            'fire_google_event',
            'analytics_info',
            'ga_gclid',
            'ga_medium',
            'ga_source',
            'ga_campaign',
        );
        $extras = array();
        foreach ($keep as $key) {
            if (!isset($data[$key]) || is_array($data[$key])) {
                continue;
            }
            $extras[$key] = $this->text($data, $key, 500);
        }

        return $extras;
    }

    private function optedIn($value) {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->truthy($item)) {
                    return 1;
                }
            }
            return 0;
        }

        return $this->truthy($value) ? 1 : 0;
    }

    private function truthy($value) {
        if ($value === null) {
            return false;
        }

        return in_array(strtolower(trim((string) $value)), array('1', 'yes', 'true', 'on'), true);
    }

    private function text(array $data, $key, $max) {
        if (!isset($data[$key]) || is_array($data[$key])) {
            return '';
        }

        $value = sanitize_text_field((string) $data[$key]);
        if (strlen($value) > $max) {
            return substr($value, 0, $max);
        }

        return $value;
    }

    private function multiline(array $data, $key, $max) {
        if (!isset($data[$key]) || is_array($data[$key])) {
            return '';
        }

        $value = sanitize_textarea_field((string) $data[$key]);
        if (strlen($value) > $max) {
            return substr($value, 0, $max);
        }

        return $value;
    }

    private function error($status, $message) {
        return array(
            'status' => $status,
            'body' => array(
                'ok' => false,
                'error' => $message,
            ),
        );
    }
}
