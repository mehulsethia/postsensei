<?php

declare(strict_types=1);

return [
    'page_title' => 'AI',
    'description' => 'アプリ内AIに自分のAIキーを使います。',
    'your_provider' => 'AIプロバイダー',
    'intro' => [
        'title' => '自分のAIキーを使う',
        'body' => 'アプリ内AI（文章アシスト、代替テキスト、アイデア、Brand Brainの下書き、Remix）はあなたのキーで動きます。料金はプロバイダーに直接支払い、PostSenseiは上乗せしません。',
        'self_hosted' => 'キーがない場合は、このインストールのAIキーが使われます。',
        'mcp' => 'ClaudeやChatGPTのサブスクリプションを使いたい場合は、MCPで接続してください。',
        'mcp_link' => 'MCPを設定',
        'member' => 'AIキーを変更できるのはワークスペースの管理者だけです。',
    ],
    'provider' => [
        'add' => 'キーを追加',
        'replace' => 'キーを置き換え',
        'remove' => '削除',
        'activate' => 'AIに使う',
        'get_key' => 'キーを取得',
        'model' => 'モデル',
        'not_added' => 'キーなし',
        'last_used' => '最終使用 :time',
        'never_used' => '未使用',
    ],
    'status' => [
        'active' => '使用中',
        'working' => '正常',
        'rejected' => '拒否',
        'out_of_credits' => '残高なし',
    ],
    'status_help' => [
        'rejected' => ':providerがこのキーを拒否しました。AIを再び使うにはキーを置き換えてください。',
        'out_of_credits' => 'このキーの残高がありません。:providerでチャージすると、次の実行からAIが使います。',
    ],
    'add_dialog' => [
        'title' => ':providerのキーを追加',
        'description' => 'PostSenseiは保存前に:providerでキーを確認します。キーは暗号化して保存され、:providerにのみ送信されます。',
        'label' => 'APIキー',
        'placeholder' => ':providerのAPIキーを貼り付け',
        'get_key' => ':providerでキーを取得',
        'submit' => '確認して保存',
    ],
    'remove_dialog' => [
        'title' => ':providerのキーを削除しますか？',
        'description' => 'アプリ内AIはこのキーを使わなくなります。',
        'description_active' => '別のキーを使うまで、アプリ内AIは停止します。',
        'confirm' => 'キーを削除',
    ],
    'check' => [
        'missing' => '先にキーを追加してください。',
        'rejected' => ':providerがこのキーを拒否しました。全体をコピーしたか確認して、もう一度お試しください。',
        'out_of_credits' => 'この:providerのキーは残高がありません。:providerでチャージしてから、もう一度お試しください。',
        'rate_limited' => ':providerが現在リクエストを制限しています。1分後にお試しください。',
        'model_unavailable' => 'この:providerのキーではテキストモデルを使えません。',
        'unavailable' => ':providerに接続できませんでした。少ししてからお試しください。',
    ],
    'errors' => [
        'key_spaces' => 'キーはスペースなしで貼り付けてください。',
    ],
    'flash' => [
        'saved' => ':providerのキーを保存しました。',
        'updated' => 'AI設定を保存しました。',
        'deleted' => ':providerのキーを削除しました。',
    ],
    'problems' => [
        'missing' => [
            'title' => 'AIキーがまだ追加されていません',
            'body' => 'ここでAIを使うには、OpenAI、Anthropic、Gemini、OpenRouterのいずれかのキーを追加してください。または、ご自身のサブスクリプションでMCP経由でClaudeやChatGPTを使って書けます。',
            'member_body' => 'ここでAIを使うには、ワークスペースの管理者が「設定 > AI」でキーを追加する必要があります。MCP経由でClaudeやChatGPTを使って書くことはできます。',
        ],
        'rejected' => [
            'title' => ':providerがこのワークスペースのAIキーを拒否しました',
            'body' => 'AIを再び使うには、:providerの有効なキーに置き換えてください。',
            'member_body' => 'AIを再び使うには、ワークスペースの管理者が「設定 > AI」でキーを置き換える必要があります。',
        ],
        'out_of_credits' => [
            'title' => ':providerのキーの残高がありません',
            'body' => 'AIを再び使うには、:providerのアカウントにチャージするか、別のキーに切り替えてください。',
            'member_body' => 'AIを再び使うには、ワークスペースの管理者が:providerでチャージするか、「設定 > AI」でキーを切り替える必要があります。',
        ],
        'rate_limited' => [
            'title' => ':providerがこのキーのリクエストを制限しています',
            'body' => '1分待ってからもう一度お試しください。何度も起きる場合は、:providerで上限を引き上げてください。',
            'member_body' => '1分待ってからもう一度お試しください。',
        ],
        'model_unavailable' => [
            'title' => ':providerのキーでは選択したモデルを使えません',
            'body' => 'AIを再び使うには、キーに別のモデルを選んでください。',
            'member_body' => 'AIを再び使うには、ワークスペースの管理者が「設定 > AI」で別のモデルを選ぶ必要があります。',
        ],
        'unavailable' => [
            'title' => ':providerに接続できませんでした',
            'body' => '少ししてからもう一度お試しください。',
            'member_body' => '少ししてからもう一度お試しください。',
        ],
    ],
    'actions' => [
        'add_key' => 'AIキーを追加',
        'replace_key' => 'キーを置き換え',
        'open_settings' => 'AI設定を開く',
        'choose_model' => 'モデルを選ぶ',
        'use_mcp' => 'ClaudeかChatGPTを使う',
        'not_now' => '後で',
        'ok' => 'OK',
    ],
];
