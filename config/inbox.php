<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Inbox (PostSensei)
    |--------------------------------------------------------------------------
    |
    | The Inbox brings comments and replies on recent posts into the app. It
    | reads posts published in the last `recent_days`, at most `posts_per_sync`
    | per channel per sync. X bills every read, so X is off unless enabled.
    |
    */

    'recent_days' => (int) env('INBOX_RECENT_DAYS', 14),

    'posts_per_sync' => (int) env('INBOX_POSTS_PER_SYNC', 25),

    'x_enabled' => (bool) env('INBOX_X_ENABLED', false),

];
