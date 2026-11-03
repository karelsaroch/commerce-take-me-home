import { Currency } from '@/api/price-service/model';
import { ORDER_STATUSES, type OrderStatus } from '@/lib/api/capi-statuses';
import { type ApiResult, interpret, unreachable } from '@/lib/api/result';
import 'server-only';
import { z } from 'zod';

// Hand-written against docs/capi-openapi.yaml: only the fields the backoffice reads.
const DEFAULT_TIMEOUT_MS = 5000;
const SERVICE = { name: 'capi', contract: 'docs/capi-openapi.yaml' };

export { ORDER_STATUSES, type OrderStatus };

const CurrencySchema = z.enum(Object.values(Currency));
const Minor = z.int();

const ProductSchema = z.object({
  id: z.string(),
  name: z.string(),
  prices: z.partialRecord(CurrencySchema, Minor)
});
export type Product = z.infer<typeof ProductSchema>;

const ProductDiscountSchema = z.object({
  id: z.string(),
  productId: z.string(),
  kind: z.enum(['percent', 'fixed']),
  value: z.int(),
  currency: CurrencySchema.nullish(),
  validFrom: z.string(),
  validTo: z.string()
});

export type ProductDiscount = z.infer<typeof ProductDiscountSchema>;

const CouponSchema = z.object({
  code: z.string(),
  kind: z.enum(['percent', 'fixed']),
  value: z.int(),
  currency: CurrencySchema.nullish(),
  validFrom: z.string(),
  validTo: z.string(),
  productIds: z.array(z.string()),
  minOrderMinor: Minor.nullish()
});

export type Coupon = z.infer<typeof CouponSchema>;

// capi records the price service lines as returned, without validating them, so the backoffice
// reads them loosely: one odd line must not hide the order.
const OrderLineSchema = z.object({
  type: z.string(),
  kind: z.string().nullish(),
  code: z.string().nullish(),
  label: z.string(),
  amountMinor: Minor,
  applied: z.boolean().nullish()
});

export type OrderLine = z.infer<typeof OrderLineSchema>;

const OrderSchema = z.object({
  id: z.string(),
  customerId: z.string(),
  productId: z.string(),
  currency: CurrencySchema,
  couponCode: z.string().nullish(),
  quoteId: z.string().nullish(),
  totalMinor: Minor,
  lines: z.array(OrderLineSchema),
  status: z.enum(ORDER_STATUSES),
  createdAt: z.string()
});

export type Order = z.infer<typeof OrderSchema>;

export type Page<T> = {
  items: T[];
  total: number;
  page: number;
  limit: number;
};

export type PlaceOrderInput = {
  customerId: string;
  productId: string;
  currency: Currency;
  couponCode?: string;
};

function capiBaseUrl(): string {
  return (process.env.CAPI_BASE_URL ?? 'http://capi:8000').replace(/\/+$/, '');
}

type CapiResponse = { status: number; data: unknown; headers: Headers };

async function capiFetch(
  path: string,
  init: RequestInit = {}
): Promise<CapiResponse> {
  const response = await fetch(`${capiBaseUrl()}${path}`, {
    ...init,
    headers: {
      Accept: 'application/json',
      Authorization: `Bearer ${process.env.CAPI_API_KEY ?? ''}`,
      ...(init.body ? { 'Content-Type': 'application/json' } : {}),
      ...init.headers
    },
    cache: 'no-store',
    signal: AbortSignal.timeout(DEFAULT_TIMEOUT_MS)
  });
  const text = await response.text();
  let data: unknown = undefined;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = text;
    }
  }
  return { status: response.status, data, headers: response.headers };
}

async function call<T>(
  request: () => Promise<CapiResponse>,
  expectedStatus: number,
  schema: z.ZodType<T>
): Promise<ApiResult<T>> {
  try {
    return interpret(SERVICE, await request(), expectedStatus, schema);
  } catch (error) {
    return unreachable(SERVICE.name, capiBaseUrl(), error);
  }
}

async function page<T>(
  path: string,
  query: Record<string, string | number | undefined>,
  schema: z.ZodType<T>
): Promise<ApiResult<Page<T>>> {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(query)) {
    if (value !== undefined) {
      search.set(key, String(value));
    }
  }
  let total = 0;
  const result = await call(
    async () => {
      const response = await capiFetch(`${path}?${search.toString()}`);
      total = Number.parseInt(response.headers.get('X-Total-Count') ?? '', 10);
      return response;
    },
    200,
    z.array(schema)
  );
  if (!result.ok) {
    return result;
  }
  return {
    ok: true,
    data: {
      items: result.data,
      total: Number.isInteger(total) ? total : result.data.length,
      page: Number(query.page),
      limit: Number(query.limit)
    }
  };
}

export function fetchProducts(): Promise<ApiResult<Product[]>> {
  return call(() => capiFetch('/api/products'), 200, z.array(ProductSchema));
}

export function fetchProductDiscounts(): Promise<ApiResult<ProductDiscount[]>> {
  return call(
    () => capiFetch('/api/product-discounts'),
    200,
    z.array(ProductDiscountSchema)
  );
}

export function fetchCoupons(
  pageNumber: number,
  limit: number
): Promise<ApiResult<Page<Coupon>>> {
  return page('/api/coupons', { page: pageNumber, limit }, CouponSchema);
}

export function fetchOrders(query: {
  status?: OrderStatus;
  page: number;
  limit: number;
}): Promise<ApiResult<Page<Order>>> {
  return page('/api/orders', query, OrderSchema);
}

export function fetchOrder(id: string): Promise<ApiResult<Order>> {
  return call(
    () => capiFetch(`/api/orders/${encodeURIComponent(id)}`),
    200,
    OrderSchema
  );
}

export function placeOrder(input: PlaceOrderInput): Promise<ApiResult<Order>> {
  return call(
    () =>
      capiFetch('/api/orders', { method: 'POST', body: JSON.stringify(input) }),
    201,
    OrderSchema
  );
}

export async function cancelOrder(id: string): Promise<ApiResult<null>> {
  try {
    const response = await capiFetch(
      `/api/orders/${encodeURIComponent(id)}/cancel`,
      { method: 'POST' }
    );
    if (response.status >= 200 && response.status < 300) {
      return { ok: true, data: null };
    }
    return interpret(SERVICE, response, 200, z.null());
  } catch (error) {
    return unreachable(SERVICE.name, capiBaseUrl(), error);
  }
}
