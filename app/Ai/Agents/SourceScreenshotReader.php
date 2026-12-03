<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\Concerns\FailsOverTextProviders;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\User\Locale;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/**
 * Transcribes a screenshot of a social post (Create > Remix), for the networks a link cannot be
 * read from: the post's words in their own language, its author, the app it comes from, and a
 * description of its media.
 */
class SourceScreenshotReader implements Agent, HasStructuredOutput
{
    use FailsOverTextProviders, Promptable;

    public function __construct(public Locale $locale) {}

    public function instructions(): string
    {
        return view('prompts.remix.screenshot', [
            'networks' => collect(SourceNetwork::cases())->reject(fn (SourceNetwork $network): bool => $network === SourceNetwork::Web)->pluck('value')->implode(', '),
            'language' => $this->locale->promptLanguage(),
        ])->render();
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->required(),
            'author_name' => $schema->string()->required(),
            'author_handle' => $schema->string()->required(),
            'network' => $schema->string()->required(),
            'media_description' => $schema->string()->required(),
        ];
    }
}
