import { getDashboard } from '@/api/bff/endpoints/dashboard';
import { GetDashboardResponse } from '@/api/bff/endpoints/dashboard.zod';
import { getHealth } from '@/api/bff/endpoints/health';
import { getOrder, listOrders, refundOrder } from '@/api/bff/endpoints/orders';
import {
  GetOrderResponse,
  ListOrdersResponse,
  RefundOrderResponse
} from '@/api/bff/endpoints/orders.zod';
import type {
  DashboardStats,
  ListOrdersParams,
  OrderDetail,
  OrderPage,
  Refund,
  RefundRequest
} from '@/api/bff/model';
import { bffBaseUrl } from '@/lib/api/bff-fetch';
import 'server-only';
import type { z } from 'zod';

export type BffResult<T> =
  | { ok: true; data: T }
  | { ok: false; status: number | null; code: string; message: string };

type RawResponse = { status: number; data: unknown };

function errorBody(data: unknown): { code: string; message: string } | null {
  if (typeof data !== 'object' || data === null || !('error' in data)) {
    return null;
  }
  const error = (data as { error: unknown }).error;
  if (typeof error !== 'object' || error === null) {
    return null;
  }
  const { code, message } = error as Record<string, unknown>;
  return typeof code === 'string' && typeof message === 'string'
    ? { code, message }
    : null;
}

function interpret<T>(
  response: RawResponse,
  expectedStatus: number,
  schema: z.ZodType
): BffResult<T> {
  if (response.status !== expectedStatus) {
    const body = errorBody(response.data);
    return {
      ok: false,
      status: response.status,
      code: body?.code ?? 'UNEXPECTED_STATUS',
      message:
        body?.message ??
        `BFF answered ${response.status}, expected ${expectedStatus}, without an error body`
    };
  }
  const parsed = schema.safeParse(response.data);
  if (!parsed.success) {
    const issues = parsed.error.issues
      .slice(0, 5)
      .map((issue) => `${issue.path.join('.') || '(root)'}: ${issue.message}`)
      .join('; ');
    return {
      ok: false,
      status: response.status,
      code: 'CONTRACT_MISMATCH',
      message: `Response does not match docs/bff-openapi.yaml. ${issues}`
    };
  }
  return { ok: true, data: response.data as T };
}

async function call<T>(
  request: () => Promise<RawResponse>,
  expectedStatus: number,
  schema: z.ZodType
): Promise<BffResult<T>> {
  try {
    return interpret<T>(await request(), expectedStatus, schema);
  } catch (error) {
    const reason = error instanceof Error ? error.message : String(error);
    return {
      ok: false,
      status: null,
      code: 'UNREACHABLE',
      message: `BFF not reachable at ${bffBaseUrl()} (${reason})`
    };
  }
}

export function fetchDashboard(): Promise<BffResult<DashboardStats>> {
  return call(() => getDashboard(), 200, GetDashboardResponse);
}

export function fetchOrders(
  params: ListOrdersParams
): Promise<BffResult<OrderPage>> {
  return call(() => listOrders(params), 200, ListOrdersResponse);
}

export function fetchOrder(id: string): Promise<BffResult<OrderDetail>> {
  return call(() => getOrder(id), 200, GetOrderResponse);
}

export function postRefund(
  id: string,
  body: RefundRequest,
  requestId: string
): Promise<BffResult<Refund>> {
  return call(
    () => refundOrder(id, body, { headers: { 'X-Request-Id': requestId } }),
    201,
    RefundOrderResponse
  );
}

export async function isBffHealthy(): Promise<boolean> {
  try {
    const response = await getHealth({ signal: AbortSignal.timeout(2000) });
    return response.status === 200;
  } catch {
    return false;
  }
}
