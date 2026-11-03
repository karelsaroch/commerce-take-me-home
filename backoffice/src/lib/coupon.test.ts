import { describeDiscountShort, validityAt } from '@/lib/coupon';
import { describe, expect, it } from 'vitest';

const window = {
  validFrom: '2026-01-01T00:00:00Z',
  validTo: '2026-01-31T23:59:59Z'
};

describe('validityAt', () => {
  it.each([
    ['2025-12-31T23:59:59Z', 'not_yet_valid'],
    ['2026-01-01T00:00:00Z', 'active'],
    ['2026-01-31T23:59:59Z', 'active'],
    ['2026-02-01T00:00:00Z', 'expired']
  ])('at %s -> %s', (at, expected) => {
    expect(validityAt(window, new Date(at))).toBe(expected);
  });
});

describe('describeDiscountShort', () => {
  it.each([
    [{ kind: 'percent', value: 15, currency: null }, '15 %'],
    [{ kind: 'fixed', value: 1000, currency: 'EUR' }, 'fixed 10.00 EUR'],
    [{ kind: 'fixed', value: 5, currency: null }, 'fixed 0.05 (no currency)']
  ] as const)('%o -> %s', (discount, expected) => {
    expect(describeDiscountShort(discount)).toBe(expected);
  });
});
