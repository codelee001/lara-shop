import AdminLayout from "@/layouts/admin/admin-layout";
import { Head, useForm, router } from "@inertiajs/react";
import { useState } from "react";

interface Article { id: number; title: string; slug: string; is_published: boolean; published_at: string | null; created_at: string; }

function Modal({ title, onClose, children }: any) {
    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 overflow-y-auto">
            <div className="bg-white rounded-lg shadow-xl w-full max-w-2xl my-4">
                <div className="flex items-center justify-between p-4 border-b">
                    <h2 className="font-semibold">{title}</h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
                </div>
                <div className="p-4">{children}</div>
            </div>
        </div>
    );
}

function ArticleForm({ article, onClose }: { article?: Article; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        title: article?.title ?? "",
        content: "",
        category: "",
        seo_keywords: "",
        seo_description: "",
        is_published: article?.is_published ?? false,
    });
    function submit(e: React.FormEvent) {
        e.preventDefault();
        if (article) put(`/admin/articles/${article.id}`, { onSuccess: onClose });
        else post("/admin/articles", { onSuccess: onClose });
    }
    return (
        <form onSubmit={submit} className="space-y-3">
            <div><label className="block text-sm font-medium text-gray-700 mb-1">文章标题 *</label><input type="text" value={data.title} onChange={e => setData("title", e.target.value)} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" required />{errors.title && <p className="text-red-500 text-xs mt-1">{errors.title}</p>}</div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">文章内容</label><textarea value={data.content} onChange={e => setData("content", e.target.value)} rows={8} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">分类</label><input type="text" value={data.category} onChange={e => setData("category", e.target.value)} placeholder="如：公告、教程" className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">SEO 关键词</label><input type="text" value={data.seo_keywords} onChange={e => setData("seo_keywords", e.target.value)} placeholder="关键词1,关键词2" className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
            <div><label className="block text-sm font-medium text-gray-700 mb-1">SEO 描述</label><textarea value={data.seo_description} onChange={e => setData("seo_description", e.target.value)} rows={2} className="w-full border border-gray-300 rounded-md px-3 py-2 text-sm" /></div>
            <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={data.is_published} onChange={e => setData("is_published", e.target.checked)} className="rounded" />立即发布</label>
            <div className="flex gap-2 pt-2">
                <button type="submit" disabled={processing} className="flex-1 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 disabled:bg-gray-300">{processing ? "保存中..." : "保存"}</button>
                <button type="button" onClick={onClose} className="flex-1 py-2 border border-gray-300 text-gray-700 text-sm rounded-md">取消</button>
            </div>
        </form>
    );
}

export default function AdminArticles({ articles }: { articles: { data: Article[] } }) {
    const [modal, setModal] = useState<"create" | Article | null>(null);
    function deleteArticle(id: number) {
        if (confirm("确定删除此文章？删除后原URL将返回410。")) router.delete(`/admin/articles/${id}`);
    }
    return (
        <AdminLayout>
            <Head title="文章管理" />
            <div className="p-6">
                <div className="flex items-center justify-between mb-4">
                    <h1 className="text-xl font-bold">文章管理</h1>
                    <button onClick={() => setModal("create")} className="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">+ 新建文章</button>
                </div>
                <div className="bg-white rounded-lg shadow-sm overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-gray-600"><tr><th className="px-4 py-3 text-left">标题</th><th className="px-4 py-3 text-left">Slug</th><th className="px-4 py-3 text-left">状态</th><th className="px-4 py-3 text-left">发布时间</th><th className="px-4 py-3 text-left">操作</th></tr></thead>
                        <tbody className="divide-y divide-gray-100">
                            {articles.data.map(a => (
                                <tr key={a.id} className="hover:bg-gray-50">
                                    <td className="px-4 py-3 font-medium">{a.title}</td>
                                    <td className="px-4 py-3 font-mono text-xs text-gray-500">{a.slug}</td>
                                    <td className="px-4 py-3"><span className={a.is_published ? "text-green-600" : "text-gray-400"}>{a.is_published ? "已发布" : "草稿"}</span></td>
                                    <td className="px-4 py-3 text-gray-400">{a.published_at ? new Date(a.published_at).toLocaleDateString("zh-CN") : "-"}</td>
                                    <td className="px-4 py-3 flex gap-2">
                                        <button onClick={() => setModal(a)} className="text-blue-600 hover:underline text-xs">编辑</button>
                                        <button onClick={() => deleteArticle(a.id)} className="text-red-500 hover:underline text-xs">删除</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {articles.data.length === 0 && <div className="p-8 text-center text-gray-500">暂无文章</div>}
                </div>
            </div>
            {modal && <Modal title={modal === "create" ? "新建文章" : "编辑文章"} onClose={() => setModal(null)}><ArticleForm article={modal === "create" ? undefined : modal as Article} onClose={() => setModal(null)} /></Modal>}
        </AdminLayout>
    );
}
