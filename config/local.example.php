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
    // 'xelatex_bin' => '/usr/bin/xelatex',
    'ai' => [
        'ollama' => ['url' => 'http://127.0.0.1:11434', 'model' => 'llama3.1'],
        'gemini' => ['model' => 'gemini-2.5-flash'],
        'groq' => ['model' => 'llama-3.3-70b-versatile'],
        'mistral' => ['model' => 'mistral-small-latest'],
        'openrouter' => ['model' => 'openrouter/auto'],
        // Server-only environment variables:
        // GEMINI_API_KEY, GROQ_API_KEY, MISTRAL_API_KEY, OPENROUTER_API_KEY.
        // Never expose API keys to JavaScript or commit credentials.
    ],
];
