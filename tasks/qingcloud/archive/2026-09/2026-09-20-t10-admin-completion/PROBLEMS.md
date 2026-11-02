# 问题记录 · [QC-013] T10 管理端需求补齐

> 每个问题一节，编号递增。

## P-01 两个视图表格为硬编码假数据（已解决）

- **现象**：user/order 与 team/task 视图 200 但表格内容是写死的示例行（ORD-20260624-001/张三、
  王五/赵工），未绑定 $list。
- **原因**：静态模板阶段产物，逻辑实现时未替换表格体；走查判定"模块内容引用数"无法暴露。
- **解决**：随本任务真实化（@forelse 绑定 + 状态标签映射 + 空态）。
- **影响/遗留**：走查判定标准升级备忘——页面级验证应含关键数据绑定检查（本次已对三页补做）。

## P-02 CloudTeamTask 缺日期/数组 cast（已解决）

- **现象**：transferTask 中 $task->end_at->isPast() 报 "Call to a member function on string"。
- **原因**：模型 casts 仅 created_at/updated_at；start_at/end_at（timestamp）/attachments（json）缺失，
  与既往 CloudCode/CloudSecretKey/CloudDeveloper 同类问题。
- **解决**：补 start_at/end_at=datetime、attachments=array。
- **影响/遗留**：建议后续任务统一审计全部模型 casts（暂未立项，ROADMAP 未列）。
