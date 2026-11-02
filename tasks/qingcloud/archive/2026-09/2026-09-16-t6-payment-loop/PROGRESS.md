# 进度日志 · [QC-009] T6 支付闭环

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-09-16 —— 任务完结
- 实施：OrderController::pay(cashier)+submit pay_url；site.php payResult/refundResult 落地；
  OrderService paySuccess(幂等+流水)/refundDone/applyRefund(Refund 真实退款)；
  管理端 refund 改 applyRefund。
- 验证：CLI 11/11；HTTP 收银台 200（归属校验分支 ✓）；paylog module=qingcloud ✓；
  api-verify 回归 54 PASS。CLI 环境 MICRO_SERVER 常量缺失属框架入口限制（同 QingRelease），非缺陷。
- 测试数据清理完毕。归档，INDEX/ROADMAP 同步，git 提交。

### 2026-09-16 —— 任务创建
- 读支付文档 22（cashier 参数/模块标识）+ PaymentService 源码（payResult/refundResult 分发：
  $ret 含 tid/uniontid/fee/type 等，应用订单按 module 分发到 \Addons\{m}\site）。
- 勘察：site.php 为 Todo 骨架；app submit 只返回 JSON 无支付入口；OrderService::paySuccess
  无幂等无后续动作；管理端 refund 调 cancel 对 paid 订单必失败；Refund($no,'tid') 为退款入口。
