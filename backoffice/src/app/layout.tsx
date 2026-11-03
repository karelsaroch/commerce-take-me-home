import './globals.css';
import { HealthBanner } from '@/components/health-banner';
import { Nav } from '@/components/nav';
import type { Metadata } from 'next';
import type { ReactNode } from 'react';

export const metadata: Metadata = {
  title: 'Commerce Backoffice',
  description:
    'Sample checkout, orders, quote audit and coupons over capi and the price service'
};

export default function RootLayout({ children }: { children: ReactNode }) {
  return (
    <html lang='en'>
      <body className='min-h-screen font-sans'>
        <HealthBanner />
        <Nav />
        <main className='mx-auto w-full max-w-7xl px-4 py-6 sm:px-6'>
          {children}
        </main>
      </body>
    </html>
  );
}
