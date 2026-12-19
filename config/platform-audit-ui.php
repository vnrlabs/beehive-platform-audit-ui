<?php

declare(strict_types=1);

return [
    'routes' => [
        'prefix' => 'admin/audit',
        'middleware' => ['web', 'auth'],
    ],
    'listing' => [
        'per_page' => 25,
        'page_sizes' => [25, 50, 100],
        'columns' => [
            'id' => false,
            'occurred_at' => true,
            'package_name' => true,
            'action' => true,
            'actor' => true,
            'effective_actor' => false,
            'subject' => true,
            'request_id' => false,
            'correlation_id' => false,
            'operation_id' => false,
            'tenant_id' => false,
        ],
    ],
    'user_history' => [],
    'filters' => ['options_limit' => 50],
];
