# 问题记录 · [QC-011] T8 开发者财务发票类端点

> 每个问题一节，编号递增。

## P-01 CloudInvoiceRecord fillable 与表结构不符（已解决）

- **现象**：模型 fillable 声明 order_sn/user_id，表实际列为 order_id（无这两列）——任何
  create 都会 MassAssignment 丢 order_id，且传入不存在列会 SQL 异常。
- **原因**：模型按早期设计写，建表迁移与之脱节；此前发票无写入路径从未触发。
- **解决**：fillable 对齐真实列（order_id），补 apply_at/invoiced_at/uploaded_at 日期 cast，
  移除无引用的 user() 关联（grep 确认现引用均为 Title/Order 的 user 关联）。

## P-02 CloudDeveloper cert_data 缺 array cast（已解决）

- **现象**：cert_data 为 json 列但模型无 cast，写数组会失败（Array to string）。
- **解决**：补 cert_data=array、expire_at=datetime cast。certify/annualReview 依赖此修复。
