import { Head, useForm } from "@inertiajs/react";
import OrderStatusBadge from "@/components/front/OrderStatusBadge";
import { type OrderStatus } from "@/types/models";

interface OrderResult { order_no: string; status: OrderStatus; status_label: string; quantity: number; total_amount: string; created_at: string; delivery_content: string | null; product_name: string; }
interface Props { searched?: boolean; order_no?: string; order?: OrderResult | null; not_found?: boolean; }

export default function OrderQuery({ searched, order_no, order, not_found }: Props) {
    const { data, setData, post, processing } = useForm({ order_no: order_no ?? "" });
    return (
        <>
            <Head title="订单查询" />
            <div className="min-h-screen bg-gray-50 flex flex-col items-center justify-start pt-16 px-4">
                <div className="w-full max-w-md">
                    <h1 className="text-2xl font-bold text-gray-900 text-center mb-6">订单查询</h1>
                    <form onSubmit={(e) => { e.preventDefault(); post("/orders/query"); }} className="bg-white rounded-lg p-6 shadow-sm space-y-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">订单号</label>
                            <input type="text" value={data.order_no} onChange={(e) => setData("order_no", e.target.value)} placeholder="请输入订单号" className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />
                        </div>
                        <button type="submit" disabled={processing} className="w-full py-2.5 bg-blue-600 text-white rounded-md text-sm font-medium disabled:bg-gray-300">查询</button>
                    </form>
                    {searched && not_found && <div className="mt-4 bg-red-50 border border-red-200 rounded-lg p-4 text-center text-red-600 text-sm">订单不存在，请检查订单号是否正确</div>}
                    {searched && order && (
                        <div className="mt-4 bg-white rounded-lg p-6 shadow-sm space-y-3">
                            <div className="flex items-center justify-between"><span className="text-sm text-gray-500">订单状态</span><OrderStatusBadge status={order.status} /></div>
                            <div className="flex justify-between text-sm"><span className="text-gray-500">商品名称</span><span className="text-gray-900">{order.product_name}</span></div>
                            <div className="flex justify-between text-sm"><span className="text-gray-500">购买数量</span><span className="text-gray-900">{order.quantity}</span></div>
                            <div className="flex justify-between text-sm"><span className="text-gray-500">订单金额</span><span className="text-red-500 font-medium">¥{order.total_amount}</span></div>
                            <div className="flex justify-between text-sm"><span className="text-gray-500">下单时间</span><span className="text-gray-900">{new Date(order.created_at).toLocaleString("zh-CN")}</span></div>
                            {order.delivery_content && (<div className="border-t pt-3"><p className="text-sm font-medium text-gray-700 mb-2">发货内容</p><pre className="bg-gray-50 rounded p-3 text-xs font-mono whitespace-pre-wrap break-all">{order.delivery_content}</pre></div>)}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
