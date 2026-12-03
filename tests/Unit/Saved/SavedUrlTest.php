<?php

declare(strict_types=1);

use App\Support\Saved\SavedUrl;

test('tracking params, www and the fragment do not make a post look new', function () {
    expect(SavedUrl::normalize('https://www.X.com/jack/status/20?s=20&t=abc#reply'))
        ->toBe(SavedUrl::normalize('https://x.com/jack/status/20'))
        ->toBe('https://x.com/jack/status/20');
});

test('a LinkedIn post keeps its path and drops trk and utm params', function () {
    expect(SavedUrl::normalize('https://www.linkedin.com/posts/mehul_activity-7000-abcd/?trk=public&utm_source=share&utm_medium=member'))
        ->toBe('https://linkedin.com/posts/mehul_activity-7000-abcd');
});

test('a query key that names the post is kept', function () {
    expect(SavedUrl::normalize('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=30s&feature=share'))
        ->toBe('https://youtube.com/watch?v=dQw4w9WgXcQ');
});

test('the hash is the same for two spellings of one post', function () {
    expect(SavedUrl::hash('https://www.threads.com/@zuck/post/C123/?xmt=1'))
        ->toBe(SavedUrl::hash('https://threads.com/@zuck/post/C123'))
        ->toHaveLength(64);
});
