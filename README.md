# Commerce take-home

The task is in `TASK.pdf`. This repository holds three prepared services:

- `capi`: backend for the product catalog, product discounts, coupons, exchange rates and orders.
- `ims`: customer service.
- `backoffice`: web UI with a sample checkout, the order list and the list of quotes.
- `price-service`: the service this task asks for. How to run and test it, how it works, its shortcuts
  and what comes next: [`price-service/README.md`](price-service/README.md).

You need Docker with Compose v2, `make` and `curl`.

```sh
make up
```

The first run builds the images and seeds the database. Then:

- capi API docs: http://localhost:48000/api/doc
- ims: http://localhost:48100
- backoffice: http://localhost:43000

Checkout and the quotes list show errors until your `price-service` answers on port 8080 (the
backoffice reaches it at http://localhost:48080 from the host). `make logs` follows the logs,
`make reset` restarts from an empty database, `make help` lists the rest.

API keys are generated on your machine by `make env` into `.env` (gitignored); `.env.dist` only lists
the variable names. Compose passes them to containers as environment variables, see
`capi/compose.yaml`. Host ports are deliberately uncommon (48000, 48100, 43000); change them in the
compose files if they clash. Redis is available if you want a cache. `docs/Dockerfile.example` is a
starting point for your service image.

Contracts are in `docs/`: `capi-openapi.yaml` and `ims-openapi.yaml` (consumed),
`price-service-openapi.yaml` (yours).

We read code for judgment, not volume: security hygiene, money handling, an honest README, a readable git history.
