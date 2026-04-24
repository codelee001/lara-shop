import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm, router } from "@inertiajs/react";
import { useState } from "react";
import OrderStatusBadge from "@/components/front/OrderStatusBadge";
import { type OrderStatus } from "@/types/models";

interface Order { id: number; order_no: string; status: OrderStatus; status_label: string; total_amount: string; quantity: number; created_at: string; product_name: string; user_name: string; }

function StatusModal({ order, onClose }: { order: Order; onClose: () => void }) {
    const { data, setData, patch, processing } = useForm({ status: order.status });
    const statuses = [
        { value: "pending", label: "待处理" }, { value: "processing", label: "处理中" },
        { value: "completed", label: "已完成" }, { value: "failed", label: "失败" },
        { value: "refunded", label: "已退款" }, { value: "cancelled", label: "已取消" },
    ];
    function submit(e: React.FormEvent) {
        e.preventDefault();
        patch(`/admin/orders/${order.id}/status`, { onSuccess: onClose });
    }
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-sm">
                <div className="flex items-center justify-between p-4 border-b">
                    <h2 className="font-semibold">修改订单状态</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
                </div>
                <div className="p-4">
                    <p className="text-sm text-gray-500 mb-3 font-mono">{order.order_no}</p>
                    <form onSubmit={submit} className="space-y-3">
                        <select value={data.status} onChange={e => setData("status", e.target.value as OrderStatus)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                            {statuses.map(s => <option key={s.value} value={s.value}>{s.label}</option>)}
                        </select>
                        <div className="flex gap-2">
                            <button type="submit" disabled={processing} className="flex-1 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 disabled:bg-gray-300">{processing ? "保存中..." : "保存"}</button>
                            <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md">取消</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    );
}

export default function AdminOrders({ orders, status_options, filters }: any) {
    const [editOrder, setEditOrder] = useState<Order | null>(null);
    const [search, setSearch] = useState(filters?.status ?? "");

    function applyFilter(status: string) {
        setSearch(status);
        router.get("/admin/orders", status ? { status } : {}, { preserveState: true });
    }

    return (
        <AdminLayout>
            <Head title="订单管理" />
            <div className="p-6">
                <div className="flex items-center justify-between mb-4">
                    <h1 className="text-xl font-bold">订单管理</h1>
                    <div className="flex gap-2">
                        <select value={search} onChange={e => applyFilter(e.target.value)} className="border border-gray-300 rounded-md px-3 py-1.5 text-sm">
                            <option value="">全部状态</option>
                            {status_options?.map((s: any) => <option key={s.value} value={s.value}>{s.label}</option>)}
                        </select>
                    </div>
                </div>
                <div className="bg-white rounded-lg shadow-sm overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-gray-600"><tr><th className="px-4 py-3 text-left">订单号</th><th className="px-4 py-3 text-left">商品</th><th className="px-4 py-3 text-left">用户</th><th className="px-4 py-3 text-left">金额</th><th className="px-4 py-3 text-left">状态</th><th className="px-4 py-3 text-left">时间</th><th className="px-4 py-3 text-left">操作</th></tr></thead>
                        <tbody className="divide-y divide-gray-100">
                            {orders.data.map((o: Order) => (
                                <tr key={o.id} className="hover:bg-gray-50">
                                    <td className="px-4 py-3 font-mono text-xs">{o.order_no}</td>
                                    <td className="px-4 py-3 max-w-32 truncate">{o.product_name}</td>
                                    <td className="px-4 py-3 text-gray-500">{o.user_name}</td>
                                    <td className="px-4 py-3 text-red-500 font-medium">¥{o.total_amount}</td>
                                    <td className="px-4 py-3"><OrderStatusBadge status={o.status} /></td>
                                    <td className="px-4 py-3 text-gray-400 text-xs">{new Date(o.created_at).toLocaleDateString("zh-CN")}</td>
                                    <td className="px-4 py-3"><button onClick={() => setEditOrder(o)} className="text-blue-600 hover:underline text-xs">改状态</button></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {orders.data.length === 0 && <div className="p-8 text-center text-gray-500">暂无订单</div>}
                </div>
            </div>
            {editOrder && <StatusModal order={editOrder} onClose={() => setEditOrder(null)} />}
        </AdminLayout>
    );
}
