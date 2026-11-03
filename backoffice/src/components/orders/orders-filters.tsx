'use client';

import { ORDER_STATUS_LABEL } from '@/components/order-status-badge';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import { ORDER_STATUSES, type OrderStatus } from '@/lib/api/capi-statuses';
import { usePathname, useRouter } from 'next/navigation';

const ALL = 'all';

export function OrdersFilters({ status }: { status: OrderStatus | undefined }) {
  const router = useRouter();
  const pathname = usePathname();

  function onStatusChange(value: string) {
    router.push(value === ALL ? pathname : `${pathname}?status=${value}`);
  }

  return (
    <div className='flex flex-col gap-2 sm:flex-row'>
      <Select
        value={status ?? ALL}
        onValueChange={onStatusChange}
      >
        <SelectTrigger
          className='sm:w-52'
          aria-label='Status'
        >
          <SelectValue />
        </SelectTrigger>
        <SelectContent>
          <SelectItem value={ALL}>All statuses</SelectItem>
          {ORDER_STATUSES.map((value) => (
            <SelectItem
              key={value}
              value={value}
            >
              {ORDER_STATUS_LABEL[value]}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    </div>
  );
}
