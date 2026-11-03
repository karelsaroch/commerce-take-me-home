import { OrderStatus } from '@/api/bff/model';
import { BffError } from '@/components/bff-error';
import { OrdersFilters } from '@/components/orders/orders-filters';
import { OrdersPagination } from '@/components/orders/orders-pagination';
import { OrdersTable } from '@/components/orders/orders-table';
import { fetchOrders } from '@/lib/api/bff';

const PAGE_SIZE = 20;

type SearchParams = Promise<Record<string, string | string[] | undefined>>;

function single(value: string | string[] | undefined): string | undefined {
  return Array.isArray(value) ? value[0] : value;
}

function parseStatus(value: string | undefined): OrderStatus | undefined {
  return Object.values(OrderStatus).find((status) => status === value);
}

function parsePage(value: string | undefined): number {
  const page = Number.parseInt(value ?? '', 10);
  return Number.isInteger(page) && page > 0 ? page : 1;
}

export default async function OrdersPage({
  searchParams
}: {
  searchParams: SearchParams;
}) {
  const params = await searchParams;
  const status = parseStatus(single(params.status));
  const search = single(params.search)?.trim() || undefined;
  const page = parsePage(single(params.page));

  const result = await fetchOrders({ status, search, page, limit: PAGE_SIZE });

  return (
    <div className='space-y-4'>
      <h1 className='text-2xl font-semibold'>Orders</h1>
      <OrdersFilters
        status={status}
        search={search ?? ''}
      />
      {result.ok ? (
        <>
          <OrdersTable rows={result.data.items} />
          <OrdersPagination
            page={result.data.page}
            limit={result.data.limit}
            total={result.data.total}
          />
        </>
      ) : (
        <BffError
          title='Orders unavailable'
          {...result}
        />
      )}
    </div>
  );
}
