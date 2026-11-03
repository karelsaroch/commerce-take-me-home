<?php

declare(strict_types=1);

namespace App\Infrastructure\PriceService;

use App\Domain\Enum\Currency;
use JsonException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class PriceServiceClient
{
    private const float TIMEOUT_SECONDS = 5.0;

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        #[Autowire(env: 'PRICE_SERVICE_BASE_URL')]
        private string $baseUrl,
        #[Autowire(env: 'PRICE_SERVICE_API_KEY')]
        private string $apiKey,
    ) {
    }

    /**
     * @throws PriceServiceUnavailable
     */
    public function createQuote(string $customerId, string $productId, Currency $currency, ?string $couponCode): Quote
    {
        $body = ['customerId' => $customerId, 'productId' => $productId, 'currency' => $currency->value];
        if ($couponCode !== null) {
            $body['couponCode'] = $couponCode;
        }
        $requestId = Uuid::v4()->toRfc4122();
        $url = rtrim($this->baseUrl, '/') . '/quotes';

        try {
            $response = $this->httpClient->request('POST', $url, [
                'json' => $body,
                'auth_bearer' => $this->apiKey,
                'headers' => ['X-Request-Id' => $requestId, 'Accept' => 'application/json'],
                'timeout' => self::TIMEOUT_SECONDS,
                'max_duration' => self::TIMEOUT_SECONDS,
            ]);
            $statusCode = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (ExceptionInterface $exception) {
            $this->logger->warning('Price service request failed.', ['requestId' => $requestId, 'error' => $exception->getMessage()]);

            throw new PriceServiceUnavailable('The price service did not answer.', previous: $exception);
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            $this->logger->warning('Price service answered with an error.', ['requestId' => $requestId, 'statusCode' => $statusCode]);

            throw new PriceServiceUnavailable(sprintf('The price service answered HTTP %d.', $statusCode));
        }

        return $this->parseQuote($content, $requestId);
    }

    private function parseQuote(string $content, string $requestId): Quote
    {
        try {
            $quote = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $quote = null;
        }

        $id = is_array($quote) ? ($quote['id'] ?? null) : null;
        $totalMinor = is_array($quote) ? ($quote['totalMinor'] ?? null) : null;
        $lines = is_array($quote) ? ($quote['lines'] ?? null) : null;
        if (!is_string($id) || $id === '' || strlen($id) > 64 || !is_int($totalMinor) || !is_array($lines) || !array_is_list($lines)) {
            $this->logger->warning('Price service answered something that is not a quote.', ['requestId' => $requestId]);

            throw new PriceServiceUnavailable('The price service answered something that is not a quote.');
        }

        $storedLines = [];
        foreach ($lines as $line) {
            if (!is_array($line) || ($line !== [] && array_is_list($line))) {
                $this->logger->warning('Price service answered a quote line that is not an object.', ['requestId' => $requestId]);

                throw new PriceServiceUnavailable('The price service answered something that is not a quote.');
            }
            $storedLine = [];
            foreach ($line as $key => $value) {
                $storedLine[(string) $key] = $value;
            }
            $storedLines[] = $storedLine;
        }

        return new Quote($id, $totalMinor, $storedLines);
    }
}
