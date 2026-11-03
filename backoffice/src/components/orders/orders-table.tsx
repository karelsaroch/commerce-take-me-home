'use client';

import { OrderStatusBadge } from '@/components/order-status-badge';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow
} from '@/components/ui/table';
import type { Order } from '@/lib/api/capi';
import { formatMoney } from '@/lib/money';
import { formatDateTime } from '@/lib/utils';
import {
  createColumnHelper,
  tableFeatures,
  useTable
} from '@tanstack/react-table';
import Link from 'next/link';
import { useSearchParams } from 'next/navigation';

const features = tableFeatures({});
const helper = createColumnHelper<typeof features, Order>();

function DetailLink({ id }: { id: string }) {
  const searchParams = useSearchParams();
  const query = new URLSearchParams(searchParams.toString());
  query.set('order', id);
  return (
    <Link
      href={`/orders?${query.toString()}`}
      scroll={false}
      className='font-mono text-xs underline'
      title={id}
    >
      {id.slice(0, 8)}
    </Link>
  );
}

const columns = helper.columns([
  helper.accessor('id', {
    header: 'Order',
    cell: (info) => <DetailLink id={info.getValue()} />
  }),
  helper.accessor('createdAt', {
    header: 'Created',
    cell: (info) => formatDateTime(info.getValue())
  }),
  helper.accessor('customerId', { header: 'Customer' }),
  helper.accessor('productId', { header: 'Product' }),
  helper.accessor('status', {
    header: 'Status',
    cell: (info) => <OrderStatusBadge status={info.getValue()} />
  }),
  helper.accessor('couponCode', {
    header: 'Coupon',
    cell: (info) => (
      <span className='font-mono text-xs'>{info.getValue() ?? '-'}</span>
    )
  }),
  helper.accessor('totalMinor', {
    header: () => <div className='text-right'>Total</div>,
    cell: (info) => (
      <div className='text-right tabular-nums'>
        {formatMoney(info.getValue(), info.row.original.currency)}
      </div>
    )
  })
]);

export function OrdersTable({ rows }: { rows: Order[] }) {
  const table = useTable({
    features,
    columns,
    data: rows,
    getRowId: (row) => row.id
  });

  return (
    <div className='rounded-xl border bg-card'>
      <Table>
        <TableHeader>
          {table.getHeaderGroups().map((group) => (
            <TableRow key={group.id}>
              {group.headers.map((header) => (
                <TableHead key={header.id}>
                  {header.isPlaceholder ? null : (
                    <table.FlexRender header={header} />
                  )}
                </TableHead>
              ))}
            </TableRow>
          ))}
        </TableHeader>
        <TableBody>
          {table.getRowModel().rows.length === 0 ? (
            <TableRow>
              <TableCell
                colSpan={columns.length}
                className='py-10 text-center text-muted-foreground'
              >
                No orders match these filters.
              </TableCell>
            </TableRow>
          ) : (
            table.getRowModel().rows.map((row) => (
              <TableRow key={row.id}>
                {row.getAllCells().map((cell) => (
                  <TableCell key={cell.id}>
                    <table.FlexRender cell={cell} />
                  </TableCell>
                ))}
              </TableRow>
            ))
          )}
        </TableBody>
      </Table>
    </div>
  );
}
