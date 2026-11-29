<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\Support\UpstreamMock;
use App\Upstream\CapiClient;
use App\Upstream\ImsClient;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** The scoped clients from framework.yaml: base URL, bearer key and timeouts reach the wire. */
final class UpstreamConfigurationTest extends KernelTestCase
{
    public function testCapiGetsItsOwnKeyAndTheTimeoutBudget(): void
    {
        $mock = $this->mock();
        $mock->respond('GET', 'http://capi.test/api/exchange-rates', [
            'base' => 'USD',
            'rates' => ['EUR' => '0.9184', 'CZK' => '23.157', 'GBP' => '0.7842'],
        ]);

        self::getContainer()->get(CapiClient::class)->exchangeRates();

        $request = $mock->requests[0];
        self::assertSame('http://capi.test/api/exchange-rates', $request['url']);
        self::assertContains('Authorization: Bearer test-capi-key', $this->headers($request['options']));
        self::assertContains('Accept: application/json', $this->headers($request['options']));
        self::assertSame(0.8, $request['options']['timeout'] ?? null);
        self::assertSame(0.8, $request['options']['max_duration'] ?? null);
    }

    public function testImsGetsItsOwnKey(): void
    {
        $mock = $this->mock();
        $mock->respond('GET', 'http://ims.test/customers/cus_001', [
            'id' => 'cus_001', 'email' => 'a@example.org', 'country' => 'CZ', 'segment' => 'vip',
            'createdAt' => '2026-01-17T16:55:50Z',
        ]);

        self::getContainer()->get(ImsClient::class)->findCustomer('cus_001');

        $request = $mock->requests[0];
        $headers = $this->headers($request['options']);
        self::assertContains('Authorization: Bearer test-ims-key', $headers);
        self::assertNotContains('Authorization: Bearer test-capi-key', $headers);
        self::assertContains('Accept: application/json', $headers);
        self::assertSame(0.8, $request['options']['timeout'] ?? null);
        self::assertSame(0.8, $request['options']['max_duration'] ?? null);
    }

    private function mock(): UpstreamMock
    {
        self::bootKernel();

        return self::getContainer()->get(UpstreamMock::class);
    }

    /**
     * @param array<mixed> $options
     *
     * @return list<string>
     */
    private function headers(array $options): array
    {
        $headers = $options['headers'] ?? [];
        self::assertIsArray($headers);

        return array_values(array_filter($headers, 'is_string'));
    }
}
