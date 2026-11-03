import type { PaymentStatus, TimelineEntryType } from '@/api/bff/model';
import { BffError } from '@/components/bff-error';
import { OrderStatusBadge } from '@/components/order-status-badge';
import { RefundDialog } from '@/components/orders/refund-dialog';
import { RiskFlags } from '@/components/risk-flags';
import { Badge, type BadgeVariant } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow
} from '@/components/ui/table';
import { fetchOrder } from '@/lib/api/bff';
import { formatMoney } from '@/lib/money';
import { formatDateTime } from '@/lib/utils';
import { ArrowLeftIcon } from 'lucide-react';
import Link from 'next/link';

const PAYMENT_VARIANT: Record<PaymentStatus, BadgeVariant> = {
  pending: 'secondary',
  succeeded: 'success',
  failed: 'destructive'
};

const TIMELINE_DOT: Record<TimelineEntryType, string> = {
  'order.created': 'bg-muted-foreground',
  'payment.succeeded': 'bg-success',
  'payment.failed': 'bg-destructive',
  'refund.succeeded': 'bg-warning'
};

export default async function OrderDetailPage({
  params
}: {
  params: Promise<{ id: string }>;
}) {
  const { id } = await params;
  const result = await fetchOrder(id);

  if (!result.ok) {
    return (
      <div className='space-y-4'>
        <BackLink />
        <BffError
          title={
            result.status === 404 ? 'Order not found' : 'Order unavailable'
          }
          {...result}
        />
      </div>
    );
  }
  const order = result.data;

  return (
    <div className='space-y-6'>
      <BackLink />
      <div className='flex flex-wrap items-start justify-between gap-4'>
        <div className='space-y-1'>
          <h1 className='flex items-center gap-3 text-2xl font-semibold'>
            {order.product}
            <OrderStatusBadge status={order.status} />
          </h1>
          <p className='font-mono text-xs text-muted-foreground'>{order.id}</p>
          <p className='text-sm text-muted-foreground'>
            Created {formatDateTime(order.createdAt)}
          </p>
        </div>
        <RefundDialog
          orderId={order.id}
          currency={order.currency}
          refundableMinor={order.refundableMinor}
        />
      </div>

      <div className='grid gap-4 md:grid-cols-3'>
        <Card>
          <CardHeader>
            <CardTitle>Customer</CardTitle>
          </CardHeader>
          <CardContent className='space-y-1 text-sm'>
            <div className='font-medium'>{order.customer.name}</div>
            <div>{order.customer.email}</div>
            <div className='text-muted-foreground'>
              {order.customer.country}
            </div>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>Money</CardTitle>
          </CardHeader>
          <CardContent>
            <dl className='grid grid-cols-2 gap-y-1 text-sm'>
              <dt className='text-muted-foreground'>Order amount</dt>
              <dd className='text-right tabular-nums'>
                {formatMoney(order.amountMinor, order.currency)}
              </dd>
              <dt className='text-muted-foreground'>Paid</dt>
              <dd className='text-right tabular-nums'>
                {formatMoney(order.paidTotalMinor, order.currency)}
              </dd>
              <dt className='text-muted-foreground'>Refunded</dt>
              <dd className='text-right tabular-nums'>
                {formatMoney(order.refundedTotalMinor, order.currency)}
              </dd>
              <dt className='text-muted-foreground'>Refundable</dt>
              <dd className='text-right font-medium tabular-nums'>
                {formatMoney(order.refundableMinor, order.currency)}
              </dd>
            </dl>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>Risk flags</CardTitle>
          </CardHeader>
          <CardContent>
            <RiskFlags flags={order.riskFlags} />
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Payments ({order.payments.length})</CardTitle>
        </CardHeader>
        <CardContent>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Created</TableHead>
                <TableHead>PSP</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Failure reason</TableHead>
                <TableHead className='text-right'>Amount</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {order.payments.map((payment) => (
                <TableRow key={payment.id}>
                  <TableCell>{formatDateTime(payment.createdAt)}</TableCell>
                  <TableCell>{payment.psp}</TableCell>
                  <TableCell>
                    <Badge variant={PAYMENT_VARIANT[payment.status]}>
                      {payment.status}
                    </Badge>
                  </TableCell>
                  <TableCell className='text-muted-foreground'>
                    {payment.failureReason ?? ''}
                  </TableCell>
                  <TableCell className='text-right tabular-nums'>
                    {formatMoney(payment.amountMinor, payment.currency)}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </CardContent>
      </Card>

      <div className='grid gap-6 lg:grid-cols-2'>
        <Card>
          <CardHeader>
            <CardTitle>Refunds ({order.refunds.length})</CardTitle>
          </CardHeader>
          <CardContent>
            {order.refunds.length === 0 ? (
              <p className='text-sm text-muted-foreground'>No refunds.</p>
            ) : (
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Created</TableHead>
                    <TableHead>Reason</TableHead>
                    <TableHead className='text-right'>Amount</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {order.refunds.map((refund) => (
                    <TableRow key={refund.id}>
                      <TableCell>{formatDateTime(refund.createdAt)}</TableCell>
                      <TableCell>{refund.reason}</TableCell>
                      <TableCell className='text-right tabular-nums'>
                        {formatMoney(refund.amountMinor, refund.currency)}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Timeline</CardTitle>
          </CardHeader>
          <CardContent>
            <ol className='relative space-y-4 border-l pl-5'>
              {order.timeline.map((entry, index) => (
                <li
                  key={`${entry.at}-${entry.type}-${index}`}
                  className='relative'
                >
                  <span
                    className={`absolute top-1.5 -left-[25px] size-2.5 rounded-full ${TIMELINE_DOT[entry.type]}`}
                  />
                  <div className='text-xs text-muted-foreground'>
                    {formatDateTime(entry.at)} · {entry.type}
                  </div>
                  <div className='text-sm'>
                    {entry.description}
                    {entry.amountMinor !== null && entry.currency !== null
                      ? ` (${formatMoney(entry.amountMinor, entry.currency)})`
                      : ''}
                  </div>
                </li>
              ))}
            </ol>
          </CardContent>
        </Card>
      </div>
    </div>
  );
}

function BackLink() {
  return (
    <Link
      href='/orders'
      className='inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground'
    >
      <ArrowLeftIcon className='size-4' />
      Orders
    </Link>
  );
}
