<?php

declare(strict_types=1);

namespace App\Pricing;

final readonly class PricingResult
{
    public int $totalMinor;

    /** @param non-empty-list<QuoteLine> $lines */
    public function __construct(public array $lines)
    {
        $total = 0;
        foreach ($lines as $line) {
            if ($line->applied) {
                $total += $line->amountMinor;
            }
        }
        $this->totalMinor = max(0, $total);
    }
}
