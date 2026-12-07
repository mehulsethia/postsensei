<?php

declare(strict_types=1);

return [
    'page_title' => 'AI',
    'description' => 'Własny klucz AI dla AI w aplikacji.',
    'your_provider' => 'Twojego dostawcy AI',
    'intro' => [
        'title' => 'Użyj własnego klucza AI',
        'body' => 'AI w aplikacji (pomoc w pisaniu, tekst alternatywny, pomysły, szkice Brand Brain i Remix) działa na Twoim kluczu. Płacisz bezpośrednio dostawcy; PostSensei nic nie dolicza.',
        'self_hosted' => 'Bez klucza używane są klucze AI tej instalacji.',
        'mcp' => 'Wolisz subskrypcję Claude lub ChatGPT? Połącz ją przez MCP.',
        'mcp_link' => 'Skonfiguruj MCP',
        'member' => 'Tylko administratorzy workspace mogą zmieniać klucze AI.',
    ],
    'provider' => [
        'add' => 'Dodaj klucz',
        'replace' => 'Zastąp',
        'remove' => 'Usuń',
        'activate' => 'Używaj do AI',
        'get_key' => 'Uzyskaj klucz',
        'model' => 'Model',
        'not_added' => 'Brak klucza',
        'last_used' => 'Użyto :time',
        'never_used' => 'Jeszcze nieużyty',
    ],
    'status' => [
        'active' => 'W użyciu',
        'working' => 'Działa',
        'rejected' => 'Odrzucony',
        'out_of_credits' => 'Brak środków',
    ],
    'status_help' => [
        'rejected' => ':provider odrzucił ten klucz. Zastąp go, aby znów używać AI.',
        'out_of_credits' => 'Na tym kluczu skończyły się środki. Doładuj konto w :provider; AI użyje go przy następnej próbie.',
    ],
    'add_dialog' => [
        'title' => 'Dodaj klucz :provider',
        'description' => 'PostSensei sprawdza klucz w :provider przed zapisaniem. Jest przechowywany w postaci zaszyfrowanej i wysyłany tylko do :provider.',
        'label' => 'Klucz API',
        'placeholder' => 'Wklej klucz API :provider',
        'get_key' => 'Uzyskaj klucz w :provider',
        'submit' => 'Sprawdź i zapisz',
    ],
    'remove_dialog' => [
        'title' => 'Usunąć klucz :provider?',
        'description' => 'AI w aplikacji przestanie używać tego klucza.',
        'description_active' => 'AI w aplikacji zatrzyma się, dopóki inny klucz nie będzie w użyciu.',
        'confirm' => 'Usuń klucz',
    ],
    'check' => [
        'missing' => 'Najpierw dodaj klucz.',
        'rejected' => ':provider odrzucił ten klucz. Sprawdź, czy skopiowano go w całości, i spróbuj ponownie.',
        'out_of_credits' => 'Na tym kluczu :provider skończyły się środki. Doładuj konto w :provider i spróbuj ponownie.',
        'rate_limited' => ':provider ogranicza teraz liczbę żądań. Spróbuj za minutę.',
        'model_unavailable' => 'Ten klucz :provider nie może używać żadnego modelu tekstowego.',
        'unavailable' => 'Nie udało się połączyć z :provider. Spróbuj za chwilę.',
    ],
    'errors' => [
        'key_spaces' => 'Wklej klucz bez spacji.',
    ],
    'flash' => [
        'saved' => 'Zapisano klucz :provider.',
        'updated' => 'Zapisano ustawienia AI.',
        'deleted' => 'Usunięto klucz :provider.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Nie dodano jeszcze klucza AI',
            'body' => 'Aby używać tu AI, dodaj klucz OpenAI, Anthropic, Gemini lub OpenRouter. Możesz też pisać z Claude lub ChatGPT przez MCP, we własnej subskrypcji.',
            'member_body' => 'Aby używać tu AI, administrator workspace musi dodać klucz w Ustawienia > AI. Nadal możesz pisać z Claude lub ChatGPT przez MCP.',
        ],
        'rejected' => [
            'title' => ':provider odrzucił klucz AI tego workspace',
            'body' => 'Aby znów używać AI, zastąp klucz działającym kluczem z :provider.',
            'member_body' => 'Aby znów używać AI, administrator workspace musi zastąpić klucz w Ustawienia > AI.',
        ],
        'out_of_credits' => [
            'title' => 'Na kluczu :provider skończyły się środki',
            'body' => 'Aby znów używać AI, doładuj konto :provider lub przełącz się na inny klucz.',
            'member_body' => 'Aby znów używać AI, administrator workspace musi doładować konto w :provider lub zmienić klucz w Ustawienia > AI.',
        ],
        'rate_limited' => [
            'title' => ':provider ogranicza żądania tego klucza',
            'body' => 'Odczekaj minutę i spróbuj ponownie. Jeśli to się powtarza, zwiększ limit w :provider.',
            'member_body' => 'Odczekaj minutę i spróbuj ponownie.',
        ],
        'model_unavailable' => [
            'title' => 'Klucz :provider nie może używać wybranego modelu',
            'body' => 'Aby znów używać AI, wybierz inny model dla klucza.',
            'member_body' => 'Aby znów używać AI, administrator workspace musi wybrać inny model w Ustawienia > AI.',
        ],
        'unavailable' => [
            'title' => 'Nie udało się połączyć z :provider',
            'body' => 'Spróbuj ponownie za chwilę.',
            'member_body' => 'Spróbuj ponownie za chwilę.',
        ],
    ],
    'actions' => [
        'add_key' => 'Dodaj klucz AI',
        'replace_key' => 'Zastąp klucz',
        'open_settings' => 'Ustawienia AI',
        'choose_model' => 'Wybierz model',
        'use_mcp' => 'Użyj Claude lub ChatGPT',
        'not_now' => 'Nie teraz',
        'ok' => 'OK',
    ],
];
