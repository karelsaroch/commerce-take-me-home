<?php

declare(strict_types=1);

namespace App\Upstream;

use App\Pricing\Customer;
use App\Pricing\Segment;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** ims (docs/ims-openapi.yaml): customers. */
final readonly class ImsClient
{
    /** ims takes at most 50 ids per batch. */
    private const int BATCH_SIZE = 50;

    private JsonHttp $http;

    public function __construct(HttpClientInterface $imsClient)
    {
        $this->http = new JsonHttp($imsClient, 'ims');
    }

    /** @throws UpstreamException */
    public function findCustomer(string $id): ?Customer
    {
        $body = $this->http->get('/customers/' . rawurlencode($id));
        if ($body === null) {
            return null;
        }

        return $this->http->map('customer', static fn (): Customer => self::customer($body));
    }

    /**
     * Emails of the given customers, fetched in batches. Customers ims does not know are left out.
     *
     * @param list<string> $ids
     *
     * @return array<string, string> customer id => email
     *
     * @throws UpstreamException
     */
    public function emailsByIds(array $ids): array
    {
        $emails = [];
        foreach (array_chunk(array_values(array_unique($ids)), self::BATCH_SIZE) as $batch) {
            $body = $this->http->get('/customers', ['ids' => implode(',', $batch)]);
            $customers = $this->http->map('customer list', static function () use ($body): array {
                return array_map(self::customer(...), Payload::list($body, 'customer list'));
            });
            foreach ($customers as $customer) {
                $emails[$customer->id] = $customer->email;
            }
        }

        return $emails;
    }

    private static function customer(mixed $body): Customer
    {
        $customer = Payload::object($body, 'customer');

        return new Customer(
            Payload::string($customer, 'id'),
            Payload::string($customer, 'email'),
            Segment::from(Payload::string($customer, 'segment')),
        );
    }
}
