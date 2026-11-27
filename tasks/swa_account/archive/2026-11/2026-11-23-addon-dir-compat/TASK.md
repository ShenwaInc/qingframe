# SA-001 轻记账（swa_account）目录迁移兼容 + 命令行工具修复

- 应用：`addons/swa_account`（独立 git 仓库，remote: coding.net/shenwa/xfy_accountv2）
- 提交：`69b67e5 fix(swa_account): 修复 addons/ 目录迁移遗留路径问题与命令行工具缺陷`
- 版本：1.0.15 → 1.0.16（version_code 2026112301）

## 背景

框架 1.9.22+ 将应用目录由 `public/addons/` 迁至 `addons/`（静态资源放 `addons/{id}/public/`，
经 `public/addons/{id}` 软链对外）。swa_account 内大量 `public_path()` 硬编码在迁移后失效；
同时 `AppAccountCommand.php` 存在运行时缺陷（CLI 缺常量、装不上、不更新资产余额）。

## 范围

只改 `addons/swa_account/`，未改动框架源码（临时安装命令文件做验证后已还原）。

## 验收

- `PathService` 在 `addons/` 与 `public/addons/` 两种布局、以及配置缺失/配置与磁盘不一致时均解析正确（实测）
- `php artisan app:account` 可注册执行，`saveEnv` 二次执行不再 `Access Denied`（实测）
- 命令失败返回退出码 1（实测）
- 全部改动文件 `php -l` 通过
