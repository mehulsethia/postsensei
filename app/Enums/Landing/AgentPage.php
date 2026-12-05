<?php

declare(strict_types=1);

namespace App\Enums\Landing;

/**
 * The AI agents with a marketing page at `/agents/{agent}` (English only, like the landing
 * page, DECISIONS.md 017 and 028). The copy of each page lives in `resources/js/lib/agents.ts`,
 * keyed by these values; `AgentPagesTest` keeps the two lists equal.
 */
enum AgentPage: string
{
    case Muse = 'muse';
    case OpenClaw = 'openclaw';
    case NanoClaw = 'nanoclaw';
    case Paperclip = 'paperclip';
    case GrokBot = 'grok-bot';
    case HermesAgent = 'hermes-agent';
    case Dots = 'dots';
    case AgentesChat = 'agentes-chat';
    case OpenBot = 'openbot';
}
