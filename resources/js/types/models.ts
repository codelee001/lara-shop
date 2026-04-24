// 归梦商城 - 后端模型对应的 TypeScript 类型定义

export interface Station {
    id: number;
    name: string;
    theme: string;
    seo_config: {
        title: string;
        keywords: string;
        description: string;
    } | null;
}

export interface Category {
    id: number;
    name: string;
    sort_order: number;
    active_products_count?: number;
}

export interface ProductParam {
    name: string;
    label: string;
    placeholder: string;
    rules: string[];
    required: boolean;
}

export interface Product {
    id: number;
    name: string;
    description: string | null;
    base_price: string;
    station_price: string; // 经 PriceTemplate 计算后的分站价格
    min_quantity: number;
    max_quantity: number;
    product_type: ProductType;
    is_active: boolean;
    params_config: ProductParam[];
    sort_order: number;
    available_card_key_count?: number; // 卡密库存数量
    category?: Pick<Category, 'id' | 'name'>;
}

export interface Order {
    id: number;
    order_no: string;
    status: OrderStatus;
    payment_method: PaymentMethod | null;
    quantity: number;
    unit_price: string;
    total_amount: string;
    delivery_content: string | null;
    contact: string | null;
    fail_reason: string | null;
    paid_at: string | null;
    completed_at: string | null;
    created_at: string;
    product: Pick<Product, 'id' | 'name' | 'product_type'>;
}

export interface Ticket {
    id: number;
    subject: string;
    status: TicketStatus;
    created_at: string;
    order: Pick<Order, 'id' | 'order_no'>;
    replies?: TicketReply[];
}

export interface TicketReply {
    id: number;
    content: string;
    is_admin: boolean;
    created_at: string;
    user?: { id: number; name: string } | null;
}

export interface BalanceLog {
    id: number;
    amount: string;
    balance_after: string;
    type: BalanceLogType;
    description: string | null;
    created_at: string;
}

export interface WithdrawalRequest {
    id: number;
    amount: string;
    status: WithdrawalStatus;
    account_info: string;
    reject_reason: string | null;
    created_at: string;
    reviewed_at: string | null;
}

export interface Promotion {
    id: number;
    reward_amount: string;
    created_at: string;
    referee?: { id: number; name: string };
    order?: Pick<Order, 'id' | 'order_no' | 'total_amount'>;
}

export interface Article {
    id: number;
    title: string;
    slug: string;
    content: string | null;
    category: string | null;
    seo_keywords: string | null;
    seo_description: string | null;
    is_published: boolean;
    published_at: string | null;
}

export interface ApiSupplier {
    id: number;
    name: string;
    api_url: string;
    timeout_seconds: number;
    max_retries: number;
    fail_count: number;
    fail_threshold: number;
    is_active: boolean;
}

export interface PriceTemplate {
    id: number;
    name: string;
    mode: PriceMode;
    multiplier: string;
    is_default: boolean;
}

export interface Plugin {
    id: number;
    name: string;
    class_name: string;
    is_active: boolean;
    config: Record<string, unknown> | null;
}

// ─── 枚举类型 ────────────────────────────────────────────────────────────────

export type OrderStatus =
    | 'pending'
    | 'processing'
    | 'completed'
    | 'failed'
    | 'refunded'
    | 'cancelled';

export type ProductType = 'self_operated' | 'api_connected' | 'card_key';

export type PaymentMethod = 'alipay' | 'wechat' | 'qq' | 'balance' | 'third_party';

export type CardKeyStatus = 'unused' | 'used' | 'voided';

export type TicketStatus = 'open' | 'replied' | 'closed';

export type PriceMode = 'multiplier' | 'fixed';

export type BalanceLogType =
    | 'recharge'
    | 'consume'
    | 'refund'
    | 'checkin'
    | 'promotion'
    | 'withdrawal'
    | 'manual_adjust';

export type WithdrawalStatus = 'pending' | 'approved' | 'rejected';

// ─── 标签映射（用于展示） ─────────────────────────────────────────────────────

export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
    pending:    '待处理',
    processing: '处理中',
    completed:  '已完成',
    failed:     '失败',
    refunded:   '已退款',
    cancelled:  '已取消',
};

export const PAYMENT_METHOD_LABELS: Record<PaymentMethod, string> = {
    alipay:      '支付宝',
    wechat:      '微信支付',
    qq:          'QQ 支付',
    balance:     '余额支付',
    third_party: '第三方聚合支付',
};

export const BALANCE_LOG_TYPE_LABELS: Record<BalanceLogType, string> = {
    recharge:      '充值',
    consume:       '消费',
    refund:        '退款',
    checkin:       '签到奖励',
    promotion:     '推广奖励',
    withdrawal:    '提现',
    manual_adjust: '人工调整',
};
