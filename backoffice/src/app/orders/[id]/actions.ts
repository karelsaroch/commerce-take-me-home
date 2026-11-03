'use server';

import { RefundOrderBody } from '@/api/bff/endpoints/orders.zod';
import type { Refund } from '@/api/bff/model';
import { type BffResult, postRefund } from '@/lib/api/bff';
import { revalidatePath } from 'next/cache';
import { z } from 'zod';

const RequestId = z.uuid();

export async function refundOrderAction(
  orderId: string,
  input: { amountMinor: number; reason: string },
  requestId: string
): Promise<BffResult<Refund>> {
  const body = RefundOrderBody.safeParse(input);
  if (!body.success || !RequestId.safeParse(requestId).success) {
    return {
      ok: false,
      status: null,
      code: 'VALIDATION_FAILED',
      message:
        'Amount must be a positive whole number of minor units and reason 1 to 500 characters.'
    };
  }
  const result = await postRefund(orderId, body.data, requestId);
  if (result.ok) {
    revalidatePath(`/orders/${orderId}`);
  }
  return result;
}
