'use client';

import { Badge, type BadgeVariant } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Command,
  CommandEmpty,
  CommandGroup,
  CommandInput,
  CommandItem,
  CommandList
} from '@/components/ui/command';
import {
  Popover,
  PopoverContent,
  PopoverTrigger
} from '@/components/ui/popover';
import type { Coupon, Product } from '@/lib/api/capi';
import { type Validity, describeDiscountShort, validityAt } from '@/lib/coupon';
import { formatMoney } from '@/lib/money';
import { ChevronsUpDownIcon, XIcon } from 'lucide-react';
import { useState } from 'react';

const VALIDITY: Record<Validity, { label: string; variant: BadgeVariant }> = {
  active: { label: 'active', variant: 'success' },
  expired: { label: 'expired', variant: 'destructive' },
  not_yet_valid: { label: 'not yet valid', variant: 'secondary' }
};

type Props = {
  id: string;
  coupons: Coupon[];
  products: Product[];
  productId: string;
  value: string;
  onChange: (code: string) => void;
};

export function CouponPicker({
  id,
  coupons,
  products,
  productId,
  value,
  onChange
}: Props) {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState('');
  const [now, setNow] = useState<Date | null>(null);

  function onOpenChange(next: boolean) {
    if (next) {
      setNow(new Date());
      setQuery(value);
    }
    setOpen(next);
  }

  function choose(code: string) {
    onChange(code);
    setOpen(false);
  }

  const productName = (pid: string) =>
    products.find((product) => product.id === pid)?.name ?? pid;
  const typed = query.trim();
  const freeText = typed !== '' && !coupons.some((c) => c.code === typed);
  const known = coupons.find((coupon) => coupon.code === value);

  return (
    <div className='flex gap-2'>
      <Popover
        open={open}
        onOpenChange={onOpenChange}
      >
        <PopoverTrigger asChild>
          <Button
            id={id}
            type='button'
            variant='outline'
            role='combobox'
            aria-expanded={open}
            className='min-w-0 flex-1 justify-between font-normal'
          >
            {value ? (
              <span className='flex min-w-0 items-center gap-2'>
                <span className='font-mono'>{value}</span>
                <span className='truncate text-xs text-muted-foreground'>
                  {known ? describeDiscountShort(known) : 'not in capi'}
                </span>
              </span>
            ) : (
              <span className='text-muted-foreground'>No coupon</span>
            )}
            <ChevronsUpDownIcon className='size-4 shrink-0 opacity-50' />
          </Button>
        </PopoverTrigger>
        <PopoverContent className='w-(--radix-popover-trigger-width) min-w-96'>
          <Command>
            <CommandInput
              value={query}
              onValueChange={setQuery}
              maxLength={64}
              placeholder='Search or type a code'
            />
            <CommandList>
              {freeText ? null : (
                <CommandEmpty>No coupon matches.</CommandEmpty>
              )}
              {freeText ? (
                <CommandGroup forceMount>
                  <CommandItem
                    forceMount
                    value={`free:${typed}`}
                    onSelect={() => choose(typed)}
                  >
                    Use <span className='font-mono'>{typed}</span> as code
                  </CommandItem>
                </CommandGroup>
              ) : null}
              <CommandGroup heading='capi coupons'>
                {coupons.map((coupon) => {
                  const validity = now
                    ? VALIDITY[validityAt(coupon, now)]
                    : null;
                  const wrongProduct =
                    coupon.productIds.length > 0 &&
                    !coupon.productIds.includes(productId);
                  return (
                    <CommandItem
                      key={coupon.code}
                      value={coupon.code}
                      onSelect={() => choose(coupon.code)}
                      className='flex-col items-start gap-1'
                    >
                      <span className='flex w-full items-center gap-2'>
                        <span className='font-mono'>{coupon.code}</span>
                        <span className='text-xs text-muted-foreground'>
                          {describeDiscountShort(coupon)}
                        </span>
                        {validity ? (
                          <Badge
                            variant={validity.variant}
                            className='ml-auto'
                          >
                            {validity.label}
                          </Badge>
                        ) : null}
                      </span>
                      <span className='flex flex-wrap gap-x-3 text-xs text-muted-foreground'>
                        {coupon.productIds.length > 0 ? (
                          <span className={wrongProduct ? 'text-warning' : ''}>
                            only {coupon.productIds.map(productName).join(', ')}
                          </span>
                        ) : (
                          <span>any product</span>
                        )}
                        {coupon.minOrderMinor != null && coupon.currency ? (
                          <span>
                            min order{' '}
                            {formatMoney(coupon.minOrderMinor, coupon.currency)}
                          </span>
                        ) : null}
                      </span>
                    </CommandItem>
                  );
                })}
              </CommandGroup>
            </CommandList>
          </Command>
        </PopoverContent>
      </Popover>
      {value ? (
        <Button
          type='button'
          variant='ghost'
          size='icon'
          aria-label='Clear coupon'
          onClick={() => onChange('')}
        >
          <XIcon className='size-4' />
        </Button>
      ) : null}
    </div>
  );
}
