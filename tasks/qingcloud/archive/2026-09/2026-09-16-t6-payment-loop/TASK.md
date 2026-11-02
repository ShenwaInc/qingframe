# [QC-009] 支付闭环：cashier 收银台 + payResult/refundResult 回调（T6）

- **任务ID**：QC-009（ROADMAP 槽位 T6，P1，依赖 T3① 已落地；G2 缺口闭合）
- **状态**：已完成
- **创建日期**：2026-09-16
- **完成日期**：2026-09-16
- **关联任务**：QC-007（订单口径已统一 cloud_order）；G2 登记于 QC-002

## 实施内容

1. **用户端唤起收银台**（app/OrderController）：
   - 新增 `pay()`：校验归属/状态 → `serv('payment')->cashier([tid=order_sn, amount, subject], 'qingcloud')`
   - `submit()` 响应增加 `pay_url`；0 元单直接走 paySuccess（与回调路径一致）
2. **site.php 回调落地**（原为 Todo 骨架）：
   - `payResult`：notify → OrderService::paySuccess（幂等）+ 异常日志；return → message 跳订单详情
   - `refundResult` → OrderService::refundDone
3. **OrderService**：
   - `paySuccess` 幂等化 + cloud_user_flow 购买正流水（流水失败不阻断，Log 可对账）
   - `refundDone`：refunded + 负流水（幂等）
   - `applyRefund`：paid → `serv('payment')->Refund(order_sn,'tid')` 真实退款（异步回调落地）；
     pending → 直接取消；refunded/canceled → 友好提示
4. **管理端 SalesController::refund** 改走 applyRefund（原调 cancel 对已支付订单必然失败）。

## 验收结果

- [x] CLI 11/11：pending 创建→notify 回调 paid+paid_at+流水 99.5→重复回调幂等（流水不重复）→
      refund 回调 refunded+流水 -99.5→退款幂等→pending 退款=取消→已退款提示
- [x] HTTP 收银台：正确归属 200 渲染"收银台"页；错误归属/不存在订单 → 温馨提示拦截
- [x] paylog 落库：ims_core_paylog tid=T6HTTPxxx fee=66.00 **module=qingcloud**（回调分发正确）
- [x] api-verify 全量回归 54 PASS / 0 FAIL；php -l 全过；无结构变更（manifest 不提升）
- [x] 测试数据（订单/流水/paylog）已全部清理

## 结果摘要

- 支付全链路：下单(JSON+pay_url) → 收银台(cashier) → 支付中心 → notify 回调 site.php::payResult
  → 订单 paid + 流水；退款：管理端 applyRefund → 支付服务 Refund → refundResult 回调 → refunded + 负流水。
- 本地为模拟回调验证（无真实支付渠道）；生产接渠道后回调链路无需改动。
- 商品权益发放（授权/额度）留 TODO：依赖商品-权益映射定义（未在 T6 范围）。
