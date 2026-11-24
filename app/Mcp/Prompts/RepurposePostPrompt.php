<?php

declare(strict_types=1);

namespace App\Mcp\Prompts;

use App\Enums\Intelligence\Playbook;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Description('Turn one of your posts into native versions for other networks, in your voice, saved as drafts.')]
class RepurposePostPrompt extends Prompt
{
    public function shouldRegister(): bool
    {
        return IntelligenceClient::enabled();
    }

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'post_id' => ['required', 'uuid'],
            'targets' => ['nullable', 'string', 'max:100'],
        ]);

        $targets = $this->targets((string) data_get($validated, 'targets', ''));

        if ($targets === null) {
            return Response::error('targets takes a comma-separated list of: linkedin, threads, x.');
        }

        return Response::text(view('prompts.mcp.repurpose_post', [
            'postId' => data_get($validated, 'post_id'),
            'targetsLabel' => $this->targetsLabel($targets),
        ])->render());
    }

    /**
     * MCP prompt arguments are always strings, so the list arrives comma-separated. Null when
     * a name is not a network with a playbook.
     *
     * @return list<Playbook>|null
     */
    private function targets(string $targets): ?array
    {
        $names = Str::of($targets)->explode(',')->map(fn (string $name): string => Str::lower(trim($name)))->filter()->unique()->values();
        $playbooks = $names->map(fn (string $name): ?Playbook => Playbook::tryFrom($name));

        if ($playbooks->contains(null)) {
            return null;
        }

        return $playbooks->all();
    }

    /**
     * @param  list<Playbook>  $targets
     */
    private function targetsLabel(array $targets): string
    {
        if (blank($targets)) {
            return 'the networks I pick (ask me)';
        }

        return collect($targets)->map(fn (Playbook $target): string => $target->label())->join(', ', ' and ');
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument('post_id', 'The post to repurpose (from list-posts-tool).', required: true),
            new Argument('targets', 'Networks to write for, comma-separated: linkedin, threads, x.'),
        ];
    }
}
