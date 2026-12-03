<?php

declare(strict_types=1);

namespace App\Actions\Saved;

use App\Actions\Idea\CreateIdea;
use App\Actions\Remix\ImportSourceMedia;
use App\Enums\Media\Type;
use App\Models\Idea;
use App\Models\SavedItem;
use App\Models\User;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use Illuminate\Support\Str;

/**
 * Copies a saved post to the Ideas board, unstaged: its first line as the title, its text and
 * a link back to the original as the body, and its images. The item remembers the idea.
 */
class KeepSavedItemAsIdea
{
    public const int TITLE_LENGTH = 80;

    public static function execute(SavedItem $item, User $user): Idea
    {
        $post = $item->toSourcePost();
        $images = array_values(array_filter($post->media, fn (SourceMedia $media): bool => $media->type === Type::Image));
        $uploads = ImportSourceMedia::execute($item->workspace, new SourcePost($post->network, $post->url, $post->authorName, $post->authorHandle, $post->text, $images));

        $idea = CreateIdea::execute($item->workspace, $user, [
            'idea_stage_id' => null,
            'title' => self::title($item),
            'body' => self::body($item),
            'media_ids' => array_map(fn (array $upload): string => $upload['media']->id, $uploads),
            'label_ids' => [],
        ]);

        $item->update(['idea_id' => $idea->id]);

        return $idea;
    }

    private static function title(SavedItem $item): string
    {
        $firstLine = (string) Str::of($item->text)->trim()->explode("\n")->first();

        if (blank($firstLine)) {
            return "Saved from {$item->network->label()}";
        }

        return Str::limit(trim($firstLine), self::TITLE_LENGTH);
    }

    private static function body(SavedItem $item): string
    {
        $text = trim($item->text);

        if (blank($text)) {
            return "Source: {$item->source_url}";
        }

        return "{$text}\n\nSource: {$item->source_url}";
    }
}
