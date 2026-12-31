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
        'openai' => ['model' => 'gpt-4.1-mini'],
        // Configure OPENAI_API_KEY as a server environment variable.
        // Never expose the key to public JavaScript or commit it.
    ],
];
