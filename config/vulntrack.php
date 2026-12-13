<?php

return [
    'version' => '0.1.0-mvp',

    'sla_hours' => [
        'Critical' => 24,
        'High' => 72,
        'Medium' => 168,
        'Low' => 336,
    ],

    'statuses' => ['Open', 'Triaged', 'In Remediation', 'Re-test', 'Closed'],

    'severities' => ['Critical', 'High', 'Medium', 'Low'],

    'environments' => ['production', 'staging', 'development'],

    'poc_max_kb' => 2048,

    'poc_allowed' => [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain',
    ],
];
