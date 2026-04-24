interface Props { onImport: (productId: number, keys: string) => void; }
export default function CardKeyImportModal({ onImport }: Props) {
    return <div className="text-sm text-gray-500">卡密导入组件（已集成到卡密管理页面）</div>;
}
