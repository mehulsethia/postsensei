<?php

declare(strict_types=1);

return [
    'page_title' => 'AI',
    'description' => '앱 내 AI에 내 AI 키를 사용합니다.',
    'your_provider' => 'AI 제공업체',
    'intro' => [
        'title' => '내 AI 키 사용하기',
        'body' => '앱 내 AI(글쓰기 도움, 대체 텍스트, 아이디어, Brand Brain 초안, Remix)는 내 키로 작동합니다. 비용은 제공업체에 직접 내며, PostSensei는 추가 요금을 받지 않습니다.',
        'self_hosted' => '키가 없으면 이 설치의 AI 키를 사용합니다.',
        'mcp' => 'Claude나 ChatGPT 구독을 쓰고 싶다면 MCP로 연결하세요.',
        'mcp_link' => 'MCP 설정',
        'member' => 'AI 키는 워크스페이스 관리자만 변경할 수 있습니다.',
    ],
    'provider' => [
        'add' => '키 추가',
        'replace' => '키 교체',
        'remove' => '삭제',
        'activate' => 'AI에 사용',
        'get_key' => '키 받기',
        'model' => '모델',
        'not_added' => '키 없음',
        'last_used' => '마지막 사용 :time',
        'never_used' => '아직 사용 안 함',
    ],
    'status' => [
        'active' => '사용 중',
        'working' => '정상',
        'rejected' => '거부됨',
        'out_of_credits' => '잔액 없음',
    ],
    'status_help' => [
        'rejected' => ':provider에서 이 키를 거부했습니다. AI를 다시 쓰려면 키를 교체하세요.',
        'out_of_credits' => '이 키의 잔액이 없습니다. :provider에서 충전하면 다음 시도부터 AI가 사용합니다.',
    ],
    'add_dialog' => [
        'title' => ':provider 키 추가',
        'description' => 'PostSensei는 저장하기 전에 :provider에서 키를 확인합니다. 키는 암호화되어 저장되며 :provider에만 전송됩니다.',
        'label' => 'API 키',
        'placeholder' => ':provider API 키 붙여넣기',
        'get_key' => ':provider에서 키 받기',
        'submit' => '확인 후 저장',
    ],
    'remove_dialog' => [
        'title' => ':provider 키를 삭제할까요?',
        'description' => '앱 내 AI가 더 이상 이 키를 사용하지 않습니다.',
        'description_active' => '다른 키를 사용할 때까지 앱 내 AI가 멈춥니다.',
        'confirm' => '키 삭제',
    ],
    'check' => [
        'missing' => '먼저 키를 추가하세요.',
        'rejected' => ':provider에서 이 키를 거부했습니다. 전체를 복사했는지 확인한 뒤 다시 시도하세요.',
        'out_of_credits' => '이 :provider 키는 잔액이 없습니다. :provider에서 충전한 뒤 다시 시도하세요.',
        'rate_limited' => ':provider에서 지금 요청을 제한하고 있습니다. 1분 뒤 다시 시도하세요.',
        'model_unavailable' => '이 :provider 키로는 텍스트 모델을 사용할 수 없습니다.',
        'unavailable' => ':provider에 연결할 수 없습니다. 잠시 후 다시 시도하세요.',
    ],
    'errors' => [
        'key_spaces' => '키를 공백 없이 붙여넣으세요.',
    ],
    'flash' => [
        'saved' => ':provider 키를 저장했습니다.',
        'updated' => 'AI 설정을 저장했습니다.',
        'deleted' => ':provider 키를 삭제했습니다.',
    ],
    'problems' => [
        'missing' => [
            'title' => '아직 AI 키를 추가하지 않았습니다',
            'body' => '여기서 AI를 쓰려면 OpenAI, Anthropic, Gemini 또는 OpenRouter 키를 추가하세요. 또는 내 구독으로 MCP를 통해 Claude나 ChatGPT로 작성할 수 있습니다.',
            'member_body' => '여기서 AI를 쓰려면 워크스페이스 관리자가 설정 > AI에서 키를 추가해야 합니다. MCP를 통해 Claude나 ChatGPT로 작성할 수는 있습니다.',
        ],
        'rejected' => [
            'title' => ':provider에서 이 워크스페이스의 AI 키를 거부했습니다',
            'body' => 'AI를 다시 쓰려면 :provider의 유효한 키로 교체하세요.',
            'member_body' => 'AI를 다시 쓰려면 워크스페이스 관리자가 설정 > AI에서 키를 교체해야 합니다.',
        ],
        'out_of_credits' => [
            'title' => ':provider 키의 잔액이 없습니다',
            'body' => 'AI를 다시 쓰려면 :provider 계정을 충전하거나 다른 키로 바꾸세요.',
            'member_body' => 'AI를 다시 쓰려면 워크스페이스 관리자가 :provider에서 충전하거나 설정 > AI에서 키를 바꿔야 합니다.',
        ],
        'rate_limited' => [
            'title' => ':provider에서 키의 요청을 제한하고 있습니다',
            'body' => '1분 기다린 뒤 다시 시도하세요. 계속 발생하면 :provider에서 한도를 높이세요.',
            'member_body' => '1분 기다린 뒤 다시 시도하세요.',
        ],
        'model_unavailable' => [
            'title' => ':provider 키로 선택한 모델을 쓸 수 없습니다',
            'body' => 'AI를 다시 쓰려면 키에 다른 모델을 선택하세요.',
            'member_body' => 'AI를 다시 쓰려면 워크스페이스 관리자가 설정 > AI에서 다른 모델을 선택해야 합니다.',
        ],
        'unavailable' => [
            'title' => ':provider에 연결할 수 없습니다',
            'body' => '잠시 후 다시 시도하세요.',
            'member_body' => '잠시 후 다시 시도하세요.',
        ],
    ],
    'actions' => [
        'add_key' => 'AI 키 추가',
        'replace_key' => '키 교체',
        'open_settings' => 'AI 설정 열기',
        'choose_model' => '모델 선택',
        'use_mcp' => 'Claude나 ChatGPT 사용',
        'not_now' => '나중에',
        'ok' => '확인',
    ],
];
