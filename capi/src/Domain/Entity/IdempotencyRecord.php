<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Repository\IdempotencyRecordRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: IdempotencyRecordRepository::class)]
#[ORM\Table(name: 'idempotency_keys')]
class IdempotencyRecord
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'idempotency_key', length: 255)]
        private string $key,
        #[ORM\Column(length: 64, options: ['fixed' => true])]
        private string $requestHash,
        #[ORM\Column]
        private int $responseStatus,
        #[ORM\Column(type: Types::TEXT)]
        private string $responseBody,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private DateTimeImmutable $createdAt,
    ) {
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function matches(string $requestHash): bool
    {
        return hash_equals($this->requestHash, $requestHash);
    }

    public function getResponseStatus(): int
    {
        return $this->responseStatus;
    }

    public function getResponseBody(): string
    {
        return $this->responseBody;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
