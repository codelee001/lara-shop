import { Head } from "@inertiajs/react";
interface Article { id: number; title: string; content: string | null; seo_keywords: string | null; seo_description: string | null; published_at: string | null; }
export default function ArticleShow({ article }: { article: Article }) {
    return (
        <>
            <Head title={article.title}>
                {article.seo_keywords && <meta name="keywords" content={article.seo_keywords} />}
                {article.seo_description && <meta name="description" content={article.seo_description} />}
            </Head>
            <div className="min-h-screen bg-gray-50">
                <main className="mx-auto max-w-3xl px-4 py-8">
                    <article className="bg-white rounded-lg shadow-sm p-8">
                        <h1 className="text-2xl font-bold text-gray-900 mb-4">{article.title}</h1>
                        {article.published_at && <p className="text-sm text-gray-400 mb-6">{new Date(article.published_at).toLocaleDateString("zh-CN")}</p>}
                        <div className="prose prose-gray max-w-none" dangerouslySetInnerHTML={{ __html: article.content ?? "" }} />
                    </article>
                </main>
            </div>
        </>
    );
}
