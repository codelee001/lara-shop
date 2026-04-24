import { Head, Link, useForm } from "@inertiajs/react";
export default function TicketCreate() {
    const { data, setData, post, processing, errors } = useForm({ order_id: "", subject: "", content: "" });
    return (
        <>
            <Head title="提交工单" />
            <div className="min-h-screen bg-gray-50">
                <header className="bg-white shadow-sm"><div className="mx-auto max-w-2xl px-4 py-4"><Link href="/tickets" className="text-gray-500 text-sm">← 我的工单</Link></div></header>
                <main className="mx-auto max-w-2xl px-4 py-6">
                    <div className="bg-white rounded-lg p-6 shadow-sm">
                        <h1 className="text-lg font-semibold text-gray-900 mb-4">提交工单</h1>
                        <form onSubmit={(e) => { e.preventDefault(); post("/tickets"); }} className="space-y-4">
                            <div><label className="block text-sm font-medium text-gray-700 mb-1">关联订单ID</label><input type="number" value={data.order_id} onChange={(e) => setData("order_id", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.order_id && <p className="text-red-500 text-xs mt-1">{errors.order_id}</p>}</div>
                            <div><label className="block text-sm font-medium text-gray-700 mb-1">工单主题</label><input type="text" value={data.subject} onChange={(e) => setData("subject", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.subject && <p className="text-red-500 text-xs mt-1">{errors.subject}</p>}</div>
                            <div><label className="block text-sm font-medium text-gray-700 mb-1">问题描述</label><textarea value={data.content} onChange={(e) => setData("content", e.target.value)} rows={5} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.content && <p className="text-red-500 text-xs mt-1">{errors.content}</p>}</div>
                            <button type="submit" disabled={processing} className="w-full py-2.5 bg-blue-600 text-white rounded-md text-sm font-medium disabled:bg-gray-300">提交工单</button>
                        </form>
                    </div>
                </main>
            </div>
        </>
    );
}
