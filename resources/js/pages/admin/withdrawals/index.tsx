import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm } from "@inertiajs/react";
import { useState } from "react";

interface Withdrawal { id: number; amount: string; status: string; status_label: string; account_info: string; created_at: string; user: { id: number; name: string } | null; }

function ReviewModal({ withdrawal, onClose }: { withdrawal: Withdrawal; onClose: () => void }) {
    const { data, setData, patch, processing } = useForm({ action: "approve", reject_reason: "" });
    function submit(e: React.FormEvent) {
        e.preventDefault();
        patch(`/admin/withdrawals/${withdrawal.id}`, { onSuccess: onClose });
    }
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-sm">
                <div className="flex items-center justify-between p-4 border-b">
                    <h2 className="font-semibold">审核提现申请</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
                </div>
                <div className="p-4">
                    <div className="bg-gray-50 rounded-lg p-3 mb-4 text-sm space-y-1">
                        <p><span className="text-gray-500">用户：</span>{withdrawal.user?.name}</p>
                        <p><span className="text-gray-500">金额：</span><span className="text-red-500 font-bold">¥{withdrawal.amount}</span></p>
                        <p><span className="text-gray-500">账户：</span>{withdrawal.account_info}</p>
                    </div>
                    <form onSubmit={submit} className="space-y-3">
                        <div className="flex gap-3">
                            <label className="flex items-center gap-2 text-sm cursor-pointer"><input type="radio" value="approve" checked={data.action === "approve"} onChange={() => setData("action", "approve")} />通过</label>
                            <label className="flex items-center gap-2 text-sm cursor-pointer"><input type="radio" value="reject" checked={data.action === "reject"} onChange={() => setData("action", "reject")} />拒绝</label>
                        </div>
                        {data.action === "reject" && <div><label className="block text-sm font-medium text-gray-700 mb-1">拒绝原因</label><textarea value={data.reject_reason} onChange={e => setData("reject_reason", e.target.value)} rows={2} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required /></div>}
                        <div className="flex gap-2">
                            <button type="submit" disabled={processing} className={`flex-1 py-2 text-white text-sm rounded-md disabled:bg-gray-300 ${data.action === "approve" ? "bg-green-600 hover:bg-green-700" : "bg-red-600 hover:bg-red-700"}`}>{processing ? "处理中..." : data.action === "approve" ? "确认通过" : "确认拒绝"}</button>
                            <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md">取消</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    );
}

export default function AdminWithdrawals({ requests }: { requests: { data: Withdrawal[] } }) {
    const [reviewItem, setReviewItem] = useState<Withdrawal | null>(null);
    const statusColor: Record<string, string> = { pending: "bg-yellow-100 text-yellow-700", approved: "bg-green-100 text-green-700", rejected: "bg-red-100 text-red-700" };
    return (
        <AdminLayout>
            <Head title="提现审核" />
            <div className="p-6">
                <h1 className="text-xl font-bold mb-4">提现审核</h1>
                <div className="space-y-3">
                    {requests.data.map(r => (
                        <div key={r.id} className="bg-white rounded-lg p-4 shadow-sm flex items-center justify-between">
                            <div>
                                <div className="flex items-center gap-2">
                                    <p className="font-medium">{r.user?.name}</p>
                                    <span className={`text-xs px-2 py-0.5 rounded-full ${statusColor[r.status]}`}>{r.status_label}</span>
                                </div>
                                <p className="text-lg font-bold text-red-500 mt-0.5">¥{r.amount}</p>
                                <p className="text-xs text-gray-400 mt-0.5">{r.account_info}</p>
                                <p className="text-xs text-gray-400">{new Date(r.created_at).toLocaleString("zh-CN")}</p>
                            </div>
                            {r.status === "pending" && (
                                <button onClick={() => setReviewItem(r)} className="px-3 py-1.5 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">审核</button>
                            )}
                        </div>
                    ))}
                    {requests.data.length === 0 && <div className="bg-white rounded-lg p-8 text-center text-gray-500">暂无提现申请</div>}
                </div>
            </div>
            {reviewItem && <ReviewModal withdrawal={reviewItem} onClose={() => setReviewItem(null)} />}
        </AdminLayout>
    );
}
