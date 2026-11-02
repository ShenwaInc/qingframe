# 进度日志 · [QC-003] 菜单逐项功能核验 + 建立实时任务计划

---

### 2026-09-14 17:15 —— 任务完成
- 菜单源确认：manifest.json 无 menu 节；实际菜单在 MenuService::getAllMenu()（31 项），sidebar.blade.php 渲染。
- 逐项核验 9 个 web 控制器方法与 views 后判定：✅20 / ⚠️9 / ❌5。
- 404 定罪依据：框架分发 segment2 缺省='main'（ModuleController.php:30），方法缺失 abort(404)（:78），无 site.php 回退（site.php 无任何 doWeb* 方法）。
- 建立 tasks/qingcloud/ROADMAP.md（实时任务计划：菜单对照表 + T1-T13 任务队列）。
- 任务完成，待归档。

### 2026-09-14 —— 任务创建
- 用户指令：查询菜单 → 逐项功能分析 → 建立实时任务计划。
