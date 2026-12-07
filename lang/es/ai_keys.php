<?php

declare(strict_types=1);

return [
    'page_title' => 'IA',
    'description' => 'Tu propia clave de IA para la IA de la app.',
    'your_provider' => 'tu proveedor de IA',
    'intro' => [
        'title' => 'Usa tu propia clave de IA',
        'body' => 'La IA de la app (ayuda para escribir, texto alternativo, ideas, borradores de Brand Brain y Remix) funciona con tu clave. Pagas directamente al proveedor; PostSensei no añade nada.',
        'self_hosted' => 'Sin clave, se usan las claves de IA de esta instalación.',
        'mcp' => '¿Prefieres tu suscripción de Claude o ChatGPT? Conéctala por MCP.',
        'mcp_link' => 'Configurar MCP',
        'member' => 'Solo los admins del workspace pueden cambiar las claves de IA.',
    ],
    'provider' => [
        'add' => 'Añadir clave',
        'replace' => 'Reemplazar',
        'remove' => 'Quitar',
        'activate' => 'Usar para IA',
        'get_key' => 'Obtener clave',
        'model' => 'Modelo',
        'not_added' => 'Sin clave',
        'last_used' => 'Usada :time',
        'never_used' => 'Aún sin usar',
    ],
    'status' => [
        'active' => 'En uso',
        'working' => 'Funciona',
        'rejected' => 'Rechazada',
        'out_of_credits' => 'Sin créditos',
    ],
    'status_help' => [
        'rejected' => ':provider rechazó esta clave. Reemplázala para volver a usar la IA.',
        'out_of_credits' => 'Esta clave no tiene créditos. Recarga en :provider; la IA la usará en el próximo intento.',
    ],
    'add_dialog' => [
        'title' => 'Añadir clave de :provider',
        'description' => 'PostSensei comprueba la clave con :provider antes de guardarla. Se guarda cifrada y solo se envía a :provider.',
        'label' => 'Clave de API',
        'placeholder' => 'Pega tu clave de API de :provider',
        'get_key' => 'Obtener una clave en :provider',
        'submit' => 'Comprobar y guardar',
    ],
    'remove_dialog' => [
        'title' => '¿Quitar la clave de :provider?',
        'description' => 'La IA de la app dejará de usar esta clave.',
        'description_active' => 'La IA de la app se detiene hasta que otra clave esté en uso.',
        'confirm' => 'Quitar clave',
    ],
    'check' => [
        'missing' => 'Añade una clave primero.',
        'rejected' => ':provider rechazó esta clave. Comprueba que la copiaste completa y vuelve a intentarlo.',
        'out_of_credits' => 'Esta clave de :provider no tiene créditos. Recarga en :provider y vuelve a intentarlo.',
        'rate_limited' => ':provider está limitando las solicitudes. Inténtalo en un minuto.',
        'model_unavailable' => 'Esta clave de :provider no puede usar ningún modelo de texto.',
        'unavailable' => 'No se pudo conectar con :provider. Inténtalo en un momento.',
    ],
    'errors' => [
        'key_spaces' => 'Pega la clave sin espacios.',
    ],
    'flash' => [
        'saved' => 'Clave de :provider guardada.',
        'updated' => 'Ajustes de IA guardados.',
        'deleted' => 'Clave de :provider quitada.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Aún no has añadido una clave de IA',
            'body' => 'Para usar la IA aquí, añade una clave de OpenAI, Anthropic, Gemini u OpenRouter. O escribe con Claude o ChatGPT por MCP, con tu propia suscripción.',
            'member_body' => 'Para usar la IA aquí, un admin del workspace debe añadir una clave en Ajustes > IA. Puedes seguir escribiendo con Claude o ChatGPT por MCP.',
        ],
        'rejected' => [
            'title' => ':provider rechazó la clave de IA de este workspace',
            'body' => 'Para volver a usar la IA, reemplaza la clave por una válida de :provider.',
            'member_body' => 'Para volver a usar la IA, un admin del workspace debe reemplazar la clave en Ajustes > IA.',
        ],
        'out_of_credits' => [
            'title' => 'Tu clave de :provider no tiene créditos',
            'body' => 'Para volver a usar la IA, recarga tu cuenta de :provider o cambia a otra clave.',
            'member_body' => 'Para volver a usar la IA, un admin del workspace debe recargar en :provider o cambiar de clave en Ajustes > IA.',
        ],
        'rate_limited' => [
            'title' => ':provider está limitando las solicitudes de tu clave',
            'body' => 'Espera un minuto y vuelve a intentarlo. Si sigue pasando, aumenta tu límite en :provider.',
            'member_body' => 'Espera un minuto y vuelve a intentarlo.',
        ],
        'model_unavailable' => [
            'title' => 'Tu clave de :provider no puede usar el modelo elegido',
            'body' => 'Para volver a usar la IA, elige otro modelo para la clave.',
            'member_body' => 'Para volver a usar la IA, un admin del workspace debe elegir otro modelo en Ajustes > IA.',
        ],
        'unavailable' => [
            'title' => 'No se pudo conectar con :provider',
            'body' => 'Inténtalo en un momento.',
            'member_body' => 'Inténtalo en un momento.',
        ],
    ],
    'actions' => [
        'add_key' => 'Añadir clave de IA',
        'replace_key' => 'Reemplazar clave',
        'open_settings' => 'Ajustes de IA',
        'choose_model' => 'Elegir modelo',
        'use_mcp' => 'Usar Claude o ChatGPT',
        'not_now' => 'Ahora no',
        'ok' => 'OK',
    ],
];
