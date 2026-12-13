<?php

return [
    // Prefix for batch numbers, e.g. RCN-20261209-K3F9A
    'batch_prefix' => 'RCN',

    // Money differences up to this amount are ignored
    'tolerance' => 0.01,

    // Max flagged rows stored per batch (the total is still counted)
    'max_issues' => 1000,

    // API tokens expire after this many hours (0 = never)
    'token_hours' => env('RECON_TOKEN_HOURS', 8),

    // Column in the uploaded file used to work out start/end dates
    'file_date_column' => 'Transaction Date',

    // Where the system's records come from: 'file', 'database' or 'api'
    'source' => env('RECON_SOURCE', 'database'),

    // Source: file (a reference .xlsx or .csv; headers are matched by name,
    // e.g. "Terminal ID" becomes terminal_id)
    'file' => [
        'path'        => env('RECON_FILE_PATH'), // relative to the project folder, or a full path
        'date_column' => 'transaction_date',
    ],

    // Source: database (same DB, or another MySQL DB if RECON_DB_HOST is set)
    'database' => [
        'connection'  => env('RECON_DB_CONNECTION'), // name of an existing connection, null = default
        'host'        => env('RECON_DB_HOST'),
        'port'        => env('RECON_DB_PORT', '3306'),
        'name'        => env('RECON_DB_NAME'),
        'username'    => env('RECON_DB_USERNAME'),
        'password'    => env('RECON_DB_PASSWORD'),
        'table'       => env('RECON_DB_TABLE', 'transactions'),
        'date_column' => env('RECON_DB_DATE_COLUMN', 'transaction_date'),
    ],

    // Source: api
    'api' => [
        'url'     => env('RECON_API_URL'),
        'token'   => env('RECON_API_TOKEN'),
        'timeout' => 30,
    ],

    // A row is identified by these columns together (file names, then system names)
    'row_key' => [
        'file'   => ['Transaction Reference', 'Terminal ID'],
        'system' => ['transaction_reference', 'terminal_id'],
    ],

    // What gets compared (batch totals AND each row).
    // 'file'   = column name(s) in the uploaded file (summed)
    // 'system' = column name(s) in the system source (summed)
    'fields' => [
        'transaction_count' => [
            'label' => 'Total transactions',
            'type'  => 'count',
        ],
        'state_payout' => [
            'label'  => 'State payout',
            'type'   => 'sum',
            'file'   => ['Amount Due Origin State', 'Amount Due Destination State'],
            'system' => ['amount_due_origin_state', 'amount_due_destination_state'],
        ],
        'terminal_payout' => [
            'label'  => 'Terminal payout',
            'type'   => 'sum',
            'file'   => ['Terminal Holder'],
            'system' => ['terminal_holder'],
        ],
        'enforcer_payout' => [
            'label'  => 'Enforcer payout',
            'type'   => 'sum',
            'file'   => ['Amount Due Enforcement'],
            'system' => ['amount_due_enforcement'],
        ],
        'integrator_payout' => [
            'label'  => 'Integrator payout',
            'type'   => 'sum',
            'file'   => ['Integrator Fee'],
            'system' => ['integrator_fee'],
        ],
    ],
];