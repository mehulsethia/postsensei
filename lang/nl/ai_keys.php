<?php

declare(strict_types=1);

return [
    'page_title' => 'AI',
    'description' => 'Je eigen AI-sleutel voor AI in de app.',
    'your_provider' => 'je AI-aanbieder',
    'intro' => [
        'title' => 'Gebruik je eigen AI-sleutel',
        'body' => 'AI in de app (schrijfhulp, alt-tekst, ideeën, Brand Brain-concepten en Remix) draait op jouw sleutel. Je betaalt de aanbieder direct; PostSensei rekent niets extra.',
        'self_hosted' => 'Zonder sleutel worden de AI-sleutels van deze installatie gebruikt.',
        'mcp' => 'Liever je Claude- of ChatGPT-abonnement? Koppel het via MCP.',
        'mcp_link' => 'MCP instellen',
        'member' => 'Alleen workspace-admins kunnen AI-sleutels wijzigen.',
    ],
    'provider' => [
        'add' => 'Sleutel toevoegen',
        'replace' => 'Vervangen',
        'remove' => 'Verwijderen',
        'activate' => 'Gebruiken voor AI',
        'get_key' => 'Sleutel halen',
        'model' => 'Model',
        'not_added' => 'Geen sleutel',
        'last_used' => 'Gebruikt :time',
        'never_used' => 'Nog niet gebruikt',
    ],
    'status' => [
        'active' => 'In gebruik',
        'working' => 'Werkt',
        'rejected' => 'Geweigerd',
        'out_of_credits' => 'Geen tegoed',
    ],
    'status_help' => [
        'rejected' => ':provider heeft deze sleutel geweigerd. Vervang hem om AI weer te gebruiken.',
        'out_of_credits' => 'Deze sleutel heeft geen tegoed meer. Waardeer op bij :provider; AI pakt hem bij de volgende poging weer op.',
    ],
    'add_dialog' => [
        'title' => ':provider-sleutel toevoegen',
        'description' => 'PostSensei controleert de sleutel bij :provider voordat hij wordt opgeslagen. Hij wordt versleuteld bewaard en alleen naar :provider gestuurd.',
        'label' => 'API-sleutel',
        'placeholder' => 'Plak je :provider-API-sleutel',
        'get_key' => 'Sleutel halen bij :provider',
        'submit' => 'Controleren en opslaan',
    ],
    'remove_dialog' => [
        'title' => ':provider-sleutel verwijderen?',
        'description' => 'AI in de app gebruikt deze sleutel niet meer.',
        'description_active' => 'AI in de app stopt tot een andere sleutel in gebruik is.',
        'confirm' => 'Sleutel verwijderen',
    ],
    'check' => [
        'missing' => 'Voeg eerst een sleutel toe.',
        'rejected' => ':provider heeft deze sleutel geweigerd. Controleer of je hem helemaal hebt gekopieerd en probeer het opnieuw.',
        'out_of_credits' => 'Deze :provider-sleutel heeft geen tegoed meer. Waardeer op bij :provider en probeer het opnieuw.',
        'rate_limited' => ':provider beperkt nu de verzoeken. Probeer het over een minuut opnieuw.',
        'model_unavailable' => 'Deze :provider-sleutel kan geen tekstmodel gebruiken.',
        'unavailable' => ':provider is niet bereikbaar. Probeer het zo opnieuw.',
    ],
    'errors' => [
        'key_spaces' => 'Plak de sleutel zonder spaties.',
    ],
    'flash' => [
        'saved' => ':provider-sleutel opgeslagen.',
        'updated' => 'AI-instellingen opgeslagen.',
        'deleted' => ':provider-sleutel verwijderd.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Je hebt nog geen AI-sleutel toegevoegd',
            'body' => 'Voeg een sleutel van OpenAI, Anthropic, Gemini of OpenRouter toe om hier AI te gebruiken. Of schrijf met Claude of ChatGPT via MCP, met je eigen abonnement.',
            'member_body' => 'Om hier AI te gebruiken, moet een workspace-admin een sleutel toevoegen bij Instellingen > AI. Je kunt nog steeds schrijven met Claude of ChatGPT via MCP.',
        ],
        'rejected' => [
            'title' => ':provider heeft de AI-sleutel van deze workspace geweigerd',
            'body' => 'Vervang de sleutel door een werkende van :provider om AI weer te gebruiken.',
            'member_body' => 'Om AI weer te gebruiken, moet een workspace-admin de sleutel vervangen bij Instellingen > AI.',
        ],
        'out_of_credits' => [
            'title' => 'Je :provider-sleutel heeft geen tegoed meer',
            'body' => 'Waardeer je :provider-account op of stap over op een andere sleutel om AI weer te gebruiken.',
            'member_body' => 'Om AI weer te gebruiken, moet een workspace-admin opwaarderen bij :provider of de sleutel wisselen bij Instellingen > AI.',
        ],
        'rate_limited' => [
            'title' => ':provider beperkt de verzoeken van je sleutel',
            'body' => 'Wacht een minuut en probeer het opnieuw. Gebeurt het vaker, verhoog dan je limiet bij :provider.',
            'member_body' => 'Wacht een minuut en probeer het opnieuw.',
        ],
        'model_unavailable' => [
            'title' => 'Je :provider-sleutel kan het gekozen model niet gebruiken',
            'body' => 'Kies een ander model voor de sleutel om AI weer te gebruiken.',
            'member_body' => 'Om AI weer te gebruiken, moet een workspace-admin een ander model kiezen bij Instellingen > AI.',
        ],
        'unavailable' => [
            'title' => ':provider is niet bereikbaar',
            'body' => 'Probeer het zo opnieuw.',
            'member_body' => 'Probeer het zo opnieuw.',
        ],
    ],
    'actions' => [
        'add_key' => 'AI-sleutel toevoegen',
        'replace_key' => 'Sleutel vervangen',
        'open_settings' => 'AI-instellingen',
        'choose_model' => 'Model kiezen',
        'use_mcp' => 'Claude of ChatGPT gebruiken',
        'not_now' => 'Niet nu',
        'ok' => 'OK',
    ],
];
