import { Head, Link } from "@inertiajs/react";

interface Props {
    promotions: { data: any[] };
    total_reward: string;
    referral_link: string;
    referral_count: number;
}

export default function Promotions({ promotions, total_reward, referral_link, referral_count }: Props) {
    function copyLink() { navigator.clipboard.writeText(referral_link); }
    return (
        <>
            <Head title="推广记录" />
            <div className="min-h-screen bg-gray-50">
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-3xl px-4 py-4 flex items-center gap-3">
                        <Link href="/" className="text-gray-500 text-sm">← 首页</Link>
                        <span className="text-gray-300">/</span>
                        <span className="text-sm font-medium">推广记录</span>
                    </div>
                </header>
                <main className="mx-auto max-w-3xl px-4 py-6 space-y-4">
                    <div className="bg-white rounded-lg p-4 shadow-sm grid grid-cols-2 gap-4">
                        <div className="text-center"><p className="text-xs text-gray-500">累计奖励</p><p className="text-xl font-bold text-green-600">¥{total_reward}</p></div>
                        <div className="text-center"><p className="text-xs text-gray-500">推广人数</p><p className="text-xl font-bold text-blue-600">{referral_count}</p></div>
                    </div>
                    <div className="bg-white rounded-lg p-4 shadow-sm">
                        <p className="text-sm font-medium text-gray-700 mb-2">我的推广链接</p>
                        <div className="flex gap-2">
                            <input readOnly value={referral_link} className="flex-1 border border-gray-300 rounded-md px-3 py-2 text-sm bg-gray-50 text-gray-600" />
                            <button onClick={copyLink} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">复制</button>
                        </div>
                    </div>
                    <div className="space-y-2">
                        {promotions.data.map((p: any) => (
                            <div key={p.id} className="bg-white rounded-lg p-4 shadow-sm flex items-center justify-between">
                                <div>
                                    <p className="text-sm text-gray-800">{p.referee?.name ?? "匿名用户"} 下单</p>
                                    {p.order && <p className="text-xs text-gray-400 font-mono">{p.order.order_no}</p>}
                                    <p className="text-xs text-gray-400">{new Date(p.created_at).toLocaleString("zh-CN")}</p>
                                </div>
                                <p className="font-bold text-green-600">+¥{p.reward_amount}</p>
                            </div>
                        ))}
                    </div>
                </main>
            </div>
        </>
    );
}
