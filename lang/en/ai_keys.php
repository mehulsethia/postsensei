<?php

declare(strict_types=1);

return [
    'page_title' => 'AI',
    'description' => 'Use your own AI key for in-app AI.',
    'your_provider' => 'your AI provider',

    'intro' => [
        'title' => 'Bring your own AI key',
        'body' => 'In-app AI (writing help, alt text, ideas, Brand Brain drafts and Remix) runs on your key. You pay the provider directly; PostSensei adds nothing on top.',
        'self_hosted' => 'Without a key, this install\'s own AI keys are used.',
        'mcp' => 'Prefer your Claude or ChatGPT subscription? Connect it through MCP instead.',
        'mcp_link' => 'Set up MCP',
        'member' => 'Only workspace admins can change AI keys.',
    ],

    'provider' => [
        'add' => 'Add key',
        'replace' => 'Replace key',
        'remove' => 'Remove',
        'activate' => 'Use for AI',
        'get_key' => 'Get a key',
        'model' => 'Model',
        'not_added' => 'No key added',
        'last_used' => 'Last used :time',
        'never_used' => 'Not used yet',
    ],

    'status' => [
        'active' => 'In use',
        'working' => 'Working',
        'rejected' => 'Key refused',
        'out_of_credits' => 'Out of credits',
    ],

    'status_help' => [
        'rejected' => ':provider refused this key. Replace it to use AI again.',
        'out_of_credits' => 'This key is out of credits. Add credits at :provider; AI picks it up on the next try.',
    ],

    'add_dialog' => [
        'title' => 'Add :provider key',
        'description' => 'PostSensei checks the key with :provider before saving it. It is stored encrypted and only sent to :provider.',
        'label' => 'API key',
        'placeholder' => 'Paste your :provider API key',
        'get_key' => 'Get a key from :provider',
        'submit' => 'Check & save',
    ],

    'remove_dialog' => [
        'title' => 'Remove the :provider key?',
        'description' => 'In-app AI stops using this key.',
        'description_active' => 'In-app AI stops until another key is in use.',
        'confirm' => 'Remove key',
    ],

    'check' => [
        'missing' => 'Add a key first.',
        'rejected' => ':provider refused this key. Check you copied all of it, then try again.',
        'out_of_credits' => 'This :provider key has no credits left. Add credits at :provider, then try again.',
        'rate_limited' => ':provider is limiting requests right now. Try again in a minute.',
        'model_unavailable' => 'This :provider key can\'t use any text model.',
        'unavailable' => 'Couldn\'t reach :provider. Try again in a moment.',
    ],

    'errors' => [
        'key_spaces' => 'Paste the key without spaces.',
    ],

    'flash' => [
        'saved' => ':provider key saved.',
        'updated' => 'AI settings saved.',
        'deleted' => ':provider key removed.',
    ],

    'problems' => [
        'missing' => [
            'title' => 'You haven\'t added an AI key yet',
            'body' => 'To use AI here, add an OpenAI, Anthropic, Gemini or OpenRouter key. Or write with Claude or ChatGPT through MCP, on your own subscription.',
            'member_body' => 'To use AI here, a workspace admin needs to add an AI key in Settings > AI. You can still write with Claude or ChatGPT through MCP.',
        ],
        'rejected' => [
            'title' => ':provider refused this workspace\'s AI key',
            'body' => 'To use AI again, replace the key with a working one from :provider.',
            'member_body' => 'To use AI again, a workspace admin needs to replace the key in Settings > AI.',
        ],
        'out_of_credits' => [
            'title' => 'Your :provider key is out of credits',
            'body' => 'To use AI again, add credits to your :provider account, or switch to another key.',
            'member_body' => 'To use AI again, a workspace admin needs to add credits at :provider or switch keys in Settings > AI.',
        ],
        'rate_limited' => [
            'title' => ':provider is limiting requests on your key',
            'body' => 'Wait a minute, then try again. If it keeps happening, raise your rate limit at :provider.',
            'member_body' => 'Wait a minute, then try again.',
        ],
        'model_unavailable' => [
            'title' => 'Your :provider key can\'t use the chosen model',
            'body' => 'To use AI again, pick another model for the key.',
            'member_body' => 'To use AI again, a workspace admin needs to pick another model in Settings > AI.',
        ],
        'unavailable' => [
            'title' => 'Couldn\'t reach :provider',
            'body' => 'Try again in a moment.',
            'member_body' => 'Try again in a moment.',
        ],
    ],

    'actions' => [
        'add_key' => 'Add AI key',
        'replace_key' => 'Replace key',
        'open_settings' => 'Open AI settings',
        'choose_model' => 'Choose model',
        'use_mcp' => 'Use Claude or ChatGPT',
        'not_now' => 'Not now',
        'ok' => 'OK',
    ],
];
