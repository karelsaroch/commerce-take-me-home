import { formatMoney } from '@/lib/money';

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
