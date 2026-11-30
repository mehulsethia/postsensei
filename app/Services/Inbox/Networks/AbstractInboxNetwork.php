<?php

declare(strict_types=1);

namespace App\Services\Inbox\Networks;

use App\Exceptions\Inbox\InboxException;
use App\Models\SocialAccount;
use App\Services\Inbox\InboxNetwork;
use App\Support\Analytics\AnalyticsAccessToken;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

abstract class AbstractInboxNetwork implements InboxNetwork
{
    protected function http(SocialAccount $account): PendingRequest
    {
        return Http::acceptJson()->timeout(30)->withToken(AnalyticsAccessToken::for($account));
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function read(SocialAccount $account, string $url, array $query = []): Response
    {
        return $this->ensureOk($this->http($account)->get($url, $query), 'read');
    }

    protected function ensureOk(Response $response, string $action): Response
    {
        if ($response->successful()) {
            return $response;
        }

        throw InboxException::network($action, $response->status());
    }

    protected function time(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        return CarbonImmutable::parse($value)->utc();
    }

    protected function plainText(string $html): string
    {
        return trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $html))));
    }
}
