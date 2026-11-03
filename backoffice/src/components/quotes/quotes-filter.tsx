'use client';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePathname, useRouter } from 'next/navigation';
import { type FormEvent, useState } from 'react';

export function QuotesFilter({ customerId }: { customerId?: string }) {
  const router = useRouter();
  const pathname = usePathname();
  const [value, setValue] = useState(customerId ?? '');

  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const id = value.trim();
    router.push(
      id ? `${pathname}?customerId=${encodeURIComponent(id)}` : pathname
    );
  }

  return (
    <form
      onSubmit={onSubmit}
      className='flex flex-col gap-2 sm:flex-row'
    >
      <Input
        aria-label='Customer id'
        placeholder='Customer id, for example cus_001'
        value={value}
        maxLength={64}
        autoComplete='off'
        onChange={(event) => setValue(event.target.value)}
        className='sm:w-72'
      />
      <Button
        type='submit'
        variant='outline'
      >
        Filter
      </Button>
    </form>
  );
}
