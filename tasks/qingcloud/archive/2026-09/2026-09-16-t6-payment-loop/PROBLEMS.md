# 问题记录 · [QC-009] T6 支付闭环

> 每个问题一节，编号递增。

## P-01 管理端退款对已支付订单必然失败（已解决）

- **现象**：SalesController::refund 调 orderService->cancel，而 cancel 对 paid 订单抛
  "已支付订单不允许取消"——已支付订单无法退款。
- **解决**：T6 引入 applyRefund：paid 订单走支付服务 Refund(tid) 真实退款（异步回调落地），
  pending 订单直接取消，refunded/canceled 给友好提示。
- **影响/遗留**：本地无支付渠道配置，真实退款的渠道侧行为待生产验证（回调链路已就绪）。

## P-02 CLI 无法调 serv('payment')（环境限制，非缺陷）

- **现象**：CLI 验证脚本调 serv('payment') 报 MICRO_SERVER 常量未定义。
- **原因**：框架 Web 入口定义的常量，CLI bootstrap 不含（与 T1 QingRelease 同类）。
- **解决**：支付链路验证改用 HTTP 层（真实请求 pay 页）+ 直调 service/回调方法组合完成。
