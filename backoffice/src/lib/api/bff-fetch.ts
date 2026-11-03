import 'server-only';

const DEFAULT_TIMEOUT_MS = 5000;

export function bffBaseUrl(): string {
  return (process.env.BFF_BASE_URL ?? 'http://bff:8080').replace(/\/+$/, '');
}

export async function bffFetch<T>(url: string, init: RequestInit): Promise<T> {
  const response = await fetch(`${bffBaseUrl()}${url}`, {
    ...init,
    cache: 'no-store',
    signal: init.signal ?? AbortSignal.timeout(DEFAULT_TIMEOUT_MS)
  });
  const text = [204, 205, 304].includes(response.status)
    ? ''
    : await response.text();
  let data: unknown = undefined;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = text;
    }
  }
  return { data, status: response.status, headers: response.headers } as T;
}
