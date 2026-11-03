import { listQuotesQueryCustomerIdMax } from '@/api/price-service/endpoints/quotes.zod';
import { Pagination } from '@/components/pagination';
import { QuotesFilter } from '@/components/quotes/quotes-filter';
import { QuotesTable } from '@/components/quotes/quotes-table';
import { ServiceError } from '@/components/service-error';
import { fetchQuotes } from '@/lib/api/price-service';
import { type SearchParams, parsePage, single } from '@/lib/search-params';

const PAGE_SIZE = 20;

function parseCustomerId(value: string | undefined): string | undefined {
  const id = value?.trim();
  return id && id.length <= listQuotesQueryCustomerIdMax ? id : undefined;
}

export default async function QuotesPage({
  searchParams
}: {
  searchParams: SearchParams;
}) {
  const params = await searchParams;
  const customerId = parseCustomerId(single(params.customerId));
  const page = parsePage(single(params.page));
  const result = await fetchQuotes({ customerId, page, limit: PAGE_SIZE });
  return (
    <div className='space-y-4'>
      <h1 className='text-2xl font-semibold'>Quotes</h1>
      <p className='text-sm text-muted-foreground'>
        Every quote the price service has created, newest first.
      </p>
      <QuotesFilter customerId={customerId} />
      {result.ok ? (
        <>
          <QuotesTable rows={result.data.items} />
          <Pagination
            page={result.data.page}
            limit={result.data.limit}
            total={result.data.total}
          />
        </>
      ) : (
        <ServiceError
          title='Quotes unavailable'
          {...result}
        />
      )}
    </div>
  );
}
