# [QC-003] 菜单逐项功能核验 + 建立实时任务计划（ROADMAP）

- **任务ID**：QC-003
- **状态**：已完成
- **创建日期**：2026-09-14
- **完成日期**：2026-09-14
- **关联任务**：QC-002（差距分析结论）；后续任务见 [ROADMAP.md](../../ROADMAP.md)

## 背景与目标

用户要求：查询 qingcloud 菜单 → 按菜单逐项分析功能 → 建立实时任务计划。
菜单源为 `app/Services/MenuService::getAllMenu()`（sidebar.blade.php 渲染），
逐项核验 路由→控制器方法→视图 的可达性与需求覆盖，产出可持续维护的
`tasks/qingcloud/ROADMAP.md`（实时任务计划）。

## 范围

- **涉及**：只读分析 `addons/qingcloud/`（MenuService、web 控制器、views）；
  框架分发逻辑（Console/ModuleController.php）仅阅读；新建 `tasks/qingcloud/ROADMAP.md`
- **不涉及**：代码改动；框架修改；其它应用

## 需求要点 / 实施方案

1. 取菜单源（MenuService 31 项）。
2. 逐项映射 路由→控制器@方法→视图，核验存在性。
3. 用框架分发规则判定默认方法（segment2 缺省 = main()，方法缺失 = 404）。
4. 结合 QC-002 缺口（G1-G9）给每个菜单项标注功能完成度。
5. 建立 ROADMAP.md：菜单对照表 + 任务队列（T1-T13 → QC-004~QC-015）+ 推进顺序。

## 验收标准

- [x] 菜单完整取出（9 一级 / 31 菜单项）
- [x] 逐项核验完成：✅20 / ⚠️9 / ❌5（判定依据框架分发代码行号）
- [x] 实时任务计划 ROADMAP.md 建立（含状态同步规则与变更记录节）
- [x] INDEX.md 登记 QC-003 并指向 ROADMAP

## 结果摘要（完结时填写）

- **菜单可达性**：31 项中 5 项点击即 404——
  ①应用-下载记录（application/download：方法+视图双缺）
  ②秘钥-Secret Key管理、③团队-部门管理、④系统-参数设置
  （路由无方法段→默认 main()，而 SecretKey/Team/System 控制器只有 index() 无 main()，
  分发层 method_exists 失败即 abort(404)，见 ModuleController.php:78）
  ⑤销售-发票管理（sales/invoice：invoice 方法+视图双缺，invoice_record/title 视图实际存在）。
- **功能缺口映射**：⚠️9 项的缺口全部映射到 QC-002 的 G 编号并落入任务队列
  （G4 版本扫描→T5、G3 swa_mall→T9、G7 订单口径→T6、G1 ucenter→T3 决策、
  购买记录导出/事项转结/工单通知反馈→T10）。
- **实时任务计划**：`tasks/qingcloud/ROADMAP.md` 建立并生效——含 31 项菜单对照表、
  T1-T13 任务队列（映射 QC-004~QC-015）、推进顺序建议、变更记录节；
  状态同步规则已写入文件头（任务创建/状态变更须同步本表，与 INDEX.md 联动）。
- **仪表盘核验**：DashboardService 含 getStats/getSalesTrend/getTodoItems/
  getPendingItems/getActivities，需求四要素（指标/趋势/待办/动态）覆盖。
