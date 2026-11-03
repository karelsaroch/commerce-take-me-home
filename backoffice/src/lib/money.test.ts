import {
  formatMoney,
  minorToDecimalString,
  parseMajorToMinor
} from '@/lib/money';
import { describe, expect, it } from 'vitest';

describe('minorToDecimalString', () => {
  it.each([
    [0, '0.00'],
    [5, '0.05'],
    [1999, '19.99'],
    [-250, '-2.50'],
    [123456789, '1234567.89']
  ])('%i -> %s', (minor, expected) => {
    expect(minorToDecimalString(minor)).toBe(expected);
  });

  it('rejects non integers', () => {
    expect(() => minorToDecimalString(1.5)).toThrow(RangeError);
  });
});

describe('formatMoney', () => {
  it('formats with the currency', () => {
    expect(formatMoney(1999, 'EUR')).toBe('€19.99');
    expect(formatMoney(1000000, 'CZK')).toMatch(/^CZK\s10,000\.00$/);
  });
});

describe('parseMajorToMinor', () => {
  it.each([
    ['19.99', 1999],
    ['19,9', 1990],
    ['20', 2000],
    [' 0.01 ', 1],
    ['0.1', 10]
  ])('%s -> %i', (input, expected) => {
    expect(parseMajorToMinor(input)).toBe(expected);
  });

  it.each(['', 'abc', '1.234', '-5', '1e3'])('rejects %s', (input) => {
    expect(parseMajorToMinor(input)).toBeNull();
  });
});
