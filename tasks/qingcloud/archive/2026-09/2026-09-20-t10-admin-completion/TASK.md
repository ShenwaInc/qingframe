# [QC-013] 管理端需求补齐：购买记录导出 + 事项转结 + 工单动作（T10）

- **任务ID**：QC-013（ROADMAP 槽位 T10，P2）
- **状态**：已完成
- **创建日期**：2026-09-20
- **完成日期**：2026-09-20
- **关联任务**：QC-003（菜单核验 ⚠️ 项 #20/#21/#25）；T12（通知渠道接入后补发真实通知）

## 实施内容

### 1. 购买记录导出（菜单 #20）
- `UserController::orderExport`：CSV 流式导出（UTF-8 BOM Excel 兼容），沿用列表筛选（keyword/pay_status）。
- `user/order` 视图：**原表格为硬编码假数据，一并真实化**（@forelse 绑定）+ 导出按钮（携带筛选）。

### 2. 事项转结（菜单 #25，需求 271）
- `TeamService::transferTask`：仅逾期未完结事项可转结；原事项 status=transferred（只读），
  复制生成新事项（transferred_from 关联、进度清零、新结束时间），双向 task log。
- `TeamController::taskTransfer` + `team/task` 视图：**原表格亦为硬编码假数据，一并真实化**，
  逾期红显+转结按钮（prompt 输入新截止时间）、已转结只读标识（↩#原事项）、进度快捷更新。

### 3. 工单动作（菜单 #21，需求 227/229/237）
- `WorkOrderService::verify`（已验证：待核查→待处理，执行人手动或自动调度）；
  `completeProcess`（处理完成：待处理/处理中→待验收，验收人手动或自动调度）；
  `notifyCustomer`（通知客户反馈：已指定执行人且处理中/已处理时，记录通知日志；
  真实短信/推送待 T12 接入后在 TODO 处补发）；
  `autoDispatch`（自动调度：未完成工单最少的团队成员优先）。
- `WorkOrderController` 三动作 + 工单列表操作列按状态显示三按钮。

### 顺手修复
- `CloudTeamTask` 模型缺 start_at/end_at datetime cast 与 attachments array cast
 （transferTask 的 isPast() 在字符串上崩溃，与既往 Code/SecretKey cast 缺失同类老毛病）。

## 验收结果

- [x] CLI 11/11：转结（生成/状态/日志/已转结再转拒/未逾期转拒）、工单（verify 自动调度选中唯一成员/
      pending_process、completeProcess→pending_accept、pending_accept 通知拒、processing 通知成功+日志）
- [x] HTTP：CSV 导出 200（attachment 头 + UTF-8 BOM + 真实数据行）；三页面 200+模块内容；
      新元素确认（task 转结/进度 x20、order 导出 x2、工单三按钮 x5）
- [x] api-verify 回归 71 PASS / 0 FAIL；php -l 全过；无结构变更（manifest 不提升）

## 结果摘要

菜单 ⚠️ 项 #20/#21/#25 的需求缺口全部补齐（31 菜单剩余 ⚠️ 仅 #27 订单双表口径已由 T6 落地、
#10 已由 T4 落地——ROADMAP 同步更新）。两个视图的硬编码假数据表（user/order、team/task）
真实化。通知客户反馈当前为记录型通知，T12 短信/推送接入后补发真实通知（代码已留 TODO）。
