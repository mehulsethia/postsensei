<?php

declare(strict_types=1);

return [
    'page_title' => 'IA',
    'description' => 'Votre propre clé d\'IA pour l\'IA de l\'app.',
    'your_provider' => 'votre fournisseur d\'IA',
    'intro' => [
        'title' => 'Utilisez votre propre clé d\'IA',
        'body' => 'L\'IA de l\'app (aide à la rédaction, texte alternatif, idées, brouillons Brand Brain et Remix) fonctionne avec votre clé. Vous payez directement le fournisseur ; PostSensei n\'ajoute rien.',
        'self_hosted' => 'Sans clé, les clés d\'IA de cette installation sont utilisées.',
        'mcp' => 'Vous préférez votre abonnement Claude ou ChatGPT ? Connectez-le plutôt via MCP.',
        'mcp_link' => 'Configurer MCP',
        'member' => 'Seuls les admins du workspace peuvent modifier les clés d\'IA.',
    ],
    'provider' => [
        'add' => 'Ajouter une clé',
        'replace' => 'Remplacer',
        'remove' => 'Supprimer',
        'activate' => 'Utiliser pour l\'IA',
        'get_key' => 'Obtenir une clé',
        'model' => 'Modèle',
        'not_added' => 'Aucune clé',
        'last_used' => 'Utilisée :time',
        'never_used' => 'Pas encore utilisée',
    ],
    'status' => [
        'active' => 'En service',
        'working' => 'Fonctionne',
        'rejected' => 'Clé refusée',
        'out_of_credits' => 'Sans crédits',
    ],
    'status_help' => [
        'rejected' => ':provider a refusé cette clé. Remplacez-la pour réutiliser l\'IA.',
        'out_of_credits' => 'Cette clé n\'a plus de crédits. Rechargez chez :provider ; l\'IA la reprend au prochain essai.',
    ],
    'add_dialog' => [
        'title' => 'Ajouter une clé :provider',
        'description' => 'PostSensei vérifie la clé auprès de :provider avant de l\'enregistrer. Elle est chiffrée et n\'est envoyée qu\'à :provider.',
        'label' => 'Clé API',
        'placeholder' => 'Collez votre clé API :provider',
        'get_key' => 'Obtenir une clé chez :provider',
        'submit' => 'Vérifier et enregistrer',
    ],
    'remove_dialog' => [
        'title' => 'Supprimer la clé :provider ?',
        'description' => 'L\'IA de l\'app n\'utilisera plus cette clé.',
        'description_active' => 'L\'IA de l\'app s\'arrête jusqu\'à ce qu\'une autre clé soit en service.',
        'confirm' => 'Supprimer la clé',
    ],
    'check' => [
        'missing' => 'Ajoutez d\'abord une clé.',
        'rejected' => ':provider a refusé cette clé. Vérifiez que vous l\'avez copiée en entier, puis réessayez.',
        'out_of_credits' => 'Cette clé :provider n\'a plus de crédits. Rechargez chez :provider, puis réessayez.',
        'rate_limited' => ':provider limite les requêtes en ce moment. Réessayez dans une minute.',
        'model_unavailable' => 'Cette clé :provider ne peut utiliser aucun modèle de texte.',
        'unavailable' => 'Impossible de joindre :provider. Réessayez dans un instant.',
    ],
    'errors' => [
        'key_spaces' => 'Collez la clé sans espaces.',
    ],
    'flash' => [
        'saved' => 'Clé :provider enregistrée.',
        'updated' => 'Réglages d\'IA enregistrés.',
        'deleted' => 'Clé :provider supprimée.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Vous n\'avez pas encore ajouté de clé d\'IA',
            'body' => 'Pour utiliser l\'IA ici, ajoutez une clé OpenAI, Anthropic, Gemini ou OpenRouter. Ou écrivez avec Claude ou ChatGPT via MCP, avec votre propre abonnement.',
            'member_body' => 'Pour utiliser l\'IA ici, un admin du workspace doit ajouter une clé dans Réglages > IA. Vous pouvez toujours écrire avec Claude ou ChatGPT via MCP.',
        ],
        'rejected' => [
            'title' => ':provider a refusé la clé d\'IA de ce workspace',
            'body' => 'Pour réutiliser l\'IA, remplacez la clé par une clé valide de :provider.',
            'member_body' => 'Pour réutiliser l\'IA, un admin du workspace doit remplacer la clé dans Réglages > IA.',
        ],
        'out_of_credits' => [
            'title' => 'Votre clé :provider n\'a plus de crédits',
            'body' => 'Pour réutiliser l\'IA, rechargez votre compte :provider ou passez à une autre clé.',
            'member_body' => 'Pour réutiliser l\'IA, un admin du workspace doit recharger chez :provider ou changer de clé dans Réglages > IA.',
        ],
        'rate_limited' => [
            'title' => ':provider limite les requêtes de votre clé',
            'body' => 'Attendez une minute, puis réessayez. Si cela se répète, augmentez votre limite chez :provider.',
            'member_body' => 'Attendez une minute, puis réessayez.',
        ],
        'model_unavailable' => [
            'title' => 'Votre clé :provider ne peut pas utiliser le modèle choisi',
            'body' => 'Pour réutiliser l\'IA, choisissez un autre modèle pour la clé.',
            'member_body' => 'Pour réutiliser l\'IA, un admin du workspace doit choisir un autre modèle dans Réglages > IA.',
        ],
        'unavailable' => [
            'title' => 'Impossible de joindre :provider',
            'body' => 'Réessayez dans un instant.',
            'member_body' => 'Réessayez dans un instant.',
        ],
    ],
    'actions' => [
        'add_key' => 'Ajouter une clé d\'IA',
        'replace_key' => 'Remplacer la clé',
        'open_settings' => 'Réglages d\'IA',
        'choose_model' => 'Choisir un modèle',
        'use_mcp' => 'Utiliser Claude ou ChatGPT',
        'not_now' => 'Plus tard',
        'ok' => 'OK',
    ],
];
