import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm, router } from "@inertiajs/react";
import { useState } from "react";

interface Station { id: number; name: string; domain: string; theme: string; is_active: boolean; created_at: string; }

function Modal({ title, onClose, children }: any) {
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-lg">
                <div className="flex items-center justify-between p-4 border-b">
                    <h2 className="font-semibold text-gray-900">{title}</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
                </div>
                <div className="p-4">{children}</div>
            </div>
        </div>
    );
}

function StationForm({ station, onClose }: { station?: Station; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: station?.name ?? "",
        domain: station?.domain ?? "",
        theme: station?.theme ?? "default",
        is_active: station?.is_active ?? true,
        checkin_reward: "0.02",
        promotion_rate: "0.05",
        enforce_min_price: true,
    });
    function submit(e: React.FormEvent) {
        e.preventDefault();
        if (station) put(`/admin/stations/${station.id}`, { onSuccess: onClose });
        else post("/admin/stations", { onSuccess: onClose });
    }
    return (
        <form onSubmit={submit} className="space-y-3">
            <div><label className="block text-sm font-medium text-gray-700 mb-1">分站名称 *</label><input type="text" value={data.name} onChange={e => setData("name", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.name && <p className="text-red-500 text-xs mt-1">{errors.name}</p>}</div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">绑定域名 *</label><input type="text" value={data.domain} onChange={e => setData("domain", e.target.value)} placeholder="sub.example.com" className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.domain && <p className="text-red-500 text-xs mt-1">{errors.domain}</p>}</div>
            <div className="grid grid-cols-2 gap-3">
                <div><label className="block text-sm font-medium text-gray-700 mb-1">签到奖励(¥)</label><input type="number" step="0.01" value={data.checkin_reward} onChange={e => setData("checkin_reward", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
                <div><label className="block text-sm font-medium text-gray-700 mb-1">推广比例(0-1)</label><input type="number" step="0.01" min="0" max="1" value={data.promotion_rate} onChange={e => setData("promotion_rate", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
            </div>
            <div className="flex gap-4">
                <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={data.is_active} onChange={e => setData("is_active", e.target.checked)} className="rounded" />启用</label>
                <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={data.enforce_min_price} onChange={e => setData("enforce_min_price", e.target.checked)} className="rounded" />强制最低价格</label>
            </div>
            <div className="flex gap-2 pt-2">
                <button type="submit" disabled={processing} className="flex-1 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 disabled:bg-gray-300">{processing ? "保存中..." : "保存"}</button>
                <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md">取消</button>
            </div>
        </form>
    );
}

export default function AdminStations({ stations }: { stations: { data: Station[] } }) {
    const [modal, setModal] = useState<"create" | Station | null>(null);
    function deleteStation(id: number) {
        if (confirm("确定删除此分站？")) router.delete(`/admin/stations/${id}`);
    }
    return (
        <AdminLayout>
            <Head title="分站管理" />
            <div className="p-6">
                <div className="flex items-center justify-between mb-4">
                    <h1 className="text-xl font-bold">分站管理</h1>
                    <button onClick={() => setModal("create")} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">+ 新建分站</button>
                </div>
                <div className="bg-white rounded-lg shadow-sm overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-gray-600"><tr><th className="px-4 py-3 text-left">ID</th><th className="px-4 py-3 text-left">名称</th><th className="px-4 py-3 text-left">域名</th><th className="px-4 py-3 text-left">状态</th><th className="px-4 py-3 text-left">操作</th></tr></thead>
                        <tbody className="divide-y divide-gray-100">
                            {stations.data.map(s => (
                                <tr key={s.id} className="hover:bg-gray-50">
                                    <td className="px-4 py-3 text-gray-500">{s.id}</td>
                                    <td className="px-4 py-3 font-medium">{s.name}</td>
                                    <td className="px-4 py-3 font-mono text-xs text-gray-600">{s.domain}</td>
                                    <td className="px-4 py-3"><span className={s.is_active ? "text-green-600" : "text-red-500"}>{s.is_active ? "启用" : "禁用"}</span></td>
                                    <td className="px-4 py-3 flex gap-2">
                                        <button onClick={() => setModal(s)} className="text-blue-600 hover:underline text-xs">编辑</button>
                                        {s.id !== 1 && <button onClick={() => deleteStation(s.id)} className="text-red-500 hover:underline text-xs">删除</button>}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
            {modal && <Modal title={modal === "create" ? "新建分站" : "编辑分站"} onClose={() => setModal(null)}><StationForm station={modal === "create" ? undefined : modal as Station} onClose={() => setModal(null)} /></Modal>}
        </AdminLayout>
    );
}
