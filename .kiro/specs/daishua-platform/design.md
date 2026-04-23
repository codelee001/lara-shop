# 归梦商城 1.0.0 技术设计文档
## 概述

本文档为归梦商城 1.0.0（原祥云代刷网 v8.94 重构）的技术设计文档，基于已确认的需求文档，描述系统的整体架构、数据库设计、核心模块实现方案及关键算法。

**技术栈**：PHP 8.3 + Laravel 13 + Inertia.js 3.0 + React + TypeScript + MySQL/SQLite + Redis + Pest 4

## 1. 系统架构概览

### 1.1 高层架构图

```mermaid
graph TB
    subgraph Internet["互联网"]
        Browser["用户浏览器"]
        PayGW["第三方支付网关<br/>（易支付等）"]
        ApiSupplier["API 供应商<br/>（代刷 API）"]
    end

    subgraph Server["服务器层"]
        Nginx["Nginx 反向代理<br/>（多域名 → 同一 Laravel 应用）"]
        
        subgraph Laravel["Laravel 13 应用"]
            MW["TenantMiddleware<br/>（Host 头识别分站）"]
            
            subgraph Routes["路由层"]
                FrontRoutes["前台路由<br/>/"]
                AdminRoutes["管理后台路由<br/>/admin"]
                ApiRoutes["API 回调路由<br/>/api/callback"]
            end
            
            subgraph Core["核心模块"]
                OrderSvc["OrderService"]
                PaymentSvc["PaymentService"]
                PriceSvc["PriceService"]
                CardKeySvc["CardKeyService"]
                PluginSvc["PluginManager"]
            end
            
            subgraph Queue["队列层"]
                QueueWorker["Queue Worker"]
                Jobs["Jobs:<br/>ProcessApiOrder<br/>SyncOrderStatus<br/>SendNotification"]
            end
        end
        
        subgraph Storage["存储层"]
            MySQL["MySQL 8.0<br/>（生产）"]
            SQLite["SQLite<br/>（开发）"]
            Redis["Redis<br/>（队列/缓存/Session）"]
        end
    end

    Browser -->|"HTTPS 请求"| Nginx
    Nginx -->|"转发（携带 Host 头）"| MW
    MW --> Routes
    Routes --> Core
    Core --> Storage
    Core --> Queue
    Queue --> Jobs
    Jobs -->|"HTTP API 调用"| ApiSupplier
    Jobs -->|"异步回调"| PayGW
    PayGW -->|"支付回调"| ApiRoutes
```

### 1.2 多租户架构

系统采用**单应用多租户**模式，所有分站共享同一套 Laravel 应用代码和数据库，通过 `TenantMiddleware` 在请求生命周期内识别当前分站，并将分站上下文注入到服务容器中。

```mermaid
sequenceDiagram
    participant Browser
    participant Nginx
    participant TenantMiddleware
    participant StationRepository
    participant Controller

    Browser->>Nginx: GET https://sub1.example.com/products
    Nginx->>TenantMiddleware: 转发请求（Host: sub1.example.com）
    TenantMiddleware->>StationRepository: findByDomain("sub1.example.com")
    StationRepository-->>TenantMiddleware: Station{id:2, name:"分站1"}
    TenantMiddleware->>TenantMiddleware: app()->instance(Station::class, $station)
    TenantMiddleware->>Controller: 继续处理请求
    Controller->>Controller: 使用注入的 Station 上下文过滤数据
```

### 1.3 目录结构规划

```
app/
├── Console/Commands/          # Artisan 命令
├── Enums/                     # PHP 8.3 枚举定义
│   ├── OrderStatus.php
│   ├── ProductType.php
│   ├── PaymentMethod.php
│   ├── CardKeyStatus.php
│   └── TicketStatus.php
├── Events/                    # 领域事件（Hook 系统）
├── Http/
│   ├── Controllers/
│   │   ├── Admin/             # 管理后台控制器
│   │   └── Front/             # 前台控制器
│   ├── Middleware/
│   │   ├── TenantMiddleware.php
│   │   ├── AdminAuthMiddleware.php
│   │   └── HandleInertiaRequests.php
│   └── Requests/              # Form Request 验证
├── Jobs/                      # 队列任务
├── Models/                    # Eloquent 模型
├── Plugins/                   # 插件基础类
├── Repositories/              # 数据访问层
├── Services/                  # 业务逻辑层
└── Support/
    └── Payment/               # 支付渠道适配器

plugins/                       # 用户安装的插件目录
resources/js/
├── pages/
│   ├── front/                 # 前台页面
│   └── admin/                 # 管理后台页面
└── components/
    ├── front/                 # 前台组件
    └── admin/                 # 管理后台组件
```

## 2. 数据库设计

所有表使用 `gm_` 前缀（归梦商城）。

### 2.1 核心实体关系图

```mermaid
erDiagram
    gm_stations {
        bigint id PK
        string name
        string domain UK
        string theme
        boolean is_active
        json seo_config
        json payment_config
        decimal checkin_reward
        decimal promotion_rate
        boolean enforce_min_price
        timestamps created_at
        timestamps updated_at
    }

    gm_users {
        bigint id PK
        bigint station_id FK
        string name
        string email UK
        string password
        decimal balance
        decimal frozen_balance
        bigint referrer_id FK
        string contact
        boolean is_banned
        timestamps email_verified_at
        timestamps created_at
        timestamps updated_at
    }

    gm_categories {
        bigint id PK
        bigint station_id FK
        string name
        int sort_order
        boolean is_active
        timestamps created_at
        timestamps updated_at
    }

    gm_products {
        bigint id PK
        bigint category_id FK
        string name
        text description
        decimal base_price
        int min_quantity
        int max_quantity
        string product_type
        boolean is_active
        bigint api_supplier_id FK
        string supplier_product_id
        json params_config
        timestamps created_at
        timestamps updated_at
    }

    gm_price_templates {
        bigint id PK
        bigint station_id FK
        string name
        string mode
        decimal multiplier
        boolean is_default
        timestamps created_at
        timestamps updated_at
    }

    gm_price_template_items {
        bigint id PK
        bigint template_id FK
        bigint product_id FK
        decimal fixed_price
        timestamps created_at
        timestamps updated_at
    }

    gm_orders {
        bigint id PK
        string order_no UK
        bigint station_id FK
        bigint user_id FK
        bigint product_id FK
        int quantity
        decimal unit_price
        decimal total_amount
        string status
        string payment_method
        string contact
        json params
        text delivery_content
        string supplier_order_id
        text fail_reason
        timestamps paid_at
        timestamps completed_at
        timestamps created_at
        timestamps updated_at
    }

    gm_payments {
        bigint id PK
        bigint order_id FK
        string trade_no
        decimal amount
        string channel
        string status
        json callback_data
        timestamps paid_at
        timestamps created_at
        timestamps updated_at
    }

    gm_balance_logs {
        bigint id PK
        bigint user_id FK
        decimal amount
        decimal balance_after
        string type
        string description
        bigint related_id
        string related_type
        timestamps created_at
    }

    gm_card_keys {
        bigint id PK
        bigint product_id FK
        string card_key UK
        string status
        bigint order_id FK
        timestamps used_at
        timestamps created_at
        timestamps updated_at
    }

    gm_api_suppliers {
        bigint id PK
        string name
        string api_url
        string api_key
        int timeout_seconds
        int max_retries
        int fail_count
        int fail_threshold
        boolean is_active
        timestamps created_at
        timestamps updated_at
    }

    gm_tickets {
        bigint id PK
        bigint station_id FK
        bigint user_id FK
        bigint order_id FK
        string subject
        string status
        timestamps created_at
        timestamps updated_at
    }

    gm_ticket_replies {
        bigint id PK
        bigint ticket_id FK
        bigint user_id FK
        boolean is_admin
        text content
        timestamps created_at
    }

    gm_articles {
        bigint id PK
        bigint station_id FK
        string title
        string slug UK
        text content
        string category
        string seo_keywords
        string seo_description
        boolean is_published
        boolean is_deleted
        timestamps published_at
        timestamps created_at
        timestamps updated_at
    }

    gm_promotions {
        bigint id PK
        bigint referrer_id FK
        bigint referee_id FK
        bigint order_id FK
        decimal reward_amount
        timestamps created_at
    }

    gm_admin_logs {
        bigint id PK
        bigint user_id FK
        string action
        text description
        string ip_address
        json context
        timestamps created_at
    }

    gm_plugins {
        bigint id PK
        string name UK
        string class_name
        boolean is_active
        json config
        timestamps created_at
        timestamps updated_at
    }

    gm_api_logs {
        bigint id PK
        bigint supplier_id FK
        bigint order_id FK
        string method
        string url
        json request_data
        json response_data
        int http_status
        int duration_ms
        timestamps created_at
    }

    gm_withdrawal_requests {
        bigint id PK
        bigint user_id FK
        bigint station_id FK
        decimal amount
        string status
        string account_info
        text reject_reason
        timestamps reviewed_at
        timestamps created_at
        timestamps updated_at
    }

    gm_stations ||--o{ gm_users : "has many"
    gm_stations ||--o{ gm_categories : "has many"
    gm_stations ||--o{ gm_price_templates : "has many"
    gm_stations ||--o{ gm_orders : "has many"
    gm_stations ||--o{ gm_tickets : "has many"
    gm_stations ||--o{ gm_articles : "has many"
    gm_users ||--o{ gm_orders : "places"
    gm_users ||--o{ gm_balance_logs : "has many"
    gm_users ||--o{ gm_tickets : "creates"
    gm_users ||--o{ gm_withdrawal_requests : "requests"
    gm_categories ||--o{ gm_products : "contains"
    gm_products ||--o{ gm_orders : "ordered in"
    gm_products ||--o{ gm_card_keys : "has stock"
    gm_products ||--o{ gm_price_template_items : "priced by"
    gm_price_templates ||--o{ gm_price_template_items : "contains"
    gm_orders ||--o{ gm_payments : "paid via"
    gm_orders ||--o{ gm_card_keys : "receives"
    gm_orders ||--|| gm_tickets : "associated with"
    gm_api_suppliers ||--o{ gm_products : "supplies"
    gm_api_suppliers ||--o{ gm_api_logs : "logged in"
    gm_tickets ||--o{ gm_ticket_replies : "has replies"
    gm_users ||--o{ gm_promotions : "refers"
```

### 2.2 关键字段说明

**gm_orders.status** 枚举值：`pending` | `processing` | `completed` | `failed` | `refunded` | `cancelled`

**gm_orders.payment_method** 枚举值：`alipay` | `wechat` | `qq` | `balance` | `third_party`

**gm_products.product_type** 枚举值：`self_operated` | `api_connected` | `card_key`

**gm_card_keys.status** 枚举值：`unused` | `used` | `voided`

**gm_tickets.status** 枚举值：`open` | `replied` | `closed`

**gm_price_templates.mode** 枚举值：`multiplier` | `fixed`

**gm_balance_logs.type** 枚举值：`recharge` | `consume` | `refund` | `checkin` | `promotion` | `withdrawal` | `manual_adjust`

**gm_withdrawal_requests.status** 枚举值：`pending` | `approved` | `rejected`

## 3. PHP 8.3 枚举定义

### 3.1 OrderStatus 枚举

```php
<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Completed  = 'completed';
    case Failed     = 'failed';
    case Refunded   = 'refunded';
    case Cancelled  = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::Pending    => '待处理',
            self::Processing => '处理中',
            self::Completed  => '已完成',
            self::Failed     => '失败',
            self::Refunded   => '已退款',
            self::Cancelled  => '已取消',
        };
    }

    public function isTerminal(): bool
    {
        return match($this) {
            self::Completed, self::Failed, self::Refunded, self::Cancelled => true,
            default => false,
        };
    }

    public function canRefund(): bool
    {
        return $this === self::Failed;
    }
}
```

### 3.2 ProductType 枚举

```php
<?php

namespace App\Enums;

enum ProductType: string
{
    case SelfOperated  = 'self_operated';
    case ApiConnected  = 'api_connected';
    case CardKey       = 'card_key';

    public function label(): string
    {
        return match($this) {
            self::SelfOperated => '自营',
            self::ApiConnected => 'API 对接',
            self::CardKey      => '卡密发卡',
        };
    }

    public function requiresApiSupplier(): bool
    {
        return $this === self::ApiConnected;
    }

    public function requiresCardKeyStock(): bool
    {
        return $this === self::CardKey;
    }
}
```

### 3.3 PaymentMethod 枚举

```php
<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Alipay     = 'alipay';
    case Wechat     = 'wechat';
    case QQ         = 'qq';
    case Balance    = 'balance';
    case ThirdParty = 'third_party';

    public function label(): string
    {
        return match($this) {
            self::Alipay     => '支付宝',
            self::Wechat     => '微信支付',
            self::QQ         => 'QQ 支付',
            self::Balance    => '余额支付',
            self::ThirdParty => '第三方聚合支付',
        };
    }

    public function isOnlinePayment(): bool
    {
        return $this !== self::Balance;
    }
}
```

### 3.4 其他枚举

```php
<?php

namespace App\Enums;

enum CardKeyStatus: string
{
    case Unused = 'unused';
    case Used   = 'used';
    case Voided = 'voided';
}

enum TicketStatus: string
{
    case Open    = 'open';
    case Replied = 'replied';
    case Closed  = 'closed';
}

enum PriceMode: string
{
    case Multiplier = 'multiplier';
    case Fixed      = 'fixed';
}

enum BalanceLogType: string
{
    case Recharge      = 'recharge';
    case Consume       = 'consume';
    case Refund        = 'refund';
    case Checkin       = 'checkin';
    case Promotion     = 'promotion';
    case Withdrawal    = 'withdrawal';
    case ManualAdjust  = 'manual_adjust';
}

enum WithdrawalStatus: string
{
    case Pending  = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
```

## 4. 核心模块设计

### 4.1 多租户中间件

```php
<?php

namespace App\Http\Middleware;

use App\Models\Station;
use App\Repositories\StationRepository;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TenantMiddleware
{
    public function __construct(
        private readonly StationRepository $stations,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $host    = $request->getHost();
        $station = $this->stations->findByDomain($host);

        if ($station === null) {
            // 未匹配任何分站，路由到主站（station_id = 1）
            $station = $this->stations->findMainStation();
        }

        if (! $station->is_active) {
            return response()->view('maintenance', ['station' => $station], 503);
        }

        // 将分站上下文注入服务容器，全局可用
        app()->instance(Station::class, $station);
        app()->instance('current.station', $station);

        return $next($request);
    }
}
```

### 4.2 Eloquent 模型设计

#### Station 模型

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Station extends Model
{
    protected $table = 'gm_stations';

    protected function casts(): array
    {
        return [
            'is_active'        => 'boolean',
            'seo_config'       => 'array',
            'payment_config'   => 'array',
            'checkin_reward'   => 'decimal:2',
            'promotion_rate'   => 'decimal:4',
            'enforce_min_price'=> 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'station_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'station_id');
    }

    public function priceTemplates(): HasMany
    {
        return $this->hasMany(PriceTemplate::class, 'station_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'station_id');
    }
}
```

#### Order 模型

```php
<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Order extends Model
{
    protected $table = 'gm_orders';

    protected function casts(): array
    {
        return [
            'status'         => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'params'         => 'array',
            'unit_price'     => 'decimal:4',
            'total_amount'   => 'decimal:2',
            'paid_at'        => 'datetime',
            'completed_at'   => 'datetime',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function cardKeys(): HasMany
    {
        return $this->hasMany(CardKey::class, 'order_id');
    }

    public function generateOrderNo(): string
    {
        return date('YmdHis') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }
}
```

### 4.3 服务层设计

#### OrderService

```php
<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Events\AfterOrderCreated;
use App\Events\BeforeOrderSubmit;
use App\Jobs\ProcessApiOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\Station;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

final class OrderService
{
    public function __construct(
        private readonly PriceService   $priceService,
        private readonly CardKeyService $cardKeyService,
        private readonly BalanceService $balanceService,
    ) {}

    /**
     * 创建订单（含参数验证、价格计算、支付处理）
     */
    public function createOrder(
        Station        $station,
        Product        $product,
        int            $quantity,
        array          $params,
        PaymentMethod  $paymentMethod,
        ?User          $user = null,
        ?string        $contact = null,
    ): Order {
        // 触发 beforeOrderSubmit Hook
        $event = new BeforeOrderSubmit($station, $product, $quantity, $params, $user);
        Event::dispatch($event);

        if ($event->isRejected()) {
            throw new \RuntimeException($event->getRejectionReason());
        }

        $unitPrice   = $this->priceService->getStationPrice($station, $product);
        $totalAmount = bcmul((string) $unitPrice, (string) $quantity, 2);

        return DB::transaction(function () use (
            $station, $product, $quantity, $params,
            $paymentMethod, $user, $contact, $unitPrice, $totalAmount
        ) {
            $order = new Order();
            $order->order_no       = $order->generateOrderNo();
            $order->station_id     = $station->id;
            $order->user_id        = $user?->id;
            $order->product_id     = $product->id;
            $order->quantity       = $quantity;
            $order->unit_price     = $unitPrice;
            $order->total_amount   = $totalAmount;
            $order->status         = OrderStatus::Pending;
            $order->payment_method = $paymentMethod;
            $order->params         = $params;
            $order->contact        = $contact ?? $user?->contact;
            $order->save();

            Event::dispatch(new AfterOrderCreated($order));

            return $order;
        });
    }

    /**
     * 订单支付成功后处理
     */
    public function handlePaymentSuccess(Order $order): void
    {
        $order->status  = OrderStatus::Processing;
        $order->paid_at = now();
        $order->save();

        $this->dispatchProcessing($order);
    }

    private function dispatchProcessing(Order $order): void
    {
        match($order->product->product_type) {
            \App\Enums\ProductType::ApiConnected  => ProcessApiOrder::dispatch($order),
            \App\Enums\ProductType::CardKey        => $this->cardKeyService->fulfillOrder($order),
            \App\Enums\ProductType::SelfOperated   => null, // 等待人工处理
        };
    }
}
```

#### PriceService

```php
<?php

namespace App\Services;

use App\Enums\PriceMode;
use App\Models\Product;
use App\Models\Station;
use Illuminate\Support\Facades\Cache;

final class PriceService
{
    /**
     * 获取指定分站的商品售价
     * 优先级：固定价格 > 倍数价格 > 全局基础价格
     */
    public function getStationPrice(Station $station, Product $product): string
    {
        $cacheKey = "station_price:{$station->id}:{$product->id}";

        return Cache::remember($cacheKey, 300, function () use ($station, $product) {
            // 查找固定价格模板项
            $fixedItem = $station->priceTemplates()
                ->where('mode', PriceMode::Fixed)
                ->join('gm_price_template_items', 'gm_price_templates.id', '=', 'gm_price_template_items.template_id')
                ->where('gm_price_template_items.product_id', $product->id)
                ->value('gm_price_template_items.fixed_price');

            if ($fixedItem !== null) {
                return (string) $fixedItem;
            }

            // 查找倍数模板（默认模板）
            $multiplierTemplate = $station->priceTemplates()
                ->where('mode', PriceMode::Multiplier)
                ->where('is_default', true)
                ->first();

            if ($multiplierTemplate !== null) {
                $price = bcmul(
                    (string) $product->base_price,
                    (string) $multiplierTemplate->multiplier,
                    4
                );

                // 若分站配置了最低价格保护
                if ($station->enforce_min_price) {
                    $price = max($price, (string) $product->base_price);
                }

                return $price;
            }

            return (string) $product->base_price;
        });
    }
}
```

#### CardKeyService

```php
<?php

namespace App\Services;

use App\Enums\CardKeyStatus;
use App\Enums\OrderStatus;
use App\Models\CardKey;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

final class CardKeyService
{
    /**
     * 为订单分配卡密（原子操作）
     */
    public function fulfillOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $keys = CardKey::where('product_id', $order->product_id)
                ->where('status', CardKeyStatus::Unused)
                ->lockForUpdate()
                ->limit($order->quantity)
                ->get();

            if ($keys->count() < $order->quantity) {
                $order->status      = OrderStatus::Failed;
                $order->fail_reason = '卡密库存不足';
                $order->save();

                // 触发退款
                app(RefundService::class)->refundOrder($order);
                return;
            }

            $keyContents = $keys->pluck('card_key')->implode("\n");

            CardKey::whereIn('id', $keys->pluck('id'))->update([
                'status'   => CardKeyStatus::Used,
                'order_id' => $order->id,
                'used_at'  => now(),
            ]);

            $order->delivery_content = $keyContents;
            $order->status           = OrderStatus::Completed;
            $order->completed_at     = now();
            $order->save();
        });
    }

    /**
     * 批量导入卡密（跳过重复项）
     */
    public function batchImport(int $productId, array $keys): array
    {
        $existing = CardKey::where('product_id', $productId)
            ->whereIn('card_key', $keys)
            ->pluck('card_key')
            ->toArray();

        $newKeys    = array_diff($keys, $existing);
        $duplicates = count($existing);

        $records = array_map(fn (string $key) => [
            'product_id' => $productId,
            'card_key'   => $key,
            'status'     => CardKeyStatus::Unused->value,
            'created_at' => now(),
            'updated_at' => now(),
        ], $newKeys);

        CardKey::insert($records);

        return [
            'imported'   => count($newKeys),
            'duplicates' => $duplicates,
        ];
    }
}
```

#### BalanceService

```php
<?php

namespace App\Services;

use App\Enums\BalanceLogType;
use App\Models\BalanceLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class BalanceService
{
    /**
     * 调整用户余额（线程安全）
     */
    public function adjust(
        User           $user,
        string         $amount,
        BalanceLogType $type,
        string         $description,
        ?int           $relatedId   = null,
        ?string        $relatedType = null,
    ): void {
        DB::transaction(function () use ($user, $amount, $type, $description, $relatedId, $relatedType) {
            // 悲观锁防止并发余额错误
            $user = User::where('id', $user->id)->lockForUpdate()->first();

            $newBalance = bcadd((string) $user->balance, $amount, 2);

            if (bccomp($newBalance, '0', 2) < 0) {
                throw new \RuntimeException('余额不足');
            }

            $user->balance = $newBalance;
            $user->save();

            BalanceLog::create([
                'user_id'       => $user->id,
                'amount'        => $amount,
                'balance_after' => $newBalance,
                'type'          => $type->value,
                'description'   => $description,
                'related_id'    => $relatedId,
                'related_type'  => $relatedType,
            ]);
        });
    }

    /**
     * 冻结余额（提现申请时）
     */
    public function freeze(User $user, string $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $user = User::where('id', $user->id)->lockForUpdate()->first();

            if (bccomp((string) $user->balance, $amount, 2) < 0) {
                throw new \RuntimeException('余额不足，无法冻结');
            }

            $user->balance        = bcsub((string) $user->balance, $amount, 2);
            $user->frozen_balance = bcadd((string) $user->frozen_balance, $amount, 2);
            $user->save();
        });
    }
}
```

### 4.4 支付系统设计

#### 支付适配器接口

```php
<?php

namespace App\Support\Payment;

interface PaymentAdapterInterface
{
    /**
     * 生成支付跳转链接
     */
    public function buildPaymentUrl(
        string $orderNo,
        string $amount,
        string $subject,
        string $notifyUrl,
        string $returnUrl,
    ): string;

    /**
     * 验证异步回调签名
     */
    public function verifyCallback(array $params): bool;

    /**
     * 解析回调数据，返回标准化结果
     */
    public function parseCallback(array $params): CallbackResult;
}
```

#### 易支付适配器

```php
<?php

namespace App\Support\Payment;

use Illuminate\Support\Facades\Log;

final class EpayAdapter implements PaymentAdapterInterface
{
    public function __construct(
        private readonly string $apiUrl,
        private readonly string $pid,
        private readonly string $key,
    ) {}

    public function buildPaymentUrl(
        string $orderNo,
        string $amount,
        string $subject,
        string $notifyUrl,
        string $returnUrl,
    ): string {
        $params = [
            'pid'        => $this->pid,
            'type'       => 'alipay',
            'out_trade_no' => $orderNo,
            'notify_url' => $notifyUrl,
            'return_url' => $returnUrl,
            'name'       => $subject,
            'money'      => $amount,
        ];

        ksort($params);
        $signStr = http_build_query($params) . $this->key;
        $params['sign']      = md5($signStr);
        $params['sign_type'] = 'MD5';

        return $this->apiUrl . '/submit.php?' . http_build_query($params);
    }

    public function verifyCallback(array $params): bool
    {
        $sign = $params['sign'] ?? '';
        unset($params['sign'], $params['sign_type']);

        ksort($params);
        $signStr      = http_build_query($params) . $this->key;
        $expectedSign = md5($signStr);

        $isValid = hash_equals($expectedSign, $sign);

        if (! $isValid) {
            Log::warning('支付回调签名验证失败', [
                'params'   => $params,
                'expected' => $expectedSign,
                'received' => $sign,
            ]);
        }

        return $isValid;
    }

    public function parseCallback(array $params): CallbackResult
    {
        return new CallbackResult(
            orderNo: $params['out_trade_no'],
            tradeNo: $params['trade_no'],
            amount:  $params['money'],
            status:  $params['trade_status'] === 'TRADE_SUCCESS' ? 'success' : 'failed',
        );
    }
}
```

#### 支付签名验证流程

```mermaid
sequenceDiagram
    participant PayGW as 支付网关
    participant Callback as CallbackController
    participant PaySvc as PaymentService
    participant OrderSvc as OrderService

    PayGW->>Callback: POST /api/callback/epay
    Callback->>PaySvc: verifyCallback(params)
    PaySvc->>PaySvc: ksort(params), md5(query+key)
    alt 签名有效
        PaySvc-->>Callback: true
        Callback->>PaySvc: findOrderByNo(orderNo)
        PaySvc->>PaySvc: 检查幂等性（order.status != pending）
        alt 订单未处理
            PaySvc->>OrderSvc: handlePaymentSuccess(order)
            OrderSvc-->>Callback: 成功
            Callback-->>PayGW: "success"
        else 订单已处理
            Callback-->>PayGW: "success"（幂等返回）
        end
    else 签名无效
        PaySvc-->>Callback: false
        Callback->>Callback: 记录安全日志
        Callback-->>PayGW: "fail"
    end
```

### 4.5 插件系统设计

```php
<?php

namespace App\Plugins;

use App\Events\AfterOrderCreated;
use App\Events\AfterPaymentSuccess;
use App\Events\BeforeOrderSubmit;
use App\Events\BeforeUserRegister;
use App\Events\HomeLoaded;

abstract class AbstractPlugin
{
    abstract public function getName(): string;
    abstract public function getVersion(): string;

    /**
     * 注册插件监听器
     * 子类重写此方法以注册 Hook
     */
    public function register(): void {}

    /**
     * 插件启用时调用
     */
    public function onEnable(): void {}

    /**
     * 插件禁用时调用
     */
    public function onDisable(): void {}
}
```

#### PluginManager

```php
<?php

namespace App\Services;

use App\Models\Plugin;
use App\Plugins\AbstractPlugin;
use Illuminate\Support\Facades\Log;

final class PluginManager
{
    /** @var array<string, AbstractPlugin> */
    private array $loaded = [];

    public function boot(): void
    {
        Plugin::where('is_active', true)->each(function (Plugin $plugin) {
            $this->loadPlugin($plugin);
        });
    }

    private function loadPlugin(Plugin $plugin): void
    {
        try {
            /** @var AbstractPlugin $instance */
            $instance = app($plugin->class_name);
            $instance->register();
            $this->loaded[$plugin->name] = $instance;
        } catch (\Throwable $e) {
            Log::error("插件加载失败: {$plugin->name}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
```

### 4.6 队列任务设计

#### ProcessApiOrder Job

```php
<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\ApiLog;
use App\Models\Order;
use App\Services\ApiSupplierService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ProcessApiOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 60;

    public function __construct(
        private readonly Order $order,
    ) {}

    public function handle(ApiSupplierService $supplierService): void
    {
        $supplier = $this->order->product->apiSupplier;

        try {
            $result = $supplierService->submitOrder(
                supplier: $supplier,
                order:    $this->order,
            );

            $this->order->supplier_order_id = $result['order_id'];
            $this->order->save();
        } catch (\Throwable $e) {
            $this->order->status      = OrderStatus::Failed;
            $this->order->fail_reason = $e->getMessage();
            $this->order->save();

            $supplier->increment('fail_count');

            if ($supplier->fail_count >= $supplier->fail_threshold) {
                // 发送告警通知
                \App\Jobs\SendSupplierAlertNotification::dispatch($supplier);
            }
        }
    }
}
```

#### SyncApiOrderStatus Job（定时任务）

```php
<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Order;
use App\Services\ApiSupplierService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class SyncApiOrderStatus implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(ApiSupplierService $supplierService): void
    {
        Order::where('status', OrderStatus::Processing)
            ->whereHas('product', fn ($q) => $q->where('product_type', ProductType::ApiConnected))
            ->whereNotNull('supplier_order_id')
            ->chunk(100, function ($orders) use ($supplierService) {
                foreach ($orders as $order) {
                    $supplierService->syncOrderStatus($order);
                }
            });
    }
}
```

**定时任务注册（routes/console.php）：**

```php
use App\Jobs\SyncApiOrderStatus;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new SyncApiOrderStatus())->everyFiveMinutes();
```

## 5. API 路由设计

### 5.1 前台路由（routes/web.php）

```php
// 前台路由（受 TenantMiddleware 保护）
Route::middleware(['tenant', 'throttle:web'])->group(function () {

    // 公开路由
    Route::get('/', [Front\HomeController::class, 'index'])->name('home');
    Route::get('/products/{product}', [Front\ProductController::class, 'show'])->name('products.show');
    Route::get('/orders/query', [Front\OrderQueryController::class, 'show'])->name('orders.query');
    Route::post('/orders/query', [Front\OrderQueryController::class, 'search'])
        ->middleware('throttle:20,1')
        ->name('orders.query.search');
    Route::get('/articles/{slug}', [Front\ArticleController::class, 'show'])->name('articles.show');
    Route::get('/sitemap.xml', [Front\SitemapController::class, 'index'])->name('sitemap');

    // 支付回调（无 CSRF）
    Route::post('/api/callback/{channel}', [Front\PaymentCallbackController::class, 'handle'])
        ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
        ->name('payment.callback');
    Route::get('/api/callback/{channel}/return', [Front\PaymentCallbackController::class, 'returnUrl'])
        ->name('payment.return');

    // 需要登录的路由
    Route::middleware(['auth'])->group(function () {
        Route::post('/orders', [Front\OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [Front\OrderController::class, 'show'])->name('orders.show');
        Route::get('/user/orders', [Front\UserOrderController::class, 'index'])->name('user.orders');
        Route::get('/user/balance', [Front\UserBalanceController::class, 'index'])->name('user.balance');
        Route::post('/user/checkin', [Front\CheckinController::class, 'store'])->name('user.checkin');
        Route::post('/user/recharge', [Front\RechargeController::class, 'store'])->name('user.recharge');
        Route::post('/user/withdraw', [Front\WithdrawalController::class, 'store'])->name('user.withdraw');
        Route::get('/user/promotions', [Front\PromotionController::class, 'index'])->name('user.promotions');
        Route::resource('/tickets', Front\TicketController::class)->only(['index', 'store', 'show']);
        Route::post('/tickets/{ticket}/replies', [Front\TicketReplyController::class, 'store'])
            ->name('tickets.replies.store');
    });

    // 游客下单（无需登录）
    Route::post('/guest/orders', [Front\GuestOrderController::class, 'store'])->name('guest.orders.store');
});
```

### 5.2 管理后台路由（routes/admin.php）

```php
// 管理后台路由（独立前缀，独立认证）
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {

    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // 超级管理员专属
    Route::middleware(['super_admin'])->group(function () {
        Route::resource('/stations', Admin\StationController::class);
        Route::resource('/products', Admin\ProductController::class);
        Route::resource('/categories', Admin\CategoryController::class);
        Route::resource('/api-suppliers', Admin\ApiSupplierController::class);
        Route::post('/api-suppliers/{supplier}/test', [Admin\ApiSupplierController::class, 'test'])
            ->name('api-suppliers.test');
        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])
            ->name('orders.update-status');
        Route::resource('/plugins', Admin\PluginController::class)->only(['index', 'update']);
        Route::get('/admin-logs', [Admin\AdminLogController::class, 'index'])->name('admin-logs.index');
    });

    // 分站管理员
    Route::resource('/price-templates', Admin\PriceTemplateController::class);
    Route::resource('/users', Admin\UserController::class)->only(['index', 'show', 'update']);
    Route::post('/users/{user}/adjust-balance', [Admin\UserController::class, 'adjustBalance'])
        ->name('users.adjust-balance');
    Route::resource('/withdrawals', Admin\WithdrawalController::class)->only(['index', 'update']);
    Route::resource('/tickets', Admin\TicketController::class)->only(['index', 'show']);
    Route::post('/tickets/{ticket}/replies', [Admin\TicketReplyController::class, 'store'])
        ->name('tickets.replies.store');
    Route::patch('/tickets/{ticket}/close', [Admin\TicketController::class, 'close'])
        ->name('tickets.close');
    Route::resource('/articles', Admin\ArticleController::class);
    Route::resource('/card-keys', Admin\CardKeyController::class)->only(['index', 'store', 'destroy']);
    Route::post('/card-keys/import', [Admin\CardKeyController::class, 'import'])
        ->name('card-keys.import');
});
```

## 6. 前端页面结构（React + Inertia）

### 6.1 页面组织

```
resources/js/
├── pages/
│   ├── front/
│   │   ├── home.tsx                    # 首页（商品分类列表）
│   │   ├── products/
│   │   │   └── show.tsx                # 商品详情 + 下单表单
│   │   ├── orders/
│   │   │   ├── show.tsx                # 订单详情
│   │   │   ├── query.tsx               # 游客订单查询
│   │   │   └── payment.tsx             # 支付页面
│   │   ├── user/
│   │   │   ├── dashboard.tsx           # 用户中心
│   │   │   ├── orders/index.tsx        # 我的订单
│   │   │   ├── balance/index.tsx       # 余额记录
│   │   │   ├── promotions/index.tsx    # 推广记录
│   │   │   └── withdraw.tsx            # 提现申请
│   │   ├── tickets/
│   │   │   ├── index.tsx               # 工单列表
│   │   │   ├── create.tsx              # 创建工单
│   │   │   └── show.tsx                # 工单详情（含回复）
│   │   └── articles/
│   │       └── show.tsx                # 文章详情
│   └── admin/
│       ├── dashboard.tsx               # 管理后台首页（统计面板）
│       ├── stations/
│       │   ├── index.tsx
│       │   ├── create.tsx
│       │   └── edit.tsx
│       ├── products/
│       │   ├── index.tsx
│       │   ├── create.tsx
│       │   └── edit.tsx
│       ├── categories/index.tsx
│       ├── orders/
│       │   ├── index.tsx               # 订单列表（含筛选）
│       │   └── show.tsx
│       ├── users/
│       │   ├── index.tsx
│       │   └── show.tsx
│       ├── price-templates/
│       │   ├── index.tsx
│       │   └── edit.tsx
│       ├── card-keys/index.tsx
│       ├── tickets/
│       │   ├── index.tsx
│       │   └── show.tsx
│       ├── articles/
│       │   ├── index.tsx
│       │   └── edit.tsx
│       ├── api-suppliers/
│       │   ├── index.tsx
│       │   └── edit.tsx
│       ├── withdrawals/index.tsx
│       └── plugins/index.tsx
├── components/
│   ├── front/
│   │   ├── ProductCard.tsx
│   │   ├── OrderForm.tsx               # 下单表单（动态参数字段）
│   │   ├── PaymentMethodSelector.tsx
│   │   ├── OrderStatusBadge.tsx
│   │   └── TicketReplyThread.tsx
│   └── admin/
│       ├── StatsCard.tsx
│       ├── OrderTable.tsx
│       ├── UserBalanceAdjustModal.tsx
│       └── CardKeyImportModal.tsx
└── types/
    ├── models.ts                       # 与后端模型对应的 TypeScript 类型
    └── enums.ts                        # 枚举类型定义
```

### 6.2 Inertia 共享数据（HandleInertiaRequests）

```php
<?php

namespace App\Http\Middleware;

use App\Models\Station;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        $station = app(Station::class);

        return [
            ...parent::share($request),
            'station' => [
                'id'          => $station->id,
                'name'        => $station->name,
                'theme'       => $station->theme,
                'seo_config'  => $station->seo_config,
            ],
            'auth' => [
                'user' => $request->user() ? [
                    'id'      => $request->user()->id,
                    'name'    => $request->user()->name,
                    'email'   => $request->user()->email,
                    'balance' => $request->user()->balance,
                ] : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
            ],
        ];
    }
}
```

### 6.3 TypeScript 类型定义

```typescript
// resources/js/types/models.ts

export interface Station {
  id: number;
  name: string;
  theme: string;
  seo_config: {
    title: string;
    keywords: string;
    description: string;
  };
}

export interface Product {
  id: number;
  name: string;
  description: string;
  base_price: string;
  min_quantity: number;
  max_quantity: number;
  product_type: ProductType;
  is_active: boolean;
  params_config: ProductParam[];
  station_price?: string; // 经 PriceTemplate 计算后的分站价格
}

export interface ProductParam {
  name: string;
  label: string;
  placeholder: string;
  rules: string;
  required: boolean;
}

export interface Order {
  id: number;
  order_no: string;
  status: OrderStatus;
  payment_method: PaymentMethod;
  quantity: number;
  unit_price: string;
  total_amount: string;
  delivery_content?: string;
  created_at: string;
  product: Pick<Product, 'id' | 'name'>;
}

// resources/js/types/enums.ts
export type OrderStatus = 'pending' | 'processing' | 'completed' | 'failed' | 'refunded' | 'cancelled';
export type ProductType = 'self_operated' | 'api_connected' | 'card_key';
export type PaymentMethod = 'alipay' | 'wechat' | 'qq' | 'balance' | 'third_party';
```

## 7. 关键算法

### 7.1 价格计算算法

```
输入：Station, Product
输出：分站售价（字符串，保留4位小数）

1. 查询 gm_price_template_items 中 station 的模板对应 product 的固定价格
   - 若存在 → 返回固定价格
2. 查询 station 的默认倍数模板（is_default=true, mode='multiplier'）
   - 若存在 → 计算 base_price × multiplier（bcmul，4位精度）
   - 若 enforce_min_price=true → max(计算价格, base_price)
3. 若无任何模板 → 返回 base_price
```

**精度说明**：所有价格计算使用 PHP `bcmath` 扩展，避免浮点数精度问题。

### 7.2 支付签名验证算法（易支付协议）

```
输入：回调参数数组 $params
输出：bool（签名是否有效）

1. 提取 $sign = $params['sign']
2. 从 $params 中移除 'sign' 和 'sign_type' 键
3. 对剩余参数按键名 ksort() 排序
4. 拼接：$signStr = http_build_query($params) + $merchantKey
5. 计算：$expected = md5($signStr)
6. 使用 hash_equals($expected, $sign) 进行时间安全比较
7. 返回比较结果
```

**安全注意**：使用 `hash_equals` 而非 `===` 防止时序攻击。

### 7.3 卡密分配算法

```
输入：Order（含 product_id, quantity）
输出：void（直接更新数据库）

1. 开启数据库事务
2. SELECT ... WHERE product_id=? AND status='unused' LIMIT quantity FOR UPDATE
   （悲观锁防止并发超卖）
3. 若查询结果数量 < quantity：
   a. 更新 order.status = 'failed', fail_reason = '卡密库存不足'
   b. 触发退款流程
   c. 回滚事务
4. 若数量充足：
   a. UPDATE gm_card_keys SET status='used', order_id=?, used_at=NOW() WHERE id IN (...)
   b. 更新 order.delivery_content = 卡密内容（换行分隔）
   c. 更新 order.status = 'completed', completed_at = NOW()
   d. 提交事务
```

### 7.4 订单号生成算法

```
格式：YYYYMMDDHHmmss + 4位随机数
示例：202508141530450042

1. date('YmdHis') → 14位时间戳
2. random_int(0, 9999) → 4位随机数（str_pad 补零）
3. 拼接得到18位订单号

注：若需更强唯一性保证，可在数据库层添加唯一索引，
    并在插入冲突时重试生成。
```

### 7.5 推广奖励计算

```
输入：Order（已完成的付款订单）
输出：void

1. 查询 order.user.referrer_id（推广者 ID）
2. 若 referrer_id 为空 → 结束
3. 查询 station.promotion_rate（奖励比例，如 0.05 = 5%）
4. 若 promotion_rate = 0 → 记录推广关系但不发放奖励
5. 计算奖励：reward = bcmul(order.total_amount, promotion_rate, 2)
6. 调用 BalanceService::adjust(referrer, reward, BalanceLogType::Promotion, ...)
7. 记录 gm_promotions 明细
```

## 8. 错误处理

### 8.1 异常层次结构

```php
// 业务异常基类
abstract class BusinessException extends \RuntimeException {}

// 具体业务异常
class InsufficientBalanceException extends BusinessException {}
class InsufficientCardKeyStockException extends BusinessException {}
class OrderAlreadyPaidException extends BusinessException {}
class InvalidPaymentSignatureException extends BusinessException {}
class StationDisabledException extends BusinessException {}
class PluginExecutionException extends BusinessException {}
```

### 8.2 全局异常处理（bootstrap/app.php）

```php
->withExceptions(function (Exceptions $exceptions) {
    // 业务异常 → 返回友好错误信息
    $exceptions->render(function (BusinessException $e, Request $request) {
        if ($request->expectsJson()) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return back()->withErrors(['message' => $e->getMessage()]);
    });

    // 支付签名无效 → 记录安全日志
    $exceptions->render(function (InvalidPaymentSignatureException $e, Request $request) {
        Log::channel('security')->warning('支付签名验证失败', [
            'ip'     => $request->ip(),
            'params' => $request->all(),
        ]);
        return response('fail', 400);
    });

    // 插件异常 → 记录日志，不影响主流程
    $exceptions->render(function (PluginExecutionException $e) {
        Log::error('插件执行异常', ['error' => $e->getMessage()]);
        // 不返回响应，继续主流程
    });
})
```

### 8.3 队列任务失败处理

- 所有队列任务配置 `$tries = 3`，失败后写入 `failed_jobs` 表
- `ProcessApiOrder` 失败时自动将订单状态设为 `Failed`
- API 供应商连续失败超过阈值时触发 `SendSupplierAlertNotification`

## 9. 数据完整性与安全

### 9.1 输入验证

所有用户输入通过 Laravel Form Request 验证：

```php
final class CreateOrderRequest extends FormRequest
{
    public function rules(): array
    {
        $product = Product::findOrFail($this->route('product'));

        return [
            'quantity'       => ['required', 'integer', "min:{$product->min_quantity}", "max:{$product->max_quantity}"],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'params'         => ['required', 'array'],
            // 动态验证商品参数
            ...$this->buildParamRules($product->params_config),
        ];
    }

    private function buildParamRules(array $paramsConfig): array
    {
        $rules = [];
        foreach ($paramsConfig as $param) {
            $rules["params.{$param['name']}"] = $param['required']
                ? ['required', ...$param['rules']]
                : ['nullable', ...$param['rules']];
        }
        return $rules;
    }
}
```

### 9.2 SQL 注入防护

- 全程使用 Eloquent ORM 和 Query Builder 的参数绑定
- 禁止拼接原始 SQL 字符串
- 生产环境启用 `DB::prohibitDestructiveCommands()`

### 9.3 XSS 防护

- Inertia.js 的 React 渲染默认转义 HTML
- 富文本内容（文章）使用 `strip_tags` 或 HTML Purifier 过滤
- CSP 头通过 Nginx 配置

### 9.4 频率限制

```php
// 订单查询：每 IP 每分钟 20 次
Route::middleware('throttle:20,1')->group(...)

// 登录：每 IP 每分钟 5 次（Fortify 内置）
// 双因素认证：每 Session 每分钟 5 次（Fortify 内置）
```

## 10. 正确性属性（Correctness Properties）

*属性（Property）是在系统所有有效执行中都应成立的特征或行为——本质上是对系统应该做什么的形式化陈述。属性是人类可读规范与机器可验证正确性保证之间的桥梁。*

### 属性反思（Property Reflection）

在编写最终属性前，对预分析中识别的可测试属性进行去冗余处理：

- **属性 3.4（总价计算）** 与 **属性 8.2（倍数价格计算）** 都是乘法运算，但测试的是不同层次（订单层 vs 价格模板层），保留两者。
- **属性 3.6（余额扣减）** 与 **属性 6.5（余额日志）** 可合并：余额支付后，余额减少 + 日志记录是同一事务的两个方面，合并为一个综合属性。
- **属性 9.3（卡密分配）** 与 **属性 9.7（卡密去重导入）** 测试不同场景，保留两者。
- **属性 1.1（域名唯一性）** 与 **属性 1.2（Host 路由）** 测试不同逻辑，保留两者。

---

### Property 1：域名唯一性约束

*对于任意两个 Station，它们的 domain 字段必须不同。尝试创建与已有 Station 相同域名的新 Station 时，系统应拒绝该操作并保持数据库状态不变。*

**Validates: Requirements 1.1**

---

### Property 2：Host 头路由正确性

*对于任意已注册的 Station 及其 domain，当 HTTP 请求携带该 domain 作为 Host 头时，TenantMiddleware 解析出的 Station 实例应与该 Station 完全一致（id 相同）。*

**Validates: Requirements 1.2**

---

### Property 3：订单总价计算正确性

*对于任意有效的单价（正数，最多4位小数）和数量（正整数），订单总价应精确等于 bcmul(unit_price, quantity, 2)，不存在浮点数精度误差。*

**Validates: Requirements 3.4**

---

### Property 4：余额支付原子性

*对于任意用户余额 B 和订单金额 A，当 B >= A 时，余额支付成功后：(1) 用户余额应精确减少 A，(2) gm_balance_logs 中应新增一条类型为 consume、金额为 -A、变动后余额为 B-A 的记录。两个条件必须同时成立（事务原子性）。*

**Validates: Requirements 3.6, 6.5**

---

### Property 5：余额不足时拒绝下单

*对于任意用户余额 B 和订单金额 A，当 B < A 时，选择余额支付的下单请求应被拒绝，且用户余额保持不变（仍为 B），不创建任何 Order 记录。*

**Validates: Requirements 3.7**

---

### Property 6：订单号全局唯一性

*对于任意数量的并发订单创建操作，所有成功创建的 Order 的 order_no 字段必须两两不同。*

**Validates: Requirements 3.10**

---

### Property 7：支付签名验证正确性

*对于任意合法的回调参数集合，使用正确商户密钥签名后，verifyCallback 应返回 true；对于任意对参数或签名进行了任何修改（包括增删字段、修改值、修改签名字符）的回调，verifyCallback 应返回 false。*

**Validates: Requirements 5.3**

---

### Property 8：支付回调幂等性

*对于任意已处于 Processing 或更终态的 Order，重复调用支付成功处理逻辑，Order 的状态和用户余额应与第一次处理后完全相同，不产生重复扣款或重复状态变更。*

**Validates: Requirements 5.6**

---

### Property 9：价格模板倍数计算正确性

*对于任意商品基础价格 P（正数）和倍数系数 M（正数），倍数模式下的分站售价应精确等于 bcmul(P, M, 4)。当 enforce_min_price 为 true 时，售价不得低于 P。*

**Validates: Requirements 8.2, 8.8**

---

### Property 10：固定价格优先于倍数价格

*对于任意同时配置了固定价格模板项和倍数模板的 Station 和 Product 组合，getStationPrice 返回的价格应始终等于固定价格模板项中的 fixed_price，而非倍数计算结果。*

**Validates: Requirements 8.4**

---

### Property 11：卡密分配数量正确性

*对于任意卡密库存数量 S 和订单数量 Q，当 S >= Q 时，订单履行后：(1) 未使用卡密数量应精确减少 Q，(2) 订单的 delivery_content 应包含恰好 Q 个卡密，(3) 订单状态应为 Completed。*

**Validates: Requirements 9.3, 9.4**

---

### Property 12：卡密导入去重幂等性

*对于任意卡密集合 K，将 K 导入同一商品两次后，数据库中该商品的卡密总数应与只导入一次相同。第二次导入的重复数量应等于 |K|。*

**Validates: Requirements 9.7**

---

### Property 13：推广奖励计算正确性

*对于任意已完成的付款订单金额 A 和推广奖励比例 R（0 <= R <= 1），推广者获得的奖励金额应精确等于 bcmul(A, R, 2)。当 R = 0 时，推广关系仍被记录但奖励金额为 0。*

**Validates: Requirements 13.3, 13.7**

---

### Property 14：签到每日唯一性

*对于任意用户，在同一自然日内，第一次签到应成功并增加余额；第二次及后续签到请求应被拒绝，余额保持不变。*

**Validates: Requirements 6.6, 6.7**

## 11. 测试策略

### 11.1 测试框架

- **单元/集成测试**：Pest 4（`pestphp/pest` + `pestphp/pest-plugin-laravel`）
- **属性测试**：[eris/eris](https://github.com/giorgiosironi/eris) 或手动实现基于 `random_int` 的属性测试辅助函数
- **前端测试**：Vitest + React Testing Library（可选）

### 11.2 测试分层

```
tests/
├── Unit/
│   ├── Services/
│   │   ├── PriceServiceTest.php        # Property 3, 9, 10
│   │   ├── CardKeyServiceTest.php      # Property 11, 12
│   │   ├── BalanceServiceTest.php      # Property 4, 5
│   │   └── OrderServiceTest.php        # Property 3, 6
│   ├── Support/
│   │   └── Payment/
│   │       └── EpayAdapterTest.php     # Property 7
│   └── Enums/
│       └── OrderStatusTest.php         # 枚举方法测试
├── Feature/
│   ├── Middleware/
│   │   └── TenantMiddlewareTest.php    # Property 1, 2
│   ├── Orders/
│   │   ├── CreateOrderTest.php         # Property 3, 4, 5, 6
│   │   └── PaymentCallbackTest.php     # Property 7, 8
│   ├── CardKeys/
│   │   └── CardKeyFulfillmentTest.php  # Property 11, 12
│   ├── Users/
│   │   ├── CheckinTest.php             # Property 14
│   │   └── BalanceTest.php             # Property 4, 5
│   └── Promotions/
│       └── PromotionRewardTest.php     # Property 13
└── Integration/
    ├── ApiSupplierTest.php             # API 供应商连通性
    └── PaymentGatewayTest.php          # 支付网关集成
```

### 11.3 属性测试配置

每个属性测试至少运行 **100 次迭代**，使用随机生成的输入覆盖边界情况。

```php
// 示例：价格计算属性测试
it('calculates station price correctly with multiplier', function () {
    // Feature: daishua-platform, Property 9: 价格模板倍数计算正确性
    $iterations = 100;

    for ($i = 0; $i < $iterations; $i++) {
        $basePrice  = (string) random_int(1, 100000) / 100;  // 0.01 ~ 1000.00
        $multiplier = (string) random_int(100, 500) / 100;   // 1.00 ~ 5.00

        $product  = Product::factory()->create(['base_price' => $basePrice]);
        $template = PriceTemplate::factory()->multiplier($multiplier)->create();

        $result   = app(PriceService::class)->getStationPrice($template->station, $product);
        $expected = bcmul($basePrice, $multiplier, 4);

        expect($result)->toBe($expected);
    }
})->repeat(1); // 循环在测试内部实现
```

### 11.4 单元测试重点

- 枚举方法（`label()`, `isTerminal()`, `canRefund()` 等）
- 支付签名生成与验证（正向 + 篡改场景）
- 价格计算边界（最低价格保护、零倍数、极大值）
- 卡密分配并发安全（使用数据库事务测试）
- 余额操作原子性（并发扣减不超卖）

### 11.5 集成测试重点

- 多租户中间件路由（正确域名、未知域名、禁用分站）
- 完整下单流程（参数验证 → 价格计算 → 支付 → 订单处理）
- 支付回调幂等性（重复回调不重复处理）
- 队列任务执行（`ProcessApiOrder`, `SyncApiOrderStatus`）
- 插件异常隔离（插件抛出异常不影响主流程）
