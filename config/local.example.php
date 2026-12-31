<?php
// Copy to config/local.php outside the document root; never commit personal settings.
return [
    'identity' => [
        'name' => 'Alex Example',
        'email' => 'alex@example.invalid',
        'github' => 'example-user',
        'gitlab' => 'example-user',
        'linkedin' => 'example-user',
        'website' => 'example.invalid',
        'phone' => ['qc' => '+1 555 0100', 'ca' => '+1 555 0100', 'fr' => '+33 0 00 00 00 00', 'uk' => '+44 0000 000000', 'au' => '+61 0000 000000'],
    ],
    // Generate a password hash: php -r 'echo password_hash("YOUR_PASSWORD", PASSWORD_DEFAULT), PHP_EOL;'
    'applications' => [
        'auth' => ['password_hash' => ''],
        'primary' => 'json', // json, sqlite, or mariadb
        'backends' => [
            'json' => ['enabled' => true],
            'sqlite' => ['enabled' => false],
            'mariadb' => [
                'enabled' => false,
                'host' => '127.0.0.1', 'port' => 3306,
                'database' => 'cv_generator', 'user' => '', 'password' => '',
            ],
        ],
    ],
    // 'xelatex_bin' => '/usr/bin/xelatex',
    'ai' => [
        'ollama' => ['url' => 'http://127.0.0.1:11434', 'model' => 'llama3.1'],
        'gemini' => ['api_key' => '', 'model' => 'gemini-2.5-flash'],
        'groq' => ['api_key' => '', 'model' => 'llama-3.3-70b-versatile'],
        'mistral' => ['api_key' => '', 'model' => 'mistral-small-latest'],
        'openrouter' => ['api_key' => '', 'model' => 'openrouter/auto'],
        // Server-only environment variables:
        // GEMINI_API_KEY, GROQ_API_KEY, MISTRAL_API_KEY, OPENROUTER_API_KEY.
        // Never expose API keys to JavaScript or commit credentials.
    ],
];
