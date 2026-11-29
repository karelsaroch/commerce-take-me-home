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
    private const int MAX_CUSTOMER_ID_LENGTH = 64;
    private const int DEFAULT_LIMIT = 20;
    private const int MAX_LIMIT = 50;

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

    /** Any id, slashes included, answers QUOTE_NOT_FOUND when unknown; the repository checks the format. */
    #[Route('/quotes/{id}', name: 'quote_get', requirements: ['id' => '.+'], methods: ['GET'])]
    public function get(string $id): JsonResponse
    {
        return new JsonResponse($this->quotes->get($id)->toArray());
    }

    #[Route('/quotes', name: 'quote_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $customerId = self::customerId($request);
        $page = self::positiveInt($request, 'page', 1, PHP_INT_MAX);
        $limit = self::positiveInt($request, 'limit', self::DEFAULT_LIMIT, self::MAX_LIMIT);

        [$items, $total] = $this->quotes->list($customerId, $page, $limit);

        return new JsonResponse(['items' => $items, 'total' => $total, 'page' => $page, 'limit' => $limit]);
    }

    private static function customerId(Request $request): ?string
    {
        if (!$request->query->has('customerId')) {
            return null;
        }
        $customerId = $request->query->all()['customerId'];
        if (!is_string($customerId) || $customerId === '' || mb_strlen($customerId) > self::MAX_CUSTOMER_ID_LENGTH) {
            throw ApiException::validationFailed(
                sprintf('customerId must be 1 to %d characters.', self::MAX_CUSTOMER_ID_LENGTH),
            );
        }

        return $customerId;
    }

    /** A whole number from 1 to $max, written as digits only: "2", not "2.0", "+2" or "2abc". */
    private static function positiveInt(Request $request, string $name, int $default, int $max): int
    {
        if (!$request->query->has($name)) {
            return $default;
        }
        $value = $request->query->all()[$name];
        $number = is_string($value) && preg_match('/^[1-9]\d{0,8}$/', $value) === 1 ? (int) $value : 0;
        if ($number < 1 || $number > $max) {
            throw ApiException::validationFailed($max === PHP_INT_MAX
                ? sprintf('%s must be a whole number of at least 1.', $name)
                : sprintf('%s must be a whole number from 1 to %d.', $name, $max));
        }

        return $number;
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
