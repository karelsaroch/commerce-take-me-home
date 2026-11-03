# Take-home task: the price service

## Context

We run a small commerce platform that sells products online. The product catalog, product
discounts, coupons, exchange rates and orders live in a backend service called `capi`. Customers
live in a customer service called `ims`, which knows each customer's email, country and segment.

What is missing is a price service: a service that quotes the price a customer pays for a product,
in a currency, with an optional coupon. When an order is submitted, `capi` calls the price service
for a quote and records the result on the order. Nobody computes that price today. We need a
service that does.

## Your job

Build the `price-service` in PHP, preferably on Symfony. Composer packages are fine, pick what you
need.

Keep the infrastructure small. Storing quotes in memory is fine; nothing has to survive a restart.
A single container running PHP's built-in server is fine; nginx and php-fpm are not required.

The service must join the Compose network `takehome` as the service `price-service` and listen on
port 8080. It must implement the API described in `docs/price-service-openapi.yaml`, which is what
`capi` and the backoffice already call. It gets its data from `capi` as described in
`docs/capi-openapi.yaml` and from `ims` as described in `docs/ims-openapi.yaml`. `capi`, `ims` and
the backoffice are ready and run with `make up`. You should not need to change them.

## Pricing rules

1. The base line is the product price in the quote currency, taken from the product in `capi`.
2. There are up to two candidate discounts: the product discount, if the product has an active one,
   and the coupon, if the request has one and it is valid for this quote. A coupon is valid when
   the quote falls inside its validity window, it is not bound to other products, and the base
   reaches its minimum order. Each candidate is computed against the base. A fixed amount in
   another currency is converted with the `capi` exchange rates and rounded to a whole minor unit,
   half away from zero.
3. Only the higher of the two discounts applies. The other one is still returned, with
   `applied: false`. When both are equal, the product discount wins.
4. Customers in the `vip` segment (from `ims`) get 5 % off the result of step 3, rounded the same
   way.
5. The total never goes below 0.
6. All money is in minor units and integers. Percent values are whole integers. Exchange rates are
   decimal strings.
7. An invalid coupon does not fail the quote. It is reported in `couponRejection` with the reason
   from the contract, and the rest of the rules still apply.

### Worked example

A `vip` customer asks for a quote in USD for a product priced at 10000, which has a 10 % product
discount, with a fixed coupon worth 1200 USD.

| Line | Computation | Amount | Applied |
|---|---|---|---|
| base | product price | 10000 | true |
| product discount | 10 % of 10000 | -1000 | false |
| coupon | fixed 1200 USD | -1200 | true |
| vip discount | 5 % of 8800 | -440 | true |

The coupon is the higher discount, so it applies and the product discount does not. The vip
discount works on 10000 - 1200 = 8800. The quote total is 8360. The contract defines how each line
is encoded.

## Requirements

1. Implement every endpoint in `docs/price-service-openapi.yaml` with the request and response
   shapes it defines.
2. Apply the pricing rules above, with that rounding.
3. Require the API key from `PRICE_SERVICE_API_KEY` as a bearer token on every route except
   `/health`.
4. Serve the list of quotes with each customer's email from `ims`.
5. Write tests for your service that run with one command.
6. Write an OpenAPI spec for your service. Commit it under `docs/` or serve it at
   `/openapi.yaml`.
7. Ship a Dockerfile for your service and add it to `docker-compose.yaml` as the service
   `price-service` on port 8080, so that `make up` starts it with everything else.
8. Add a README for your service that says how to run it, how to run its tests, and what you would
   do next with more time.

## Time

Plan for 2 to 3 hours. Do not gold-plate. If you skip something, or take a shortcut you would not
take in production, write it down in your README. We would rather read an honest list of what is
missing than a polished service that took a weekend.

## Local development notes

Run `make up` to build and start everything. `make logs` follows the logs, `make reset` starts
again from an empty database, and `make help` lists the rest. The values in `.env.dist` are local
development credentials, and `make env` copies them to `.env`.

Host ports are deliberately uncommon (48000, 48100, 43000) to avoid clashing with anything else you run; change them in the compose files if you need to.

Once it is up, `capi` answers on http://localhost:48000 (API docs at
http://localhost:48000/api/doc), `ims` on http://localhost:48100, the backoffice on
http://localhost:43000, and your service is expected on http://localhost:48080.

To see the whole flow, open the checkout in the backoffice, pick a customer, a product, a currency
and optionally a coupon, and submit the order. `capi` calls your service for the quote and stores
the order with its lines and total. The order then shows up on the orders page of the backoffice.
Until your service answers, submitting an order returns an error.

A Redis instance is available in the Compose setup if you want a cache. You are free to use it,
replace it, or ignore it.

If you are unsure which base image to start from, these are examples of images that would work:
`php:8.1-fpm-alpine`, `php:8.1-cli-alpine`, `composer:2.5` and `nginx:1.21`. Any image that runs
your service is fine.

Use whatever tools you normally use, including AI assistants; we care about the result and your
judgment.

The prepared services are fixtures. Nothing in them is a reference for how we expect your code to
look; write the price service the way you think it should be written.

## Submission

Push your work to your fork of this repository, or send us a zip of it. Include your OpenAPI spec
and your README. Please keep the git history, since we read it too.

## What we look at

We look at whether it works and whether it is correct. We look at how readable the code is, how
you designed your API, and your security hygiene. We also look at how you used your tools, and at
the choices you wrote down.
