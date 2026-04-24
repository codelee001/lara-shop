import { Link, usePage } from "@inertiajs/react";
import { type ReactNode } from "react";

const NAV_ITEMS = [
    { href: "/admin", label: "控制台", icon: "📊" },
    { href: "/admin/orders", label: "订单管理", icon: "📦" },
    { href: "/admin/users", label: "用户管理", icon: "👥" },
    { href: "/admin/withdrawals", label: "提现审核", icon: "💰" },
    { href: "/admin/tickets", label: "工单管理", icon: "🎫" },
    { href: "/admin/price-templates", label: "价格模板", icon: "💲" },
    { href: "/admin/card-keys", label: "卡密管理", icon: "🔑" },
    { href: "/admin/articles", label: "文章管理", icon: "📝" },
];

const SUPER_ADMIN_ITEMS = [
    { href: "/admin/stations", label: "分站管理", icon: "🏢" },
    { href: "/admin/products", label: "商品管理", icon: "🛍️" },
    { href: "/admin/categories", label: "分类管理", icon: "📂" },
    { href: "/admin/api-suppliers", label: "API供应商", icon: "🔌" },
    { href: "/admin/plugins", label: "插件管理", icon: "🧩" },
];

export default function AdminLayout({ children }: { children: ReactNode }) {
    const { props } = usePage<{ auth: { user: { is_super_admin: boolean; name: string } } }>();
    const isSuperAdmin = props.auth?.user?.is_super_admin;
    const currentPath = window.location.pathname;
    const allItems = isSuperAdmin ? [...NAV_ITEMS, ...SUPER_ADMIN_ITEMS] : NAV_ITEMS;
    return (
        <div className="flex min-h-screen bg-gray-100">
            <aside className="w-56 bg-gray-900 text-white flex flex-col">
                <div className="p-4 border-b border-gray-700"><Link href="/admin" className="text-lg font-bold text-white">归梦商城</Link><p className="text-xs text-gray-400 mt-0.5">管理后台</p></div>
                <nav className="flex-1 p-2 space-y-0.5 overflow-y-auto">
                    {allItems.map((item) => (
                        <Link key={item.href} href={item.href} className={`flex items-center gap-2.5 px-3 py-2 rounded-md text-sm transition-colors ${currentPath === item.href ? "bg-blue-600 text-white" : "text-gray-300 hover:bg-gray-800 hover:text-white"}`}>
                            <span>{item.icon}</span><span>{item.label}</span>
                        </Link>
                    ))}
                </nav>
                <div className="p-3 border-t border-gray-700 text-xs text-gray-400">
                    <p>{props.auth?.user?.name}</p>
                    <Link href="/logout" method="post" as="button" className="text-gray-500 hover:text-white mt-1">退出登录</Link>
                </div>
            </aside>
            <main className="flex-1 overflow-auto">{children}</main>
        </div>
    );
}
