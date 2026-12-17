<?php
declare(strict_types=1);

return [
    'name' => 'Site Template',
    'security' => [
        // Maps embeds (contact section) are the only third-party frames.
        'csp' => "default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-src https://www.google.com https://maps.google.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'",
        // Browsers ignore it over plain http (local development).
        'headers' => ['Strict-Transport-Security' => 'max-age=15552000'],
    ],
];
