# PROGRESS

## 2026-11-23

### 1. 目录规范兼容（新增 `app/Services/PathService.php`）

解析顺序：`addons/{id}/public` 存在且 `addons/{id}` 非软链 → `addons`；
配置为 `public/addons` 但实为软链 → `addons`；配置指向目录真实存在 → 用配置；
否则物理探测 `addons` → `public/addons`；都不存在则回落配置值（默认 `addons`）。

对外 URL 两种布局一致（`/addons/swa_account/{path}`），旧布局若资源在应用内层 `public/`
则自动补 `public/` 段，与框架 `app_asset()` 行为对齐。

注意：框架 `app_asset()/app_assetPath()` 依赖 `APP_ADDON_DIR` 常量，该常量仅在
`app/Http/Middleware/App.php`（HTTP）定义，CLI 下使用会抛 `Undefined constant`，
因此应用内不直接复用框架助手。

替换点：`AppService::resource()/buildH5()/uniUrl()`、`IndexController::home()/qrcode()`、
`setup.php`、`uninstall.php`、`AppAccountCommand`（env.php 位置）。

### 2. 命令行工具（`AppAccountCommand.php`）

- `bootstrapConstants()` 补齐 `QingFrame/TIMESTAMP/IA_ROOT/SITEACID/APP_ADDON_DIR`
- 初始化顺序改为 uid → `uniAuth`（取 uniacid/token）→ `AppRuntime::Runtime()` → 账本
- 建单改走 `BooksService::createBook()`（事务内建单 + 已出账单同步资产余额）
- 分类匹配改用 `TypeService::getTypes()`，修掉扁平 `orWhere` 造成的跨账本/跨租户命中与未过滤 `status`
- 增加 `canWrite()`（manager/operator）、资产归属校验、`--date`、退出码 0/1
- env.php 移至 `storage/app/swa_account/env.php`，`var_export` 生成，自动迁移旧位置

### 3. 业务与细节

- `BooksService::createBook()` 新增；`assetChangeBilled()` 补空值保护（编辑账单时 `$data['billing_state']` 未定义）
- `TypeService` / `BooksService` 分类缓存键补 `uniacid`
- `setup.php`：复制源改为应用根目录；清理逻辑改为只删确定的过期静态文件（旧逻辑会删掉 `h5/index.html` 模板）
- `uninstall.php`：追加清理命令文件、env.php、H5 编译产物、资源软链
- `const.php`：`ACCOUNT_DEFAULT_LOGO` 指向 `icon.jpg`（`resource/` 目录已废弃）
- 文档：`Artisan-Usage.md`（env 位置/权限/`--date`/退出码/迁移路径）、`README.md`

## 遗留 / 待观察

- 本机 `qingframe` 库中应用表为空（未安装），故只做了路径解析与命令的实机验证，
  未跑通 `createBook` 的全链路写入；建议在测试站点执行一次
  `saveEnv` + `createBook`，核对资产余额与账单一致。
- 模块升级后需确认 `public/addons/swa_account` 软链存在（`setup.php` 会尝试自建）。
