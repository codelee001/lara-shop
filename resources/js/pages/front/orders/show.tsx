import { Head, Link } from '@inertiajs/react';
import OrderStatusBadge from '@/components/front/OrderStatusBadge';
import { type Order, PAYMENT_METHOD_LABELS } from '@/types/models';

interface Props {
    order: Order & {
        status_label: string;
    };
}

export default function OrderShow({ order }: Props) {
    return (
        <>
            <Head title={`订单 ${order.order_no}`} />
            <div className="min-h-screen bg-gray-50">
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-2xl px-4 py-4 flex items-center gap-3">
                        <Link href="/user/orders" className="text-gray-500 hover:text-gray-700 text-sm">
                            ← 我的订单
                        </Link>
                    </div>
                </header>

                <main className="mx-auto max-w-2xl px-4 py-8 space-y-4">
                    {/* 订单状态卡片 */}
                    <div className="bg-white rounded-lg shadow-sm p-6">
                        <div className="flex items-center justify-between mb-4">
                            <h1 className="text-lg font-semibold text-gray-900">订单详情</h1>
                            <OrderStatusBadge status={order.status} />
                        </div>

                        <dl className="space-y-3 text-sm">
                            <div className="flex justify-between">
                                <dt className="text-gray-500">订单号</dt>
                                <dd className="font-mono text-gray-900">{order.order_no}</dd>
                            </div>
                            <div className="flex justify-between">
                                <dt className="text-gray-500">商品名称</dt>
                                <dd className="text-gray-900">{order.product.name}</dd>
                            </div>
                            <div className="flex justify-between">
                                <dt className="text-gray-500">购买数量</dt>
                                <dd className="text-gray-900">{order.quantity}</dd>
                            </div>
                            <div className="flex justify-between">
                                <dt className="text-gray-500">单价</dt>
                                <dd className="text-gray-900">¥{order.unit_price}</dd>
                            </div>
                            <div className="flex justify-between font-medium">
                                <dt className="text-gray-700">总金额</dt>
                                <dd className="text-red-500 text-base">¥{order.total_amount}</dd>
                            </div>
                            {order.payment_method && (
                                <div className="flex justify-between">
                                    <dt className="text-gray-500">支付方式</dt>
                                    <dd className="text-gray-900">
                                        {PAYMENT_METHOD_LABELS[order.payment_method]}
                                    </dd>
                                </div>
                            )}
                            <div className="flex justify-between">
                                <dt className="text-gray-500">下单时间</dt>
                                <dd className="text-gray-900">
                                    {new Date(order.created_at).toLocaleString('zh-CN')}
                                </dd>
                            </div>
                            {order.paid_at && (
                                <div className="flex justify-between">
                                    <dt className="text-gray-500">支付时间</dt>
                                    <dd className="text-gray-900">
                                        {new Date(order.paid_at).toLocaleString('zh-CN')}
                                    </dd>
                                </div>
                            )}
                        </dl>
                    </div>

                    {/* 发货内容（卡密） */}
                    {order.delivery_content && (
                        <div className="bg-white rounded-lg shadow-sm p-6">
                            <h2 className="text-base font-semibold text-gray-900 mb-3">发货内容</h2>
                            <pre className="bg-gray-50 rounded p-3 text-sm font-mono whitespace-pre-wrap break-all text-gray-800">
                                {order.delivery_content}
                            </pre>
                        </div>
                    )}

                    {/* 失败原因 */}
                    {order.fail_reason && (
                        <div className="bg-red-50 rounded-lg p-4 border border-red-200">
                            <p className="text-sm text-red-700">
                                <span className="font-medium">失败原因：</span>
                                {order.fail_reason}
                            </p>
                        </div>
                    )}

                    {/* 工单入口 */}
                    <div className="text-center">
                        <Link
                            href={`/tickets/create?order_id=${order.id}`}
                            className="text-sm text-blue-600 hover:underline"
                        >
                            遇到问题？提交工单
                        </Link>
                    </div>
                </main>
            </div>
        </>
    );
}
