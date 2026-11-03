'use client';

import { Button } from '@/components/ui/button';
import { ChevronLeftIcon, ChevronRightIcon } from 'lucide-react';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';

type Props = { page: number; limit: number; total: number };

export function OrdersPagination({ page, limit, total }: Props) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const pages = Math.max(1, Math.ceil(total / limit));
  const first = (page - 1) * limit + 1;
  const range =
    first > total
      ? `0 of ${total}`
      : `${first}-${Math.min(page * limit, total)} of ${total}`;

  function goTo(target: number) {
    const query = new URLSearchParams(searchParams.toString());
    query.set('page', String(target));
    router.push(`${pathname}?${query.toString()}`);
  }

  return (
    <div className='flex items-center justify-between text-sm text-muted-foreground'>
      <span>{range}</span>
      <div className='flex items-center gap-2'>
        <Button
          variant='outline'
          size='icon'
          disabled={page <= 1}
          onClick={() => goTo(page - 1)}
          aria-label='Previous page'
        >
          <ChevronLeftIcon />
        </Button>
        <span>
          Page {page} of {pages}
        </span>
        <Button
          variant='outline'
          size='icon'
          disabled={page >= pages}
          onClick={() => goTo(page + 1)}
          aria-label='Next page'
        >
          <ChevronRightIcon />
        </Button>
      </div>
    </div>
  );
}
