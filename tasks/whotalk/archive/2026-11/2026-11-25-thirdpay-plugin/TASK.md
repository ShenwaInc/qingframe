# TASK · applePay → thirdPay 插件改造（第三方支付：微信虚拟支付 + Apple 内购）

- 任务 ID：WT-010
- 创建日期：2026-11-25
- 状态：已完成（2026-11-25）
- 应用：whotalk（`addons/whotalk/plugin/thirdPay`，独立 git 仓库）
- 依据：《小程序虚拟支付 xpay 改造方案》、微信官方《虚拟支付·企业/个体户》、Apple《App Store Server API / Server Notifications V2》

## 目标

把仅支持 iOS 内购的 `applePay` 插件改造为统一第三方支付插件 `thirdPay`，覆盖：

1. 微信小程序虚拟支付（xpay）后端：下单签名、查单兜底、发货推送（含验签/AES 解密）、退款。
2. Apple 应用内购（IAP）后端：`verifyReceipt` 兼容验票 + App Store Server API 交易反查、App Store Server Notifications V2 处理。
3. 后台虚拟商品 CRUD（跨渠道统一商品表）。
4. 支付回调接口（xpay 消息推送、Apple 通知）与幂等发货。
5. 退款业务：后台发起（微信）、退款回调/通知处理、权益回滚（余额/积分/VIP）。

## 范围与非目标

- 仅改 `addons/whotalk/`（插件目录 + 主模块的兼容别名路由/插件目录索引）。
- 不改框架本体（`app/ servers/ routes/ config/` 等）。
- 不改前端 `whotalk_uniapp`（仅提供接口契约与调用说明；保留 `applePay.trade` 兼容别名，避免旧客户端立即失效）。

## 关键设计决定

| 项 | 决定 |
| --- | --- |
| 插件标识 | `thirdPay`（目录/Manifest/路由/类名统一） |
| 商品表 | 新建 `whotalk_thirdpay_product`，升级脚本把 `whotalk_apple_product` 数据按 `channel=apple` 迁入（幂等，不删原表） |
| 订单表 | 新建 `whotalk_thirdpay_order`；`out_trade_no` 唯一，一个业务单 `tid` 可对应多次渠道下单尝试 |
| 退款表 | 新建 `whotalk_thirdpay_refund`，记录渠道退款单与结果 |
| 发货幂等 | 订单级 `status` 条件更新 + 事务；重复回调/查单直接短路 |
| 权益发放 | 插件自建：`balance`（余额）、`credit`（积分）、`vip`（会员时长+分组）、`none`（仅记单，人工发货） |
| 资金收敛 | 写 `whotalk_paylog.status=1` + `core_paylog.status=1`，退款置 `whotalk_paylog.status=3` |
| Apple 通知可信性 | 通知只做解析；能用 App Store Server API 时以官方反查为准，未配置时退款记录落「待人工确认」不自动回滚 |
| 回调入口 | `/api/m/whotalk/thirdPay/notify/wechat`、`/notify/apple`，URL 需带 `?i=<平台ID>`（runtime 中间件要求） |

## 验收标准

- `php -l` 全部文件通过（PHP 7.2 语法）。
- 插件可安装：`PluginService::install('thirdPay')` 成功，三张表建立、`whotalk_paylog` 的 `is_virtual`/`transaction_id` 保留。
- 后台可完成商品增删改查、订单查询、微信退款发起、Apple 退款人工确认、渠道配置保存。
- 接口可用：xpay 签名、查单补发、发货推送、Apple 验票、Apple 通知。
- 卸载脚本 `Schema::dropIfExists()` 清理本插件三张表。
