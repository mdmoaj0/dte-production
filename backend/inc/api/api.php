<?php

namespace api;

use controllers\FormSubmission;

class Api {
    /** @var FormSubmission */
    private $formSubmission;

    public function __construct() {
        $this->formSubmission = new FormSubmission();
    }

    /**
     * @param array{method?:string,path?:string,body?:mixed} $request
     * @return array{status:int,body:array}
     */
    public function handleRequest($request) {
        $method = isset($request['method']) ? strtoupper((string) $request['method']) : '';
        $body = isset($request['body']) ? $request['body'] : array();

        if ($method !== 'POST') {
            return array(
                'status' => 405,
                'body' => array(
                    'ok' => false,
                    'error' => 'Method not allowed',
                ),
            );
        }

        return $this->formSubmission->createFormSubmission($body);
    }
}
