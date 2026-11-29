<?php

declare(strict_types=1);

namespace App\Quote;

use DateInterval;
use DateTimeImmutable;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Quote storage on a cache pool: the filesystem at runtime (php -S keeps nothing between requests), memory
 * in tests. Quotes never expire; X-Request-Id records live 24 hours.
 *
 * NOT SAFE FOR CONCURRENT WRITERS. The index is read, changed and written back, and a request id is checked
 * before it is saved. That is fine here only because php -S serves one request at a time: do not set
 * PHP_CLI_SERVER_WORKERS or run several instances on this store. Concurrent use needs an atomic
 * insert-if-absent, for example UNIQUE(request_id) in a database or SET NX in Redis (see the README).
 */
final readonly class QuoteRepository
{
    private const string INDEX = 'index';
    private const string REQUEST_TTL = 'PT24H';

    public function __construct(private CacheItemPoolInterface $quotesPool)
    {
    }

    public function save(Quote $quote, ?string $requestId, ?StoredRequest $request): void
    {
        $this->quotesPool->saveDeferred($this->quotesPool->getItem(self::quoteKey($quote->id))->set($quote));

        $index = $this->quotesPool->getItem(self::INDEX);
        $ids = $index->isHit() && is_array($index->get()) ? $index->get() : [];
        $ids[] = $quote->id;
        $this->quotesPool->saveDeferred($index->set($ids));

        if ($requestId !== null && $request !== null) {
            $item = $this->quotesPool->getItem(self::requestKey($requestId));
            $this->quotesPool->saveDeferred($item->set($request)->expiresAfter(new DateInterval(self::REQUEST_TTL)));
        }

        $this->quotesPool->commit();
    }

    public function find(string $id): ?Quote
    {
        // Ids come from the URL; only ours can be cache keys.
        if (preg_match('/^q_[0-9a-f]{32}$/', $id) !== 1) {
            return null;
        }
        $quote = $this->quotesPool->getItem(self::quoteKey($id))->get();

        return $quote instanceof Quote ? $quote : null;
    }

    /** The first use of this request id, unless it is 24 hours old or more (by our clock, not the cache's). */
    public function findRequest(string $requestId, DateTimeImmutable $now): ?StoredRequest
    {
        $request = $this->quotesPool->getItem(self::requestKey($requestId))->get();
        if (!$request instanceof StoredRequest) {
            return null;
        }

        return $request->at->add(new DateInterval(self::REQUEST_TTL)) > $now ? $request : null;
    }

    public static function newId(): string
    {
        return 'q_' . bin2hex(random_bytes(16));
    }

    private static function quoteKey(string $id): string
    {
        return 'quote_' . $id;
    }

    /** Request ids are client input: hashed, so any characters make a valid cache key. */
    private static function requestKey(string $requestId): string
    {
        return 'request_' . hash('sha256', $requestId);
    }
}
