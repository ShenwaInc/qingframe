# SM-022 — 订单在线支付对接（payment 服务，1.13.1）

## 背景

`servers/payment` 已拉取（PaymentService 1.1.18），把 SM-021 的支付占位替换为真实在线支付。

**环境结论（重要）**：本机暂不可用真实支付 ——
1. 服务未注册：`microserver` 表无 payment 记录、`core_paylog` 未建表（install.php 未执行）；
2. **本机 PHP 7.4.33 缺 gmp 扩展**，payment 的 install.php 首行就强制要求（`throw ... gmp扩展`）。

因此本轮交付「服务就绪即用」的完整对接代码 + 契约级测试（直接调用回调方法验证业务逻辑），
并在服务不可用时给出可读的降级原因。

## payment 服务契约（读源码确认）

| 环节 | 方法 | 关键约定 |
|------|------|---------|
| 下单 | `orderBuild(['tid','amount','subject','openid'], 'swa_meeting')` | 写 `core_paylog`；同 tid 幂等；module 决定回调路由 |
| 收银台 | `cashier([...], 'swa_meeting')` | 返回收银台视图（微信/支付宝/余额） |
| 支付回调 | `payResult($tid)` → 模块 `site.php::payResult($ret)` | `$ret = tid/fee/type/from/...`；`from=notify|return` |
| 退款 | `Refund($tid, 'tid')` → 内部 `refundResult()` → 模块 `site.php::refundResult($params)` | 退款成功与否由 payment 判定，业务逆向由模块完成 |

## 实现

### PayGateway（新增，约 170 行）

- `available()` / `unavailableReason()`：探测服务（目录/扩展/注册表/core_paylog/启用状态），
  分别给出「缺 gmp」「服务未启用」「未配置商户」等可读原因
- `buildOrder()` / `cashier()`：封装参数与 module，失败返回 null 不抛异常
- `refund()`：调 `Refund($ordersn,'tid')`，错误信息透传

### 链路改造

- `orderCreate`：0 元商品仍直接履约；付费商品下单后**直接唤起收银台**；服务不可用则跳订单页并提示具体原因
- `orderPay`：真正唤起收银台（替换 SM-021 的占位提示）
- `site.php::payResult($ret)`（替换旧的 VIP 时长版实现）：
  - 校验订单存在、**金额一致**（防伪造回调）
  - `fulfillOrder()` 幂等履约（套餐/加量包到账）
  - 回写 `pay_channel / pay_remark`
- `site.php::refundResult($params)`：按 tid 找订单 → `revertOrder()` 逆向
- `MeetingAppController::revertOrder()`（抽公共）：套餐降级免费版 / 该订单加量包余额归零，幂等
- 后台 `order refund`：**先走 payment 原路退款**（逆向由回调完成）；
  未走在线支付的订单（后台手动确认）或服务不可用时，自动降级为本地逆向，提示中注明原因

### 文案

- 用户端订单页：由「支付通道接入中」改为「支持微信/支付宝在线支付，支付成功即时到账」
- 后台订单页：说明已接入原路退款与兜底逻辑

## 验证（pay-flow-test.php，21 项全绿）

1. 服务探测：available() 布尔、不可用原因、实例一致性
2. 支付回调：履约到账、幂等、金额不一致拦截、未知单号、缺单号
3. 加量包订单：到账记录生成（balance=100）、配额叠加
4. 退款回调：套餐降级免费版、加量包余额归零并作废、重复回调幂等
5. 后台兜底：手动确认履约（fulfillOrder）、本地逆向（revertOrder）

回归：后端冒烟 28/28、QuotaService 13/13、页面 53/15/19/49/40、Blade 16+18、契约 48/0、路由通过。

## 上线前必须完成（运维）

1. 安装 gmp 扩展（PHP 7.4）：`brew install gmp` + 用 phpize 编译 PHP 源码 `ext/gmp`，或换带 gmp 的 PHP 发行版
2. 后台「服务管理」安装并启用「支付服务」（会创建 core_paylog 等表）
3. 在支付服务「支付配置」中开通微信/支付宝并填商户号、证书、回调域名
4. 回调地址确认：框架 `/payment/notify/{payment}`、`/payment/response/{payment}`（App PaymentController 已存在）
5. 真实小额支付验证：下单 → 收银台 → 支付 → 订单变已支付且权益到账 → 后台退款原路退回

## 已知边界

- 微信内支付依赖用户 openid（取 `swa_meet_user.openid`；为空时走 H5/扫码）
- 已产生的会议消耗不随退款回收；套餐退款仅降级，不清加量包（加量包订单退款会清该订单余额）
- `cashier()` 的收银台是 payment 自带视图，样式与会议应用不同（跨应用跳转属预期）
