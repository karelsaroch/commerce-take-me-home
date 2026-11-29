# price-service

Quotes the price a customer pays for a product, in a currency, with an optional coupon. It implements
`docs/price-service-openapi.yaml` unchanged and gets its data from capi (products, product discounts,
coupons, exchange rates) and ims (customers). PHP 8.4 and Symfony 8.1, served by PHP's built-in server.

## Run it

```sh
make up                                   # from the repository root: builds and starts everything
curl -s localhost:48080/health            # {"status":"ok"}
```

Every route except `/health` needs the key that `make env` generated into `.env`:

```sh
KEY=$(grep ^PRICE_SERVICE_API_KEY= .env | cut -d= -f2)
curl -s -X POST localhost:48080/quotes -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -H 'X-Request-Id: demo-1' \
  -d '{"customerId":"cus_003","productId":"prod_003","currency":"EUR","couponCode":"PROFLAT15"}'
curl -s "localhost:48080/quotes?limit=5" -H "Authorization: Bearer $KEY"
curl -s localhost:48080/openapi.yaml -H "Authorization: Bearer $KEY"
```

Or use the backoffice checkout at http://localhost:43000. capi calls this service for every order.

## Test it

```sh
make -C price-service test     # PHPUnit
make -C price-service qa       # PSR-12 (PHP_CodeSniffer), PHPStan level 10 with strict rules, then PHPUnit
make test                      # from the root: capi's tests, then these
```

Each target builds the `test` stage of the Dockerfile first, so it needs no local PHP, no composer and no
running stack. `make -C price-service cs-fix` applies the coding standard's automatic fixes.

The suite has 174 tests:

- **Pricing domain (unit):** rounding at exact .5 and −.5, currency conversions, both discount kinds,
  coupon validation in contract order with inclusive bounds, and the price calculator. The calculator tests
  include the worked example of the task (total 8360), a tie between the discounts, a discount capped at
  the base and a vip discount that rounds to 0. The expected conversions were computed independently with
  exact fractions, not with the code under test.
- **capi and ims clients (unit):** mapping, 404, server errors, timeouts, invalid JSON, wrong types,
  unknown enum values, and URL encoding of request input.
- **HTTP configuration (integration):** the real scoped HTTP clients send the right key, `Accept` header
  and timeouts.
- **Endpoints (functional):** the whole stack against canned capi and ims answers, covering auth,
  validation, 422, 502, idempotency (replay, conflict, the 24-hour window, no storing on failure), the
  quote detail, and the list's paging, filter and emails.

Once, against the live stack: 14 quote scenarios, with every answer checked against the backoffice's
generated zod schemas and every price recomputed by a separate Python implementation of the rules. There
were no differences. These checks are not part of the suite.

## How it works

```
src/Http/       API key check and the contract Error body for every exception
src/Controller/ thin HTTP layer: health, quotes, openapi.yaml
src/Quote/      request validation, QuoteService (fetch, price, store), idempotency, storage
src/Pricing/    the pricing rules: pure PHP, no framework, no I/O, no clock
src/Upstream/   capi and ims clients
```

**Money**

- Amounts are `int` minor units. Rates stay decimal strings. Arithmetic runs in bcmath, never in floats.
- Rounding is half away from zero, in one place (`Rounding`). A conversion multiplies exactly, divides to
  one decimal and rounds with `bcround`. One decimal is enough, because truncation never moves a value
  across .5.
- Both candidate discounts are computed against the base and capped at it. The higher one applies, and
  the product discount wins a tie. A vip customer gets 5 % of what is left. The segment line is left out
  when that rounds to 0.
- Percent and fixed discounts are two implementations of one interface. A fixed discount without a
  currency cannot be built.

**Time.** The clock is read once per quote. That one instant decides the active product discount, the
coupon's validity window and `createdAt`, which is always UTC. The compose file keeps
`TZ: America/New_York` from the provided template on purpose.

**Idempotency**

- A repeated `X-Request-Id` with the same body answers the stored quote unchanged and calls nobody.
- The same id with a different body answers 409. Bodies are compared by meaning, so key order and
  whitespace do not count.
- Ids are remembered for 24 hours.
- Only created quotes are stored, so a retry after a 422 or 502 is priced again.

**Upstreams**

- Every call to capi or ims has a 0.8 s budget and no retry. capi waits 5 s for a quote, and one quote
  makes at most five calls in sequence.
- A 404 means unknown (422, or the `UNKNOWN` coupon rejection). Anything else that goes wrong is a 502:
  another status, a timeout, invalid JSON, or data that does not fit (a float price, an unknown segment,
  a minimum order without a currency). The details are logged, never sent to the client.
- The list fetches its emails from ims in one batched call per page.

**Security**

- The API key is compared in constant time. The check runs before routing, so without a key every path
  answers 401 and routes cannot be probed.
- An empty configured key fails closed.
- Request input is URL-encoded into upstream paths, so `productId: "../coupons/X"` cannot reach another
  capi endpoint.
- Keys and URLs come only from environment variables.
- Errors never carry stack traces or upstream details.

## Shortcuts and known limits

- **Storage is a filesystem cache inside the container.** Quotes are lost when the container is
  recreated (`docker compose up --build` does that).
  - The listing index is one item, read and written whole on every new quote, so each write gets slower
    as quotes pile up. Fine for an audit list of a demo, not for months of orders.
  - A quote file that goes missing (`cache:clear` also clears this pool) is logged and left out of the
    list, while `total` still counts it.
- **No atomic writes.** The listing index is read, changed and written back, and a request id is checked
  before it is saved. This is correct only because `php -S` serves one request at a time. With
  `PHP_CLI_SERVER_WORKERS` or a second instance:
  - two concurrent requests with the same `X-Request-Id` would create two quotes;
  - concurrent writes could drop each other's index entries.

  The fix is an atomic insert-if-absent, such as `UNIQUE(request_id)` in SQLite or Postgres, or `SET NX`
  in Redis. The quote would be priced outside any lock, and the loser of the race would return the
  winner's quote. The same warning sits in `QuoteRepository`.
- **One worker.** A slow upstream also delays other requests, `/health` included.
- **A late answer is still stored.** If capi gives up waiting (5 s) and the quote still completes, it
  stays in the audit list without an order.
- **Offset paging** can shift by an item while quotes are being created.
- **`page` has at most 9 digits.** A larger page answers 400, where the contract would answer 200 with empty
  `items`. It keeps the offset arithmetic far from integer overflow, and no real page gets near it.
- **No retries, circuit breaker or caching** for capi and ims. Every quote fetches everything again.
- **Unknown segment.** An ims segment other than `vip` or `regular` answers 502 instead of being priced as
  regular. The same rule applies to currencies: never guess.
- **Two active product discounts.** capi promises at most one at a time. If it breaks that promise, the
  first one wins.
- **`/openapi.yaml` is behind the API key**, as the contract says for every route except `/health`.
- **Generic errors outside the contract.** Unknown routes answer `NOT_FOUND`, wrong methods
  `METHOD_NOT_ALLOWED`, and unexpected failures `INTERNAL_ERROR`. The contract only requires the `Error`
  body and UPPER_SNAKE_CASE codes.
- **Contract checks are not automated.** Responses were validated against the backoffice's zod schemas
  by hand, not in the test suite.
- **Labels are English** and built in the pricing code (`Base price`, `Product discount 10 %`, `VIP 5 %`).
  The contract makes `label` a required, human-readable field for the backoffice, and there is one language
  and one consumer. If labels had to be localised, the domain would return structured lines and the text
  would be composed at the edge. Better still, the backoffice would compose it from `kind`, `code` and the
  amount.

## What I would do next

1. Replace the filesystem store with Postgres or Redis, with an atomic insert-if-absent for request ids.
   Then turn on more workers or instances.
2. Validate responses against `docs/price-service-openapi.yaml` in the test suite, so the contract cannot
   drift silently.
3. Cache the exchange rates and products briefly, fetch capi and ims concurrently, and add a circuit
   breaker so a down upstream fails fast.
4. Add structured logs with the `X-Request-Id`, metrics (quote latency, upstream errors, coupon
   rejections by reason), and rate limiting.
5. Pagination with a cursor instead of an offset.
6. Pipeline or rule objects for pricing, if the rules grow: more discount sources, stacking, or an order
   the business configures. With today's five fixed rules, explicit code reads better against the task.

## Product question: why vouchers, and do they pay off?

A prop trading firm sells evaluations that customers pay for upfront. By successfully completing an evaluation, a trader gets the opportunity to trade with the firm's capital.

**Why offer vouchers.** The main reason is to lower the entry barrier for new customers. A voucher makes it possible to offer a lower price without changing the standard list price. This can convince customers who are considering a purchase but might not be willing to pay the full price.

Another use case is encouraging existing customers to make repeat purchases, for example, traders who failed their previous evaluation. Repeat purchases are a fairly significant part of the revenue in this type of business.

Vouchers can also be used for marketing campaigns, seasonal promotions, or targeting specific customer segments. Another interesting option is to assign a unique code to each affiliate partner or influencer. This makes it relatively easy to track who actually brings in new customers and what value each partnership generates.



**How to judge whether they pay off.** I would not focus only on the total revenue generated by orders where a voucher was used. The fact that a customer made a purchase using a discount does not necessarily mean that the voucher generated any additional revenue for the company. Some customers would have made the purchase at full price anyway.

For this reason, I would compare the results with a control group of customers who did not receive a voucher. The goal is to find out how many additional purchases were actually generated by the voucher and what its overall impact on the product's economics was.

In my opinion, a voucher pays off when the additional profit generated by the new customers and their subsequent purchases exceeds the cost of the discounts provided.
