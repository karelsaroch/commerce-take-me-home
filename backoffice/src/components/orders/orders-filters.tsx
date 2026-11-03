'use client';

import { OrderStatus } from '@/api/bff/model';
import { ORDER_STATUS_LABEL } from '@/components/order-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import { usePathname, useRouter } from 'next/navigation';
import { type FormEvent, useState } from 'react';

const ALL = 'all';

type Props = { status: OrderStatus | undefined; search: string };

export function OrdersFilters({ status, search }: Props) {
  const router = useRouter();
  const pathname = usePathname();
  const [term, setTerm] = useState(search);

  function navigate(next: { status?: string; search?: string }) {
    const query = new URLSearchParams();
    const nextStatus = next.status ?? status;
    const nextSearch = (next.search ?? term).trim();
    if (nextStatus && nextStatus !== ALL) {
      query.set('status', nextStatus);
    }
    if (nextSearch) {
      query.set('search', nextSearch);
    }
    const qs = query.toString();
    router.push(qs ? `${pathname}?${qs}` : pathname);
  }

  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    navigate({ search: term });
  }

  return (
    <form
      onSubmit={onSubmit}
      className='flex flex-col gap-2 sm:flex-row'
    >
      <Select
        value={status ?? ALL}
        onValueChange={(value) => navigate({ status: value })}
      >
        <SelectTrigger
          className='sm:w-52'
          aria-label='Status'
        >
          <SelectValue />
        </SelectTrigger>
        <SelectContent>
          <SelectItem value={ALL}>All statuses</SelectItem>
          {Object.values(OrderStatus).map((value) => (
            <SelectItem
              key={value}
              value={value}
            >
              {ORDER_STATUS_LABEL[value]}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
      <Input
        type='search'
        value={term}
        onChange={(event) => setTerm(event.target.value)}
        placeholder='Order id, customer name or email'
        maxLength={100}
        className='sm:max-w-sm'
      />
      <Button type='submit'>Search</Button>
    </form>
  );
}
