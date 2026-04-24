import { Head, Link, useForm } from "@inertiajs/react";

interface Props {
    withdrawal_requests: { data: any[] };
    balance: string;
    frozen_balance: string;
}

export default function Withdraw({ withdrawal_requests, balance, frozen_balance }: Props) {
    const { data, setData, post, processing, errors } = useForm({ amount: "", account_info: "" });
    return (
        <>
            <Head title="提现申请" />
            <div className="min-h-screen bg-gray-50">
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-2xl px-4 py-4 flex items-center gap-3">
                        <Link href="/" className="text-gray-500 text-sm">← 首页</Link>
                    </div>
                </header>
                <main className="mx-auto max-w-2xl px-4 py-6 space-y-4">
                    <div className="bg-white rounded-lg p-4 shadow-sm grid grid-cols-2 gap-4">
                        <div className="text-center"><p className="text-xs text-gray-500">可用余额</p><p className="text-xl font-bold text-green-600">¥{balance}</p></div>
                        <div className="text-center"><p className="text-xs text-gray-500">冻结余额</p><p className="text-xl font-bold text-yellow-500">¥{frozen_balance}</p></div>
                    </div>
                    <div className="bg-white rounded-lg p-6 shadow-sm">
                        <h2 className="font-semibold text-gray-800 mb-4">申请提现</h2>
                        <form onSubmit={(e) => { e.preventDefault(); post("/user/withdraw"); }} className="space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">提现金额</label>
                                <input type="number" step="0.01" min="0.01" value={data.amount} onChange={(e) => setData("amount", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />
                                {errors.amount && <p className="text-red-500 text-xs mt-1">{errors.amount}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">收款账户信息</label>
                                <textarea value={data.account_info} onChange={(e) => setData("account_info", e.target.value)} rows={3} placeholder="请填写收款方式和账号，如：支付宝 138xxxx1234" className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />
                            </div>
                            <button type="submit" disabled={processing} className="w-full py-2.5 bg-blue-600 text-white rounded-md text-sm font-medium disabled:bg-gray-300">提交申请</button>
                        </form>
                    </div>
                </main>
            </div>
        </>
    );
}
