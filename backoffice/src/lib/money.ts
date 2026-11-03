const MINOR_DIGITS = 2;

export function minorToDecimalString(amountMinor: number): string {
  if (!Number.isSafeInteger(amountMinor)) {
    throw new RangeError(`Not an integer minor amount: ${amountMinor}`);
  }
  const negative = amountMinor < 0;
  const digits = Math.abs(amountMinor)
    .toString()
    .padStart(MINOR_DIGITS + 1, '0');
  const major = digits.slice(0, -MINOR_DIGITS);
  const minor = digits.slice(-MINOR_DIGITS);
  return `${negative ? '-' : ''}${major}.${minor}`;
}

export function formatMoney(amountMinor: number, currency: string): string {
  const formatter = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency,
    minimumFractionDigits: MINOR_DIGITS,
    maximumFractionDigits: MINOR_DIGITS
  });
  return formatter.format(
    minorToDecimalString(amountMinor) as Intl.StringNumericLiteral
  );
}

const MAJOR_INPUT = /^(\d{1,12})(?:[.,](\d{1,2}))?$/;

export function parseMajorToMinor(input: string): number | null {
  const match = MAJOR_INPUT.exec(input.trim());
  if (!match) {
    return null;
  }
  const major = match[1] ?? '0';
  const minor = (match[2] ?? '').padEnd(MINOR_DIGITS, '0');
  return (
    Number.parseInt(major, 10) * 10 ** MINOR_DIGITS + Number.parseInt(minor, 10)
  );
}
