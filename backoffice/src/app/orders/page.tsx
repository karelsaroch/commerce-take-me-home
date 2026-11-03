import { OrderDrawer } from '@/components/orders/order-drawer';
import { OrdersFilters } from '@/components/orders/orders-filters';
import { OrdersTable } from '@/components/orders/orders-table';
import { Pagination } from '@/components/pagination';
import { ServiceError } from '@/components/service-error';
import {
  ORDER_STATUSES,
  type OrderStatus,
  fetchOrder,
  fetchOrders
} from '@/lib/api/capi';
import { type SearchParams, parsePage, single } from '@/lib/search-params';

const PAGE_SIZE = 20;

function parseStatus(value: string | undefined): OrderStatus | undefined {
  return ORDER_STATUSES.find((status) => status === value);
}

export default async function OrdersPage({
  searchParams
}: {
  searchParams: SearchParams;
}) {
  const params = await searchParams;
  const status = parseStatus(single(params.status));
  const page = parsePage(single(params.page));
  const orderId = single(params.order);
  const [result, detail] = await Promise.all([
    fetchOrders({ status, page, limit: PAGE_SIZE }),
    orderId ? fetchOrder(orderId) : null
  ]);
  return (
    <div className='space-y-4'>
      <h1 className='text-2xl font-semibold'>Orders</h1>
      <OrdersFilters status={status} />
      {result.ok ? (
        <>
          <OrdersTable rows={result.data.items} />
          <Pagination
            page={result.data.page}
            limit={result.data.limit}
            total={result.data.total}
          />
        </>
      ) : (
        <ServiceError
          title='Orders unavailable'
          {...result}
        />
      )}
      {orderId && detail ? (
        <OrderDrawer
          key={orderId}
          orderId={orderId}
          result={detail}
        />
      ) : null}
    </div>
  );
}
