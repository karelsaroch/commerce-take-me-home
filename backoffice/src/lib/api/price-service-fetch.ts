import 'server-only';

const DEFAULT_TIMEOUT_MS = 5000;

export function priceServiceBaseUrl(): string {
  return (
    process.env.PRICE_SERVICE_BASE_URL ?? 'http://price-service:8080'
  ).replace(/\/+$/, '');
}

export async function priceServiceFetch<T>(
  url: string,
  init: RequestInit
): Promise<T> {
  const headers = new Headers(init.headers);
  headers.set('Accept', 'application/json');
  headers.set(
    'Authorization',
    `Bearer ${process.env.PRICE_SERVICE_API_KEY ?? ''}`
  );
  const response = await fetch(`${priceServiceBaseUrl()}${url}`, {
    ...init,
    headers,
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
