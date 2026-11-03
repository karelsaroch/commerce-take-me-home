<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum OrderStatus: string
{
    case Placed = 'placed';
    case Cancelled = 'cancelled';
}
