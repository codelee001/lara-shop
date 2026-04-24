import { Head, Link } from "@inertiajs/react";
export default function TicketIndex({ tickets }: { tickets: { data: any[] } }) {
    const statusColor: Record<string, string> = { open: "bg-yellow-100 text-yellow-700", replied: "bg-blue-100 text-blue-700", closed: "bg-gray-100 text-gray-500" };
    return (
        <>
            <Head title="我的工单" />
            <div className="min-h-screen bg-gray-50">
                <header className="bg-white shadow-sm"><div className="mx-auto max-w-3xl px-4 py-4 flex items-center justify-between"><Link href="/" className="text-gray-500 text-sm">← 首页</Link><Link href="/tickets/create" className="px-3 py-1.5 bg-blue-600 text-white text-sm rounded-md">提交工单</Link></div></header>
                <main className="mx-auto max-w-3xl px-4 py-6 space-y-3">
                    {tickets.data.length === 0 ? <div className="bg-white rounded-lg p-8 text-center text-gray-500">暂无工单</div> : tickets.data.map((t: any) => (
                        <Link key={t.id} href={`/tickets/${t.id}`} className="block bg-white rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow">
                            <div className="flex items-start justify-between">
                                <p className="font-medium text-gray-900">{t.subject}</p>
                                <span className={`text-xs px-2 py-0.5 rounded-full ${statusColor[t.status]}`}>{t.status_label}</span>
                            </div>
                            {t.order && <p className="text-xs text-gray-400 mt-1 font-mono">订单：{t.order.order_no}</p>}
                            <p className="text-xs text-gray-400 mt-1">{new Date(t.created_at).toLocaleString("zh-CN")}</p>
                        </Link>
                    ))}
                </main>
            </div>
        </>
    );
}
