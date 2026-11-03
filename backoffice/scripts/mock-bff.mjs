// Dev aid only: fixture BFF on :8080 so the backoffice renders before the real service exists.
import { randomUUID } from 'node:crypto';
import { createServer } from 'node:http';

const now = Date.now();
const at = (minutesAgo) => new Date(now - minutesAgo * 60_000).toISOString();
const customers = [
  { id: '0b6f3c1e-5d2a-4c3b-9f1e-2a7d8c9e0f11', name: 'Jana Novakova', email: 'jana@example.com', country: 'CZ' },
  { id: '1c7a4d2f-6e3b-4d4c-8a2f-3b8e9d0f1a22', name: 'Oliver Smith', email: 'oliver@example.com', country: 'GB' },
  { id: '2d8b5e3a-7f4c-4e5d-9b3a-4c9f0e1a2b33', name: 'Lena Weber', email: 'lena@example.com', country: 'DE' }
];
const statuses = ['paid', 'partially_refunded', 'failed', 'pending', 'refunded'];
const currencies = ['CZK', 'EUR', 'EUR'];
const orders = Array.from({ length: 45 }, (_, i) => {
  const c = customers[i % 3];
  const status = statuses[i % 5];
  const amountMinor = 15500 + i * 1000;
  const paid = ['paid', 'partially_refunded', 'refunded'].includes(status) ? amountMinor : 0;
  const refunded = status === 'refunded' ? paid : status === 'partially_refunded' ? Math.floor(paid * 0.6) : 0;
  const flags = [...(status === 'failed' ? ['REPEATED_FAILURES'] : []), ...(refunded * 2 > paid ? ['HIGH_REFUND_RATIO'] : []), ...(i % 3 === 0 && i % 2 ? ['COUNTRY_CURRENCY_MISMATCH'] : [])];
  return { id: randomUUID(), status, product: `FTMO Challenge ${[10, 25, 50, 100][i % 4]}k`, customer: c, amountMinor, paidTotalMinor: paid, refundedTotalMinor: refunded, currency: i % 3 === 0 && i % 2 ? 'USD' : currencies[i % 3], riskFlags: flags, createdAt: at(i * 90 + 30), lastPaymentAt: status === 'pending' ? null : at(i * 90) };
});
const detail = (o) => ({ ...o, customer: customers.find((c) => c.id === o.customer.id), refundableMinor: o.paidTotalMinor - o.refundedTotalMinor,
  payments: o.lastPaymentAt ? [{ id: randomUUID(), status: o.status === 'failed' ? 'failed' : 'succeeded', amountMinor: o.amountMinor, currency: o.currency, psp: 'stripe', failureReason: o.status === 'failed' ? 'card_declined' : null, createdAt: o.lastPaymentAt }] : [],
  refunds: o.refundedTotalMinor ? [{ id: randomUUID(), orderId: o.id, status: 'succeeded', amountMinor: o.refundedTotalMinor, currency: o.currency, reason: 'Customer request', createdAt: at(5) }] : [],
  timeline: [{ at: o.createdAt, type: 'order.created', description: 'Order created', amountMinor: null, currency: null }, ...(o.lastPaymentAt ? [{ at: o.lastPaymentAt, type: o.status === 'failed' ? 'payment.failed' : 'payment.succeeded', description: o.status === 'failed' ? 'Payment failed: card_declined' : 'Payment succeeded', amountMinor: o.amountMinor, currency: o.currency }] : []), ...(o.refundedTotalMinor ? [{ at: at(5), type: 'refund.succeeded', description: 'Refund succeeded', amountMinor: o.refundedTotalMinor, currency: o.currency }] : [])] });
const dashboard = () => ({ totalsByCurrency: [{ currency: 'CZK', paidMinor: 4500000, refundedMinor: 300000, paidUsdMinor: 195652, refundedUsdMinor: 13043 }, { currency: 'EUR', paidMinor: 812300, refundedMinor: 50000, paidUsdMinor: 882935, refundedUsdMinor: 54348 }], paidUsdMinor: 1078587, refundedUsdMinor: 67391,
  ordersByStatus: statuses.map((status) => ({ status, count: orders.filter((o) => o.status === status).length })), topCustomers: customers.map((customer, i) => ({ customer: { id: customer.id, name: customer.name, country: customer.country }, orderCount: 15, paidUsdMinor: 300000 - i * 50000 })),
  failedPaymentRate: { windowDays: 7, failed: 9, total: 45, rate: 0.2 }, generatedAt: new Date().toISOString() });
const refunds = new Map();
const send = (res, status, body) => { res.writeHead(status, { 'content-type': 'application/json' }); res.end(body === undefined ? '' : JSON.stringify(body)); };
const notFound = (res) => send(res, 404, { error: { code: 'NOT_FOUND', message: 'Order not found' } });

createServer(async (req, res) => {
  const url = new URL(req.url, 'http://localhost');
  const [, first, id, action] = url.pathname.split('/');
  console.log(req.method, url.pathname + url.search, req.headers['x-request-id'] ?? '');
  if (url.pathname === '/health') return send(res, 200, { status: 'ok' });
  if (url.pathname === '/dashboard') return send(res, 200, dashboard());
  if (first !== 'orders') return notFound(res);
  if (!id) {
    const status = url.searchParams.get('status'); const search = url.searchParams.get('search')?.toLowerCase();
    const page = Number(url.searchParams.get('page') ?? 1); const limit = Math.min(50, Number(url.searchParams.get('limit') ?? 20));
    const hits = orders.filter((o) => (!status || o.status === status) && (!search || [o.id, o.customer.name, customers.find((c) => c.id === o.customer.id).email].some((v) => v.toLowerCase().includes(search))));
    return send(res, 200, { items: hits.slice((page - 1) * limit, page * limit), total: hits.length, page, limit });
  }
  const order = orders.find((o) => o.id === id);
  if (!order) return notFound(res);
  if (!action) return send(res, 200, detail(order));
  let raw = ''; for await (const chunk of req) raw += chunk;
  const key = `${id}:${req.headers['x-request-id']}`;
  if (refunds.has(key)) return send(res, 201, refunds.get(key));
  const { amountMinor, reason } = JSON.parse(raw || '{}');
  if (amountMinor > order.paidTotalMinor - order.refundedTotalMinor) return send(res, 409, { error: { code: 'REFUND_EXCEEDS_PAID', message: 'Amount exceeds the refundable balance' } });
  order.refundedTotalMinor += amountMinor;
  order.status = order.refundedTotalMinor === order.paidTotalMinor ? 'refunded' : 'partially_refunded';
  const refund = { id: randomUUID(), orderId: id, status: 'succeeded', amountMinor, currency: order.currency, reason, createdAt: new Date().toISOString() };
  refunds.set(key, refund);
  return send(res, 201, refund);
}).listen(Number(process.env.PORT ?? 8080), () => console.log(`mock bff on :${process.env.PORT ?? 8080}`));
