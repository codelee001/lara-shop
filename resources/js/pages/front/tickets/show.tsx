import { Head, Link, useForm } from "@inertiajs/react";
interface Reply { id: number; content: string; is_admin: boolean; created_at: string; user: { id: number; name: string } | null; }
interface Ticket { id: number; subject: string; status: string; status_label: string; is_closed: boolean; order: { id: number; order_no: string } | null; replies: Reply[]; }
export default function TicketShow({ ticket }: { ticket: Ticket }) {
    const { data, setData, post, processing, reset } = useForm({ content: "" });
    function submit(e: React.FormEvent) { e.preventDefault(); post(`/tickets/${ticket.id}/replies`, { onSuccess: () => reset() }); }
    return (
        <>
            <Head title={ticket.subject} />
            <div className="min-h-screen bg-gray-50">
                <header className="bg-white shadow-sm"><div className="mx-auto max-w-2xl px-4 py-4 flex items-center gap-3"><Link href="/tickets" className="text-gray-500 text-sm">← 我的工单</Link></div></header>
                <main className="mx-auto max-w-2xl px-4 py-6 space-y-4">
                    <div className="bg-white rounded-lg p-4 shadow-sm">
                        <h1 className="font-semibold text-gray-900">{ticket.subject}</h1>
                        {ticket.order && <p className="text-xs text-gray-400 mt-1 font-mono">订单：{ticket.order.order_no}</p>}
                        <span className="text-xs text-gray-500 mt-1 inline-block">{ticket.status_label}</span>
                    </div>
                    <div className="space-y-3">
                        {ticket.replies.map((r) => (
                            <div key={r.id} className={`rounded-lg p-4 shadow-sm ${r.is_admin ? "bg-blue-50 border border-blue-200" : "bg-white"}`}>
                                <div className="flex items-center gap-2 mb-2"><span className={`text-xs font-medium ${r.is_admin ? "text-blue-700" : "text-gray-700"}`}>{r.is_admin ? "客服" : (r.user?.name ?? "用户")}</span><span className="text-xs text-gray-400">{new Date(r.created_at).toLocaleString("zh-CN")}</span></div>
                                <p className="text-sm text-gray-800 whitespace-pre-wrap">{r.content}</p>
                            </div>
                        ))}
                    </div>
                    {!ticket.is_closed && (
                        <form onSubmit={submit} className="bg-white rounded-lg p-4 shadow-sm space-y-3">
                            <textarea value={data.content} onChange={(e) => setData("content", e.target.value)} rows={4} placeholder="输入回复内容..." className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />
                            <button type="submit" disabled={processing} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md disabled:bg-gray-300">发送回复</button>
                        </form>
                    )}
                </main>
            </div>
        </>
    );
}
