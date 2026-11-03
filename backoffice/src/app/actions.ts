'use server';

import { CreateQuoteBody } from '@/api/price-service/endpoints/quotes.zod';
import type { Quote, QuoteRequest } from '@/api/price-service/model';
import { type Order, cancelOrder, placeOrder } from '@/lib/api/capi';
import { type Customer, searchCustomers } from '@/lib/api/ims';
import { postQuote } from '@/lib/api/price-service';
import type { ApiResult } from '@/lib/api/result';
import { revalidatePath } from 'next/cache';
import { z } from 'zod';

// capi takes the same input as the price service and asks it for the quote itself.
const CheckoutInput = CreateQuoteBody;

function invalid(issues: z.core.$ZodIssue[] | string): ApiResult<never> {
  const message =
    typeof issues === 'string'
      ? issues
      : issues
          .map((issue) => `${issue.path.join('.')}: ${issue.message}`)
          .join('; ');
  return { ok: false, status: null, code: 'VALIDATION_FAILED', message };
}

export async function createQuoteAction(
  input: QuoteRequest
): Promise<ApiResult<Quote>> {
  const body = CheckoutInput.safeParse(input);
  if (!body.success) {
    return invalid(body.error.issues);
  }
  return postQuote(body.data);
}

export async function placeOrderAction(
  input: QuoteRequest
): Promise<ApiResult<Order>> {
  const body = CheckoutInput.safeParse(input);
  if (!body.success) {
    return invalid(body.error.issues);
  }
  const result = await placeOrder(body.data);
  if (result.ok) {
    revalidatePath('/orders');
    revalidatePath('/quotes');
  }
  return result;
}

const CUSTOMER_SEARCH_LIMIT = 20;

export async function searchCustomersAction(
  search: string
): Promise<ApiResult<Customer[]>> {
  const text = z.string().max(64).safeParse(search);
  if (!text.success) {
    return invalid(text.error.issues);
  }
  return searchCustomers(text.data.trim(), CUSTOMER_SEARCH_LIMIT);
}

export async function cancelOrderAction(
  orderId: string
): Promise<ApiResult<null>> {
  if (!z.string().min(1).max(64).safeParse(orderId).success) {
    return invalid('Unknown order id.');
  }
  const result = await cancelOrder(orderId);
  if (result.ok) {
    revalidatePath('/orders');
  }
  return result;
}
