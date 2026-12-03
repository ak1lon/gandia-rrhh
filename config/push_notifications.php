<?php

return [
    'attachments' => [
        'max_files' => (int) env('PUSH_NOTIFICATIONS_MAX_ATTACHMENTS', 10),
        'max_file_size_kb' => (int) env('PUSH_NOTIFICATIONS_ATTACHMENT_MAX_KB', 10240),
        'max_total_size_kb' => (int) env('PUSH_NOTIFICATIONS_ATTACHMENTS_TOTAL_MAX_KB', 20480),
        'allowed' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xls' => ['application/vnd.ms-excel'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'mp4' => ['video/mp4'],
        ],
    ],
];
