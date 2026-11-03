import { Badge, type BadgeVariant } from '@/components/ui/badge';
import type { OrderStatus } from '@/lib/api/capi-statuses';

const VARIANT: Record<OrderStatus, BadgeVariant> = {
  placed: 'success',
  cancelled: 'outline'
};

export const ORDER_STATUS_LABEL: Record<OrderStatus, string> = {
  placed: 'Placed',
  cancelled: 'Cancelled'
};

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
  return <Badge variant={VARIANT[status]}>{ORDER_STATUS_LABEL[status]}</Badge>;
}
