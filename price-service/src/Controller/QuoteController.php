<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\ApiException;
use App\Quote\QuoteRequest;
use App\Quote\QuoteService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final readonly class QuoteController
{
    private const int MAX_REQUEST_ID_LENGTH = 128;

    public function __construct(private QuoteService $quotes)
    {
    }

    #[Route('/quotes', name: 'quote_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $quoteRequest = QuoteRequest::fromJson($request->getContent());
        $quote = $this->quotes->create($quoteRequest, self::requestId($request));

        return new JsonResponse($quote->toArray(), 201);
    }

    /** The optional idempotency key; when sent, 1 to 128 characters. */
    private static function requestId(Request $request): ?string
    {
        if (!$request->headers->has('X-Request-Id')) {
            return null;
        }
        $requestId = (string) $request->headers->get('X-Request-Id');
        $length = mb_strlen($requestId);
        if ($length < 1 || $length > self::MAX_REQUEST_ID_LENGTH) {
            throw ApiException::validationFailed(
                sprintf('X-Request-Id must be 1 to %d characters.', self::MAX_REQUEST_ID_LENGTH),
            );
        }

        return $requestId;
    }
}
