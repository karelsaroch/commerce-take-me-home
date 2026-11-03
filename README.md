# Commerce take-home

This repository holds a small, working slice of an order and payment system. `capi` is the backend
that owns orders, customers, payments and refunds. `backoffice` is the support team's web UI. The
service between them, `bff`, is missing, and building it is the task. Read [TASK.md](TASK.md) first.

You need Docker with Compose v2, `make` and `curl`.

```sh
make up
```

The first run builds the images and seeds the database. When it finishes, these are up:

- capi API docs: http://localhost:8000/api/doc
- backoffice: http://localhost:3000

The backoffice shows errors until your `bff` answers on port 8080. Run `make help` for the other
targets, and `make reset` to start again from an empty database.

The contracts live in `docs/`: `capi-openapi.yaml` describes the backend you consume and
`bff-openapi.yaml` describes the API the backoffice expects from you.
