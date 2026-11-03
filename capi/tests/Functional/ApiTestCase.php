<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Domain\Entity\Order;
use App\Domain\Enum\OrderStatus;
use App\Tests\Support\RecordingHttpClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiTestCase extends WebTestCase
{
    protected const string API_KEY = 'test-api-key';
    protected const string WEBHOOK_SECRET = 'test-webhook-secret';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        RecordingHttpClient::$requests = [];
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $body
     */
    protected function request(string $method, string $uri, array $headers = [], ?array $body = null, bool $authenticated = true): void
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if ($authenticated) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . self::API_KEY;
        }
        foreach ($headers as $name => $value) {
            $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
        }

        $content = null;
        if ($body !== null) {
            $content = json_encode($body, JSON_THROW_ON_ERROR);
        }

        $this->client->request($method, $uri, server: $server, content: $content);
    }

    /**
     * @return array<mixed>
     */
    protected function responseJson(): array
    {
        $decoded = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    protected function findOrder(OrderStatus $status): Order
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $order = $entityManager->getRepository(Order::class)->findOneBy(['status' => $status], ['createdAt' => 'ASC']);
        self::assertNotNull($order, sprintf('Seed data has no %s order; run app:seed in the test env.', $status->value));

        return $order;
    }
}
