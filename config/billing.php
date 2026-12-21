<?php

return [
    'expiry_engine' => [
        'enabled' => (bool) env('BILLING_EXPIRY_ENGINE_ENABLED', false),
        'shadow_mode' => (bool) env('BILLING_EXPIRY_ENGINE_SHADOW', false),
    ],
];
