'use client';

import type { QuoteWithCustomer } from '@/api/price-service/model';
import { Badge } from '@/components/ui/badge';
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

const features = tableFeatures({});
const helper = createColumnHelper<typeof features, QuoteWithCustomer>();

function appliedDiscounts(quote: QuoteWithCustomer): string {
  const labels = quote.lines
    .filter((line) => line.type === 'discount' && line.applied)
    .map((line) => line.label);
  return labels.length ? labels.join(', ') : '-';
}

const columns = helper.columns([
  helper.accessor('createdAt', {
    header: 'Created',
    cell: (info) => formatDateTime(info.getValue())
  }),
  helper.accessor('id', {
    header: 'Quote',
    cell: (info) => (
      <span
        className='font-mono text-xs'
        title={info.getValue()}
      >
        {info.getValue().slice(0, 12)}
      </span>
    )
  }),
  helper.display({
    id: 'customer',
    header: 'Customer',
    cell: (info) => (
      <div>
        <div>{info.row.original.customerEmail ?? '-'}</div>
        <div className='font-mono text-xs text-muted-foreground'>
          {info.row.original.customerId}
        </div>
      </div>
    )
  }),
  helper.accessor('productId', { header: 'Product' }),
  helper.display({
    id: 'coupon',
    header: 'Coupon',
    cell: (info) => {
      const quote = info.row.original;
      const line = quote.lines.find((l) => l.kind === 'coupon');
      if (quote.couponRejection) {
        return (
          <Badge
            variant='destructive'
            title={quote.couponRejection.reason}
          >
            {quote.couponRejection.code} {quote.couponRejection.reason}
          </Badge>
        );
      }
      return <span className='font-mono text-xs'>{line?.code ?? '-'}</span>;
    }
  }),
  helper.display({
    id: 'discounts',
    header: 'Applied discounts',
    cell: (info) => (
      <span className='text-xs'>{appliedDiscounts(info.row.original)}</span>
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

export function QuotesTable({ rows }: { rows: QuoteWithCustomer[] }) {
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
                No quotes.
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
