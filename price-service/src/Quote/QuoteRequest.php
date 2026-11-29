<?php

declare(strict_types=1);

namespace App\Quote;

use App\Http\ApiException;
use App\Pricing\Currency;
use JsonException;

/** The body of POST /quotes, checked against the contract's QuoteRequest schema. */
final readonly class QuoteRequest
{
    private const array FIELDS = ['customerId', 'productId', 'currency', 'couponCode'];
    private const int MAX_LENGTH = 64;

    public function __construct(
        public string $customerId,
        public string $productId,
        public Currency $currency,
        public ?string $couponCode,
    ) {
    }

    /** @throws ApiException 400 VALIDATION_FAILED */
    public static function fromJson(string $json): self
    {
        try {
            $data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ApiException::validationFailed('The body is not valid JSON.');
        }
        // '{}' decodes to [], which is still an object here.
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            throw ApiException::validationFailed('The body must be a JSON object.');
        }
        if (array_diff(array_keys($data), self::FIELDS) !== []) {
            $allowed = implode(', ', self::FIELDS);
            throw ApiException::validationFailed(sprintf('Only these fields are allowed: %s.', $allowed));
        }

        $currency = Currency::tryFrom(self::requiredString($data, 'currency'));
        if ($currency === null) {
            $codes = implode(', ', array_map(static fn (Currency $c) => $c->value, Currency::cases()));
            throw ApiException::validationFailed(sprintf('"currency" must be one of %s.', $codes));
        }

        return new self(
            self::requiredString($data, 'customerId'),
            self::requiredString($data, 'productId'),
            $currency,
            array_key_exists('couponCode', $data) ? self::requiredString($data, 'couponCode') : null,
        );
    }

    /**
     * Identifies the request by its meaning, not its bytes: key order and whitespace do not matter.
     * Used to tell a repeated X-Request-Id from one reused with a different body.
     */
    public function fingerprint(): string
    {
        return hash('sha256', json_encode([
            'couponCode' => $this->couponCode,
            'currency' => $this->currency->value,
            'customerId' => $this->customerId,
            'productId' => $this->productId,
        ], JSON_THROW_ON_ERROR));
    }

    /** @param array<mixed> $data */
    private static function requiredString(array $data, string $field): string
    {
        $value = $data[$field] ?? null;
        if (!is_string($value)) {
            throw ApiException::validationFailed(sprintf('"%s" is required and must be a string.', $field));
        }
        $length = mb_strlen($value);
        if ($length < 1 || $length > self::MAX_LENGTH) {
            throw ApiException::validationFailed(sprintf('"%s" must be 1 to %d characters.', $field, self::MAX_LENGTH));
        }

        return $value;
    }
}
