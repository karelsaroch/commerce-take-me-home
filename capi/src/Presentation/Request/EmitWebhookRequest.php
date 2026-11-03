<?php

declare(strict_types=1);

namespace App\Presentation\Request;

use App\Domain\Enum\WebhookEventType;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class EmitWebhookRequest
{
    public function __construct(
        public WebhookEventType $type,
        #[Assert\Uuid(strict: false)]
        #[OA\Property(format: 'uuid')]
        public string $orderId,
        #[Assert\Uuid(strict: false)]
        #[OA\Property(description: 'Reuse an event id to simulate a redelivery of the same event.', format: 'uuid')]
        public ?string $eventId = null,
    ) {
    }
}
