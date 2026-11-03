import { formatMoney, minorToDecimalString } from '@/lib/money';

type Discount = {
  kind: 'percent' | 'fixed';
  value: number;
  currency?: string | null;
};

export function describeDiscount({ kind, value, currency }: Discount): string {
  if (kind === 'percent') {
    return `${value} %`;
  }
  return currency ? formatMoney(value, currency) : `${value} (no currency)`;
}

// Compact form for pickers: "15 %", "fixed 10.00 EUR".
export function describeDiscountShort({
  kind,
  value,
  currency
}: Discount): string {
  if (kind === 'percent') {
    return `${value} %`;
  }
  return `fixed ${minorToDecimalString(value)} ${currency ?? '(no currency)'}`;
}

export type Validity = 'active' | 'expired' | 'not_yet_valid';

// Both bounds are inclusive, as in docs/capi-openapi.yaml.
export function validityAt(
  { validFrom, validTo }: { validFrom: string; validTo: string },
  at: Date
): Validity {
  const time = at.getTime();
  if (time < Date.parse(validFrom)) {
    return 'not_yet_valid';
  }
  return time > Date.parse(validTo) ? 'expired' : 'active';
}
