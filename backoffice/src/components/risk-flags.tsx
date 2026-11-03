import type { RiskFlag } from '@/api/bff/model';
import { Badge } from '@/components/ui/badge';
import { TriangleAlertIcon } from 'lucide-react';

const LABEL: Record<RiskFlag, string> = {
  REPEATED_FAILURES: 'Repeated failures',
  HIGH_REFUND_RATIO: 'High refund ratio',
  COUNTRY_CURRENCY_MISMATCH: 'Country and currency mismatch'
};

export function RiskFlags({ flags }: { flags: RiskFlag[] }) {
  if (flags.length === 0) {
    return <span className='text-muted-foreground'>None</span>;
  }
  return (
    <div className='flex flex-wrap gap-1'>
      {flags.map((flag) => (
        <Badge
          key={flag}
          variant='destructive'
          title={flag}
        >
          <TriangleAlertIcon className='size-3' />
          {LABEL[flag]}
        </Badge>
      ))}
    </div>
  );
}
