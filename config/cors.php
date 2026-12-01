<?php

// Só o Léo do portfólio (leodevss.github.io) é chamado de outro site.
return [
    'paths' => ['api/portfolio-chat'],
    'allowed_methods' => ['POST', 'OPTIONS'],
    'allowed_origins' => ['https://leodevss.github.io'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'Accept'],
    'exposed_headers' => [],
    'max_age' => 86400,
    'supports_credentials' => false,
];
