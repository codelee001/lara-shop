import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm, router } from "@inertiajs/react";
import { useState } from "react";

interface User { id: number; name: string; email: string; balance: string; frozen_balance: string; is_banned: boolean; created_at: string; }

function BalanceModal({ user, onClose }: { user: User; onClose: () => void }) {
    const { data, setData, post, processing } = useForm({ amount: "", description: "" });
    function submit(e: React.FormEvent) {
        e.preventDefault();
        post(`/admin/users/${user.id}/adjust-balance`, { onSuccess: onClose });
    }
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-sm">
                <div className="flex items-center justify-between p-4 border-b">
                    <h2 className="font-semibold">调整余额 - {user.name}</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
                </div>
                <div className="p-4">
                    <p className="text-sm text-gray-500 mb-3">当前余额：<span className="font-bold text-green-600">¥{user.balance}</span></p>
                    <form onSubmit={submit} className="space-y-3">
                        <div><label className="block text-sm font-medium text-gray-700 mb-1">调整金额（正数增加，负数减少）</label><input type="number" step="0.01" value={data.amount} onChange={e => setData("amount", e.target.value)} placeholder="如：10.00 或 -5.00" className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required /></div>
                        <div><label className="block text-sm font-medium text-gray-700 mb-1">调整原因</label><input type="text" value={data.description} onChange={e => setData("description", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required /></div>
                        <div className="flex gap-2">
                            <button type="submit" disabled={processing} className="flex-1 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 disabled:bg-gray-300">{processing ? "保存中..." : "确认调整"}</button>
                            <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md">取消</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    );
}

export default function AdminUsers({ users }: { users: { data: User[] } }) {
    const [balanceUser, setBalanceUser] = useState<User | null>(null);
    function toggleBan(user: User) {
        if (confirm(user.is_banned ? `确定解封 ${user.name}？` : `确定封禁 ${user.name}？`)) {
            router.patch(`/admin/users/${user.id}`, { is_banned: !user.is_banned });
        }
    }
    return (
        <AdminLayout>
            <Head title="用户管理" />
            <div className="p-6">
                <h1 className="text-xl font-bold mb-4">用户管理</h1>
                <div className="bg-white rounded-lg shadow-sm overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-gray-600"><tr><th className="px-4 py-3 text-left">用户名</th><th className="px-4 py-3 text-left">邮箱</th><th className="px-4 py-3 text-left">余额</th><th className="px-4 py-3 text-left">冻结</th><th className="px-4 py-3 text-left">状态</th><th className="px-4 py-3 text-left">操作</th></tr></thead>
                        <tbody className="divide-y divide-gray-100">
                            {users.data.map(u => (
                                <tr key={u.id} className="hover:bg-gray-50">
                                    <td className="px-4 py-3 font-medium">{u.name}</td>
                                    <td className="px-4 py-3 text-gray-500">{u.email}</td>
                                    <td className="px-4 py-3 text-green-600 font-medium">¥{u.balance}</td>
                                    <td className="px-4 py-3 text-yellow-600">¥{u.frozen_balance}</td>
                                    <td className="px-4 py-3"><span className={u.is_banned ? "text-red-500" : "text-green-600"}>{u.is_banned ? "已封禁" : "正常"}</span></td>
                                    <td className="px-4 py-3 flex gap-2">
                                        <button onClick={() => setBalanceUser(u)} className="text-blue-600 hover:underline text-xs">调整余额</button>
                                        <button onClick={() => toggleBan(u)} className={`hover:underline text-xs ${u.is_banned ? "text-green-600" : "text-red-500"}`}>{u.is_banned ? "解封" : "封禁"}</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {users.data.length === 0 && <div className="p-8 text-center text-gray-500">暂无用户</div>}
                </div>
            </div>
            {balanceUser && <BalanceModal user={balanceUser} onClose={() => setBalanceUser(null)} />}
        </AdminLayout>
    );
}
