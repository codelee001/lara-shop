# 归梦商城 1.0.0 实现任务列表

## 第一阶段：基础设施

- [x] 1. 数据库迁移文件
  - [x] 1.1 创建 gm_stations 表迁移（id, name, domain, theme, is_active, seo_config, payment_config, checkin_reward, promotion_rate, enforce_min_price）
  - [x] 1.2 修改 users 表迁移，添加 station_id, balance, frozen_balance, referrer_id, contact, is_banned 字段
  - [x] 1.3 创建 gm_categories 表迁移（id, station_id, name, sort_order, is_active）
  - [x] 1.4 创建 gm_api_suppliers 表迁移（id, name, api_url, api_key, timeout_seconds, max_retries, fail_count, fail_threshold, is_active）
  - [x] 1.5 创建 gm_products 表迁移（id, category_id, name, description, base_price, min_quantity, max_quantity, product_type, is_active, api_supplier_id, supplier_product_id, params_config）
  - [x] 1.6 创建 gm_price_templates 和 gm_price_template_items 表迁移
  - [x] 1.7 创建 gm_orders 表迁移（id, order_no, station_id, user_id, product_id, quantity, unit_price, total_amount, status, payment_method, contact, params, delivery_content, supplier_order_id, fail_reason, paid_at, completed_at）
  - [x] 1.8 创建 gm_payments 表迁移（id, order_id, trade_no, amount, channel, status, callback_data, paid_at）
  - [x] 1.9 创建 gm_balance_logs 表迁移（id, user_id, amount, balance_after, type, description, related_id, related_type）
  - [x] 1.10 创建 gm_card_keys 表迁移（id, product_id, card_key, status, order_id, used_at）
  - [x] 1.11 创建 gm_tickets 和 gm_ticket_replies 表迁移
  - [x] 1.12 创建 gm_articles 表迁移（id, station_id, title, slug, content, category, seo_keywords, seo_description, is_published, is_deleted, published_at）
  - [x] 1.13 创建 gm_promotions 表迁移（id, referrer_id, referee_id, order_id, reward_amount）
  - [x] 1.14 创建 gm_admin_logs 表迁移（id, user_id, action, description, ip_address, context）
  - [x] 1.15 创建 gm_plugins 表迁移（id, name, class_name, is_active, config）
  - [x] 1.16 创建 gm_api_logs 表迁移（id, supplier_id, order_id, method, url, request_data, response_data, http_status, duration_ms）
  - [x] 1.17 创建 gm_withdrawal_requests 表迁移（id, user_id, station_id, amount, status, account_info, reject_reason, reviewed_at）
  - 验证：运行 `php artisan migrate` 无报错，所有表结构与设计文档一致
  - 需求：需求 1-16（基础数据结构）

- [x] 2. PHP 8.3 枚举定义
  - [x] 2.1 创建 `app/Enums/OrderStatus.php`（含 label()、isTerminal()、canRefund() 方法）
  - [x] 2.2 创建 `app/Enums/ProductType.php`（含 label()、requiresApiSupplier()、requiresCardKeyStock() 方法）
  - [x] 2.3 创建 `app/Enums/PaymentMethod.php`（含 label()、isOnlinePayment() 方法）
  - [x] 2.4 创建 `app/Enums/CardKeyStatus.php`、`TicketStatus.php`、`PriceMode.php`、`BalanceLogType.php`、`WithdrawalStatus.php`
  - 验证：枚举可正常实例化，label() 返回正确中文，isTerminal() 对终态返回 true
  - 需求：需求 16.1

- [x] 3. Eloquent 模型
  - [x] 3.1 创建 `app/Models/Station.php`（含 casts、users/categories/priceTemplates/orders 关联）
  - [x] 3.2 修改 `app/Models/User.php`（添加 station、balanceLogs、orders、referrer 关联，添加 balance/frozen_balance casts）
  - [x] 3.3 创建 `app/Models/Category.php`（含 station、products 关联）
  - [x] 3.4 创建 `app/Models/ApiSupplier.php`（含 products、apiLogs 关联）
  - [x] 3.5 创建 `app/Models/Product.php`（含 category、apiSupplier、cardKeys、priceTemplateItems 关联，params_config cast 为 array）
  - [x] 3.6 创建 `app/Models/PriceTemplate.php` 和 `app/Models/PriceTemplateItem.php`
  - [x] 3.7 创建 `app/Models/Order.php`（含 status/payment_method Enum cast，station/user/product/payments/cardKeys 关联，generateOrderNo() 方法）
  - [x] 3.8 创建 `app/Models/Payment.php`（含 callback_data cast 为 array）
  - [x] 3.9 创建 `app/Models/BalanceLog.php`（含 type cast 为 BalanceLogType）
  - [x] 3.10 创建 `app/Models/CardKey.php`（含 status cast 为 CardKeyStatus）
  - [x] 3.11 创建 `app/Models/Ticket.php`、`app/Models/TicketReply.php`
  - [x] 3.12 创建 `app/Models/Article.php`（含 SoftDeletes 替代 is_deleted 标记）
  - [x] 3.13 创建 `app/Models/Promotion.php`、`app/Models/AdminLog.php`、`app/Models/Plugin.php`、`app/Models/ApiLog.php`、`app/Models/WithdrawalRequest.php`
  - 验证：所有模型可正常实例化，关联关系可正确查询
  - 需求：需求 1-16（模型层）

- [x] 4. 数据库 Seeder
  - [x] 4.1 创建主站 Seeder（station_id=1，domain 为 localhost，is_active=true）
  - [x] 4.2 创建超级管理员用户 Seeder（关联主站，设置 is_super_admin 标记）
  - [x] 4.3 创建示例商品分类和商品 Seeder（用于开发测试）
  - 验证：运行 `php artisan db:seed` 后数据库有初始数据
  - 需求：需求 1、2


## 第二阶段：多租户系统

- [x] 5. StationRepository 与 TenantMiddleware
  - [x] 5.1 创建 `app/Repositories/StationRepository.php`（findByDomain()、findMainStation() 方法，带 Redis 缓存）
  - [x] 5.2 创建 `app/Http/Middleware/TenantMiddleware.php`（Host 头识别分站，注入 Station 到服务容器，禁用分站返回 503）
  - [x] 5.3 在 `bootstrap/app.php` 注册 TenantMiddleware 为全局中间件
  - [x] 5.4 更新 `app/Http/Middleware/HandleInertiaRequests.php`，在 share() 中注入当前 station 信息
  - 验证：访问不同域名时 `app(Station::class)` 返回对应分站；访问未知域名时返回主站；禁用分站返回 503
  - 需求：需求 1.1、1.2、1.3、1.8

- [x] 6. 管理员权限中间件
  - [x] 6.1 在 User 模型添加 `is_super_admin` 字段和对应迁移
  - [x] 6.2 创建 `app/Http/Middleware/AdminAuthMiddleware.php`（验证用户已登录且有管理权限）
  - [x] 6.3 创建 `app/Http/Middleware/SuperAdminMiddleware.php`（验证用户为超级管理员）
  - [x] 6.4 注册中间件别名：`admin`、`super_admin`
  - 验证：非管理员访问 /admin 路由返回 401/403；超级管理员可访问所有后台路由
  - 需求：需求 7.1、16.4


## 第三阶段：用户认证系统

- [x] 7. Laravel Fortify 扩展
  - [x] 7.1 配置 Fortify（启用注册、登录、密码重置、双因素认证）
  - [x] 7.2 创建 `app/Actions/Fortify/CreateNewUser.php`（注册时自动关联当前 Station，初始余额为 0）
  - [x] 7.3 创建 `app/Events/BeforeUserRegister.php` 事件（插件钩子）
  - [x] 7.4 在 CreateNewUser 中触发 BeforeUserRegister 事件
  - 验证：用户注册后 station_id 正确，balance=0；双因素认证可正常启用
  - 需求：需求 6.1、6.2、6.3、6.4、16.6

- [x] 8. 推广链接注册
  - [x] 8.1 创建推广链接中间件（从 URL 参数 `?ref=xxx` 提取推广者 ID，存入 Session）
  - [x] 8.2 修改 CreateNewUser，从 Session 读取推广者 ID 并写入 referrer_id微信31938028149082490暖风机看上你看见你是的撒到期
  - [x] 8.3 创建推广链接生成辅助函数（base64 编码用户 ID）
  - 验证：通过推广链接注册的用户 referrer_id 正确
  - 需求：需求 13.1、13.2


## 第四阶段：商品与分类系统

- [x] 9. 商品分类服务与前台展示
  - [x] 9.1 创建 `app/Services/CategoryService.php`（getActiveCategories()，按 sort_order 排序）
  - [x] 9.2 创建 `app/Http/Controllers/Front/HomeController.php`（返回分类列表给 Inertia）
  - [x] 9.3 创建前台首页 `resources/js/pages/front/home.tsx`（展示商品分类列表）
  - [x] 9.4 创建 `resources/js/components/front/ProductCard.tsx`（商品卡片组件）
  - 验证：首页正确展示当前分站的商品分类
  - 需求：需求 2.1、2.2

- [x] 10. 商品详情页
  - [x] 10.1 创建 `app/Http/Controllers/Front/ProductController.php`（show() 方法，含分站价格计算）
  - [x] 10.2 创建前台商品详情页 `resources/js/pages/front/products/show.tsx`（展示商品信息、动态参数表单、卡密库存状态）
  - [x] 10.3 创建 `resources/js/components/front/OrderForm.tsx`（动态参数字段渲染，支持多种验证规则）
  - [x] 10.4 实现卡密库存不足时禁用下单按钮逻辑
  - 验证：商品详情页展示正确的分站价格；卡密库存为 0 时显示"暂时缺货"
  - 需求：需求 2.9、2.10、3.1


## 第五阶段：价格模板系统

- [x] 11. PriceService 实现
  - [x] 11.1 创建 `app/Services/PriceService.php`（getStationPrice() 方法，优先级：固定价格 > 倍数 > 基础价格，使用 bcmath，Redis 缓存 5 分钟）
  - [x] 11.2 实现最低价格保护逻辑（enforce_min_price 开关）
  - [x] 11.3 创建缓存失效方法（修改价格模板时清除对应缓存）
  - 验证：固定价格优先于倍数价格；倍数计算精度正确（bcmul）；enforce_min_price 生效
  - 需求：需求 8.2、8.3、8.4、8.7、8.8


## 第六阶段：下单流程

- [x] 12. 领域事件与 Hook 基础
  - [x] 12.1 创建 `app/Events/BeforeOrderSubmit.php`（含 reject() 方法，允许插件拒绝订单）
  - [x] 12.2 创建 `app/Events/AfterOrderCreated.php`
  - [x] 12.3 创建 `app/Events/AfterPaymentSuccess.php`
  - [x] 12.4 创建 `app/Events/HomeLoaded.php`
  - 验证：事件可正常 dispatch，监听器可正常接收
  - 需求：需求 10.1、10.2

- [x] 13. OrderService 核心实现
  - [x] 13.1 创建 `app/Services/OrderService.php`（createOrder()、handlePaymentSuccess()、dispatchProcessing() 方法）
  - [x] 13.2 实现订单号生成（YmdHis + 4位随机数，数据库唯一索引保障）
  - [x] 13.3 实现余额支付逻辑（调用 BalanceService，事务内扣减余额并更新订单状态）
  - [x] 13.4 创建 `app/Services/RefundService.php`（refundOrder() 方法，Failed 订单退款至余额）
  - 验证：余额充足时下单成功；余额不足时抛出异常；订单号唯一
  - 需求：需求 3.4、3.6、3.7、3.10、4.11

- [x] 14. 下单 Form Request 与控制器
  - [x] 14.1 创建 `app/Http/Requests/CreateOrderRequest.php`（动态参数验证，基于 product.params_config）
  - [x] 14.2 创建 `app/Http/Controllers/Front/OrderController.php`（store() 方法）
  - [x] 14.3 创建 `app/Http/Controllers/Front/GuestOrderController.php`（游客下单，需填写联系方式）
  - [x] 14.4 创建支付页面 `resources/js/pages/front/orders/payment.tsx`（展示支付方式选择）
  - [x] 14.5 创建 `resources/js/components/front/PaymentMethodSelector.tsx`
  - 验证：参数验证失败时返回字段级错误；游客下单需填写联系方式
  - 需求：需求 3.2、3.3、3.5、3.8、3.12


## 第七阶段：支付系统

- [x] 15. 支付适配器
  - [x] 15.1 创建 `app/Support/Payment/PaymentAdapterInterface.php`（buildPaymentUrl()、verifyCallback()、parseCallback() 接口）
  - [x] 15.2 创建 `app/Support/Payment/CallbackResult.php`（readonly class，含 orderNo、tradeNo、amount、status）
  - [x] 15.3 创建 `app/Support/Payment/EpayAdapter.php`（易支付实现，hash_equals 签名验证）
  - [x] 15.4 创建 `app/Services/PaymentService.php`（getAdapter()、buildPaymentUrl()、handleCallback() 方法）
  - [x] 15.5 在 AppServiceProvider 注册支付适配器绑定
  - 验证：签名正确时 verifyCallback 返回 true；任意参数篡改后返回 false
  - 需求：需求 5.1、5.2、5.3、5.4

- [x] 16. 支付回调控制器
  - [x] 16.1 创建 `app/Http/Controllers/Front/PaymentCallbackController.php`（handle() 异步回调，returnUrl() 同步回调）
  - [x] 16.2 实现幂等性检查（order.status != pending 时直接返回 success）
  - [x] 16.3 在回调路由上排除 CSRF 验证
  - [x] 16.4 实现支付流水记录（写入 gm_payments 表）
  - [x] 16.5 创建 `app/Http/Controllers/Front/RechargeController.php`（余额充值，生成充值订单）
  - 验证：重复回调不重复处理；签名无效时记录安全日志并返回 fail
  - 需求：需求 5.5、5.6、5.7、6.9


## 第八阶段：订单自动处理

- [x] 17. API 供应商服务
  - [x] 17.1 创建 `app/Services/ApiSupplierService.php`（submitOrder()、queryOrderStatus()、syncOrderStatus() 方法）
  - [x] 17.2 实现 HTTP 请求日志记录（写入 gm_api_logs，含请求/响应/耗时）
  - [x] 17.3 实现供应商失败计数与告警阈值检测
  - 验证：API 调用记录写入 gm_api_logs；连续失败超阈值时触发告警
  - 需求：需求 15.1、15.3、15.5、15.6、15.7

- [x] 18. 队列任务
  - [x] 18.1 创建 `app/Jobs/ProcessApiOrder.php`（tries=3，timeout=60，失败时更新订单状态为 Failed）
  - [x] 18.2 创建 `app/Jobs/SyncApiOrderStatus.php`（批量查询 Processing 状态的 API 对接订单）
  - [x] 18.3 创建 `app/Jobs/SendNotification.php`（订单状态变更通知）
  - [x] 18.4 创建 `app/Jobs/SendSupplierAlertNotification.php`（供应商告警通知）
  - [x] 18.5 在 `routes/console.php` 注册定时任务（SyncApiOrderStatus 每 5 分钟执行）
  - 验证：ProcessApiOrder 失败后订单状态为 Failed；SyncApiOrderStatus 正确更新订单状态
  - 需求：需求 4.2、4.3、4.4、4.8、4.9、4.10

- [x] 19. BalanceService 实现
  - [x] 19.1 创建 `app/Services/BalanceService.php`（adjust()、freeze()、unfreeze() 方法，悲观锁 + 事务）
  - [x] 19.2 实现余额日志记录（每次调整写入 gm_balance_logs）
  - 验证：并发调用 adjust() 不产生余额错误；余额不足时抛出 InsufficientBalanceException
  - 需求：需求 6.4、6.5


## 第九阶段：卡密系统

- [x] 20. CardKeyService 实现
  - [x] 20.1 创建 `app/Services/CardKeyService.php`（fulfillOrder()、batchImport() 方法）
  - [x] 20.2 实现 fulfillOrder() 悲观锁（SELECT ... FOR UPDATE），库存不足时触发退款
  - [x] 20.3 实现 batchImport() 去重逻辑（跳过重复项，返回导入数量和重复数量）
  - 验证：并发下单不超卖；重复导入幂等；库存不足时订单状态为 Failed 且余额退回
  - 需求：需求 9.2、9.3、9.4、9.7、4.5、4.6


## 第十阶段：用户中心

- [x] 21. 签到系统
  - [x] 21.1 创建 `app/Http/Controllers/Front/CheckinController.php`（store() 方法，每日唯一性检查）
  - [x] 21.2 实现签到奖励发放（调用 BalanceService，奖励金额来自 station.checkin_reward）
  - 验证：同一用户同一天只能签到一次；签到后余额正确增加
  - 需求：需求 6.6、6.7

- [x] 22. 用户中心页面
  - [x] 22.1 创建 `app/Http/Controllers/Front/UserOrderController.php`（订单列表，支持状态筛选）
  - [x] 22.2 创建 `app/Http/Controllers/Front/UserBalanceController.php`（余额变动记录，分页）
  - [x] 22.3 创建 `app/Http/Controllers/Front/OrderController.php` show() 方法（订单详情，含卡密内容）
  - [x] 22.4 创建前台页面：`user/orders/index.tsx`、`user/balance/index.tsx`、`orders/show.tsx`
  - 验证：订单列表支持状态筛选；卡密类订单详情展示卡密内容
  - 需求：需求 6.8、6.9、9.5

- [x] 23. 提现系统
  - [x] 23.1 创建 `app/Http/Controllers/Front/WithdrawalController.php`（store() 方法，冻结余额）
  - [x] 23.2 实现提现申请冻结逻辑（调用 BalanceService.freeze()）
  - [x] 23.3 创建前台提现页面 `resources/js/pages/front/user/withdraw.tsx`
  - 验证：提现申请后余额冻结；申请被拒绝后余额解冻
  - 需求：需求 6.10、6.11、6.12

- [x] 24. 推广系统
  - [x] 24.1 创建 `app/Services/PromotionService.php`（calculateReward()、recordPromotion() 方法）
  - [x] 24.2 在 AfterPaymentSuccess 事件监听器中触发推广奖励计算
  - [x] 24.3 创建 `app/Http/Controllers/Front/PromotionController.php`（推广记录列表）
  - [x] 24.4 创建前台推广页面 `resources/js/pages/front/user/promotions/index.tsx`
  - 验证：推广奖励金额 = 订单金额 × promotion_rate；比例为 0 时不发放奖励但记录关系
  - 需求：需求 13.3、13.4、13.5、13.6、13.7


## 第十一阶段：工单系统

- [x] 25. 工单服务与控制器
  - [x] 25.1 创建 `app/Http/Controllers/Front/TicketController.php`（index、store、show）
  - [x] 25.2 创建 `app/Http/Controllers/Front/TicketReplyController.php`（store，自动更新工单状态）
  - [x] 25.3 实现工单状态流转（用户回复 → Open；管理员回复 → Replied；管理员关闭 → Closed）
  - [x] 25.4 创建前台工单页面：`tickets/index.tsx`、`tickets/create.tsx`、`tickets/show.tsx`
  - [x] 25.5 创建 `resources/js/components/front/TicketReplyThread.tsx`（多轮回复展示）
  - 验证：工单状态流转正确；Closed 状态下用户无法回复
  - 需求：需求 12.1、12.2、12.3、12.4、12.5、12.6

## 第十二阶段：游客订单查询

- [x] 26. 游客订单查询
  - [x] 26.1 创建 `app/Http/Controllers/Front/OrderQueryController.php`（show、search 方法）
  - [x] 26.2 实现频率限制（throttle:20,1）
  - [x] 26.3 实现卡密内容展示（CardKey 类型且 Completed 状态时展示）
  - [x] 26.4 创建前台查询页面 `resources/js/pages/front/orders/query.tsx`
  - [x] 26.5 创建 `resources/js/components/front/OrderStatusBadge.tsx`
  - 验证：订单不存在时返回通用提示；超频时返回 429；卡密内容正确展示
  - 需求：需求 11.1、11.2、11.3、11.4、11.5、11.6

## 第十三阶段：文章与 SEO 系统

- [x] 27. 文章系统
  - [x] 27.1 创建 `app/Http/Controllers/Front/ArticleController.php`（show 方法，软删除返回 410）
  - [x] 27.2 创建 `app/Http/Controllers/Front/SitemapController.php`（生成 sitemap.xml）
  - [x] 27.3 创建前台文章详情页 `resources/js/pages/front/articles/show.tsx`（含 SEO meta 标签）
  - [x] 27.4 实现 slug 自动生成（基于标题，中文转拼音或 UUID）
  - 验证：删除文章后原 URL 返回 410；sitemap.xml 包含所有已发布文章
  - 需求：需求 14.1、14.2、14.3、14.6、14.7


## 第十四阶段：管理后台

- [x] 28. 管理后台路由与布局
  - [x] 28.1 创建 `routes/admin.php` 并在 bootstrap/app.php 中加载
  - [x] 28.2 创建管理后台布局组件 `resources/js/layouts/admin-layout.tsx`（侧边栏导航）
  - [x] 28.3 创建 `app/Http/Controllers/Admin/DashboardController.php`（统计面板数据：今日订单、今日收入、总用户数、待处理工单数）
  - [x] 28.4 创建管理后台首页 `resources/js/pages/admin/dashboard.tsx`
  - [x] 28.5 创建 `resources/js/components/admin/StatsCard.tsx`
  - 验证：管理后台首页正确展示统计数据；非管理员无法访问
  - 需求：需求 7.1、7.10

- [x] 29. 分站管理（超级管理员）
  - [x] 29.1 创建 `app/Http/Controllers/Admin/StationController.php`（CRUD + 启用/禁用）
  - [x] 29.2 创建分站管理页面：`admin/stations/index.tsx`、`admin/stations/create.tsx`、`admin/stations/edit.tsx`
  - 验证：创建分站后可通过对应域名访问；禁用分站后前台返回 503
  - 需求：需求 7.2、1.7

- [x] 30. 商品与分类管理（超级管理员）
  - [x] 30.1 创建 `app/Http/Controllers/Admin/CategoryController.php`（CRUD，支持排序）
  - [x] 30.2 创建 `app/Http/Controllers/Admin/ProductController.php`（CRUD，含 API 供应商关联、params_config 编辑）
  - [x] 30.3 创建商品管理页面：`admin/products/index.tsx`、`admin/products/create.tsx`、`admin/products/edit.tsx`
  - [x] 30.4 创建分类管理页面 `admin/categories/index.tsx`
  - 验证：商品创建后在前台正确展示；API 对接类型商品可关联供应商
  - 需求：需求 7.3、2.1、2.3、2.4

- [x] 31. API 供应商管理
  - [x] 31.1 创建 `app/Http/Controllers/Admin/ApiSupplierController.php`（CRUD + test() 连通性测试）
  - [x] 31.2 创建 API 供应商管理页面：`admin/api-suppliers/index.tsx`、`admin/api-suppliers/edit.tsx`
  - 验证：连通性测试返回供应商响应；配置保存后队列任务使用新配置
  - 需求：需求 7.4、15.4

- [x] 32. 订单管理
  - [x] 32.1 创建 `app/Http/Controllers/Admin/OrderController.php`（index 含筛选，updateStatus 手动修改状态）
  - [x] 32.2 实现操作日志记录（修改订单状态时写入 gm_admin_logs）
  - [x] 32.3 创建订单管理页面：`admin/orders/index.tsx`（含 Station/状态/时间筛选）、`admin/orders/show.tsx`
  - [x] 32.4 创建 `resources/js/components/admin/OrderTable.tsx`
  - 验证：筛选功能正确；手动修改状态后操作日志有记录
  - 需求：需求 7.5、7.6、7.12、16.5

- [x] 33. 价格模板管理（分站管理员）
  - [x] 33.1 创建 `app/Http/Controllers/Admin/PriceTemplateController.php`（CRUD，含模板项管理）
  - [x] 33.2 创建价格模板管理页面：`admin/price-templates/index.tsx`、`admin/price-templates/edit.tsx`
  - [x] 33.3 修改价格模板时清除 PriceService 缓存
  - 验证：修改价格模板后前台商品价格立即更新
  - 需求：需求 7.7、8.1、8.5

- [x] 34. 用户管理（分站管理员）
  - [x] 34.1 创建 `app/Http/Controllers/Admin/UserController.php`（index、show、adjustBalance、封禁）
  - [x] 34.2 创建 `resources/js/components/admin/UserBalanceAdjustModal.tsx`
  - [x] 34.3 创建用户管理页面：`admin/users/index.tsx`、`admin/users/show.tsx`
  - 验证：调整余额后 gm_balance_logs 有记录；封禁用户后无法登录
  - 需求：需求 7.8

- [x] 35. 提现审核（分站管理员）
  - [x] 35.1 创建 `app/Http/Controllers/Admin/WithdrawalController.php`（index、审核通过/拒绝）
  - [x] 35.2 实现审核通过时扣减冻结余额；拒绝时解冻余额
  - [x] 35.3 创建提现管理页面 `admin/withdrawals/index.tsx`
  - 验证：审核通过后冻结余额清零；拒绝后余额恢复
  - 需求：需求 7.9

- [x] 36. 工单管理（分站管理员）
  - [x] 36.1 创建 `app/Http/Controllers/Admin/TicketController.php`（index、show、close）
  - [x] 36.2 创建 `app/Http/Controllers/Admin/TicketReplyController.php`（store，更新工单状态为 Replied）
  - [x] 36.3 创建工单管理页面：`admin/tickets/index.tsx`、`admin/tickets/show.tsx`
  - 验证：管理员回复后工单状态变为 Replied；关闭后用户无法回复
  - 需求：需求 7、12.4、12.6、12.7

- [x] 37. 卡密管理（分站管理员）
  - [x] 37.1 创建 `app/Http/Controllers/Admin/CardKeyController.php`（index、import）
  - [x] 37.2 创建 `resources/js/components/admin/CardKeyImportModal.tsx`（批量导入，展示导入结果）
  - [x] 37.3 创建卡密管理页面 `admin/card-keys/index.tsx`（展示库存数量和使用情况）
  - 验证：批量导入后库存数量正确；重复卡密被跳过并报告数量
  - 需求：需求 9.1、9.6、9.7

- [x] 38. 文章管理（分站管理员）
  - [x] 38.1 创建 `app/Http/Controllers/Admin/ArticleController.php`（CRUD）
  - [x] 38.2 创建文章管理页面：`admin/articles/index.tsx`、`admin/articles/edit.tsx`（含富文本编辑器）
  - 验证：发布文章后前台可访问；删除后返回 410
  - 需求：需求 14.1、14.4、14.5


## 第十五阶段：插件系统

- [x] 39. 插件基础框架
  - [x] 39.1 创建 `app/Plugins/AbstractPlugin.php`（getName()、getVersion()、register()、onEnable()、onDisable() 抽象类）
  - [x] 39.2 创建 `app/Services/PluginManager.php`（boot()、loadPlugin()，异常捕获不影响主流程）
  - [x] 39.3 在 AppServiceProvider 中调用 PluginManager::boot()
  - [x] 39.4 创建 `plugins/` 目录和示例插件（DiscountPlugin）
  - [x] 39.5 创建 `app/Http/Controllers/Admin/PluginController.php`（index、启用/禁用）
  - [x] 39.6 创建插件管理页面 `admin/plugins/index.tsx`
  - 验证：插件抛出异常时主流程不中断；禁用插件后其监听器不再触发
  - 需求：需求 10.4、10.5、10.6、10.7、7.11


## 第十六阶段：属性测试（正确性验证）

- [x] 40. 属性测试：域名唯一性与 Host 路由（Property 1、2）
  - [x] 40.1 编写 `tests/Feature/Middleware/TenantMiddlewareTest.php`
    - 测试：创建两个相同域名的 Station 应失败（唯一约束）
    - 测试：100 次随机域名，Host 头路由到正确 Station
    - 测试：未知域名路由到主站
  - 需求：需求 1.1、1.2、1.3

- [x] 41. 属性测试：订单总价计算（Property 3）
  - [x] 41.1 编写 `tests/Unit/Services/OrderServiceTest.php`
    - 测试：100 次随机单价（0.01~1000）× 随机数量（1~100），结果等于 bcmul(price, qty, 2)
    - 测试：浮点数输入不产生精度误差
  - 需求：需求 3.4

- [x] 42. 属性测试：余额支付原子性（Property 4、5）
  - [x] 42.1 编写 `tests/Feature/Users/BalanceTest.php`
    - 测试：余额充足时，支付后余额精确减少，日志记录正确（100 次随机金额）
    - 测试：余额不足时，支付被拒绝，余额不变，无日志记录
  - 需求：需求 3.6、3.7、6.5

- [x] 43. 属性测试：订单号唯一性（Property 6）
  - [x] 43.1 编写 `tests/Unit/Services/OrderServiceTest.php`（追加）
    - 测试：并发创建 50 个订单，所有 order_no 两两不同
  - 需求：需求 3.10

- [x] 44. 属性测试：支付签名验证（Property 7）
  - [x] 44.1 编写 `tests/Unit/Support/Payment/EpayAdapterTest.php`
    - 测试：100 次随机参数，正确签名后 verifyCallback 返回 true
    - 测试：修改任意参数值后 verifyCallback 返回 false
    - 测试：修改签名字符后 verifyCallback 返回 false
  - 需求：需求 5.3

- [x] 45. 属性测试：支付回调幂等性（Property 8）
  - [x] 45.1 编写 `tests/Feature/Orders/PaymentCallbackTest.php`
    - 测试：同一订单重复回调 3 次，订单状态和余额与第一次处理后相同
  - 需求：需求 5.6

- [x] 46. 属性测试：价格模板计算（Property 9、10）
  - [x] 46.1 编写 `tests/Unit/Services/PriceServiceTest.php`
    - 测试：100 次随机基础价格 × 随机倍数，结果等于 bcmul(price, multiplier, 4)
    - 测试：enforce_min_price=true 时，结果不低于基础价格
    - 测试：同时存在固定价格和倍数模板时，返回固定价格
  - 需求：需求 8.2、8.4、8.8

- [x] 47. 属性测试：卡密分配（Property 11、12）
  - [x] 47.1 编写 `tests/Feature/CardKeys/CardKeyFulfillmentTest.php`
    - 测试：库存 S >= 数量 Q 时，分配后未使用卡密减少 Q，订单状态为 Completed
    - 测试：库存 S < 数量 Q 时，订单状态为 Failed，余额退回
    - 测试：同一批卡密导入两次，数据库数量与导入一次相同
  - 需求：需求 9.3、9.4、9.7、4.5、4.6

- [x] 48. 属性测试：推广奖励计算（Property 13）
  - [x] 48.1 编写 `tests/Feature/Promotions/PromotionRewardTest.php`
    - 测试：100 次随机订单金额 × 随机比例，奖励等于 bcmul(amount, rate, 2)
    - 测试：比例为 0 时不发放奖励，但推广关系记录存在
  - 需求：需求 13.3、13.7

- [x] 49. 属性测试：签到每日唯一性（Property 14）
  - [x] 49.1 编写 `tests/Feature/Users/CheckinTest.php`
    - 测试：同一用户同一天第一次签到成功，余额增加
    - 测试：同一用户同一天第二次签到被拒绝，余额不变
  - 需求：需求 6.6、6.7


## 第十七阶段：异常处理与安全加固

- [x] 50. 全局异常处理
  - [x] 50.1 创建业务异常类层次（`app/Exceptions/BusinessException.php` 及子类：InsufficientBalanceException、InsufficientCardKeyStockException、OrderAlreadyPaidException、InvalidPaymentSignatureException、StationDisabledException、PluginExecutionException）
  - [x] 50.2 在 `bootstrap/app.php` 配置全局异常处理（业务异常返回 422，签名无效记录安全日志，插件异常记录后继续）
  - 验证：业务异常返回 422 JSON；签名无效时 security 日志有记录
  - 需求：需求 16.3、16.7

- [x] 51. 路由与安全配置
  - [x] 51.1 配置前台路由（`routes/web.php`，含 TenantMiddleware、throttle）
  - [x] 51.2 配置管理后台路由（`routes/admin.php`，含 admin/super_admin 中间件）
  - [x] 51.3 配置支付回调路由（排除 CSRF）
  - [x] 51.4 配置 TypeScript 类型定义文件（`resources/js/types/models.ts`、`enums.ts`）
  - 验证：所有路由按设计文档正确注册；CSRF 排除仅限回调路由
  - 需求：需求 16.3、16.4、16.9

