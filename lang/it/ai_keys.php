<?php

declare(strict_types=1);

return [
    'page_title' => 'IA',
    'description' => 'La tua chiave IA per l\'IA nell\'app.',
    'your_provider' => 'il tuo fornitore di IA',
    'intro' => [
        'title' => 'Usa la tua chiave IA',
        'body' => 'L\'IA nell\'app (aiuto alla scrittura, testo alternativo, idee, bozze Brand Brain e Remix) funziona con la tua chiave. Paghi direttamente il fornitore; PostSensei non aggiunge nulla.',
        'self_hosted' => 'Senza chiave si usano le chiavi IA di questa installazione.',
        'mcp' => 'Preferisci il tuo abbonamento Claude o ChatGPT? Collegalo tramite MCP.',
        'mcp_link' => 'Configura MCP',
        'member' => 'Solo gli admin del workspace possono modificare le chiavi IA.',
    ],
    'provider' => [
        'add' => 'Aggiungi chiave',
        'replace' => 'Sostituisci',
        'remove' => 'Rimuovi',
        'activate' => 'Usa per l\'IA',
        'get_key' => 'Ottieni chiave',
        'model' => 'Modello',
        'not_added' => 'Nessuna chiave',
        'last_used' => 'Usata :time',
        'never_used' => 'Non ancora usata',
    ],
    'status' => [
        'active' => 'In uso',
        'working' => 'Funziona',
        'rejected' => 'Rifiutata',
        'out_of_credits' => 'Senza crediti',
    ],
    'status_help' => [
        'rejected' => ':provider ha rifiutato questa chiave. Sostituiscila per usare di nuovo l\'IA.',
        'out_of_credits' => 'Questa chiave è senza crediti. Ricarica su :provider; l\'IA la riprende al prossimo tentativo.',
    ],
    'add_dialog' => [
        'title' => 'Aggiungi chiave :provider',
        'description' => 'PostSensei verifica la chiave con :provider prima di salvarla. Viene salvata cifrata e inviata solo a :provider.',
        'label' => 'Chiave API',
        'placeholder' => 'Incolla la tua chiave API :provider',
        'get_key' => 'Ottieni una chiave da :provider',
        'submit' => 'Verifica e salva',
    ],
    'remove_dialog' => [
        'title' => 'Rimuovere la chiave :provider?',
        'description' => 'L\'IA nell\'app smette di usare questa chiave.',
        'description_active' => 'L\'IA nell\'app si ferma finché un\'altra chiave non è in uso.',
        'confirm' => 'Rimuovi chiave',
    ],
    'check' => [
        'missing' => 'Aggiungi prima una chiave.',
        'rejected' => ':provider ha rifiutato questa chiave. Controlla di averla copiata tutta, poi riprova.',
        'out_of_credits' => 'Questa chiave :provider non ha più crediti. Ricarica su :provider, poi riprova.',
        'rate_limited' => ':provider sta limitando le richieste. Riprova tra un minuto.',
        'model_unavailable' => 'Questa chiave :provider non può usare alcun modello di testo.',
        'unavailable' => 'Impossibile raggiungere :provider. Riprova tra poco.',
    ],
    'errors' => [
        'key_spaces' => 'Incolla la chiave senza spazi.',
    ],
    'flash' => [
        'saved' => 'Chiave :provider salvata.',
        'updated' => 'Impostazioni IA salvate.',
        'deleted' => 'Chiave :provider rimossa.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Non hai ancora aggiunto una chiave IA',
            'body' => 'Per usare l\'IA qui, aggiungi una chiave OpenAI, Anthropic, Gemini o OpenRouter. Oppure scrivi con Claude o ChatGPT tramite MCP, con il tuo abbonamento.',
            'member_body' => 'Per usare l\'IA qui, un admin del workspace deve aggiungere una chiave in Impostazioni > IA. Puoi comunque scrivere con Claude o ChatGPT tramite MCP.',
        ],
        'rejected' => [
            'title' => ':provider ha rifiutato la chiave IA di questo workspace',
            'body' => 'Per usare di nuovo l\'IA, sostituisci la chiave con una valida di :provider.',
            'member_body' => 'Per usare di nuovo l\'IA, un admin del workspace deve sostituire la chiave in Impostazioni > IA.',
        ],
        'out_of_credits' => [
            'title' => 'La tua chiave :provider è senza crediti',
            'body' => 'Per usare di nuovo l\'IA, ricarica il tuo account :provider o passa a un\'altra chiave.',
            'member_body' => 'Per usare di nuovo l\'IA, un admin del workspace deve ricaricare su :provider o cambiare chiave in Impostazioni > IA.',
        ],
        'rate_limited' => [
            'title' => ':provider sta limitando le richieste della tua chiave',
            'body' => 'Aspetta un minuto e riprova. Se succede spesso, aumenta il limite su :provider.',
            'member_body' => 'Aspetta un minuto e riprova.',
        ],
        'model_unavailable' => [
            'title' => 'La tua chiave :provider non può usare il modello scelto',
            'body' => 'Per usare di nuovo l\'IA, scegli un altro modello per la chiave.',
            'member_body' => 'Per usare di nuovo l\'IA, un admin del workspace deve scegliere un altro modello in Impostazioni > IA.',
        ],
        'unavailable' => [
            'title' => 'Impossibile raggiungere :provider',
            'body' => 'Riprova tra poco.',
            'member_body' => 'Riprova tra poco.',
        ],
    ],
    'actions' => [
        'add_key' => 'Aggiungi chiave IA',
        'replace_key' => 'Sostituisci chiave',
        'open_settings' => 'Impostazioni IA',
        'choose_model' => 'Scegli modello',
        'use_mcp' => 'Usa Claude o ChatGPT',
        'not_now' => 'Non ora',
        'ok' => 'OK',
    ],
];
