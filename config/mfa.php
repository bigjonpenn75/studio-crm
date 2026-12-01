<?php

return [
    // Require an SMS code after the password (studio CRM and artist app).
    'enabled' => env('MFA_ENABLED', false),

    // How long a verified browser stays trusted before it must verify again.
    'trust_days' => (int) env('MFA_TRUST_DAYS', 7),

    // Code lifetime and attempt limits.
    'code_ttl_minutes' => 10,
    'max_attempts' => 5,
    'resend_after_seconds' => 45,

    'cookie' => 'studio_trusted_device',
];
