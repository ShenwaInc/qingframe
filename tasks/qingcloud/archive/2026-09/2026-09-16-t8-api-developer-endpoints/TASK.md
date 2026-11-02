# [QC-011] API 开发者财务发票类 9 端点补全（T8）

- **任务ID**：QC-011（ROADMAP 槽位 T8，P2，依赖 T3 已完成；G5 完全闭合）
- **状态**：已完成
- **创建日期**：2026-09-16
- **完成日期**：2026-09-16
- **关联任务**：QC-002（G5 登记）；QC-009（订单/流水口径）；ROADMAP #17（年审 API 缺）

## 差集分析与实施

需求 5.5 开发者组 16 项 vs 已实现 11 项，本次补 9 个（DeveloperController 5.5.12-5.5.20）：

| 端点 | 口径 |
| --- | --- |
| certify / certStatus / annualReview | cloud_developer（年审=仅 approved 发起、材料入 cert_data、复用管理端审批流） |
| myGoods | cloud_application_goods ∈ 名下应用 |
| orders（卖出） | cloud_order where product_id ∈ 我的商品（pay_status 筛选） |
| withdrawRecords | cloud_user_flow type=withdraw |
| invoiceApplicable | 我的 paid 订单 ∖ 已申请发票的 |
| invoiceApply | 校验归属/已支付/未申请过/抬头归属 → cloud_invoice_record(pending) |
| invoiceRecords | cloud_invoice_record ∈ 我的订单（status 筛选），关联 order 展示 |

**发票归属口径**：cloud_invoice_record 无 user_id 列，经 order.user_id 间接归属（文档注明）。
「开具发票」动作是平台侧（管理端 invoiceDo/invoiceUpload 已有），开发者侧为申请+查询。

## 顺手修复的既有缺陷

1. CloudInvoiceRecord 模型 fillable 声明 order_sn/user_id 但表实际列为 order_id（一旦写入即
   MassAssignment 丢字段）→ 对齐真实列 + 补 apply_at 等日期 cast + 移除无引用的 user() 关联。
2. CloudDeveloper 的 cert_data（json 列）缺 array cast（写数组必失败）→ 补 cast + expire_at。

## 验收结果

- [x] api-verify 全量 **71 PASS / 0 FAIL**（+11 用例：认证三态/年审拒绝/卖出订单/提现记录/
      发票全链路 seed paid 订单→可开票→申请→重复被拒→pending 记录→无效订单被拒）
- [x] API 文档新增 1.15 节（9 端点表）+ DeveloperController 清单更新
- [x] php -l 通过；纯读表+复用既有服务（manifest 不提升）

## 结果摘要

G5 API 缺口（账户查询 4 + 开发者财务发票 9）全部闭合。需求 5.4/5.5 端点 26/26 全数实现。
