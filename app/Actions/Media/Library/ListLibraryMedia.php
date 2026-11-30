<?php

declare(strict_types=1);

namespace App\Actions\Media\Library;

use App\Models\Media;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;

class ListLibraryMedia
{
    public const string FAVORITES = 'favorites';

    public const array SORTS = ['newest', 'oldest', 'name'];

    /**
     * The workspace's library files: in one folder (or the favourites), matching a search on
     * the file name, in the chosen order.
     *
     * @return Builder<Media>
     */
    public static function execute(Workspace $workspace, ?string $folder, ?string $search, string $sort): Builder
    {
        return Media::query()
            ->where('workspace_id', $workspace->id)
            ->library()
            ->when($folder === self::FAVORITES, fn (Builder $query): Builder => $query->whereNotNull('favorited_at'))
            ->when(filled($folder) && $folder !== self::FAVORITES, fn (Builder $query): Builder => $query->where('media_folder_id', $folder))
            ->when(filled($search), fn (Builder $query): Builder => $query->whereLike('original_filename', '%'.$search.'%'))
            ->tap(fn (Builder $query): Builder => self::order($query, $sort));
    }

    /**
     * @param  Builder<Media>  $query
     * @return Builder<Media>
     */
    private static function order(Builder $query, string $sort): Builder
    {
        if ($sort === 'oldest') {
            return $query->oldest()->orderBy('id');
        }

        if ($sort === 'name') {
            return $query->orderBy('original_filename')->orderBy('id');
        }

        return $query->latest()->orderByDesc('id');
    }
}
