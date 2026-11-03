'use client';

import { searchCustomersAction } from '@/app/actions';
import { Badge } from '@/components/ui/badge';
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
import type { Customer } from '@/lib/api/ims';
import type { ApiResult } from '@/lib/api/result';
import { cn } from '@/lib/utils';
import { CheckIcon, ChevronsUpDownIcon } from 'lucide-react';
import { useRef, useState } from 'react';

const SEARCH_DEBOUNCE_MS = 200;

export type CustomerChoice = { id: string; customer: Customer | null };

type Props = {
  id: string;
  initial: ApiResult<Customer[]>;
  value: CustomerChoice | null;
  onChange: (choice: CustomerChoice) => void;
};

export function CustomerPicker({ id, initial, value, onChange }: Props) {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState('');
  const [result, setResult] = useState(initial);
  const [loading, setLoading] = useState(false);
  const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
  const latest = useRef(0);

  function onQueryChange(next: string) {
    setQuery(next);
    clearTimeout(timer.current);
    const seq = ++latest.current;
    if (next.trim() === '') {
      setLoading(false);
      setResult(initial);
      return;
    }
    setLoading(true);
    timer.current = setTimeout(async () => {
      const found = await searchCustomersAction(next);
      if (seq === latest.current) {
        setResult(found);
        setLoading(false);
      }
    }, SEARCH_DEBOUNCE_MS);
  }

  function choose(choice: CustomerChoice) {
    onChange(choice);
    setOpen(false);
  }

  const customers = result.ok ? result.data : [];
  const typed = query.trim();
  const exact = customers.some((customer) => customer.id === typed);

  return (
    <Popover
      open={open}
      onOpenChange={setOpen}
    >
      <PopoverTrigger asChild>
        <Button
          id={id}
          type='button'
          variant='outline'
          role='combobox'
          aria-expanded={open}
          className='w-full justify-between font-normal'
        >
          {value ? (
            <CustomerLine
              id={value.id}
              customer={value.customer}
            />
          ) : (
            <span className='text-muted-foreground'>Pick a customer</span>
          )}
          <ChevronsUpDownIcon className='size-4 shrink-0 opacity-50' />
        </Button>
      </PopoverTrigger>
      <PopoverContent className='w-(--radix-popover-trigger-width) min-w-80'>
        <Command shouldFilter={false}>
          <CommandInput
            value={query}
            onValueChange={onQueryChange}
            maxLength={64}
            placeholder='Search id or email'
          />
          <CommandList>
            {loading ? null : (
              <CommandEmpty>
                {result.ok ? 'No customer matches.' : result.message}
              </CommandEmpty>
            )}
            {customers.length > 0 ? (
              <CommandGroup heading={loading ? 'Searching' : 'ims customers'}>
                {customers.map((customer) => (
                  <CommandItem
                    key={customer.id}
                    value={customer.id}
                    onSelect={() => choose({ id: customer.id, customer })}
                  >
                    <CheckIcon
                      className={cn(
                        'size-4 shrink-0',
                        value?.id === customer.id ? 'opacity-100' : 'opacity-0'
                      )}
                    />
                    <CustomerLine
                      id={customer.id}
                      customer={customer}
                    />
                  </CommandItem>
                ))}
              </CommandGroup>
            ) : null}
            {typed && !exact ? (
              <CommandGroup>
                <CommandItem
                  value={`free:${typed}`}
                  onSelect={() => choose({ id: typed, customer: null })}
                >
                  Use <span className='font-mono'>{typed}</span> as customer id
                </CommandItem>
              </CommandGroup>
            ) : null}
          </CommandList>
        </Command>
      </PopoverContent>
    </Popover>
  );
}

function CustomerLine({
  id,
  customer
}: {
  id: string;
  customer: Customer | null;
}) {
  return (
    <span className='flex min-w-0 items-center gap-2'>
      <span className='font-mono text-xs'>{id}</span>
      {customer ? (
        <>
          <span className='truncate'>{customer.email}</span>
          <span className='text-xs text-muted-foreground'>
            {customer.country}
          </span>
          {customer.segment === 'vip' ? (
            <Badge variant='warning'>vip</Badge>
          ) : null}
        </>
      ) : (
        <span className='text-xs text-muted-foreground'>not from ims</span>
      )}
    </span>
  );
}
