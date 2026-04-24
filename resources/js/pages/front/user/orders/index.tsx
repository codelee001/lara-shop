import { Head, Link } from "@inertiajs/react";
import OrderStatusBadge from "@/components/front/OrderStatusBadge";
import { type OrderStatus } from "@/types/models";

interface Order {
    id: number;
    order_no: string;
    status: OrderStatus;
    status_label: string;
    total_amount: string;
    quantity: number;
    created_at: string;
    product: { id: number | null; name: string };
}

interface Props {
    orders: { data: Order[]; links: unknown[] };
    current_status: string | null;
    status_options: { value: string; label: string }[];
}

export default function UserOrders({ orders, current_status, status_options }: Props) {
    return (
        <>
            <Head title="我的订单" />
            <div className="min-h-screen bg-gray-50">
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-3xl px-4 py-4 flex items-center gap-3">
                        <Link href="/" className="text-gray-500 hover:text-gray-700 text-sm">← 首页</Link>
                        <span className="text-gray-300">/</span>
                        <span className="text-sm text-gray-700 font-medium">我的订单</span>
                    </div>
                </header>
                <main className="mx-auto max-w-3xl px-4 py-6">
                    <div className="flex gap-2 mb-4 flex-wrap">
                        <Link href="/user/orders" className={`px-3 py-1.5 text-sm rounded-full border transition-colors ${!current_status ? "bg-blue-600 text-white border-blue-600" : "border-gray-300 text-gray-600 hover:border-gray-400"}`}>全部</Link>
                        {status_options.map((opt) => (
                            <Link key={opt.value} href={`/user/orders?status=${opt.value}`} className={`px-3 py-1.5 text-sm rounded-full border transition-colors ${current_status === opt.value ? "bg-blue-600 text-white border-blue-600" : "border-gray-300 text-gray-600 hover:border-gray-400"}`}>{opt.label}</Link>
                        ))}
                    </div>
                    <div className="space-y-3">
                        {orders.data.length === 0 ? (
                            <div className="bg-white rounded-lg p-8 text-center text-gray-500">暂无订单</div>
                        ) : orders.data.map((order) => (
                            <Link key={order.id} href={`/orders/${order.id}`} className="block bg-white rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow">
                                <div className="flex items-start justify-between">
                                    <div>
                                        <p className="font-medium text-gray-900">{order.product.name}</p>
                                        <p className="text-xs text-gray-400 mt-1 font-mono">{order.order_no}</p>
                                    </div>
                                    <OrderStatusBadge status={order.status} />
                                </div>
                                <div className="flex items-center justify-between mt-3 text-sm">
                                    <span className="text-gray-500">x{order.quantity}</span>
                                    <span className="font-bold text-red-500">¥{order.total_amount}</span>
                                </div>
                            </Link>
                        ))}
                    </div>
                </main>
            </div>
        </>
    );
}
