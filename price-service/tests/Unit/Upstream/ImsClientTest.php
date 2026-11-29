<?php

declare(strict_types=1);

namespace App\Tests\Unit\Upstream;

use App\Pricing\Segment;
use App\Upstream\ImsClient;
use App\Upstream\UpstreamException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ImsClientTest extends TestCase
{
    /** @var list<string> */
    private array $urls = [];

    public function testFindsACustomer(): void
    {
        $client = $this->client(static fn () => self::json(self::customer('cus_007', 'vip')));
        $customer = $client->findCustomer('cus_007');

        self::assertNotNull($customer);
        self::assertSame('cus_007', $customer->id);
        self::assertSame('cus_007@example.org', $customer->email);
        self::assertSame(Segment::Vip, $customer->segment);
        self::assertSame(['http://ims.test/customers/cus_007'], $this->urls);
    }

    public function testUnknownCustomerIsNull(): void
    {
        $client = $this->client(static fn () => self::json(['error' => 'not_found'], 404));

        self::assertNull($client->findCustomer('nope'));
    }

    public function testCustomerIdIsEncodedIntoThePath(): void
    {
        $this->client(static fn () => self::json(['error' => 'not_found'], 404))->findCustomer('../health');

        self::assertSame(['http://ims.test/customers/..%2Fhealth'], $this->urls);
    }

    public function testUnknownSegmentIsBadData(): void
    {
        $this->expectException(UpstreamException::class);
        $this->client(static fn () => self::json(self::customer('cus_007', 'gold')))->findCustomer('cus_007');
    }

    public function testServerErrorIsAnUpstreamException(): void
    {
        $this->expectException(UpstreamException::class);
        $this->client(static fn () => self::json(['error' => 'boom'], 503))->findCustomer('cus_007');
    }

    public function testEmailsInBatchesOfFiftyWithoutDuplicates(): void
    {
        $ids = array_map(static fn (int $n) => sprintf('cus_%03d', $n), range(1, 60));
        $client = $this->client(static function (string $method, string $url): MockResponse {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $ids = explode(',', is_string($query['ids'] ?? null) ? $query['ids'] : '');
            // ims leaves unknown ids out.
            $known = array_filter($ids, static fn (string $id) => $id !== 'cus_013');

            $customers = array_map(static fn (string $id) => self::customer($id, 'regular'), $known);

            return self::json(array_values($customers));
        });

        $emails = $client->emailsByIds([...$ids, 'cus_001', 'cus_002']);

        self::assertCount(2, $this->urls);
        self::assertStringContainsString('ids=cus_001%2Ccus_002', $this->urls[0]);
        self::assertStringContainsString('cus_050', $this->urls[0]);
        self::assertStringNotContainsString('cus_051', $this->urls[0]);
        self::assertCount(59, $emails);
        self::assertSame('cus_060@example.org', $emails['cus_060']);
        self::assertArrayNotHasKey('cus_013', $emails);
    }

    public function testNoIdsMeansNoCall(): void
    {
        self::assertSame([], $this->client(static fn () => self::json([]))->emailsByIds([]));
        self::assertSame([], $this->urls);
    }

    /** @param callable(string, string): MockResponse $respond */
    private function client(callable $respond): ImsClient
    {
        $factory = function (string $method, string $url) use ($respond): MockResponse {
            $this->urls[] = $url;

            return $respond($method, $url);
        };

        return new ImsClient(new MockHttpClient($factory, 'http://ims.test'));
    }

    /** @return array<string, string> */
    private static function customer(string $id, string $segment): array
    {
        return [
            'id' => $id,
            'email' => $id . '@example.org',
            'country' => 'CZ',
            'segment' => $segment,
            'createdAt' => '2026-01-17T16:55:50Z',
        ];
    }

    private static function json(mixed $body, int $status = 200): MockResponse
    {
        return new MockResponse(json_encode($body, JSON_THROW_ON_ERROR), ['http_code' => $status]);
    }
}
