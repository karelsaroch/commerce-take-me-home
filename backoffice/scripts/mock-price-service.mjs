// Dev aid only: fixture price service on :8080 (host port 48080 when run via compose) so the backoffice renders before the real one exists.
// Every quote has the same lines whatever the product: this is not a pricing reference.
// The coupon code `UNKNOWN` comes back rejected, any other code is applied.
import { randomUUID } from 'node:crypto';
import { createServer } from 'node:http';

const API_KEY = process.env.PRICE_SERVICE_API_KEY;
if (!API_KEY) throw new Error('PRICE_SERVICE_API_KEY is required');
const CURRENCIES = ['USD', 'EUR', 'CZK', 'GBP'];
const VIP = new Set(['cus_002', 'cus_005']);
const REPLAY_MS = 24 * 3_600_000;
const MAX_LIMIT = 50;

const quotes = [];
const byRequestId = new Map();

function price({ customerId, couponCode }) {
  const coupon = couponCode && couponCode !== 'UNKNOWN';
  const lines = [
    { type: 'base', label: 'Base price', amountMinor: 10000, applied: true },
    { type: 'discount', kind: 'product_discount', label: 'Product discount 10 %', amountMinor: -1000, applied: !coupon }
  ];
  if (coupon) lines.push({ type: 'discount', kind: 'coupon', code: couponCode, label: `Coupon ${couponCode}`, amountMinor: -1200, applied: true });
  if (VIP.has(customerId)) lines.push({ type: 'discount', kind: 'segment', label: 'VIP 5 %', amountMinor: coupon ? -440 : -450, applied: true });
  const totalMinor = Math.max(0, lines.filter((line) => line.applied).reduce((sum, line) => sum + line.amountMinor, 0));
  return { lines, totalMinor, ...(couponCode === 'UNKNOWN' ? { couponRejection: { code: couponCode, reason: 'UNKNOWN' } } : {}) };
}

const send = (res, status, body) => {
  res.writeHead(status, { 'content-type': 'application/json' });
  res.end(JSON.stringify(body));
};
const fail = (res, status, code, message) => send(res, status, { error: { code, message } });
const readBody = async (req) => {
  const chunks = [];
  for await (const chunk of req) chunks.push(chunk);
  return Buffer.concat(chunks).toString('utf8');
};
const positiveInt = (value, fallback) => (value === null ? fallback : /^[1-9]\d*$/.test(value) ? Number(value) : NaN);

createServer(async (req, res) => {
  const url = new URL(req.url, 'http://localhost');
  console.log(req.method, url.pathname);

  if (url.pathname === '/health') return send(res, 200, { status: 'ok' });
  if (req.headers.authorization !== `Bearer ${API_KEY}`) return fail(res, 401, 'UNAUTHORIZED', 'Bearer token missing or wrong');

  if (req.method === 'POST' && url.pathname === '/quotes') {
    const raw = await readBody(req);
    let input;
    try {
      input = JSON.parse(raw);
    } catch {
      return fail(res, 400, 'VALIDATION_FAILED', 'Body is not JSON');
    }
    const { customerId, productId, currency, couponCode } = input ?? {};
    if (typeof customerId !== 'string' || typeof productId !== 'string' || !CURRENCIES.includes(currency) || (couponCode !== undefined && typeof couponCode !== 'string')) {
      return fail(res, 400, 'VALIDATION_FAILED', 'customerId, productId and currency are required, couponCode is optional');
    }
    if (!/^cus_\d{3}$/.test(customerId)) return fail(res, 422, 'UNKNOWN_CUSTOMER', `No customer ${customerId}`);

    const requestId = req.headers['x-request-id'];
    const key = JSON.stringify({ customerId, productId, currency, couponCode });
    const earlier = requestId ? byRequestId.get(requestId) : undefined;
    if (earlier && Date.now() - earlier.at < REPLAY_MS) {
      return earlier.key === key ? send(res, 201, earlier.quote) : fail(res, 409, 'REQUEST_ID_CONFLICT', 'X-Request-Id already used with another body');
    }
    const quote = { id: `qt_${randomUUID()}`, customerId, productId, currency, createdAt: new Date().toISOString(), ...price({ customerId, couponCode }) };
    quotes.unshift(quote);
    if (requestId) byRequestId.set(requestId, { at: Date.now(), key, quote });
    return send(res, 201, quote);
  }

  if (req.method === 'GET' && url.pathname === '/quotes') {
    const page = positiveInt(url.searchParams.get('page'), 1);
    const limit = positiveInt(url.searchParams.get('limit'), 20);
    if (!Number.isInteger(page) || !Number.isInteger(limit) || limit > MAX_LIMIT) {
      return fail(res, 400, 'VALIDATION_FAILED', `page and limit are positive integers, limit at most ${MAX_LIMIT}`);
    }
    const customerId = url.searchParams.get('customerId');
    const matching = customerId ? quotes.filter((quote) => quote.customerId === customerId) : quotes;
    const items = matching.slice((page - 1) * limit, page * limit).map((quote) => ({ ...quote, customerEmail: `${quote.customerId}@example.com` }));
    return send(res, 200, { items, total: matching.length, page, limit });
  }

  const match = /^\/quotes\/([^/]+)$/.exec(url.pathname);
  if (req.method === 'GET' && match) {
    const quote = quotes.find((candidate) => candidate.id === decodeURIComponent(match[1]));
    return quote ? send(res, 200, quote) : fail(res, 404, 'QUOTE_NOT_FOUND', 'No such quote');
  }

  return fail(res, 404, 'NOT_FOUND', 'No such endpoint');
}).listen(Number(process.env.PORT ?? 8080), () => console.log(`mock price service on :${process.env.PORT ?? 8080}`));
