<?php

declare(strict_types=1);

namespace App\Mcp\Prompts;

use App\Enums\Intelligence\Framework;
use App\Enums\Intelligence\Playbook;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Description('Write a post in your voice from your Brand Brain, for LinkedIn, Threads or X, and save it as a draft.')]
class WritePostPrompt extends Prompt
{
    public function shouldRegister(): bool
    {
        return IntelligenceClient::enabled();
    }

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'topic' => ['required', 'string', 'max:2000'],
            'platform' => ['nullable', Rule::enum(Playbook::class)],
            'framework' => ['nullable', Rule::enum(Framework::class)],
        ]);

        $playbook = Playbook::tryFrom((string) data_get($validated, 'platform', ''));

        return Response::text(view('prompts.mcp.write_post', [
            'topic' => data_get($validated, 'topic'),
            'platform' => $playbook?->value,
            'platformLabel' => $playbook?->label() ?? 'social',
            'framework' => Framework::tryFrom((string) data_get($validated, 'framework', '')),
        ])->render());
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument('topic', 'What the post is about.', required: true),
            new Argument('platform', 'linkedin, threads or x.'),
            new Argument('framework', 'A content framework to follow: '.implode(', ', array_column(Framework::cases(), 'value')).'.'),
        ];
    }
}
