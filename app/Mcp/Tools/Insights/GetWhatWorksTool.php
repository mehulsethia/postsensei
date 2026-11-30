<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Insights;

use App\Actions\Analytics\BuildWhatWorks;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly(true)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('What works for this workspace: published posts grouped by format, opening (question, story, number, contrarian, how-to, statement), length, label (the user\'s pillars), hashtag and weekday, each with its average engagement and its lift over the overall average, plus findings in plain sentences. Read it before drafting or planning, and lean on what wins. Groups with fewer than 2 posts are not reliable.')]
class GetWhatWorksTool extends Tool
{
    use AuthorizesMcpTool;

    public function handle(Request $request, BuildWhatWorks $whatWorks): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'view');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $validated = $request->validate([
            'period' => ['nullable', 'integer', Rule::in(BuildWhatWorks::PERIODS)],
        ]);

        return Response::structured($whatWorks->execute(
            $workspace,
            (string) $request->user()->timezone,
            (int) data_get($validated, 'period', BuildWhatWorks::DEFAULT_PERIOD),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'period' => $schema->integer()->enum(BuildWhatWorks::PERIODS)->description('Days to look back: 30, 90 (default) or 365.'),
        ];
    }
}
