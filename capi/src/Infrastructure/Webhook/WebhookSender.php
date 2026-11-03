<?php

declare(strict_types=1);

namespace App\Infrastructure\Webhook;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class WebhookSender
{
    private const float TIMEOUT_SECONDS = 2.0;

    /** @var list<PaymentEvent> */
    private array $queue = [];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire(service: 'monolog.logger.webhook')]
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'WEBHOOK_TARGET_URL')]
        private readonly string $targetUrl,
        #[Autowire(env: 'CAPI_WEBHOOK_SECRET')]
        private readonly string $secret,
    ) {
    }

    public static function sign(string $body, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $body, $secret);
    }

    /**
     * Sends after the response has been flushed to the client, so a slow or absent receiver never delays the API.
     */
    public function queue(PaymentEvent $event): void
    {
        $this->queue[] = $event;
    }

    #[AsEventListener(event: KernelEvents::TERMINATE)]
    #[AsEventListener(event: 'console.terminate')]
    public function flush(): void
    {
        $events = $this->queue;
        $this->queue = [];
        foreach ($events as $event) {
            $this->send($event);
        }
    }

    public function send(PaymentEvent $event): WebhookDelivery
    {
        $body = $event->toJson();
        $context = ['eventId' => $event->id, 'type' => $event->type, 'orderId' => $event->data->orderId, 'target' => $this->targetUrl];

        try {
            $response = $this->httpClient->request('POST', $this->targetUrl, [
                'body' => $body,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'capi-webhooks/1.0',
                    'X-Capi-Signature' => self::sign($body, $this->secret),
                    'X-Capi-Event-Id' => $event->id,
                ],
                'timeout' => self::TIMEOUT_SECONDS,
                'max_duration' => self::TIMEOUT_SECONDS,
            ]);
            $statusCode = $response->getStatusCode();
        } catch (ExceptionInterface $exception) {
            $this->logger->warning('Webhook delivery failed.', $context + ['error' => $exception->getMessage()]);

            return new WebhookDelivery(false, null, $exception->getMessage());
        }

        if ($statusCode >= 300) {
            $this->logger->warning('Webhook rejected by receiver.', $context + ['statusCode' => $statusCode]);

            return new WebhookDelivery(false, $statusCode, sprintf('Receiver answered HTTP %d.', $statusCode));
        }

        $this->logger->info('Webhook delivered.', $context + ['statusCode' => $statusCode]);

        return new WebhookDelivery(true, $statusCode, null);
    }
}
