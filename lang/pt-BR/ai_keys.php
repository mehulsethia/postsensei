<?php

declare(strict_types=1);

return [
    'page_title' => 'IA',
    'description' => 'Sua própria chave de IA para a IA do app.',
    'your_provider' => 'seu provedor de IA',
    'intro' => [
        'title' => 'Use sua própria chave de IA',
        'body' => 'A IA do app (ajuda na escrita, texto alternativo, ideias, rascunhos do Brand Brain e Remix) roda com a sua chave. Você paga direto ao provedor; o PostSensei não cobra nada a mais.',
        'self_hosted' => 'Sem chave, as chaves de IA desta instalação são usadas.',
        'mcp' => 'Prefere sua assinatura do Claude ou ChatGPT? Conecte pelo MCP.',
        'mcp_link' => 'Configurar MCP',
        'member' => 'Só admins do workspace podem alterar as chaves de IA.',
    ],
    'provider' => [
        'add' => 'Adicionar chave',
        'replace' => 'Substituir',
        'remove' => 'Remover',
        'activate' => 'Usar na IA',
        'get_key' => 'Obter chave',
        'model' => 'Modelo',
        'not_added' => 'Sem chave',
        'last_used' => 'Usada :time',
        'never_used' => 'Ainda não usada',
    ],
    'status' => [
        'active' => 'Em uso',
        'working' => 'Funcionando',
        'rejected' => 'Recusada',
        'out_of_credits' => 'Sem créditos',
    ],
    'status_help' => [
        'rejected' => 'O :provider recusou esta chave. Substitua para voltar a usar a IA.',
        'out_of_credits' => 'Esta chave está sem créditos. Recarregue no :provider; a IA volta a usá-la na próxima tentativa.',
    ],
    'add_dialog' => [
        'title' => 'Adicionar chave do :provider',
        'description' => 'O PostSensei verifica a chave com o :provider antes de salvar. Ela fica criptografada e só é enviada ao :provider.',
        'label' => 'Chave de API',
        'placeholder' => 'Cole sua chave de API do :provider',
        'get_key' => 'Obter uma chave no :provider',
        'submit' => 'Verificar e salvar',
    ],
    'remove_dialog' => [
        'title' => 'Remover a chave do :provider?',
        'description' => 'A IA do app deixa de usar esta chave.',
        'description_active' => 'A IA do app para até outra chave estar em uso.',
        'confirm' => 'Remover chave',
    ],
    'check' => [
        'missing' => 'Adicione uma chave primeiro.',
        'rejected' => 'O :provider recusou esta chave. Confira se copiou ela inteira e tente de novo.',
        'out_of_credits' => 'Esta chave do :provider está sem créditos. Recarregue no :provider e tente de novo.',
        'rate_limited' => 'O :provider está limitando as solicitações agora. Tente em um minuto.',
        'model_unavailable' => 'Esta chave do :provider não pode usar nenhum modelo de texto.',
        'unavailable' => 'Não foi possível acessar o :provider. Tente em instantes.',
    ],
    'errors' => [
        'key_spaces' => 'Cole a chave sem espaços.',
    ],
    'flash' => [
        'saved' => 'Chave do :provider salva.',
        'updated' => 'Ajustes de IA salvos.',
        'deleted' => 'Chave do :provider removida.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Você ainda não adicionou uma chave de IA',
            'body' => 'Para usar a IA aqui, adicione uma chave da OpenAI, Anthropic, Gemini ou OpenRouter. Ou escreva com o Claude ou ChatGPT pelo MCP, com sua própria assinatura.',
            'member_body' => 'Para usar a IA aqui, um admin do workspace precisa adicionar uma chave em Ajustes > IA. Você ainda pode escrever com o Claude ou ChatGPT pelo MCP.',
        ],
        'rejected' => [
            'title' => 'O :provider recusou a chave de IA deste workspace',
            'body' => 'Para voltar a usar a IA, substitua a chave por uma válida do :provider.',
            'member_body' => 'Para voltar a usar a IA, um admin do workspace precisa substituir a chave em Ajustes > IA.',
        ],
        'out_of_credits' => [
            'title' => 'Sua chave do :provider está sem créditos',
            'body' => 'Para voltar a usar a IA, recarregue sua conta do :provider ou troque para outra chave.',
            'member_body' => 'Para voltar a usar a IA, um admin do workspace precisa recarregar no :provider ou trocar a chave em Ajustes > IA.',
        ],
        'rate_limited' => [
            'title' => 'O :provider está limitando as solicitações da sua chave',
            'body' => 'Espere um minuto e tente de novo. Se continuar, aumente seu limite no :provider.',
            'member_body' => 'Espere um minuto e tente de novo.',
        ],
        'model_unavailable' => [
            'title' => 'Sua chave do :provider não pode usar o modelo escolhido',
            'body' => 'Para voltar a usar a IA, escolha outro modelo para a chave.',
            'member_body' => 'Para voltar a usar a IA, um admin do workspace precisa escolher outro modelo em Ajustes > IA.',
        ],
        'unavailable' => [
            'title' => 'Não foi possível acessar o :provider',
            'body' => 'Tente de novo em instantes.',
            'member_body' => 'Tente de novo em instantes.',
        ],
    ],
    'actions' => [
        'add_key' => 'Adicionar chave de IA',
        'replace_key' => 'Substituir chave',
        'open_settings' => 'Ajustes de IA',
        'choose_model' => 'Escolher modelo',
        'use_mcp' => 'Usar Claude ou ChatGPT',
        'not_now' => 'Agora não',
        'ok' => 'OK',
    ],
];
