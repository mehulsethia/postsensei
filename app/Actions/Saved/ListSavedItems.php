<?php

declare(strict_types=1);

namespace App\Actions\Saved;

use App\Enums\Intelligence\SourceNetwork;
use App\Models\SavedItem;
use App\Models\Workspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Create > Saved, newest first: optionally one network, and a search over the text and the author. */
class ListSavedItems
{
    /**
     * @return LengthAwarePaginator<int, SavedItem>
     */
    public static function execute(Workspace $workspace, ?SourceNetwork $network, ?string $search): LengthAwarePaginator
    {
        return self::query($workspace, $network, $search)->paginate((int) config('app.pagination.default'));
    }

    /**
     * @return Builder<SavedItem>
     */
    public static function query(Workspace $workspace, ?SourceNetwork $network, ?string $search): Builder
    {
        return $workspace->savedItems()
            ->getQuery()
            ->when($network !== null, fn (Builder $query) => $query->where('network', $network))
            ->when(filled($search), fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereLike('text', "%{$search}%")
                ->orWhereLike('author_name', "%{$search}%")
                ->orWhereLike('author_handle', "%{$search}%")))
            ->latest()
            ->latest('id');
    }
}
