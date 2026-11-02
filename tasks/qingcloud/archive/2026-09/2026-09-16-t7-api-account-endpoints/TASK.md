# [QC-010] API 账户查询类 4 端点补全（T7）

- **任务ID**：QC-010（ROADMAP 槽位 T7，P2；G5 账户查询类闭合）
- **状态**：已完成
- **创建日期**：2026-09-16
- **完成日期**：2026-09-16
- **关联任务**：QC-002（G5 登记）

## 实施内容

需求 5.4 账户组 10 端点中缺 4 个，本次补齐（AccountController，纯读表）：

| 端点 | 数据口径 | 说明 |
| --- | --- | --- |
| account/myCodes | cloud_code where user_id | type/status 筛选 + 分页 |
| account/mySecretKeys | cloud_secret_key where user_id | **secret_key 掩码回显**（首6+******+末4），完整密钥仅创建时可见 |
| account/myServices | cloud_order 且 product_type='service' | 已购订单切片，口径同 orders |
| account/myBundles | cloud_order 且 product_type='bundle' | 同上 |

设计说明：cloud_application_service/cloud_bundle 是目录表（无 user_id 列），
"我的增值服务/额度套餐"无独立持有表，采用订单切片口径（与 orders 一致），文档已注明。
增值服务/额度套餐购买入口（orderCreate 扩展 product_type）不在本任务范围。

## 验收结果

- [x] 4 端点 code=0（api-verify A15-A18）；myCodes 缺 user_id 被拒
- [x] 核销后 myCodes 持有关联验证（D5b：items>=1）
- [x] api-verify 全量 **60 PASS / 0 FAIL**（+6 用例）
- [x] API 文档新增 1.11-1.14 节 + 控制器方法清单更新
- [x] php -l 通过；纯读表无结构变更（manifest 不提升）

## 结果摘要

- 提交：AccountController +4 方法（myProductOrders 复用切片查询）；api-verify +6 用例；
  API 文档 4 节。G5 账户查询类 4 端点闭合，G5 剩余为开发者财务发票类 ~9（T8）。
