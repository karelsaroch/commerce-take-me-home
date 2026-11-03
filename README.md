# Commerce take-home

This repository holds a small, working slice of a commerce platform. `capi` is the backend that
owns the product catalog, product discounts, coupons, exchange rates and orders. `ims` is the
customer service that knows who each customer is. `backoffice` is the internal web UI with a sample
checkout, the order list and the list of quotes. When an order is submitted, `capi` asks the price
service for a quote. That price service is missing, and building it is the task. The task itself
is in the document you received with the invitation; the contract it refers to is
`docs/price-service-openapi.yaml`.

You need Docker with Compose v2, `make` and `curl`.

```sh
make up
```

The first run builds the images and seeds the database. When it finishes, these are up:

- capi API docs: http://localhost:48000/api/doc
- ims: http://localhost:48100
- backoffice: http://localhost:43000

Submitting an order from the checkout and the quotes list show errors until your `price-service`
answers on port 8080. Run `make help` for the other targets, and `make reset` to start again from
an empty database.

Host ports are deliberately uncommon (48000, 48100, 43000) to avoid clashing with anything else you run; change them in the compose files if you need to.

The contracts live in `docs/`: `capi-openapi.yaml` and `ims-openapi.yaml` describe the services you
consume, and `price-service-openapi.yaml` describes the API that `capi` and the backoffice expect
from you.
