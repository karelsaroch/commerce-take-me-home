import { Badge } from '@/components/ui/badge';
import { Table, TableBody, TableCell, TableRow } from '@/components/ui/table';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';

type Line = {
  type: string;
  kind?: string | null;
  code?: string | null;
  label: string;
  amountMinor: number;
  applied?: boolean | null;
};

type Props = { lines: Line[]; currency: string; totalMinor: number };

export function LineBreakdown({ lines, currency, totalMinor }: Props) {
  return (
    <Table>
      <TableBody>
        {lines.map((line, index) => {
          const skipped = line.applied === false;
          return (
            <TableRow
              key={`${line.type}-${line.kind ?? ''}-${index}`}
              className={cn(skipped && 'text-muted-foreground')}
            >
              <TableCell>
                <div className={cn(skipped && 'line-through')}>
                  {line.label}
                </div>
                <div className='text-xs text-muted-foreground'>
                  {[line.type, line.kind, line.code].filter(Boolean).join(' ')}
                </div>
              </TableCell>
              <TableCell className='w-28'>
                {line.applied == null ? null : (
                  <Badge variant={line.applied ? 'success' : 'outline'}>
                    {line.applied ? 'Applied' : 'Not applied'}
                  </Badge>
                )}
              </TableCell>
              <TableCell className='text-right tabular-nums'>
                {formatMoney(line.amountMinor, currency)}
              </TableCell>
            </TableRow>
          );
        })}
        <TableRow className='border-t-2'>
          <TableCell
            colSpan={2}
            className='font-semibold'
          >
            Total
          </TableCell>
          <TableCell className='text-right font-semibold tabular-nums'>
            {formatMoney(totalMinor, currency)}
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  );
}
