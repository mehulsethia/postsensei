<?php

declare(strict_types=1);

return [
    'page_title' => 'AI',
    'description' => '为应用内 AI 使用你自己的 AI 密钥。',
    'your_provider' => '你的 AI 服务商',
    'intro' => [
        'title' => '使用你自己的 AI 密钥',
        'body' => '应用内 AI（写作助手、替代文本、灵感、Brand Brain 草稿和 Remix）使用你的密钥运行。费用直接付给服务商，PostSensei 不加价。',
        'self_hosted' => '没有密钥时，使用此安装自带的 AI 密钥。',
        'mcp' => '更想用 Claude 或 ChatGPT 订阅？请通过 MCP 连接。',
        'mcp_link' => '设置 MCP',
        'member' => '只有工作区管理员可以更改 AI 密钥。',
    ],
    'provider' => [
        'add' => '添加密钥',
        'replace' => '更换密钥',
        'remove' => '移除',
        'activate' => '用于 AI',
        'get_key' => '获取密钥',
        'model' => '模型',
        'not_added' => '未添加密钥',
        'last_used' => '上次使用 :time',
        'never_used' => '尚未使用',
    ],
    'status' => [
        'active' => '使用中',
        'working' => '正常',
        'rejected' => '被拒绝',
        'out_of_credits' => '余额不足',
    ],
    'status_help' => [
        'rejected' => ':provider 拒绝了此密钥。请更换密钥后再使用 AI。',
        'out_of_credits' => '此密钥余额不足。在 :provider 充值后，AI 会在下次尝试时使用它。',
    ],
    'add_dialog' => [
        'title' => '添加 :provider 密钥',
        'description' => 'PostSensei 会在保存前通过 :provider 验证密钥。密钥加密存储，只会发送给 :provider。',
        'label' => 'API 密钥',
        'placeholder' => '粘贴你的 :provider API 密钥',
        'get_key' => '在 :provider 获取密钥',
        'submit' => '验证并保存',
    ],
    'remove_dialog' => [
        'title' => '移除 :provider 密钥？',
        'description' => '应用内 AI 将不再使用此密钥。',
        'description_active' => '在启用其他密钥之前，应用内 AI 将停止。',
        'confirm' => '移除密钥',
    ],
    'check' => [
        'missing' => '请先添加密钥。',
        'rejected' => ':provider 拒绝了此密钥。请确认已完整复制，然后重试。',
        'out_of_credits' => '此 :provider 密钥余额不足。请在 :provider 充值后重试。',
        'rate_limited' => ':provider 正在限制请求。请一分钟后重试。',
        'model_unavailable' => '此 :provider 密钥无法使用任何文本模型。',
        'unavailable' => '无法连接 :provider。请稍后重试。',
    ],
    'errors' => [
        'key_spaces' => '请粘贴不含空格的密钥。',
    ],
    'flash' => [
        'saved' => ':provider 密钥已保存。',
        'updated' => 'AI 设置已保存。',
        'deleted' => ':provider 密钥已移除。',
    ],
    'problems' => [
        'missing' => [
            'title' => '你还没有添加 AI 密钥',
            'body' => '要在这里使用 AI，请添加 OpenAI、Anthropic、Gemini 或 OpenRouter 的密钥。也可以通过 MCP 用 Claude 或 ChatGPT 写作，使用你自己的订阅。',
            'member_body' => '要在这里使用 AI，需要工作区管理员在“设置 > AI”中添加密钥。你仍可通过 MCP 用 Claude 或 ChatGPT 写作。',
        ],
        'rejected' => [
            'title' => ':provider 拒绝了此工作区的 AI 密钥',
            'body' => '要再次使用 AI，请换成 :provider 的有效密钥。',
            'member_body' => '要再次使用 AI，需要工作区管理员在“设置 > AI”中更换密钥。',
        ],
        'out_of_credits' => [
            'title' => '你的 :provider 密钥余额不足',
            'body' => '要再次使用 AI，请为 :provider 账户充值，或换用其他密钥。',
            'member_body' => '要再次使用 AI，需要工作区管理员在 :provider 充值，或在“设置 > AI”中更换密钥。',
        ],
        'rate_limited' => [
            'title' => ':provider 正在限制你的密钥请求',
            'body' => '请等待一分钟后重试。如果经常发生，请在 :provider 提高限额。',
            'member_body' => '请等待一分钟后重试。',
        ],
        'model_unavailable' => [
            'title' => '你的 :provider 密钥无法使用所选模型',
            'body' => '要再次使用 AI，请为密钥选择其他模型。',
            'member_body' => '要再次使用 AI，需要工作区管理员在“设置 > AI”中选择其他模型。',
        ],
        'unavailable' => [
            'title' => '无法连接 :provider',
            'body' => '请稍后重试。',
            'member_body' => '请稍后重试。',
        ],
    ],
    'actions' => [
        'add_key' => '添加 AI 密钥',
        'replace_key' => '更换密钥',
        'open_settings' => '打开 AI 设置',
        'choose_model' => '选择模型',
        'use_mcp' => '使用 Claude 或 ChatGPT',
        'not_now' => '以后再说',
        'ok' => '好',
    ],
];
