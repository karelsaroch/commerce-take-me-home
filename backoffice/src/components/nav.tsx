import Link from 'next/link';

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
          <Link
            href='/'
            className='hover:text-foreground'
          >
            Dashboard
          </Link>
          <Link
            href='/orders'
            className='hover:text-foreground'
          >
            Orders
          </Link>
        </nav>
      </div>
    </header>
  );
}
