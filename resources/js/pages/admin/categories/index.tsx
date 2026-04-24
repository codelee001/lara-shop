import AdminLayout from "@/layouts/admin/admin-layout"; import { Head } from "@inertiajs/react";
export default function AdminCategories({ categories }: any) {
  return (<AdminLayout><Head title="分类管理" /><div className="p-6"><h1 className="text-xl font-bold mb-4">分类管理</h1><div className="space-y-2">{categories.map((c: any) => (<div key={c.id} className="bg-white rounded-lg p-4 shadow-sm flex items-center justify-between"><div><p className="font-medium">{c.name}</p><p className="text-xs text-gray-400">{c.products_count} 个商品 · 排序 {c.sort_order}</p></div><span className={c.is_active ? "text-green-600 text-sm" : "text-gray-400 text-sm"}>{c.is_active ? "启用" : "禁用"}</span></div>))}</div></div></AdminLayout>);
}
