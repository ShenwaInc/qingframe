# SM-021 — 身份角色重构：订阅制套餐 + 时长计费 + 客户端套餐中心（1.13.0）

## 需求与决策

| # | 需求 | 落地决策（用户确认） |
|---|------|--------------------|
| 1 | 取消会员/管理员身份 | 移除 level 等级（后台筛选/行内切换/编辑页下拉/管理员下拉全部去掉）；会议 mode 改为固定公开、不再参与权限 |
| 2 | 套餐与用户一对一，注册即有套餐，无可用则自动建「免费版」 | `swa_meet_user_package` 改一对一订阅（加 `monthly_minutes/minutes_used/period_key/is_default`）；`QuotaService::ensureSubscription()` 惰性分配；免费版=60 分钟/月、10 人、免费、长期 |
| 3 | 可用时长 = 每月分配 + 加量包剩余 − 本月已用；为 0 不能建会并引导升级；入会不受影响 | 公式落在 `QuotaService::quota()`；建会前 `assertCanCreate()`（API 返回 1001 引导、快速开始跳「我的套餐」）；加量包改独立余额（`boost_buy.minutes_left`） |
| 4 | 参会人数受创建者套餐限额限制 | 建会时快照 `room.max_members`；`room_ping` 用心跳成员缓存校验（超限拒绝新进入，创建者放行） |
| 5 | 后台可设视频时长消耗倍数（默认 1） | 设置页「视频会议时长消耗倍数」→ setting key `video_multiplier`；计费 = 时长 × 倍数（语音固定 1） |
| 6 | 客户端 5 页（我的套餐/升级/订单/我的加量包/购买加量包） | 独立 Blade + 共享 `_account_head` 样式（腾讯会议蓝 #1C6EFF）；个人中心挂入口；建会页显示余量 |
| 7 | 对接 payment 完成购买/退款 | **payment 服务当前不存在**（servers/payment 缺失），按决策做**占位**：下单→待支付→后台「手动确认支付」履约；退款=标记+套餐降级+加量包余额作废；`fulfillOrder()` 已抽好，接支付回调只需替换触发点 |

## 核心实现

### 数据模型（4 个迁移，迁移数 20→23→24）

- `upgrade_package_to_subscription`：package 加 `is_default`；user_package 加 4 列并**清空旧分钟池数据**（订单保留）
- `create_swa_meet_usage_log_table`：时长消耗流水（实际/计费/来源拆分/透支分钟/周期）
- `add_quota_fields_to_swa_meet_room`：`max_members/duration_minutes/charge_minutes/settled`
- `add_subscription_fields_to_order`：`otype/item_id/item_title/minutes/months/paytime/pay_channel/refund_status/refundtime`

### QuotaService（约 400 行）

- `ensureSubscription()`：无订阅→分配免费版；有订阅→跨月重置已用（自然月、不结转）；换套餐当月已用归零并同步 `minutes_left`
- `quota()`：可用 = 月度剩余 + 加量包余额；附 `max_members`、`expired`
- `settleRoom()`：幂等结算（`room.settled`），时长向上取整到分钟，× 视频倍数；**先扣月度、再扣加量包（按到期近优先）**，不足部分记 `over_minutes` 透支
- `settleUserRooms()` / `settlePendingRooms()`：懒结算（异常退出兜底），挂载于 `closeExpiredRooms`
- `grantBoost()` / `assignPackage()`：购买/赠送/升级的统一入口

### 建会与计费链路

- `RoomService::assertCanCreate()` 前置校验；`createRoom`/`getOrCreateActiveRoom` 快照限额
- `MeetingApiController::createRoom` 删除旧的「身份 + credit 预扣」，改为配额校验（错误码 1001）
- `closeRoom` 结束时立即结算；`roomPing` 校验人数上限
- `MeetingAppController::fulfillOrder()`：订单履约（套餐=assignPackage，加量包=grantBoost），幂等

### 客户端 5 页 + 后台订单管理

- 路由：`package_center / package_upgrade / orders / my_boosts / boost_shop / order_create / order_pay / order_cancel`
- 后台新增「订单管理」（列表/4 卡/确认支付/退款/取消），manifest permissions 登记

## 验证

- **QuotaService 测试 13/13**（免费版自动创建、加量包叠加、×2 计费、幂等、超额先月后包+透支、跨月重置、语音不计倍、限额、升级清零）
- 后端接口冒烟 **28/28**（新增订单列表/确认支付履约/退款）
- 页面测试：user 53（等级用例改为「不存在」断言）、package 15、setting 19、boost 49、package-record 40、dashboard 29、image-picker 17
- Blade 16/16（console）+ 18/18（entry）、契约 48/0、路由检查通过

## 遗留 / 待接入

- **payment 服务**：`servers/payment` 与 `App\Services\PayService` 均缺失。当前订单可下单、可后台手动确认、可退款标记；接入时替换 `orderPay()` 的 TODO 与后台 `refund` 的 TODO，`fulfillOrder` 可直接复用为回调处理
- 退款目前不自动回滚「已开会产生的消耗」，套餐降级不清零加量包（属于已使用权益）
- 旧 `credit` 体系（swa_meet_user.credit）保留字段但不再参与建会判断
- 参会人数依赖 15 秒心跳缓存，极端情况下（网络抖动）可能短暂多算/少算 1 人

## 待实机确认

1. 新用户首次进「我的套餐」自动出现「免费版 · 60 分钟」
2. 可用时长为 0 时建会页提示并可跳转升级；快速开始跳「我的套餐」
3. 开会 10 分钟（倍数 1）→「本月已用」+10；后台把倍数改 2 后再开会翻倍
4. 免费版 10 人上限：第 11 人进会被拒
5. 升级套餐（0 元免费版可直接开通；付费单进「我的订单」待支付）→ 后台确认支付后套餐生效
6. 后台退款：套餐降级免费版 / 加量包余额归零
