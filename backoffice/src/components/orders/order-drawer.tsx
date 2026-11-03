'use client';

import { cancelOrderAction } from '@/app/actions';
import { LineBreakdown } from '@/components/line-breakdown';
import { OrderStatusBadge } from '@/components/order-status-badge';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle
} from '@/components/ui/dialog';
import type { Order } from '@/lib/api/capi';
import type { ApiResult } from '@/lib/api/result';
import { formatDateTime } from '@/lib/utils';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import { useState, useTransition } from 'react';

type Props = { orderId: string; result: ApiResult<Order> };

export function OrderDrawer({ orderId, result }: Props) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const [error, setError] = useState<string | null>(null);
  const [pending, startTransition] = useTransition();

  function close() {
    const query = new URLSearchParams(searchParams.toString());
    query.delete('order');
    const rest = query.toString();
    router.push(rest ? `${pathname}?${rest}` : pathname);
  }

  function onCancel() {
    setError(null);
    startTransition(async () => {
      const cancelled = await cancelOrderAction(orderId);
      if (cancelled.ok) {
        router.refresh();
        return;
      }
      setError(
        `${cancelled.code}${cancelled.status === null ? '' : ` (HTTP ${cancelled.status})`}: ${cancelled.message}`
      );
    });
  }

  return (
    <Dialog
      open
      onOpenChange={(open) => !open && close()}
    >
      <DialogContent className='top-0 right-0 left-auto h-full max-w-lg translate-x-0 translate-y-0 content-start overflow-y-auto rounded-none'>
        <DialogHeader>
          <DialogTitle className='font-mono text-base'>{orderId}</DialogTitle>
          <DialogDescription>
            Recorded by capi from the price service
          </DialogDescription>
        </DialogHeader>
        {result.ok ? (
          <OrderBody
            order={result.data}
            pending={pending}
            onCancel={onCancel}
          />
        ) : (
          <p
            role='alert'
            className='text-sm text-destructive'
          >
            {result.code}
            {result.status === null ? '' : ` (HTTP ${result.status})`}:{' '}
            {result.message}
          </p>
        )}
        {error ? (
          <p
            role='alert'
            className='text-sm text-destructive'
          >
            {error}
          </p>
        ) : null}
      </DialogContent>
    </Dialog>
  );
}

type BodyProps = { order: Order; pending: boolean; onCancel: () => void };

function OrderBody({ order, pending, onCancel }: BodyProps) {
  const facts = [
    ['Created', formatDateTime(order.createdAt)],
    ['Customer', order.customerId],
    ['Product', order.productId],
    ['Coupon', order.couponCode ?? '-'],
    ['Quote', order.quoteId ?? '-']
  ] as const;
  return (
    <div className='space-y-4'>
      <OrderStatusBadge status={order.status} />
      <dl className='grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm'>
        {facts.map(([label, value]) => (
          <div
            key={label}
            className='contents'
          >
            <dt className='text-muted-foreground'>{label}</dt>
            <dd className='font-mono text-xs leading-5 break-all'>{value}</dd>
          </div>
        ))}
      </dl>
      {order.lines.length === 0 ? (
        <p className='text-sm text-muted-foreground'>No lines recorded.</p>
      ) : (
        <LineBreakdown
          lines={order.lines}
          currency={order.currency}
          totalMinor={order.totalMinor}
        />
      )}
      <Button
        variant='destructive'
        disabled={pending || order.status === 'cancelled'}
        onClick={onCancel}
      >
        {order.status === 'cancelled' ? 'Cancelled' : 'Cancel order'}
      </Button>
    </div>
  );
}
