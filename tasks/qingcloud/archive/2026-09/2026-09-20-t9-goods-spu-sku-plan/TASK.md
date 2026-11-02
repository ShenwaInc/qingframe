# [QC-012] 商品订阅制三表模型改造（T9）

- **任务ID**：QC-012（ROADMAP 槽位 T9，P2；2026-09-20 定稿方案实施）
- **状态**：已完成
- **创建日期**：2026-09-20
- **关联任务**：QC-006 决策④（已变更）、QC-009（paySuccess 履约衔接）

## 实施清单（依定稿）

1. 迁移 4 个：create cloud_goods / cloud_goods_sku / cloud_goods_plan 三表（独立 create 迁移，
   install glob 兼容）+ 存量迁移（旧 cloud_application_goods → SPU+单SKU+单周期档，删旧表及索引）。
2. 模型：CloudGoods/CloudGoodsSku/CloudGoodsPlan 新建；删 CloudApplicationGoods；
   修正 CloudApplication 等关联。
3. GoodsService 重写：SPU/SKU/plan CRUD + getPlan 购买单元 + 移除 syncToMall。
4. 管理端：goods 列表（SPU+SKU/plan 概览）+ goods_edit 三层编辑页（SPU 信息/SKU 绑定应用/
   SKU 内周期档）+ SKU/plan 增删改动作 + 应用列表"发布商品"入口（app_id 预置）。
5. API：orderCreate 改 plan_id 购买单元（价格快照）；developer/saveGoods 对齐新模型；
   市场查询（application/detail）返回商品 SKU+周期档。
6. 履约：paySuccess 从 plan 快照 period_days（0=永久）写入订单/流水上下文；
   站点维度授权发放维持 TODO（需站点上下文，业务语义未定义）。
7. install.php 检测数 33→36、glob 放宽 `*_create_cloud_*_table.php`；uninstall 同步。
8. manifest 1.0.5→1.0.6；api-verify F 组改 plan_id 链路；API 文档更新。

## 验收标准

- [x] 三表建立（goods/sku/plan）、旧表 cloud_application_goods 已删（mall_goods_id 随表消亡）、存量 16 行迁移为 SPU+SKU+plan、已支付订单 product_id 重指新 plan
- [x] 管理端三层页可用（goods 列表含 SKU/周期概览 x3 新元素、goodsEdit 三层 x6 新元素；4 种入口形态 200）
- [x] orderCreate plan_id 下单成功（api-verify F 组：code=0 + plan 快照 id/period_days=365 断言）
- [x] api-verify 全量 **77 PASS / 0 FAIL**（+2：plan 快照/白名单回归）
- [x] uninstall glob 放宽 drop 三表；install 预期 33→36
- [x] php -l 全过；manifest 1.0.6/2026092002

## 结果摘要（完结时填写）

- **迁移**：000006-000008 三表 + 000009 存量迁移（16 行→SPU"测试商品"+SKU"标准版"+plan"终身授权"，
  订单 product_id 重指）；旧表/旧模型 CloudApplicationGoods/CloudApplicationService::mallGoods 关联全删。
- **模型**：CloudGoods/CloudGoodsSku（display_name）/CloudGoodsPlan（period_label：0=终身/月/年）；关联
  CloudApplication::goodsSkus、CloudOrder::product→Plan。
- **服务**：GoodsService 重写（list/detail/save/publishFromApplication/saveSku/deleteSku/savePlan/
  deletePlan/getPlan/planSellable/planIdsByOwner/toggleStatus），syncToMall 联动残留移除。
- **管理端**：goods 列表重写（SPU+SKU+周期档概览/筛选）；goods_edit 三层编辑页（SPU 表单/SKU 增删/
  周期档增删改）；publishGoods 发布入口（应用资料建 SPU+预置 SKU）。
- **API**：orderCreate（api/app 双端）改 plan_id 购买单元（可售校验+价格快照+plan 回显，兼容旧参名）；
  developer/saveGoods 改 SKU 展示名+可选 plan；earnings/withdraw/orders/myGoods 口径改 plan/sk 链；
  ApplicationService::detail 预加载 goodsSkus.plans。
- **履约衔接**：订单 product_name 含周期快照；period_days 履约扩展点就绪（站点维度授权发放仍留待业务定义）。
- **Dashboard**：商品统计改 SPU 口径（SKU/周期档计数）。
- **验证**：api-verify 77 PASS/0 FAIL；管理端 7 页走查 200；api-verify seed 幂等三行。
