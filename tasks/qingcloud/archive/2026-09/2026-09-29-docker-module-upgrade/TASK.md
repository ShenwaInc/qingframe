# [QC-016] qingcloud 应用 Docker 内升级：页面操作无效排查 + 容器内直接执行

- **任务ID**：QC-016
- **状态**：已完成 <!-- 2026-09-29 升级执行成功 + 页面无效根因定案，当日收官 -->
- **创建日期**：2026-09-29
- **完成日期**：2026-09-29
- **关联任务**：QC-015（菜单审计期间 manifest 已提至 1.0.8，库中登记停留 1.0.3）

## 背景与目标

用户原话（2026-09-29）："轻如云服务中台 帮我在docker中执行应用升级，我在页面操作似乎无效
`http://localhost:8000/console/module`"。

目标：把 `ims_modules` 中 qingcloud 的版本登记从 1.0.3 升级到 manifest.json 当前版本
1.0.8/2026092802（迁移此前开发期均已手动执行过，无待跑结构变更），并查明页面升级
操作无效的原因。

## 勘察结论（2026-09-29）

- 库 `ims_modules.version`=1.0.3；manifest=1.0.8；42 个迁移全部已在 `ims_migrations`
  登记（含 2026_09_28_000002），无待跑结构变更 → 升级实际只差元数据登记更新。
- `ims_gxswa_cloud` 无 `laravel_module_qingcloud` 行 → `ModuleService::upgrade()` 的
  "已是最新版本"短路不生效，本地升级链路理论上可走通。
- `manifest.json` 的 `upgrade.content` 为空且应用目录无 upgrade.php → 升级脚本环节
  被跳过（本次无脚本要跑，不影响）。
- 页面"本地升级"按钮显示条件（DEVELOPMENT + version_compare(manifest>库)）均满足；
  "无效"疑点在 terminal 弹窗/云端检测环节，待复现确认。

## 范围

- **涉及**：Docker 容器内触发 `ModuleService::upgrade('qingcloud','local')`（等价页面
  本地升级链路）；如需代码修复则限 `addons/qingcloud/`（含 manifest upgrade 脚本登记）。
- **不涉及**：框架 ModuleService/ModuleController 修改（除非用户授权）；云端升级通道
  （本地 Docker 无云端）。

## 验收标准

- [x] 容器内升级执行成功：`ims_modules.version`=1.0.3→1.0.8；页面渲染数据
      `localUpgradable=false`、action 仅剩"分配/卸载"（tinker 调 CloudService 等价验证
      "本地升级"按钮消失）
- [x] 页面操作无效的原因查明并留痕（U-01：js-terminal 依赖 SwaSocket 信令服务，
      Docker 未部署 → onConnect 不触发 → 请求从未发出；见 PROBLEMS.md）
- [x] 升级后功能抽查正常：`/` 200、`/console/module` 302→login、
      `/console/m/qingcloud/index/main` 302（路由+模块加载正常）、
      `/api/m/qingcloud/application/list?i=1` 200+全量 JSON
- [x] api-verify 回归：**78 PASS / 0 FAIL**（脚本实位于 `addons/qingcloud/devtools/
      api-verify.php`，初次全盘搜索因 find 深度不足误判丢失；容器内
      `-e QC_BASE=http://nginx` 跑通）

## 结果摘要

升级以容器内 tinker 直调 `ModuleService::upgrade('qingcloud','local')` 完成（返回
bool(true)）+ `CacheService::flush()` 收尾，库中版本登记 1.0.3→1.0.8，迁移环节 no-op
（结构早已最新）。页面"无效"定案为前端 terminal 机制的 WebSocket 依赖（本地未部署
SwaSocket），后端链路完好；后续如需页面可用需部署信令服务（框架 servers/ 范畴）。
api-verify 全量 78 PASS / 0 FAIL 无回退；零代码改动，无提交。

## 关联文档

- `app/Services/ModuleService.php::upgrade()`（框架升级链路，只读参考）
- `app/Http/Controllers/Console/ModuleController.php::doUpgrade()`
- `addons/qingcloud/manifest.json`
