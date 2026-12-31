<?php

return [
    'sqs' => [
        'queue_url' => env('SQS_QUEUE_URL'),
        'region' => env('AWS_REGION', 'ap-southeast-3'),
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
    ],
];
