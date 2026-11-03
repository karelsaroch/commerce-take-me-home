<?php

declare(strict_types=1);

namespace App\Infrastructure\Webhook;

final readonly class WebhookDelivery
{
    public function __construct(
        public bool $delivered,
        public ?int $statusCode,
        public ?string $error,
    ) {
    }
}
