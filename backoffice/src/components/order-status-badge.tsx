import type { OrderStatus } from '@/api/bff/model';
import { Badge, type BadgeVariant } from '@/components/ui/badge';

const VARIANT: Record<OrderStatus, BadgeVariant> = {
  pending: 'secondary',
  paid: 'success',
  partially_refunded: 'warning',
  refunded: 'outline',
  failed: 'destructive'
};

export const ORDER_STATUS_LABEL: Record<OrderStatus, string> = {
  pending: 'Pending',
  paid: 'Paid',
  partially_refunded: 'Partially refunded',
  refunded: 'Refunded',
  failed: 'Failed'
};

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
  return <Badge variant={VARIANT[status]}>{ORDER_STATUS_LABEL[status]}</Badge>;
}
