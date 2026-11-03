<?php

declare(strict_types=1);

namespace App\Presentation\Request;

use App\Domain\Enum\OrderStatus;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class OrderListQuery
{
    public function __construct(
        public ?OrderStatus $status = null,
        #[Assert\Length(min: 1, max: 64)]
        public ?string $customerId = null,
        #[Assert\Positive]
        public int $page = 1,
        #[Assert\Range(min: 1, max: 50)]
        public int $limit = 20,
    ) {
    }
}
