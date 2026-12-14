<?php

return [
    // Money differences up to this amount are ignored
    'tolerance' => 0.01,

    // API tokens expire after this many hours (0 = never)
    'token_hours' => env('RECON_TOKEN_HOURS', 8),

    // Column in uploaded files used to work out the dates
    'date_column' => 'Transaction Date',

    // The totals that are compared. Add an entry to add a new check.
    // 'columns' = column name(s) in the uploaded Excel/CSV file, added together
    'fields' => [
        'transaction_count' => [
            'label' => 'Total transactions',
            'type'  => 'count',
        ],
        'state_payout' => [
            'label'   => 'State payout',
            'type'    => 'sum',
            'columns' => ['Amount Due Origin State', 'Amount Due Destination State'],
        ],
        'terminal_payout' => [
            'label'   => 'Terminal payout',
            'type'    => 'sum',
            'columns' => ['Terminal Holder'],
        ],
        'enforcer_payout' => [
            'label'   => 'Enforcer payout',
            'type'    => 'sum',
            'columns' => ['Amount Due Enforcement'],
        ],
        'integrator_payout' => [
            'label'   => 'Integrator payout',
            'type'    => 'sum',
            'columns' => ['Integrator Fee'],
        ],
    ],
];