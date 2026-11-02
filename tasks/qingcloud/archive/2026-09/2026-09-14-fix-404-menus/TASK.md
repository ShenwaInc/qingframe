# [QC-004] 修复 5 个 404 菜单（T1）

- **任务ID**：QC-004（ROADMAP 槽位 T1，P0）
- **状态**：已完成 <!-- 待开始 / 进行中 / 已完成 / 已搁置 / 已取消 -->
- **创建日期**：2026-09-14
- **完成日期**：2026-09-14
- **关联任务**：QC-003（菜单核验发现断链）；后续 T2/QC-005 将逐项走查验收本任务

## 背景与目标

QC-003 菜单逐项核验发现 5 个菜单项点击即 404（框架分发规则：路由无方法段默认
`main()`，方法缺失 `method_exists` 失败即 `abort(404)`，见框架
`app/Http/Controllers/Console/ModuleController.php:78`）：

| 菜单 | 路由 | 缺口 |
| --- | --- | --- |
| 应用-下载记录 | `application/download` | 控制器方法与视图双缺 |
| 秘钥-Secret Key管理 | `secretKey` | 控制器只有 `index()` 无 `main()` |
| 团队-部门管理 | `team` | 控制器只有 `index()` 无 `main()` |
| 系统-参数设置 | `system` | 控制器只有 `index()` 无 `main()` |
| 销售-发票管理 | `sales/invoice` | `invoice()` 方法缺（`invoiceRecord`/`invoiceTitle` 页面实际存在） |

目标：5 个菜单全部可达，且页面有真实数据/功能，不是空壳。

## 范围

- **涉及**（均在 `addons/qingcloud/`）：
  - `app/Controllers/web/SecretKeyController.php`、`TeamController.php`、`SystemController.php`（补 `main()` 别名）
  - `app/Controllers/web/ApplicationController.php` + `app/Services/ApplicationService.php` + `views/application/download.blade.php`（新增下载记录页）
  - `app/Controllers/web/SalesController.php`（补 `invoice()` 入口）+ `views/sales/invoice_record.blade.php`、`invoice_title.blade.php`（页内 tab 互切）
- **不涉及**：框架文件、菜单源 `MenuService.php`（选择补方法而非改菜单路由）、数据库结构（无迁移）、其它应用

## 需求要点 / 实施方案

1. **main() 别名方案**（secretKey/team/system）：仿 `ApplicationController::main()` 既有先例
   （`return $this->index($request)`），不改菜单路由，避免牵动菜单缓存与权限数据。
2. **下载记录页**：数据源 `cloud_application_download` 表（模型 `CloudApplicationDownload` 已有，
   关联 site/application/version 均已定义）；`ApplicationService` 增 `downloads()` 列表方法
   （application_id/site_id 筛选 + 分页，风格对齐既有 `list()`）；控制器 `download()` 方法 +
   `views/application/download.blade.php`（结构仿 `site/request_log.blade.php`，筛选表单可用 GET 提交）。
   仪表盘已有入口 `IndexController:48 applicationDownloadUrl`，本页补齐后链接同步生效。
3. **发票管理入口**：`SalesController::invoice()` 委托 `invoiceRecord()`（该控制器已有
   markInvoiced/uploadInvoice 委托先例）；开票记录/发票抬头两视图头部加 tab 互切导航，
   聚合"发票管理"语义且零重复代码。
4. 无数据库结构变更、无升级脚本 → `manifest.json` 版本号不需提升。

## 验收标准

- [x] `/console/m/qingcloud/secretKey`、`/console/m/qingcloud/team`、`/console/m/qingcloud/system` 返回 200，内容与各自 index 页一致（CLI 渲染验证 34418/35004/45144 bytes；HTTP 层未登录 302 跳登录，登录态走查归 T2）
- [x] `/console/m/qingcloud/application/download` 返回 200，列表读 `cloud_application_download` 真实数据（含关联应用/版本/站点），筛选与分页参数生效（渲染 33560 bytes，application_id=999999 筛选后正确显示空态，表内现 0 行属正常——尚无下载行为）
- [x] `/console/m/qingcloud/sales/invoice` 返回 200，展示开票记录，可与发票抬头页互切（渲染 33232 bytes，tab 导航与互切链接均存在）
- [x] `php -l` 语法检查全部通过（6 个 PHP 文件，Docker qingframe-php 容器 PHP 7.4）；改动仅限 `addons/qingcloud/`（9 文件 +244/-2，提交 42a322d）
- [x] ROADMAP 菜单对照表 5 项 ❌ → ✅，T1 状态同步（汇总计数按逐项实数修正为 ✅21/⚠️10/❌0）

## 关联文档

- [ROADMAP.md](../../ROADMAP.md)（任务队列 T1 / 菜单对照表）
- [QC-003 TASK](../../archive/2026-09/2026-09-14-menu-analysis-roadmap/TASK.md)（断链发现记录）

## 结果摘要（完结时填写）

- **修复内容**（提交 `42a322d`，dev-main，9 文件 +244/-2）：
  - `SecretKeyController`/`TeamController`/`SystemController` 各补 `main()` 别名委托 `index()`
    （仿 `ApplicationController::main()` 既有先例，未改菜单路由与 MenuService）。
  - `ApplicationController::download()` + `ApplicationService::downloads()`（application_id/site_id
    筛选 + 分页，with 关联 application/version/site）+ 新视图 `views/application/download.blade.php`
    （GET 筛选表单可用、分页导航、空态/关联删除兜底显示）；仪表盘 `applicationDownloadUrl` 入口同步生效。
  - `SalesController::invoice()` 委托 `invoiceRecord()`；`invoice_record`/`invoice_title` 两视图头部
    加"开票记录｜发票抬头"tab 互切导航。
- **验证**：容器内 `php -l` 全过；CLI bootstrap 直调 5 个方法均渲染成功（33-45KB HTML）；
  筛选参数生效、tab 链接存在；HTTP 层 5 路由由 404 变 302（未登录跳登录，符合预期）。
- **无数据库结构变更**，manifest.json 版本号未动；登录态下的浏览器走查归 T2/QC-005。
- **遗留**：下载记录页筛选下拉的站点维度目前按站点ID输入框实现（站点表无独立下拉数据源需求，
  如后续需要可换站点下拉）；`cloud_application_download` 现无数据，列表为空态属正常。
