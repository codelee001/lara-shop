import { Head, Link } from '@inertiajs/react';
import OrderStatusBadge from '@/components/front/OrderStatusBadge';
import { type OrderStatus } from '@/types/models';

interface OrderSummary {
    id: number;
    order_no: string;
    status: OrderStatus;
    status_label: string;
    total_amount: string;
}

interface Props {
    order_no: string;
    trade_no: string;
    order: OrderSummary | null;
}

export default function PaymentResult({ order_no, order }: Props) {
    const isSuccess = order?.status === 'processing' || order?.status === 'completed';

    return (
        <>
            <Head title="支付结果" />
            <div className="min-h-screen bg-gray-50 flex items-center justify-center p-4">
                <div className="bg-white rounded-lg shadow-sm w-full max-w-md p-8 text-center">
                    <div className="text-5xl mb-4">{isSuccess ? '✅' : '⏳'}</div>
                    <h1 className="text-xl font-bold text-gray-900 mb-2">
                        {isSuccess ? '支付成功' : '支付处理中'}
                    </h1>
                    <p className="text-sm text-gray-500 mb-6">
                        {isSuccess
                            ? '您的订单已开始处理，请稍候'
                            : '支付结果正在确认中，请稍候片刻'}
                    </p>

                    {order && (
                        <div className="bg-gray-50 rounded-lg p-4 mb-6 text-left space-y-2">
                            <div className="flex justify-between text-sm">
                                <span className="text-gray-500">订单号</span>
                                <span className="font-mono text-gray-900">{order.order_no}</span>
                            </div>
                            <div className="flex justify-between text-sm">
                                <span className="text-gray-500">金额</span>
                                <span className="text-red-500 font-medium">¥{order.total_amount}</span>
                            </div>
                            <div className="flex justify-between text-sm items-center">
                                <span className="text-gray-500">状态</span>
                                <OrderStatusBadge status={order.status} />
                            </div>
                        </div>
                    )}

                    <div className="flex flex-col gap-2">
                        {order && (
                            <Link
                                href={`/orders/${order.id}`}
                                className="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors"
                            >
                                查看订单详情
                            </Link>
                        )}
                        <Link
                            href="/"
                            className="w-full py-2.5 border border-gray-300 hover:border-gray-400 text-gray-700 rounded-lg text-sm transition-colors"
                        >
                            返回首页
                        </Link>
                    </div>
                </div>
            </div>
        </>
    );
}
