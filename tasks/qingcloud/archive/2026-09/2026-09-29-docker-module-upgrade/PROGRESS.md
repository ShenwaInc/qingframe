# PROGRESS — QC-016 qingcloud Docker 内应用升级

## 2026-09-29 执行与收官

- **升级执行**（容器内，等价页面"本地升级"链路 doUpgrade→ModuleService::upgrade）：
  `echo '...' | docker exec -i qingframe-php sh -c "cd /var/www/html && php artisan tinker"`
  调用 `\App\Services\ModuleService::upgrade("qingcloud","local")` → `bool(true)`
  （CLI 下 MSService::TerminalSend 报 PHP Notice 属无 session 上下文噪音，不影响结果）。
  随后补跑 `\App\Services\CacheService::flush()`（对齐控制器 doUpgrade 的收尾动作）。
- **结果**：`ims_modules` qingcloud version 1.0.3 → **1.0.8**（title 等元数据同步 manifest）；
  迁移环节 no-op（42 个迁移开发期均已执行，无结构变更）。
- **页面数据验证**（tinker 调 CloudService::getLocalModules）：version=1.0.8、
  localUpgradable=false、action 仅剩"分配/卸载"——"本地升级"按钮已消失。
- **HTTP 抽查**：`/` 200；`/console/module` 302→login（未登录正常）；
  `/console/m/qingcloud/index/main` 302（模块路由正常）；
  `/api/m/qingcloud/application/list?i=1` 200 + 49 应用全量 JSON（i=2 亦 200）。
  直访不带 `?i=N` 的 404 为 AppRuntime 平台上下文既有行为（U-02），与升级无关。
- **api-verify 回归补跑（收官前）**：脚本实位于 addons/qingcloud/devtools/api-verify.php
  （初次搜索深度不足误判丢失），MSYS_NO_PATHCONV=1 + QC_BASE=http://nginx 跑通：
  **78 PASS / 0 FAIL**，基线无回退。
- **U-01 定案**：页面无效根因 = js-terminal 依赖 SwaSocket WebSocket 信令服务，
  本地 Docker 未部署该服务 → onConnect 不触发 → 升级请求从未发出。
- 任务完结：TASK.md 验收核对，归档 archive/2026-09/。

## 2026-09-29 勘察

- 库 `ims_modules`：qingcloud version=1.0.3（2026-09-16 前后安装登记），manifest.json=1.0.8/2026092802。
- `ims_migrations`：qingcloud 全部 42 个迁移已登记，无待跑结构变更（开发期均手动 `migrate --path` 执行）。
- `ims_gxswa_cloud`：仅 `swa_framework_laravel` 一行，无 qingcloud 组件 → 升级版本短路不生效。
- manifest `upgrade.content=""` 且无 upgrade.php 文件 → 升级脚本环节跳过（本次无脚本需求）。
- `.env`（宿主与容器一致）：APP_DEVELOPMENT=1、APP_UNIACID=0 → "本地升级"按钮显示条件满足。
- 升级链路：module/upgrade → doUpgrade → ModuleService::upgrade('qingcloud','local') →
  （跳过脚本）→ migrate（no-op）→ 更新 ims_modules 元数据 → CacheService::flush()。
- Git Bash 坑：`docker exec` 带 `/var/...` 路径被 MSYS 转换成 `C:/Program Files/Git/var/...`，
  须 `sh -c "..."` 包裹；tinker 不支持 `--execute`，用 stdin 管道。
