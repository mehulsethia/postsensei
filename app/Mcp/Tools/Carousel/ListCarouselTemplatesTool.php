<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Carousel;

use App\Http\Resources\App\CarouselTemplateResource;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\CarouselTemplate;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
#[Description('List the carousel templates of the current workspace (layout, slide size, colors, font and author line), newest first. Pass a template id to create-carousel-tool; without one it uses the default design.')]
class ListCarouselTemplatesTool extends Tool
{
    use AuthorizesMcpTool;

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->currentWorkspace($request);

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        if ($denied = $this->denyUnlessCan($request, 'viewAny', CarouselTemplate::class)) {
            return $denied;
        }

        return Response::structured([
            'templates' => CarouselTemplateResource::collection($workspace->carouselTemplates()->latest()->get())->resolve(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
