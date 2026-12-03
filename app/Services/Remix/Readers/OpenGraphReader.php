<?php

declare(strict_types=1);

namespace App\Services\Remix\Readers;

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use App\Exceptions\Remix\SourcePostException;
use App\Models\Workspace;
use App\Services\Http\SafeHttpFetcher;
use App\Services\Remix\SourcePostReader;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;

/**
 * Any other link (LinkedIn, Instagram, Facebook, Pinterest, a blog post): the page's own share
 * tags (`og:` and `twitter:`), which most networks give signed-out visitors for public posts.
 * A page that only shows a sign-in wall is refused with a request to paste the text instead.
 */
class OpenGraphReader implements SourcePostReader
{
    private const int MAX_BYTES = 2_000_000;

    /** @var array<string, SourceNetwork> */
    private const array NETWORK_HOSTS = [
        'linkedin.com' => SourceNetwork::LinkedIn,
        'lnkd.in' => SourceNetwork::LinkedIn,
        'instagram.com' => SourceNetwork::Instagram,
        'facebook.com' => SourceNetwork::Facebook,
        'fb.com' => SourceNetwork::Facebook,
        'fb.watch' => SourceNetwork::Facebook,
        'pinterest.com' => SourceNetwork::Pinterest,
        'pin.it' => SourceNetwork::Pinterest,
        'threads.com' => SourceNetwork::Threads,
        'threads.net' => SourceNetwork::Threads,
    ];

    /** Words in the page title of a network's sign-in wall. */
    private const array SIGN_IN_TITLES = ['log in', 'login', 'sign in', 'sign up'];

    /** How a sign-in wall's share text begins (a real post may mention signing up later on). */
    private const array SIGN_IN_TEXTS = ['create an account or log in', 'join threads', 'log in', 'sign in', 'sign up', 'see posts, photos and more'];

    public function __construct(private SafeHttpFetcher $fetcher) {}

    public function handles(Uri $uri): bool
    {
        return in_array($uri->scheme(), ['http', 'https'], true);
    }

    public function read(Uri $uri, Workspace $workspace): SourcePost
    {
        $network = $this->network($uri);
        $page = $this->fetcher->tryFetchPrefix((string) $uri, self::MAX_BYTES);

        if ($page === null) {
            throw $this->unreadable($network);
        }

        $tags = $this->tags($page->body);
        $text = $this->firstOf($tags, ['og:description', 'twitter:description', 'description']);
        $title = $this->firstOf($tags, ['og:title', 'twitter:title', 'title']);

        if (blank($text) || $this->isSignInWall($network, $title, $text)) {
            throw $this->unreadable($network);
        }

        return SourcePost::make(
            $network,
            (string) $uri,
            $this->author($title, $network),
            '',
            $this->postText($title, $text, $network),
            $this->media($tags),
        );
    }

    private function network(Uri $uri): SourceNetwork
    {
        $host = strtolower((string) $uri->host());

        foreach (self::NETWORK_HOSTS as $domain => $network) {
            if ($host === $domain || Str::endsWith($host, ".{$domain}")) {
                return $network;
            }
        }

        return SourceNetwork::Web;
    }

    private function unreadable(SourceNetwork $network): SourcePostException
    {
        if ($network === SourceNetwork::Web) {
            return SourcePostException::notFound();
        }

        return SourcePostException::needsSignIn($network->label());
    }

    private function isSignInWall(SourceNetwork $network, string $title, string $text): bool
    {
        if ($network === SourceNetwork::Web) {
            return false;
        }

        if (Str::contains(Str::lower($title), self::SIGN_IN_TITLES)) {
            return true;
        }

        return Str::startsWith(Str::lower($text), self::SIGN_IN_TEXTS);
    }

    /**
     * A blog's share text is its summary, so its title leads; a network's share text is the
     * post itself.
     */
    private function postText(string $title, string $text, SourceNetwork $network): string
    {
        if ($network === SourceNetwork::Web && filled($title)) {
            return "{$title}\n\n{$text}";
        }

        return $text;
    }

    /** LinkedIn titles a post "Post text | Author Name | N comments"; the author is the second part. */
    private function author(string $title, SourceNetwork $network): string
    {
        if ($network !== SourceNetwork::LinkedIn) {
            return '';
        }

        return trim((string) Str::of($title)->explode('|')->get(1, ''));
    }

    /**
     * @return array<string, string> Meta tags by property or name, lower-cased, plus `title`.
     */
    private function tags(string $html): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $tags = [];

        foreach ((new DOMXPath($document))->query('//meta[@content]') ?: [] as $meta) {
            $key = Str::lower($meta->getAttribute('property') ?: $meta->getAttribute('name'));

            if (filled($key) && ! array_key_exists($key, $tags)) {
                $tags[$key] = trim($meta->getAttribute('content'));
            }
        }

        $tags['title'] = trim((string) $document->getElementsByTagName('title')->item(0)?->textContent);

        return $tags;
    }

    /**
     * @param  array<string, string>  $tags
     * @param  list<string>  $keys
     */
    private function firstOf(array $tags, array $keys): string
    {
        foreach ($keys as $key) {
            if (filled($tags[$key] ?? null)) {
                return $tags[$key];
            }
        }

        return '';
    }

    /**
     * The shared image and, when the page names a direct video file, the video.
     *
     * @param  array<string, string>  $tags
     * @return list<SourceMedia>
     */
    private function media(array $tags): array
    {
        $image = $this->firstOf($tags, ['og:image:secure_url', 'og:image', 'twitter:image']);
        $video = $this->firstOf($tags, ['og:video:secure_url', 'og:video:url', 'og:video']);
        $media = [];

        if (Str::startsWith($video, 'https://') && Str::endsWith(Str::before($video, '?'), '.mp4')) {
            $media[] = new SourceMedia(Type::Video, $video, Str::startsWith($image, 'https://') ? $image : null);

            return $media;
        }

        if (Str::startsWith($image, 'https://')) {
            $media[] = new SourceMedia(Type::Image, $image);
        }

        return $media;
    }
}
