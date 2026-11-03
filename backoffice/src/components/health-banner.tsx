import { isBffHealthy } from '@/lib/api/bff';
import { bffBaseUrl } from '@/lib/api/bff-fetch';
import { cn } from '@/lib/utils';
import { connection } from 'next/server';

export async function HealthBanner() {
  await connection();
  const healthy = await isBffHealthy();
  return (
    <div
      role='status'
      className={cn(
        'px-4 py-2 text-center text-sm font-medium text-white',
        healthy ? 'bg-success' : 'bg-destructive'
      )}
    >
      {healthy
        ? `BFF healthy at ${bffBaseUrl()}`
        : `BFF not reachable at ${bffBaseUrl()}`}
    </div>
  );
}
