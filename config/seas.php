<?php

return [
    'python' => env('SEAS_PYTHON') ?: 'python',
    'demo_password' => env('DEMO_PASSWORD', 'seas12345'),
    'inactive_days' => 14,
];
