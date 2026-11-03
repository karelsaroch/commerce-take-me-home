import { isActive } from '@/lib/product-discount';
import { describe, expect, it } from 'vitest';

const window = {
  validFrom: '2026-01-01T00:00:00Z',
  validTo: '2026-01-31T23:59:59Z'
};

describe('isActive', () => {
  it.each([
    ['2026-01-01T00:00:00Z', true],
    ['2026-01-15T12:00:00Z', true],
    ['2026-01-31T23:59:59Z', true],
    ['2025-12-31T23:59:59Z', false],
    ['2026-02-01T00:00:00Z', false]
  ])('at %s -> %s', (at, expected) => {
    expect(isActive(window, new Date(at))).toBe(expected);
  });
});
