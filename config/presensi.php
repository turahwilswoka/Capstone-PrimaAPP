<?php

return [
    'jam_masuk' => '08:00',
    'jam_pulang' => '17:00',

    // Placeholder: integrasi data PO berada di luar cakupan purwarupa.
    'daftar_po' => ['PO-PSI-26001', 'PO-PSI-26002', 'PO-PSI-26003', 'PO-PSI-26004'],

    'payroll_api_key' => env('PAYROLL_API_KEY'),

    'realtime' => [
        'url' => env('REALTIME_URL', 'http://localhost:3001'),
        'secret' => env('REALTIME_SECRET'),
    ],
];
