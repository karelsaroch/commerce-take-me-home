import Link from 'next/link';

const LINKS = [
  { href: '/', label: 'Checkout tester' },
  { href: '/orders', label: 'Orders' },
  { href: '/quotes', label: 'Quotes' },
  { href: '/coupons', label: 'Coupons' }
];

export function Nav() {
  return (
    <header className='border-b bg-card'>
      <div className='mx-auto flex h-14 w-full max-w-7xl items-center gap-6 px-4 sm:px-6'>
        <Link
          href='/'
          className='font-semibold'
        >
          Commerce Backoffice
        </Link>
        <nav className='flex gap-4 text-sm text-muted-foreground'>
          {LINKS.map((link) => (
            <Link
              key={link.href}
              href={link.href}
              className='hover:text-foreground'
            >
              {link.label}
            </Link>
          ))}
        </nav>
      </div>
    </header>
  );
}
