# 需求文档

## 简介

祥云代刷网 v8.94 重构项目，目标是将原 PHP 5.6 时代的自助下单平台，用 PHP 8.3+ 现代语法和 Laravel 13 + React (Inertia.js) 技术栈进行全面重构。系统核心是一个支持多租户（主站 + 分站）的自助下单平台，用户可在平台上购买各类社交媒体增长服务（如粉丝、点赞、播放量等），支持多种支付方式、自动处理订单、分站独立运营等功能。

所有内容更名为归梦商城1.0.0，所有代码无需加密

## 词汇表

- **Platform（平台/主站）**：整个系统的根节点，由超级管理员管理，可创建和管理多个分站
- **Station（分站）**：主站开通的子站点，拥有独立域名、独立商品价格、独立前端模板，由分站管理员运营
- **SuperAdmin（超级管理员）**：主站管理员，拥有全局管理权限
- **StationAdmin（分站管理员）**：分站的运营者，管理本站商品、订单、用户
- **User（用户）**：在某个分站注册的普通用户，可下单、充值、查询订单
- **Guest（游客）**：未登录的访问者，可浏览商品和查询订单
- **Product（商品）**：可供购买的服务项目，如"抖音粉丝 1000 个"
- **Category（商品分类）**：商品的分组，如"抖音服务"、"微博服务"
- **Order（订单）**：用户提交的一次购买请求
- **PriceTemplate（价格模板）**：分站用于覆盖商品默认价格的规则集合，支持倍数和固定价格两种模式
- **Payment（支付）**：用户完成订单付款的行为，支持支付宝、微信、余额等方式
- **Balance（余额）**：用户账户内的预存金额，可用于支付订单
- **CardKey（卡密）**：预生成的激活码，用于自动发卡类商品
- **Ticket（工单）**：用户向管理员提交的售后请求
- **Plugin（插件）**：通过钩子机制扩展系统功能的模块
- **Hook（钩子）**：系统在特定事件发生时触发的扩展点
- **Promotion（推广）**：用户通过推广链接带来新订单后获得奖励的机制
- **Article（文章）**：站点发布的内容页面，用于 SEO 和公告
- **ApiSupplier（API 供应商）**：通过第三方 API 自动处理订单的外部服务商
- **OrderStatus（订单状态）**：枚举值，包括 Pending（待处理）、Processing（处理中）、Completed（已完成）、Failed（失败）、Refunded（已退款）、Cancelled（已取消）
- **ProductType（商品类型）**：枚举值，包括 SelfOperated（自营）、ApiConnected（API 对接）、CardKey（卡密发卡）
- **PaymentMethod（支付方式）**：枚举值，包括 Alipay（支付宝）、Wechat（微信支付）、QQ（QQ 支付）、Balance（余额支付）、ThirdParty（第三方聚合支付）

## 需求

### 需求 1：多租户分站系统

**用户故事：** 作为超级管理员，我希望能够创建和管理多个分站，以便让不同的运营者在同一套系统上独立运营自己的代刷业务。

#### 验收标准

1. THE Platform SHALL 支持创建多个 Station，每个 Station 拥有唯一的独立域名
2. WHEN 一个 HTTP 请求到达系统时，THE Platform SHALL 根据请求的 Host 头自动识别当前所属的 Station
3. IF 请求的域名未匹配任何 Station，THEN THE Platform SHALL 将请求路由到主站
4. THE Station SHALL 拥有独立的商品价格配置（通过 PriceTemplate 实现）
5. THE Station SHALL 支持配置独立的前端主题模板
6. WHEN StationAdmin 登录管理后台时，THE Platform SHALL 仅展示该 Station 范围内的数据
7. THE SuperAdmin SHALL 能够启用或禁用任意 Station
8. IF 一个 Station 被禁用，THEN THE Platform SHALL 对该 Station 域名的所有前台访问返回维护页面
9. THE Station SHALL 支持配置独立的 SEO 信息（站点标题、关键词、描述）
10. THE Platform SHALL 支持为每个 Station 单独配置可用的 PaymentMethod 列表

### 需求 2：商品分类与商品管理

**用户故事：** 作为 StationAdmin，我希望能够管理商品分类和商品，以便为用户提供结构清晰的服务目录。

#### 验收标准

1. THE Platform SHALL 支持创建、编辑、删除 Category，Category 支持排序
2. THE Product SHALL 属于一个 Category
3. THE Product SHALL 包含以下属性：名称、描述、单价、最小购买数量、最大购买数量、ProductType、状态（启用/禁用）
4. WHEN ProductType 为 ApiConnected 时，THE Product SHALL 关联一个 ApiSupplier 及其对应的商品 ID
5. WHEN ProductType 为 CardKey 时，THE Product SHALL 从 CardKey 库存中自动发放
6. THE SuperAdmin SHALL 能够设置商品的全局基础价格
7. WHEN 一个 Station 配置了 PriceTemplate 时，THE Platform SHALL 使用 PriceTemplate 中的价格覆盖商品全局价格
8. THE PriceTemplate SHALL 支持两种定价模式：倍数模式（基础价格 × 倍数）和固定价格模式
9. IF 商品库存（针对 CardKey 类型）不足，THEN THE Platform SHALL 在商品详情页显示"暂时缺货"并禁止下单
10. THE Product SHALL 支持配置"需要填写的参数"列表（如：目标链接、用户名等），每个参数包含名称、提示文字、验证规则

### 需求 3：自助下单流程

**用户故事：** 作为 User 或 Guest，我希望能够快速完成下单，以便购买我需要的服务。

#### 验收标准

1. WHEN User 或 Guest 访问商品详情页时，THE Platform SHALL 展示商品名称、描述、单价、最小/最大购买数量及所需填写的参数表单
2. WHEN User 提交订单时，THE Platform SHALL 验证所有必填参数均已填写且符合各自的验证规则
3. IF 任意必填参数验证失败，THEN THE Platform SHALL 返回具体的字段错误信息，不创建 Order
4. WHEN 订单参数验证通过时，THE Platform SHALL 计算订单总价（单价 × 数量）并展示支付页面
5. THE Platform SHALL 支持以下 PaymentMethod：Alipay、Wechat、QQ、Balance、ThirdParty
6. WHEN User 选择 Balance 支付且余额充足时，THE Platform SHALL 直接扣减余额并将 Order 状态设为 Processing
7. IF User 选择 Balance 支付但余额不足，THEN THE Platform SHALL 返回错误提示，不创建 Order
8. WHEN User 选择在线支付方式时，THE Platform SHALL 跳转至对应支付渠道的支付页面
9. WHEN 支付渠道回调通知支付成功时，THE Platform SHALL 将 Order 状态更新为 Processing 并触发订单处理流程
10. THE Platform SHALL 为每个 Order 生成唯一的订单号
11. WHEN Order 创建成功时，THE Platform SHALL 向 User（若已登录）发送站内通知
12. THE Platform SHALL 支持 Guest 下单，Guest 下单时须填写联系方式（手机号或邮箱）用于查询订单

### 需求 4：订单自动处理

**用户故事：** 作为平台运营者，我希望订单能够自动处理，以便减少人工干预并提升用户体验。

#### 验收标准

1. WHEN Order 状态变为 Processing 时，THE Platform SHALL 根据 ProductType 触发对应的处理逻辑
2. WHEN ProductType 为 ApiConnected 时，THE Platform SHALL 通过 Laravel 队列异步调用 ApiSupplier 接口提交订单
3. WHEN ApiSupplier 返回成功响应时，THE Platform SHALL 记录供应商订单 ID 并保持 Order 状态为 Processing
4. WHEN ApiSupplier 返回失败响应时，THE Platform SHALL 将 Order 状态设为 Failed 并记录失败原因
5. WHEN ProductType 为 CardKey 时，THE Platform SHALL 从库存中取出对应数量的 CardKey 并将其写入 Order 的发货内容字段，同时将 Order 状态设为 Completed
6. IF CardKey 库存不足以满足订单数量，THEN THE Platform SHALL 将 Order 状态设为 Failed 并触发退款流程
7. WHEN ProductType 为 SelfOperated 时，THE Platform SHALL 将 Order 保持为 Processing 状态，等待 StationAdmin 手动处理
8. THE Platform SHALL 通过 Laravel 队列定期（每 5 分钟）查询 ApiConnected 类型 Order 的最新状态
9. WHEN ApiSupplier 回报订单已完成时，THE Platform SHALL 将 Order 状态更新为 Completed
10. WHEN Order 状态变为 Completed 或 Failed 时，THE Platform SHALL 向 User（若已登录）发送状态变更通知
11. IF 退款条件满足（Order 为 Failed 且使用 Balance 支付），THEN THE Platform SHALL 自动将订单金额退回至 User 余额

### 需求 5：支付系统

**用户故事：** 作为 User，我希望能够通过多种支付方式完成付款，以便灵活选择适合自己的支付渠道。

#### 验收标准

1. THE Platform SHALL 支持对接易支付等第三方聚合支付平台，通过统一接口处理 Alipay、Wechat、QQ 支付
2. WHEN 发起支付请求时，THE Platform SHALL 生成带有订单信息和签名的支付跳转链接
3. WHEN 第三方支付平台发送异步回调时，THE Platform SHALL 验证回调签名的合法性
4. IF 回调签名验证失败，THEN THE Platform SHALL 忽略该回调并记录安全日志
5. THE Platform SHALL 支持同步回调（用户支付后跳转）和异步回调（服务器间通知）两种回调模式
6. WHEN 同一订单收到重复的支付成功回调时，THE Platform SHALL 保持幂等性，不重复处理
7. THE Platform SHALL 记录每一笔支付的完整流水（金额、渠道、时间、状态、回调原始数据）
8. THE SuperAdmin SHALL 能够为每个 Station 独立配置支付渠道的商户号、密钥等参数
9. WHEN 用户发起余额充值时，THE Platform SHALL 支持通过在线支付方式充值，充值成功后实时更新 User 余额

### 需求 6：用户系统

**用户故事：** 作为 User，我希望能够注册账号、管理余额和查看消费记录，以便更方便地使用平台服务。

#### 验收标准

1. THE Platform SHALL 支持用户通过用户名/邮箱 + 密码方式注册账号（通过 Laravel Fortify 实现）
2. THE Platform SHALL 支持用户通过用户名/邮箱 + 密码方式登录
3. WHEN User 注册时，THE Platform SHALL 将 User 关联到当前访问的 Station
4. THE User SHALL 拥有独立的 Balance 账户，初始余额为 0
5. THE Platform SHALL 记录 User 的每一笔余额变动（充值、消费、退款、签到奖励），包含变动金额、变动后余额、变动原因
6. WHEN User 每日首次登录时，THE Platform SHALL 允许 User 执行签到操作以获得签到奖励（奖励金额由 StationAdmin 配置）
7. IF User 当日已签到，THEN THE Platform SHALL 拒绝重复签到请求并返回提示信息
8. THE User SHALL 能够查看自己的订单列表，支持按状态筛选
9. THE User SHALL 能够查看自己的余额变动记录，支持分页
10. THE Platform SHALL 支持 User 申请提现，提现申请由 StationAdmin 审核
11. WHEN User 提交提现申请时，THE Platform SHALL 冻结对应金额，待审核通过后扣减余额并解冻
12. IF 提现申请被拒绝，THEN THE Platform SHALL 解冻被冻结的金额并恢复至 User 余额

### 需求 7：管理后台

**用户故事：** 作为 SuperAdmin 或 StationAdmin，我希望拥有功能完整的管理后台，以便高效管理平台的各项业务。

#### 验收标准

1. THE Platform SHALL 为 SuperAdmin 提供独立的管理后台入口，与前台用户界面分离
2. THE SuperAdmin SHALL 能够管理所有 Station（创建、编辑、启用/禁用）
3. THE SuperAdmin SHALL 能够管理全局 Product 和 Category（增删改查、排序）
4. THE SuperAdmin SHALL 能够管理 ApiSupplier（添加、编辑、测试连通性）
5. THE SuperAdmin SHALL 能够查看全平台的订单列表，支持按 Station、状态、时间范围筛选
6. THE SuperAdmin SHALL 能够手动修改 Order 状态并记录操作日志
7. THE StationAdmin SHALL 能够管理本 Station 的 PriceTemplate
8. THE StationAdmin SHALL 能够管理本 Station 的用户列表（查看、调整余额、封禁）
9. THE StationAdmin SHALL 能够处理本 Station 的提现申请（审核通过/拒绝）
10. THE Platform SHALL 在管理后台首页展示统计面板，包含：今日订单数、今日收入、总用户数、待处理工单数
11. THE SuperAdmin SHALL 能够管理插件（启用/禁用）
12. THE Platform SHALL 记录所有管理员操作日志，包含操作人、操作时间、操作内容

### 需求 8：价格模板系统

**用户故事：** 作为 StationAdmin，我希望能够为本站设置独立的商品价格，以便灵活定价并获取利润空间。

#### 验收标准

1. THE StationAdmin SHALL 能够为本 Station 创建一个或多个 PriceTemplate
2. THE PriceTemplate SHALL 支持倍数模式：Station 售价 = 全局基础价格 × 倍数系数
3. THE PriceTemplate SHALL 支持固定价格模式：为指定 Product 设置固定的 Station 售价
4. WHEN 同一 Product 同时匹配倍数模式和固定价格模式时，THE Platform SHALL 优先使用固定价格模式
5. THE StationAdmin SHALL 能够将 PriceTemplate 应用到整个 Category 或单个 Product
6. WHEN User 在某 Station 查看商品价格时，THE Platform SHALL 展示经 PriceTemplate 计算后的 Station 售价
7. IF 某 Product 未被任何 PriceTemplate 覆盖，THE Platform SHALL 使用全局基础价格作为该 Station 的售价
8. THE Platform SHALL 确保 Station 售价不低于全局基础价格（防止亏本销售），该下限可由 SuperAdmin 配置是否强制执行

### 需求 9：卡密系统

**用户故事：** 作为 StationAdmin，我希望能够管理卡密库存并实现自动发卡，以便销售激活码类商品。

#### 验收标准

1. THE StationAdmin SHALL 能够批量导入 CardKey 到指定 Product 的库存中
2. THE Platform SHALL 记录每个 CardKey 的状态：未使用、已使用、已作废
3. WHEN ProductType 为 CardKey 的 Order 支付成功时，THE Platform SHALL 自动从库存中取出对应数量的未使用 CardKey
4. WHEN CardKey 被分配给 Order 时，THE Platform SHALL 将 CardKey 状态更新为已使用，并记录关联的 Order ID
5. THE User SHALL 能够在订单详情页查看已发放的 CardKey 内容
6. THE StationAdmin SHALL 能够查看 CardKey 库存数量及使用情况
7. IF 导入的 CardKey 与库存中已有的 CardKey 重复，THEN THE Platform SHALL 跳过重复项并在导入结果中报告重复数量

### 需求 10：插件与钩子系统

**用户故事：** 作为开发者，我希望系统提供插件扩展机制，以便在不修改核心代码的情况下扩展业务逻辑。

#### 验收标准

1. THE Platform SHALL 提供基于 Laravel 事件系统实现的 Hook 机制
2. THE Platform SHALL 在以下关键节点触发 Hook：beforeOrderSubmit（订单提交前）、afterOrderCreated（订单创建后）、afterPaymentSuccess（支付成功后）、homeLoaded（首页加载时）、beforeUserRegister（用户注册前）
3. WHEN beforeOrderSubmit Hook 被触发时，THE Platform SHALL 允许插件修改或拒绝订单数据
4. THE Plugin SHALL 通过实现指定接口并放置于 plugins 目录下完成注册
5. THE SuperAdmin SHALL 能够在管理后台启用或禁用已安装的 Plugin
6. WHEN 一个 Plugin 被禁用时，THE Platform SHALL 不再触发该 Plugin 注册的任何 Hook 监听器
7. IF 一个 Plugin 在执行过程中抛出异常，THEN THE Platform SHALL 捕获异常、记录错误日志，并继续执行后续流程，不影响主业务

### 需求 11：订单查询（游客）

**用户故事：** 作为 Guest，我希望能够通过订单号查询订单进度，以便在不注册账号的情况下跟踪我的订单。

#### 验收标准

1. THE Platform SHALL 提供公开的订单查询页面，无需登录即可访问
2. WHEN Guest 输入有效的订单号时，THE Platform SHALL 展示该订单的状态、商品名称、下单时间、数量
3. IF 输入的订单号不存在，THEN THE Platform SHALL 返回"订单不存在"提示，不暴露其他信息
4. THE Platform SHALL 对订单查询接口实施频率限制，每个 IP 每分钟最多查询 20 次
5. IF 查询频率超过限制，THEN THE Platform SHALL 返回 429 状态码并提示用户稍后再试
6. WHEN Order 的 ProductType 为 CardKey 且状态为 Completed 时，THE Platform SHALL 在查询结果中展示已发放的 CardKey 内容

### 需求 12：工单系统

**用户故事：** 作为 User，我希望能够提交工单寻求售后支持，以便解决订单问题。

#### 验收标准

1. THE User SHALL 能够创建 Ticket，Ticket 须关联一个 Order 并填写问题描述
2. THE Platform SHALL 支持 Ticket 的多轮回复（User 和 StationAdmin 均可回复）
3. THE Ticket SHALL 拥有以下状态：Open（待处理）、Replied（已回复）、Closed（已关闭）
4. WHEN StationAdmin 回复 Ticket 时，THE Platform SHALL 将 Ticket 状态更新为 Replied 并通知 User
5. WHEN User 回复已处于 Replied 状态的 Ticket 时，THE Platform SHALL 将 Ticket 状态更新为 Open
6. THE StationAdmin SHALL 能够关闭 Ticket，关闭后 User 不能再回复
7. THE StationAdmin SHALL 能够在管理后台查看所有 Open 状态的 Ticket 列表，支持按时间排序

### 需求 13：推广分享系统

**用户故事：** 作为 User，我希望能够通过推广链接获得奖励，以便通过分享赚取收益。

#### 验收标准

1. THE Platform SHALL 为每个 User 生成唯一的推广链接
2. WHEN Guest 通过推广链接访问并完成注册时，THE Platform SHALL 记录该 User 的推广来源
3. WHEN 被推广 User 完成付款订单时，THE Platform SHALL 按照 StationAdmin 配置的比例向推广者发放奖励至其 Balance
4. THE Platform SHALL 记录每一笔推广奖励的明细（推广者、被推广者、关联订单、奖励金额）
5. THE User SHALL 能够在个人中心查看自己的推广记录和累计奖励金额
6. THE StationAdmin SHALL 能够配置推广奖励比例（按订单金额的百分比）
7. IF 推广奖励比例配置为 0，THEN THE Platform SHALL 不发放推广奖励，但仍记录推广关系

### 需求 14：文章与 SEO 系统

**用户故事：** 作为 StationAdmin，我希望能够发布文章并管理 SEO 配置，以便提升站点的搜索引擎排名。

#### 验收标准

1. THE StationAdmin SHALL 能够创建、编辑、删除 Article，Article 包含标题、内容、分类、SEO 关键词、SEO 描述
2. THE Platform SHALL 为每篇 Article 生成 SEO 友好的 URL（基于标题的 slug）
3. THE Platform SHALL 在 Article 详情页的 HTML head 中输出对应的 meta keywords 和 meta description
4. THE StationAdmin SHALL 能够为 Station 配置全局 SEO 信息（站点标题、关键词、描述）
5. THE Platform SHALL 支持 Article 分类管理
6. WHEN Article 被删除时，THE Platform SHALL 对原 URL 返回 410 Gone 状态码，而非 404
7. THE Platform SHALL 生成站点地图（sitemap.xml），包含所有已发布 Article 的 URL

### 需求 15：API 供应商对接

**用户故事：** 作为 SuperAdmin，我希望能够对接多个第三方 API 供应商，以便自动处理 ApiConnected 类型的订单。

#### 验收标准

1. THE Platform SHALL 支持对接遵循标准代刷 API 协议的第三方 ApiSupplier（包含下单、查询状态两个接口）
2. WHEN 向 ApiSupplier 提交订单时，THE Platform SHALL 通过 Laravel 队列异步执行，避免阻塞用户请求
3. THE Platform SHALL 记录与 ApiSupplier 之间的每次 HTTP 请求和响应（用于排查问题）
4. THE SuperAdmin SHALL 能够测试 ApiSupplier 的连通性（发送测试请求并展示响应）
5. IF ApiSupplier 接口连续失败超过配置的阈值次数，THEN THE Platform SHALL 发送告警通知给 SuperAdmin
6. THE Platform SHALL 支持为每个 ApiSupplier 配置独立的请求超时时间和重试次数
7. WHEN ApiSupplier 返回余额不足错误时，THE Platform SHALL 将 Order 状态设为 Failed 并通知 SuperAdmin 充值

### 需求 16：系统配置与安全

**用户故事：** 作为 SuperAdmin，我希望系统提供完善的配置管理和安全机制，以便保障平台稳定运行。

#### 验收标准

1. THE Platform SHALL 使用 PHP 8.3 枚举（Enum）定义所有状态常量（OrderStatus、ProductType、PaymentMethod 等）
2. THE Platform SHALL 使用 Laravel 队列处理所有异步任务（API 调单、状态同步、通知发送）
3. THE Platform SHALL 对所有用户输入进行验证和转义，防止 SQL 注入和 XSS 攻击
4. THE Platform SHALL 对管理后台所有接口实施身份验证，未认证请求返回 401 状态码
5. THE Platform SHALL 对敏感操作（删除数据、修改余额）记录操作日志，包含操作人 ID、IP 地址、操作时间
6. THE Platform SHALL 使用 Laravel Fortify 处理用户认证，支持双因素认证（2FA）
7. THE Platform SHALL 对支付回调接口实施签名验证，拒绝签名无效的请求
8. WHILE 系统处于维护模式时，THE Platform SHALL 对所有前台请求返回维护页面，管理后台不受影响
9. THE Platform SHALL 支持通过环境变量（.env）配置所有敏感参数（数据库、支付密钥、API 密钥等）
10. THE Platform SHALL 在开发环境使用 SQLite，在生产环境使用 MySQL，通过 Laravel 数据库配置切换，无需修改业务代码
