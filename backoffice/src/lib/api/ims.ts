import { type ApiResult, interpret, unreachable } from '@/lib/api/result';
import 'server-only';
import { z } from 'zod';

// Hand-written against docs/ims-openapi.yaml: only the routes and fields the backoffice reads.
const DEFAULT_TIMEOUT_MS = 5000;
const SERVICE = { name: 'ims', contract: 'docs/ims-openapi.yaml' };

const CustomerSchema = z.object({
  id: z.string(),
  email: z.string(),
  country: z.string(),
  segment: z.string(),
  createdAt: z.string()
});

export type Customer = z.infer<typeof CustomerSchema>;

function imsBaseUrl(): string {
  return (process.env.IMS_BASE_URL ?? 'http://ims:8100').replace(/\/+$/, '');
}

// ims errors are flat, `{ error, message }`, unlike capi's nested `{ error: { code, message } }`.
function flatError(data: unknown): { code: string; message: string } | null {
  if (typeof data !== 'object' || data === null) {
    return null;
  }
  const { error, message } = data as Record<string, unknown>;
  return typeof error === 'string' && typeof message === 'string'
    ? { code: error, message }
    : null;
}

async function call<T>(
  path: string,
  schema: z.ZodType<T>
): Promise<ApiResult<T>> {
  try {
    const response = await fetch(`${imsBaseUrl()}${path}`, {
      headers: {
        Accept: 'application/json',
        Authorization: `Bearer ${process.env.IMS_API_KEY ?? ''}`
      },
      cache: 'no-store',
      signal: AbortSignal.timeout(DEFAULT_TIMEOUT_MS)
    });
    const text = await response.text();
    let data: unknown = undefined;
    try {
      data = text ? JSON.parse(text) : undefined;
    } catch {
      data = text;
    }
    const error = response.status === 200 ? null : flatError(data);
    if (error) {
      return { ok: false, status: response.status, ...error };
    }
    return interpret(SERVICE, { status: response.status, data }, 200, schema);
  } catch (error) {
    return unreachable(SERVICE.name, imsBaseUrl(), error);
  }
}

export function searchCustomers(
  search: string,
  limit: number
): Promise<ApiResult<Customer[]>> {
  const query = new URLSearchParams({ search, limit: String(limit) });
  return call(`/customers?${query.toString()}`, z.array(CustomerSchema));
}
