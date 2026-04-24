import { Head, Link } from "@inertiajs/react";
import { type BalanceLogType, BALANCE_LOG_TYPE_LABELS } from "@/types/models";

interface Log {
    id: number; amount: string; balance_after: string;
    type: BalanceLogType; type_label: string; description: string | null; created_at: string;
}
interface Props { logs: { data: Log[] }; balance: string; }

export default function UserBalance({ logs, balance }: Props) {
    return (
        <>
            <Head title="余额记录" />
            <div className="min-h-screen bg-gray-50">
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-3xl px-4 py-4 flex items-center gap-3">
                        <Link href="/" className="text-gray-500 hover:text-gray-700 text-sm">← 首页</Link>
                        <span className="text-gray-300">/</span>
                        <span className="text-sm font-medium text-gray-700">余额记录</span>
                    </div>
                </header>
                <main className="mx-auto max-w-3xl px-4 py-6">
                    <div className="bg-white rounded-lg p-4 mb-4 flex items-center justify-between shadow-sm">
                        <span className="text-gray-600">当前余额</span>
                        <span className="text-2xl font-bold text-green-600">¥{balance}</span>
                    </div>
                    <div className="space-y-2">
                        {logs.data.map((log) => (
                            <div key={log.id} className="bg-white rounded-lg p-4 shadow-sm flex items-center justify-between">
                                <div>
                                    <p className="text-sm font-medium text-gray-800">{log.type_label}</p>
                                    {log.description && <p className="text-xs text-gray-400 mt-0.5">{log.description}</p>}
                                    <p className="text-xs text-gray-400">{new Date(log.created_at).toLocaleString("zh-CN")}</p>
                                </div>
                                <div className="text-right">
                                    <p className={`font-bold ${parseFloat(log.amount) >= 0 ? "text-green-600" : "text-red-500"}`}>
                                        {parseFloat(log.amount) >= 0 ? "+" : ""}{log.amount}
                                    </p>
                                    <p className="text-xs text-gray-400">余额 ¥{log.balance_after}</p>
                                </div>
                            </div>
                        ))}
                    </div>
                </main>
            </div>
        </>
    );
}
