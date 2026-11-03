<?php

declare(strict_types=1);

namespace App\Presentation\Response;

use App\Domain\Entity\Customer;
use DateTimeInterface;
use OpenApi\Attributes as OA;

final readonly class CustomerResponse
{
    public function __construct(
        #[OA\Property(format: 'uuid')]
        public string $id,
        public string $name,
        #[OA\Property(format: 'email')]
        public string $email,
        #[OA\Property(description: 'ISO 3166-1 alpha-2', example: 'CZ')]
        public string $country,
        #[OA\Property(format: 'date-time')]
        public string $createdAt,
    ) {
    }

    public static function fromEntity(Customer $customer): self
    {
        return new self(
            $customer->getId(),
            $customer->getName(),
            $customer->getEmail(),
            $customer->getCountry(),
            $customer->getCreatedAt()->format(DateTimeInterface::RFC3339),
        );
    }
}
