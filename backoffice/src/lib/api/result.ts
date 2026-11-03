import type { z } from 'zod';

export type ApiResult<T> =
  | { ok: true; data: T }
  | { ok: false; status: number | null; code: string; message: string };

export type RawResponse = { status: number; data: unknown };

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

export function interpret<T>(
  service: { name: string; contract: string },
  response: RawResponse,
  expectedStatus: number,
  schema: z.ZodType<T>
): ApiResult<T> {
  if (response.status !== expectedStatus) {
    const body = errorBody(response.data);
    return {
      ok: false,
      status: response.status,
      code: body?.code ?? 'UNEXPECTED_STATUS',
      message:
        body?.message ??
        `${service.name} answered ${response.status}, expected ${expectedStatus}, without an error body`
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
      message: `Response does not match ${service.contract}. ${issues}`
    };
  }
  return { ok: true, data: parsed.data };
}

export function unreachable(
  name: string,
  baseUrl: string,
  error: unknown
): ApiResult<never> {
  const reason = error instanceof Error ? error.message : String(error);
  return {
    ok: false,
    status: null,
    code: 'UNREACHABLE',
    message: `${name} not reachable at ${baseUrl} (${reason})`
  };
}
