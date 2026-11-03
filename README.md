# Commerce take-home

This repository holds a small, working slice of a commerce platform. `capi` is the backend that
owns the product catalog, product discounts, coupons, exchange rates and orders. `ims` is the
customer service that knows who each customer is. `backoffice` is the internal web UI with a sample
checkout, the order list and the list of quotes. When an order is submitted, `capi` asks the price
service for a quote. That price service is missing, and building it is the task. The task itself
is in `TASK.pdf`; the contract it refers to is `docs/price-service-openapi.yaml`.

You need Docker with Compose v2, `make` and `curl`.

```sh
make up
```

The first run builds the images and seeds the database. When it finishes, these are up:

- capi API docs: http://localhost:48000/api/doc
- ims: http://localhost:48100
- backoffice: http://localhost:43000

Submitting an order from the checkout and the quotes list show errors until your `price-service`
answers on port 8080, and the backoffice expects it on http://localhost:48080 from the host. `make logs`
follows the logs, `make reset` starts again from an empty database, `make help` lists the rest. The
API keys for `capi`, `ims` and your service are generated on your machine by `make env` into `.env`
(gitignored); `.env.dist` only lists the variable names. Compose passes them to the containers as
environment variables, see `capi/compose.yaml` for the pattern.

A Redis instance is available in the Compose setup if you want a cache. You are free to use it,
replace it, or ignore it.

If you are unsure which base image to start from, these are examples of images that would work:
`php:8.1-fpm-alpine`, `php:8.1-cli-alpine`, `composer:2.5` and `nginx:1.21`. Any image that runs
your service is fine.

Host ports are deliberately uncommon (48000, 48100, 43000) to avoid clashing with anything else you run; change them in the compose files if you need to.

The contracts live in `docs/`: `capi-openapi.yaml` and `ims-openapi.yaml` describe the services you
consume, and `price-service-openapi.yaml` describes the API that `capi` and the backoffice expect
from you.
