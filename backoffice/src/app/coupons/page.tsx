import { CouponsTable } from '@/components/coupons/coupons-table';
import { Pagination } from '@/components/pagination';
import { ServiceError } from '@/components/service-error';
import { fetchCoupons } from '@/lib/api/capi';
import { type SearchParams, parsePage, single } from '@/lib/search-params';

const PAGE_SIZE = 20;

export default async function CouponsPage({
  searchParams
}: {
  searchParams: SearchParams;
}) {
  const params = await searchParams;
  const page = parsePage(single(params.page));
  const result = await fetchCoupons(page, PAGE_SIZE);

  return (
    <div className='space-y-4'>
      <h1 className='text-2xl font-semibold'>Coupons</h1>
      {result.ok ? (
        <>
          <CouponsTable rows={result.data.items} />
          <Pagination
            page={result.data.page}
            limit={result.data.limit}
            total={result.data.total}
          />
        </>
      ) : (
        <ServiceError
          title='Coupons unavailable'
          {...result}
        />
      )}
    </div>
  );
}
