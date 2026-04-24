interface Props { label: string; value: string | number; icon?: string; colorClass?: string; }
export default function StatsCard({ label, value, icon = "📊", colorClass = "border-blue-500" }: Props) {
    return (
        <div className={`bg-white rounded-lg p-6 shadow-sm border-l-4 ${colorClass}`}>
            <div className="flex items-center justify-between">
                <div><p className="text-sm text-gray-500">{label}</p><p className="text-2xl font-bold text-gray-900 mt-1">{value}</p></div>
                <span className="text-3xl opacity-80">{icon}</span>
            </div>
        </div>
    );
}
