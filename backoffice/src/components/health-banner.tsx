import { isPriceServiceHealthy } from '@/lib/api/price-service';
import { priceServiceBaseUrl } from '@/lib/api/price-service-fetch';
import { cn } from '@/lib/utils';
import { connection } from 'next/server';

export async function HealthBanner() {
  await connection();
  const healthy = await isPriceServiceHealthy();
  return (
    <div
      role='status'
      className={cn(
        'px-4 py-2 text-center text-sm font-medium text-white',
        healthy ? 'bg-success' : 'bg-destructive'
      )}
    >
      {healthy
        ? `Price service healthy at ${priceServiceBaseUrl()}`
        : `Price service not reachable at ${priceServiceBaseUrl()}`}
    </div>
  );
}
