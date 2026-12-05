<?php

return [
    'roles' => ['super_admin', 'center_admin', 'manager', 'operator', 'viewer'],

    'map' => [
        'super_admin' => ['company.manage'],
        'center_admin' => [
            'branch.view_all', 'users.manage',
            'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.import',
            'sms.send', 'sms.send_bulk', 'sms.view_history',
            'calls.log', 'calls.view_history',
            'reports.view',
            'settings.edit_messaging', 'settings.edit_identity',
            'audit.view',
        ],
        'manager' => [
            'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.import',
            'sms.send', 'sms.send_bulk', 'sms.view_history',
            'calls.log', 'calls.view_history',
            'reports.view',
            'settings.edit_messaging',
        ],
        'operator' => [
            'customers.view', 'customers.create', 'customers.edit',
            'sms.send', 'sms.view_history',
            'calls.log', 'calls.view_history',
            'reports.view',
        ],
        'viewer' => [
            'customers.view',
            'sms.view_history',
            'calls.view_history',
            'reports.view',
        ],
    ],
];
