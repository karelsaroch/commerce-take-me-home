import { Checkout } from '@/components/checkout/checkout';
import { ServiceError } from '@/components/service-error';
import { fetchProductDiscounts, fetchProducts } from '@/lib/api/capi';
import { isActive } from '@/lib/product-discount';
import { connection } from 'next/server';

export default async function CheckoutPage() {
  await connection();
  const [products, discounts] = await Promise.all([
    fetchProducts(),
    fetchProductDiscounts()
  ]);
  const now = new Date();
  const discounted = discounts.ok
    ? discounts.data
        .filter((discount) => isActive(discount, now))
        .map((discount) => discount.productId)
    : [];
  return (
    <div className='space-y-6'>
      <h1 className='text-2xl font-semibold'>Sample checkout</h1>
      {discounts.ok ? null : (
        <ServiceError
          title='Product discounts unavailable, badges are missing'
          {...discounts}
        />
      )}
      {products.ok ? (
        <Checkout
          products={products.data}
          discountedProductIds={discounted}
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
