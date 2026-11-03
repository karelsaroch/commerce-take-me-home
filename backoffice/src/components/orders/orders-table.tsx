'use client';

import type { OrderRow } from '@/api/bff/model';
import { OrderStatusBadge } from '@/components/order-status-badge';
import { RiskFlags } from '@/components/risk-flags';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow
} from '@/components/ui/table';
import { formatMoney } from '@/lib/money';
import { formatDateTime } from '@/lib/utils';
import {
  createColumnHelper,
  tableFeatures,
  useTable
} from '@tanstack/react-table';
import Link from 'next/link';

const features = tableFeatures({});
const helper = createColumnHelper<typeof features, OrderRow>();

const columns = helper.columns([
  helper.accessor('id', {
    header: 'Order',
    cell: (info) => (
      <Link
        href={`/orders/${info.getValue()}`}
        className='font-mono text-xs hover:underline'
      >
        {info.getValue().slice(0, 8)}
      </Link>
    )
  }),
  helper.accessor('createdAt', {
    header: 'Created',
    cell: (info) => formatDateTime(info.getValue())
  }),
  helper.accessor('customer', {
    header: 'Customer',
    cell: (info) => (
      <div>
        <div>{info.getValue().name}</div>
        <div className='text-xs text-muted-foreground'>
          {info.getValue().country}
        </div>
      </div>
    )
  }),
  helper.accessor('product', { header: 'Product' }),
  helper.accessor('status', {
    header: 'Status',
    cell: (info) => <OrderStatusBadge status={info.getValue()} />
  }),
  helper.accessor('paidTotalMinor', {
    header: 'Paid',
    cell: (info) => formatMoney(info.getValue(), info.row.original.currency)
  }),
  helper.accessor('refundedTotalMinor', {
    header: 'Refunded',
    cell: (info) => formatMoney(info.getValue(), info.row.original.currency)
  }),
  helper.accessor('lastPaymentAt', {
    header: 'Last payment',
    cell: (info) => {
      const value = info.getValue();
      return value ? formatDateTime(value) : 'Never';
    }
  }),
  helper.accessor('riskFlags', {
    header: 'Risk',
    cell: (info) => <RiskFlags flags={info.getValue()} />
  })
]);

export function OrdersTable({ rows }: { rows: OrderRow[] }) {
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
