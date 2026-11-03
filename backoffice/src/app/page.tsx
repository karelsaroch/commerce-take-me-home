import { Checkout } from '@/components/checkout/checkout';
import { ServiceError } from '@/components/service-error';
import {
  fetchCoupons,
  fetchProductDiscounts,
  fetchProducts
} from '@/lib/api/capi';
import { searchCustomers } from '@/lib/api/ims';
import { isActive } from '@/lib/product-discount';
import type { Metadata } from 'next';
import { connection } from 'next/server';

export const metadata: Metadata = { title: 'Checkout tester' };

const COUPON_LIMIT = 50;
const CUSTOMER_LIMIT = 20;

export default async function CheckoutPage() {
  await connection();
  const [products, discounts, coupons, customers] = await Promise.all([
    fetchProducts(),
    fetchProductDiscounts(),
    fetchCoupons(1, COUPON_LIMIT),
    searchCustomers('', CUSTOMER_LIMIT)
  ]);
  const now = new Date();
  const discounted = discounts.ok
    ? discounts.data
        .filter((discount) => isActive(discount, now))
        .map((discount) => discount.productId)
    : [];
  return (
    <div className='space-y-6'>
      <h1 className='text-2xl font-semibold'>Checkout tester</h1>
      {discounts.ok ? null : (
        <ServiceError
          title='Product discounts unavailable, badges are missing'
          {...discounts}
        />
      )}
      {coupons.ok ? null : (
        <ServiceError
          title='Coupons unavailable, type the code by hand'
          {...coupons}
        />
      )}
      {customers.ok ? null : (
        <ServiceError
          title='Customers unavailable, type the customer id by hand'
          {...customers}
        />
      )}
      {products.ok ? (
        <Checkout
          products={products.data}
          discountedProductIds={discounted}
          coupons={coupons.ok ? coupons.data.items : []}
          customers={customers}
        />
      ) : (
        <ServiceError
          title='Products unavailable'
          {...products}
        />
      )}
    </div>
  );
}
