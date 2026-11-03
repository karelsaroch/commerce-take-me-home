import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { ReactNode } from 'react';

type Props = { label: string; value: ReactNode; hint?: ReactNode };

export function StatTile({ label, value, hint }: Props) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>{label}</CardTitle>
      </CardHeader>
      <CardContent>
        <div className='text-2xl font-semibold tabular-nums'>{value}</div>
        {hint ? (
          <div className='mt-1 text-xs text-muted-foreground'>{hint}</div>
        ) : null}
      </CardContent>
    </Card>
  );
}
