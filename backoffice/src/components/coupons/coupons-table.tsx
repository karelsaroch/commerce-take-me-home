'use client';

import { Badge } from '@/components/ui/badge';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow
} from '@/components/ui/table';
import type { Coupon } from '@/lib/api/capi';
import { describeDiscount } from '@/lib/coupon';
import { formatMoney } from '@/lib/money';
import { formatDateTime } from '@/lib/utils';
import {
  createColumnHelper,
  tableFeatures,
  useTable
} from '@tanstack/react-table';

const features = tableFeatures({});
const helper = createColumnHelper<typeof features, Coupon>();

const columns = helper.columns([
  helper.accessor('code', {
    header: 'Code',
    cell: (info) => <span className='font-mono'>{info.getValue()}</span>
  }),
  helper.display({
    id: 'discount',
    header: 'Discount',
    cell: (info) => describeDiscount(info.row.original)
  }),
  helper.display({
    id: 'validity',
    header: 'Valid',
    cell: (info) => (
      <span className='text-xs'>
        {formatDateTime(info.row.original.validFrom)} to{' '}
        {formatDateTime(info.row.original.validTo)}
      </span>
    )
  }),
  helper.display({
    id: 'rules',
    header: 'Rules',
    cell: (info) => {
      const { productIds, minOrderMinor, currency } = info.row.original;
      return (
        <div className='flex flex-wrap gap-1'>
          {productIds.length === 0 ? (
            <Badge variant='secondary'>Any product</Badge>
          ) : (
            <Badge
              variant='outline'
              title={productIds.join(', ')}
            >
              {productIds.length} product{productIds.length === 1 ? '' : 's'}
            </Badge>
          )}
          {minOrderMinor != null && currency ? (
            <Badge variant='outline'>
              Min {formatMoney(minOrderMinor, currency)}
            </Badge>
          ) : null}
        </div>
      );
    }
  })
]);

export function CouponsTable({ rows }: { rows: Coupon[] }) {
  const table = useTable({
    features,
    columns,
    data: rows,
    getRowId: (row) => row.code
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
                No coupons.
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
