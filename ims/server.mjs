// IMS: read-only customer lookup for the take-home. Node stdlib only.
import { createServer } from 'node:http';
import { readFileSync } from 'node:fs';
import { timingSafeEqual } from 'node:crypto';

const PORT = Number(process.env.PORT ?? 8100);
const API_KEY = process.env.IMS_API_KEY ?? '';
const MAX_IDS = 50;
const MAX_LIMIT = 50;
const DEFAULT_LIMIT = 20;

if (API_KEY === '') {
  console.error('ims: IMS_API_KEY is not set');
  process.exit(1);
}

const customers = new Map(
  JSON.parse(readFileSync(new URL('./customers.json', import.meta.url), 'utf8')).map((customer) => [customer.id, customer]),
);
const expectedAuthorization = Buffer.from(`Bearer ${API_KEY}`);

function send(res, status, body, headers = {}) {
  const payload = JSON.stringify(body);
  res.writeHead(status, { 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(payload), ...headers });
  res.end(payload);
}

function error(res, status, code, message, headers) {
  send(res, status, { error: code, message }, headers);
}

function authorized(req) {
  const given = Buffer.from(req.headers.authorization ?? '');
  return given.length === expectedAuthorization.length && timingSafeEqual(given, expectedAuthorization);
}

// Case-insensitive substring match on id and email, in id order. X-Total-Count holds the match count.
function search(res, params) {
  const rawLimit = params.get('limit');
  const limit = rawLimit === null ? DEFAULT_LIMIT : Number(rawLimit);
  if (!/^\d+$/.test(rawLimit ?? String(DEFAULT_LIMIT)) || limit < 1 || limit > MAX_LIMIT) {
    return error(res, 422, 'validation_failed', `Query parameter "limit" must be an integer from 1 to ${MAX_LIMIT}.`);
  }
  const needle = (params.get('search') ?? '').trim().toLowerCase();
  const matches = [...customers.values()].filter(
    (customer) => customer.id.toLowerCase().includes(needle) || customer.email.toLowerCase().includes(needle),
  );
  return send(res, 200, matches.slice(0, limit), { 'X-Total-Count': String(matches.length) });
}

function handle(req, res) {
  const url = new URL(req.url ?? '/', 'http://ims');

  if (req.method !== 'GET') {
    return error(res, 405, 'method_not_allowed', 'Only GET is supported.', { Allow: 'GET' });
  }

  if (url.pathname === '/health') {
    return send(res, 200, { status: 'ok' });
  }

  if (!authorized(req)) {
    return error(res, 401, 'unauthorized', 'Missing or invalid bearer token.', { 'WWW-Authenticate': 'Bearer' });
  }

  if (url.pathname === '/customers' && !url.searchParams.has('ids')) {
    return search(res, url.searchParams);
  }

  if (url.pathname === '/customers') {
    const ids = [...new Set((url.searchParams.get('ids') ?? '').split(',').map((id) => id.trim()).filter(Boolean))];
    if (ids.length === 0) {
      return error(res, 422, 'validation_failed', 'Query parameter "ids" is required.');
    }
    if (ids.length > MAX_IDS) {
      return error(res, 422, 'validation_failed', `Query parameter "ids" accepts at most ${MAX_IDS} ids.`);
    }
    return send(res, 200, ids.filter((id) => customers.has(id)).map((id) => customers.get(id)));
  }

  const match = /^\/customers\/([^/]+)$/.exec(url.pathname);
  if (match) {
    const id = decodeURIComponent(match[1]);
    const customer = customers.get(id);
    return customer ? send(res, 200, customer) : error(res, 404, 'not_found', `Customer "${id}" not found.`);
  }

  return error(res, 404, 'not_found', 'No such route.');
}

const server = createServer((req, res) => {
  try {
    handle(req, res);
  } catch (exception) {
    console.error(exception);
    error(res, 500, 'internal_error', 'Internal server error.');
  }
});

server.listen(PORT, () => console.log(`ims listening on :${PORT} with ${customers.size} customers`));

for (const signal of ['SIGINT', 'SIGTERM']) {
  process.on(signal, () => server.close(() => process.exit(0)));
}
