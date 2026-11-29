<?php

declare(strict_types=1);

namespace App\Pricing;

enum Segment: string
{
    case Vip = 'vip';
    case Regular = 'regular';
}
