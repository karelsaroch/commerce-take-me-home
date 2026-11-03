import { getHealth } from '@/api/price-service/endpoints/health';
import { createQuote, listQuotes } from '@/api/price-service/endpoints/quotes';
import {
  CreateQuoteResponse,
  ListQuotesResponse
} from '@/api/price-service/endpoints/quotes.zod';
import type {
  ListQuotesParams,
  Quote,
  QuotePage,
  QuoteRequest
} from '@/api/price-service/model';
import { priceServiceBaseUrl } from '@/lib/api/price-service-fetch';
import {
  type ApiResult,
  type RawResponse,
  interpret,
  unreachable
} from '@/lib/api/result';
import 'server-only';
import type { z } from 'zod';

const SERVICE = {
  name: 'Price service',
  contract: 'docs/price-service-openapi.yaml'
};

async function call<T>(
  request: () => Promise<RawResponse>,
  expectedStatus: number,
  schema: z.ZodType
): Promise<ApiResult<T>> {
  try {
    return interpret(
      SERVICE,
      await request(),
      expectedStatus,
      schema as z.ZodType<T>
    );
  } catch (error) {
    return unreachable(SERVICE.name, priceServiceBaseUrl(), error);
  }
}

export function postQuote(body: QuoteRequest): Promise<ApiResult<Quote>> {
  return call(() => createQuote(body), 201, CreateQuoteResponse);
}

export function fetchQuotes(
  params: ListQuotesParams
): Promise<ApiResult<QuotePage>> {
  return call(() => listQuotes(params), 200, ListQuotesResponse);
}

export async function isPriceServiceHealthy(): Promise<boolean> {
  try {
    const response = await getHealth({ signal: AbortSignal.timeout(2000) });
    return response.status === 200;
  } catch {
    return false;
  }
}
