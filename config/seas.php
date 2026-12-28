<?php

return [
    // setup.bat creates .venv. SEAS_PYTHON in .env overrides it.
    'python' => env('SEAS_PYTHON') ?: (is_file(base_path('.venv/Scripts/python.exe')) ? base_path('.venv/Scripts/python.exe') : 'python'),
    'demo_password' => env('DEMO_PASSWORD', 'seas12345'),
    'inactive_days' => 14,
];
