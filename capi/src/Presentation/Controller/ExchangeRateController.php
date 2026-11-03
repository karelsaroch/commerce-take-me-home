<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Enum\Currency;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Exchange rates')]
final readonly class ExchangeRateController
{
    #[Route('/api/exchange-rates', name: 'exchange_rates', methods: ['GET'])]
    #[OA\Get(summary: 'Static exchange rates against USD')]
    #[OA\Response(
        response: 200,
        description: 'Units of each currency per 1 USD, as decimal strings so no precision is lost in transit.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'base', type: 'string', example: 'USD'),
                new OA\Property(
                    property: 'rates',
                    type: 'object',
                    example: ['EUR' => '0.918400', 'CZK' => '23.157000', 'GBP' => '0.784200'],
                    additionalProperties: new OA\AdditionalProperties(type: 'string'),
                ),
            ],
        ),
    )]
    public function __invoke(): JsonResponse
    {
        $rates = [];
        foreach (Currency::cases() as $currency) {
            if ($currency !== Currency::USD) {
                $rates[$currency->value] = $currency->ratePerUsd();
            }
        }

        return new JsonResponse(['base' => Currency::USD->value, 'rates' => $rates]);
    }
}
