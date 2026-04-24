import AdminLayout from "@/layouts/admin/admin-layout";
import { Head } from "@inertiajs/react";

interface Stats { today_orders: number; today_revenue: string; total_users: number; open_tickets: number; }
interface Props { stats: Stats; is_super_admin: boolean; }

function StatCard({ label, value, icon, color }: { label: string; value: string | number; icon: string; color: string }) {
    return (
        <div className={`bg-white rounded-lg p-6 shadow-sm border-l-4 ${color}`}>
            <div className="flex items-center justify-between">
                <div><p className="text-sm text-gray-500">{label}</p><p className="text-2xl font-bold text-gray-900 mt-1">{value}</p></div>
                <span className="text-3xl">{icon}</span>
            </div>
        </div>
    );
}

export default function AdminDashboard({ stats }: Props) {
    return (
        <AdminLayout>
            <Head title="管理后台" />
            <div className="p-6">
                <h1 className="text-xl font-bold text-gray-900 mb-6">控制台</h1>
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <StatCard label="今日订单" value={stats.today_orders} icon="📦" color="border-blue-500" />
                    <StatCard label="今日收入" value={`¥${stats.today_revenue}`} icon="💰" color="border-green-500" />
                    <StatCard label="总用户数" value={stats.total_users} icon="👥" color="border-purple-500" />
                    <StatCard label="待处理工单" value={stats.open_tickets} icon="🎫" color="border-yellow-500" />
                </div>
            </div>
        </AdminLayout>
    );
}
