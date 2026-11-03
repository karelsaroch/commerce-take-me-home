# Take-home task: the backoffice BFF

## Context

We run a platform where traders buy trading challenges. A customer places an order for a
challenge, pays for it through a payment provider, and sometimes asks for a refund. Our support
team works in a backoffice UI where they look up orders, see what happened to the money, and issue
refunds. The order, payment and refund data lives in a backend service called `capi`. The
backoffice should not talk to `capi` directly. It talks to a backend-for-frontend, `bff`, which
shapes the data for the screens, adds the derived information support needs, and keeps the
backoffice fast.

## Your job

Build the `bff` service. Use any language and any stack you like.

The service must join the Compose network `takehome` as the service `bff` and listen on port 8080.
It must implement the API described in `docs/bff-openapi.yaml`, which is what the backoffice
already calls. It must get its data from `capi` as described in `docs/capi-openapi.yaml`. Both
`capi` and the backoffice are ready and run with `make up`. You should not need to change them.

## Requirements

1. Implement every endpoint in `docs/bff-openapi.yaml` with the request and response shapes it
   defines.
2. Compute the risk flags for every order. An order is flagged when it has 3 or more failed
   payment attempts. It is flagged when its refunded total is more than 50% of its paid total. It
   is flagged when the customer's country does not match the order currency. For the country
   rule, CZ expects CZK, GB expects GBP, US expects USD and the euro area countries expect EUR.
   Orders from any other country never get this flag. Use the flag values defined in the bff
   spec.
3. The dashboard converts the per-currency totals to USD using the rates from
   `GET /api/exchange-rates` on `capi`. The rates are quoted against USD. Convert each
   per-currency total once, then round half away from zero to a whole USD minor unit.
4. A refund must appear in the order timeline within seconds of `capi` confirming it.
5. The refund action must be safe to retry. A support agent who clicks twice, or a client that
   retries after a timeout, must not refund the order twice.
6. Write an OpenAPI spec for your service. Commit it under `docs/` or serve it at
   `/openapi.yaml`.
7. Ship a Dockerfile for your service and add it to `docker-compose.yaml`, so that `make up`
   starts it with everything else.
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

`capi` sends payment events to `WEBHOOK_TARGET_URL`, which points at your service. To trigger one
without waiting for the seeded flow, call `POST /api/_dev/emit-webhook` on `capi`. Its request
body and the event payload are described in `docs/capi-openapi.yaml`.

A Redis instance is available in the Compose setup if you want a cache. You are free to use it,
replace it, or ignore it.

If you are unsure which base image to start from, these are examples of images that would work:
`node:16-alpine`, `python:3.8-slim`, `php:8.1-fpm-alpine` and `nginx:1.21`. Any image that runs
your stack is fine.

Use whatever tools you normally use, including AI assistants; we care about the result and your
judgment.

## Submission

Push your work to your fork of this repository, or send us a zip of it. Include your OpenAPI spec
and your README. Please keep the git history, since we read it too.

## What we look at

We look at whether it works and whether it is correct. We look at how readable the code is, how
you designed your API, and your security hygiene. We also look at how you used your tools, and at
the choices you wrote down.
