'use client';

import { refundOrderAction } from '@/app/orders/[id]/actions';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatMoney, parseMajorToMinor } from '@/lib/money';
import { useRouter } from 'next/navigation';
import { type FormEvent, useRef, useState, useTransition } from 'react';

type Props = {
  orderId: string;
  currency: string;
  refundableMinor: number;
};

type Attempt = { fingerprint: string; requestId: string };

export function RefundDialog({ orderId, currency, refundableMinor }: Props) {
  const router = useRouter();
  const [open, setOpen] = useState(false);
  const [amount, setAmount] = useState('');
  const [reason, setReason] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [lastRequestId, setLastRequestId] = useState<string | null>(null);
  const [pending, startTransition] = useTransition();
  const attempt = useRef<Attempt | null>(null);

  function reset() {
    attempt.current = null;
    setAmount('');
    setReason('');
    setError(null);
    setLastRequestId(null);
  }

  function requestIdFor(fingerprint: string): string {
    if (attempt.current?.fingerprint !== fingerprint) {
      attempt.current = { fingerprint, requestId: crypto.randomUUID() };
    }
    return attempt.current.requestId;
  }

  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const amountMinor = parseMajorToMinor(amount);
    const trimmedReason = reason.trim();
    if (amountMinor === null || amountMinor <= 0) {
      setError('Enter a positive amount with at most two decimals.');
      return;
    }
    if (amountMinor > refundableMinor) {
      setError(
        `At most ${formatMoney(refundableMinor, currency)} can be refunded.`
      );
      return;
    }
    if (!trimmedReason) {
      setError('A reason is required.');
      return;
    }
    const requestId = requestIdFor(`${amountMinor}|${trimmedReason}`);
    setLastRequestId(requestId);
    setError(null);
    startTransition(async () => {
      const result = await refundOrderAction(
        orderId,
        { amountMinor, reason: trimmedReason },
        requestId
      );
      if (result.ok) {
        setOpen(false);
        reset();
        router.refresh();
        return;
      }
      setError(`${result.code}: ${result.message}`);
    });
  }

  return (
    <Dialog
      open={open}
      onOpenChange={(next) => {
        setOpen(next);
        if (!next) {
          reset();
        }
      }}
    >
      <DialogTrigger asChild>
        <Button
          variant='destructive'
          disabled={refundableMinor <= 0}
        >
          Refund
        </Button>
      </DialogTrigger>
      <DialogContent>
        <form
          onSubmit={onSubmit}
          className='grid gap-4'
        >
          <DialogHeader>
            <DialogTitle>Refund order</DialogTitle>
            <DialogDescription>
              Up to {formatMoney(refundableMinor, currency)} is refundable.
            </DialogDescription>
          </DialogHeader>
          <div className='grid gap-2'>
            <Label htmlFor='refund-amount'>Amount ({currency})</Label>
            <Input
              id='refund-amount'
              inputMode='decimal'
              autoComplete='off'
              placeholder='0.00'
              value={amount}
              onChange={(event) => setAmount(event.target.value)}
            />
          </div>
          <div className='grid gap-2'>
            <Label htmlFor='refund-reason'>Reason</Label>
            <Textarea
              id='refund-reason'
              maxLength={255}
              value={reason}
              onChange={(event) => setReason(event.target.value)}
            />
          </div>
          {error ? (
            <p
              role='alert'
              className='text-sm text-destructive'
            >
              {error}
            </p>
          ) : null}
          {lastRequestId ? (
            <p className='font-mono text-xs text-muted-foreground'>
              X-Request-Id {lastRequestId}
            </p>
          ) : null}
          <DialogFooter>
            <Button
              type='submit'
              variant='destructive'
              disabled={pending}
            >
              {pending
                ? 'Refunding'
                : error && lastRequestId
                  ? 'Retry'
                  : 'Refund'}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}
