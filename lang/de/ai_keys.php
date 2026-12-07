<?php

declare(strict_types=1);

return [
    'page_title' => 'KI',
    'description' => 'Eigener KI-Schlüssel für die KI in der App.',
    'your_provider' => 'deinem KI-Anbieter',
    'intro' => [
        'title' => 'Bring deinen eigenen KI-Schlüssel mit',
        'body' => 'Die KI in der App (Schreibhilfe, Alt-Text, Ideen, Brand-Brain-Entwürfe und Remix) läuft mit deinem Schlüssel. Du zahlst direkt beim Anbieter; PostSensei schlägt nichts auf.',
        'self_hosted' => 'Ohne Schlüssel werden die KI-Schlüssel dieser Installation verwendet.',
        'mcp' => 'Lieber dein Claude- oder ChatGPT-Abo nutzen? Verbinde es stattdessen über MCP.',
        'mcp_link' => 'MCP einrichten',
        'member' => 'Nur Workspace-Admins können KI-Schlüssel ändern.',
    ],
    'provider' => [
        'add' => 'Schlüssel hinzufügen',
        'replace' => 'Schlüssel ersetzen',
        'remove' => 'Entfernen',
        'activate' => 'Für KI nutzen',
        'get_key' => 'Schlüssel holen',
        'model' => 'Modell',
        'not_added' => 'Kein Schlüssel',
        'last_used' => 'Zuletzt genutzt :time',
        'never_used' => 'Noch nicht genutzt',
    ],
    'status' => [
        'active' => 'In Gebrauch',
        'working' => 'Funktioniert',
        'rejected' => 'Abgelehnt',
        'out_of_credits' => 'Kein Guthaben',
    ],
    'status_help' => [
        'rejected' => ':provider hat diesen Schlüssel abgelehnt. Ersetze ihn, um die KI wieder zu nutzen.',
        'out_of_credits' => 'Dieser Schlüssel hat kein Guthaben mehr. Lade bei :provider auf; die KI nutzt ihn beim nächsten Versuch.',
    ],
    'add_dialog' => [
        'title' => ':provider-Schlüssel hinzufügen',
        'description' => 'PostSensei prüft den Schlüssel bei :provider, bevor er gespeichert wird. Er wird verschlüsselt gespeichert und nur an :provider gesendet.',
        'label' => 'API-Schlüssel',
        'placeholder' => 'Füge deinen :provider-API-Schlüssel ein',
        'get_key' => 'Schlüssel bei :provider holen',
        'submit' => 'Prüfen & speichern',
    ],
    'remove_dialog' => [
        'title' => ':provider-Schlüssel entfernen?',
        'description' => 'Die KI in der App nutzt diesen Schlüssel nicht mehr.',
        'description_active' => 'Die KI in der App stoppt, bis ein anderer Schlüssel in Gebrauch ist.',
        'confirm' => 'Schlüssel entfernen',
    ],
    'check' => [
        'missing' => 'Füge zuerst einen Schlüssel hinzu.',
        'rejected' => ':provider hat diesen Schlüssel abgelehnt. Prüfe, ob du ihn vollständig kopiert hast, und versuche es erneut.',
        'out_of_credits' => 'Dieser :provider-Schlüssel hat kein Guthaben mehr. Lade bei :provider auf und versuche es erneut.',
        'rate_limited' => ':provider begrenzt gerade die Anfragen. Versuche es in einer Minute erneut.',
        'model_unavailable' => 'Dieser :provider-Schlüssel kann kein Textmodell nutzen.',
        'unavailable' => ':provider ist nicht erreichbar. Versuche es gleich noch einmal.',
    ],
    'errors' => [
        'key_spaces' => 'Füge den Schlüssel ohne Leerzeichen ein.',
    ],
    'flash' => [
        'saved' => ':provider-Schlüssel gespeichert.',
        'updated' => 'KI-Einstellungen gespeichert.',
        'deleted' => ':provider-Schlüssel entfernt.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Du hast noch keinen KI-Schlüssel hinzugefügt',
            'body' => 'Um hier KI zu nutzen, füge einen Schlüssel von OpenAI, Anthropic, Gemini oder OpenRouter hinzu. Oder schreibe mit Claude oder ChatGPT über MCP, mit deinem eigenen Abo.',
            'member_body' => 'Um hier KI zu nutzen, muss ein Workspace-Admin unter Einstellungen > KI einen Schlüssel hinzufügen. Mit Claude oder ChatGPT über MCP kannst du trotzdem schreiben.',
        ],
        'rejected' => [
            'title' => ':provider hat den KI-Schlüssel dieses Workspace abgelehnt',
            'body' => 'Um die KI wieder zu nutzen, ersetze den Schlüssel durch einen funktionierenden von :provider.',
            'member_body' => 'Um die KI wieder zu nutzen, muss ein Workspace-Admin den Schlüssel unter Einstellungen > KI ersetzen.',
        ],
        'out_of_credits' => [
            'title' => 'Dein :provider-Schlüssel hat kein Guthaben mehr',
            'body' => 'Um die KI wieder zu nutzen, lade dein :provider-Konto auf oder wechsle zu einem anderen Schlüssel.',
            'member_body' => 'Um die KI wieder zu nutzen, muss ein Workspace-Admin bei :provider aufladen oder unter Einstellungen > KI den Schlüssel wechseln.',
        ],
        'rate_limited' => [
            'title' => ':provider begrenzt die Anfragen deines Schlüssels',
            'body' => 'Warte eine Minute und versuche es erneut. Passiert das öfter, erhöhe dein Limit bei :provider.',
            'member_body' => 'Warte eine Minute und versuche es erneut.',
        ],
        'model_unavailable' => [
            'title' => 'Dein :provider-Schlüssel kann das gewählte Modell nicht nutzen',
            'body' => 'Um die KI wieder zu nutzen, wähle ein anderes Modell für den Schlüssel.',
            'member_body' => 'Um die KI wieder zu nutzen, muss ein Workspace-Admin unter Einstellungen > KI ein anderes Modell wählen.',
        ],
        'unavailable' => [
            'title' => ':provider ist nicht erreichbar',
            'body' => 'Versuche es gleich noch einmal.',
            'member_body' => 'Versuche es gleich noch einmal.',
        ],
    ],
    'actions' => [
        'add_key' => 'KI-Schlüssel hinzufügen',
        'replace_key' => 'Schlüssel ersetzen',
        'open_settings' => 'KI-Einstellungen öffnen',
        'choose_model' => 'Modell wählen',
        'use_mcp' => 'Claude oder ChatGPT nutzen',
        'not_now' => 'Nicht jetzt',
        'ok' => 'OK',
    ],
];
