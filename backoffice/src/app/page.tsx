import { BffError } from '@/components/bff-error';
import {
  ORDER_STATUS_LABEL,
  OrderStatusBadge
} from '@/components/order-status-badge';
import { StatTile } from '@/components/stat-tile';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow
} from '@/components/ui/table';
import { fetchDashboard } from '@/lib/api/bff';
import { formatMoney } from '@/lib/money';
import { formatDateTime, formatPercent } from '@/lib/utils';
import Link from 'next/link';

export default async function DashboardPage() {
  const result = await fetchDashboard();
  if (!result.ok) {
    return (
      <BffError
        title='Dashboard unavailable'
        {...result}
      />
    );
  }
  const stats = result.data;
  const rate = stats.failedPaymentRate;

  return (
    <div className='space-y-6'>
      <div className='flex items-baseline justify-between'>
        <h1 className='text-2xl font-semibold'>Dashboard</h1>
        <span className='text-xs text-muted-foreground'>
          Generated {formatDateTime(stats.generatedAt)}
        </span>
      </div>

      <section className='grid gap-4 sm:grid-cols-3'>
        <StatTile
          label='Paid, all currencies'
          value={formatMoney(stats.paidUsdMinor, 'USD')}
        />
        <StatTile
          label='Refunded, all currencies'
          value={formatMoney(stats.refundedUsdMinor, 'USD')}
        />
        <StatTile
          label={`Failed payment rate, last ${rate.windowDays} days`}
          value={formatPercent(rate.rate)}
          hint={`${rate.failed} of ${rate.total} attempts failed`}
        />
      </section>

      <section className='space-y-3'>
        <h2 className='text-lg font-semibold'>Per currency</h2>
        {stats.totalsByCurrency.length === 0 ? (
          <p className='text-sm text-muted-foreground'>No orders yet.</p>
        ) : (
          <div className='grid gap-4 sm:grid-cols-2 lg:grid-cols-4'>
            {stats.totalsByCurrency.map((total) => (
              <StatTile
                key={total.currency}
                label={total.currency}
                value={formatMoney(total.paidUsdMinor, 'USD')}
                hint={
                  <>
                    Paid {formatMoney(total.paidMinor, total.currency)},
                    refunded {formatMoney(total.refundedMinor, total.currency)}{' '}
                    ({formatMoney(total.refundedUsdMinor, 'USD')})
                  </>
                }
              />
            ))}
          </div>
        )}
      </section>

      <div className='grid gap-6 lg:grid-cols-2'>
        <Card>
          <CardHeader>
            <CardTitle>Orders by status</CardTitle>
          </CardHeader>
          <CardContent>
            <ul className='divide-y'>
              {stats.ordersByStatus.map(({ status, count }) => (
                <li
                  key={status}
                  className='flex items-center justify-between py-2'
                >
                  <Link
                    href={`/orders?status=${status}`}
                    aria-label={`Show ${ORDER_STATUS_LABEL[status]} orders`}
                  >
                    <OrderStatusBadge status={status} />
                  </Link>
                  <span className='font-medium tabular-nums'>{count}</span>
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Top customers</CardTitle>
          </CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Customer</TableHead>
                  <TableHead>Country</TableHead>
                  <TableHead className='text-right'>Orders</TableHead>
                  <TableHead className='text-right'>Net paid</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {stats.topCustomers.map((top) => (
                  <TableRow key={top.customer.id}>
                    <TableCell>
                      <Link
                        className='hover:underline'
                        href={`/orders?search=${encodeURIComponent(top.customer.name)}`}
                      >
                        {top.customer.name}
                      </Link>
                    </TableCell>
                    <TableCell>{top.customer.country}</TableCell>
                    <TableCell className='text-right tabular-nums'>
                      {top.orderCount}
                    </TableCell>
                    <TableCell className='text-right tabular-nums'>
                      {formatMoney(top.paidUsdMinor, 'USD')}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
