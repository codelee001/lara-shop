import { type OrderStatus, ORDER_STATUS_LABELS } from '@/types/models';

interface Props {
    status: OrderStatus;
    className?: string;
}

const STATUS_STYLES: Record<OrderStatus, string> = {
    pending:    'bg-yellow-100 text-yellow-700',
    processing: 'bg-blue-100 text-blue-700',
    completed:  'bg-green-100 text-green-700',
    failed:     'bg-red-100 text-red-700',
    refunded:   'bg-gray-100 text-gray-600',
    cancelled:  'bg-gray-100 text-gray-500',
};

export default function OrderStatusBadge({ status, className = '' }: Props) {
    return (
        <span
            className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${STATUS_STYLES[status]} ${className}`}
        >
            {ORDER_STATUS_LABELS[status]}
        </span>
    );
}
