# [WT-004] 插件市场分发接口端点修复 + 本地闭环

- **任务ID**：WT-004
- **状态**：已完成
- **创建日期**：2026-11-23
- **完成日期**：2026-11-23
- **关联任务**：无（承接 2026-11-23 插件市场对接现状分析）

## 需求（原话）

> 修复端点
> 另外我已经把云端的 cloud 插件升级到 1.0.27，同时本地开发环境指向的是本地站点的 cloud 插件
> （.env 的 WHOTALK_CLOUD_API），先在本地实现逻辑自洽、业务闭环。

## 范围

- **涉及**：`addons/whotalk/app/Services/DistributeService.php`、
  `addons/whotalk/app/Services/PluginService.php`、`addons/whotalk/tests/`、`manifest.json`（版本号）
- **不涉及**：框架本体（`config/cloud.php`、`.env` 属环境配置，仅提示不改）、`plugin/cloud` 云端仓库

## 问题清单

1. **端点缺段**：`DistributeService::DEFAULT_API` 为 `https://www.whotalk.com.cn/api/m/whotalk`，
   而云端 cloud 插件的实际路由前缀是 `/api/m/whotalk/cloud`（`apiUrl('cloud/distribute/download')`
   与 `plugin/cloud/docs/distribute-api.md` §1.1 均为带 `cloud` 的写法）。
   生产环境该常量强制生效，所有分发请求都会打到 `app/Controllers/api/IndexController` 而失败。
2. **递归环**：`PluginService::getLocalPlugins(false)` → `loadLocalPlugins()` → `getCloudPlugins()`
   → `DistributeService::marketList()` → `DistributeService::localPlugins()`
   → `PluginService::getLocalPlugins(false)`，`CacheStore::remember` 无重入保护，
   云端可用后冷缓存直接打开「插件市场」会无限递归（每层一次 HTTP）。
   当前仅因云端报错提前返回而未暴露。

## 方案

- 常量补 `/cloud`；开发环境仍读 `config('cloud.whotalk.cloud_api')`（`.env` 已由用户指向本地站点并带 `/cloud`）。
- `PluginService::getLocalPlugins($installed, $withCloud = true)` / `loadLocalPlugins($installed, $withCloud = true)`
  增加「是否合并云端」开关，`$withCloud=false` 时走独立缓存 key（`plugin:local:{state}:nocloud`）；
  `DistributeService::localPlugins()` 改用 `getLocalPlugins(false, false)`，从源头断开递归。
- `clearPluginCache()` 同步清理 `nocloud` 变体，避免安装/升级后版本比对拿到旧值。
- 新增 `tests/distribute_probe.php`（只读探针）：打印配置、本地云端插件/密钥记录、市场列表与状态判定，
  用于本地闭环自检。

## 验收

- [x] 探针可列出市场插件，`state` 判定正确，无递归、无 500
- [x] 生产常量指向 `.../api/m/whotalk/cloud`
- [x] `php -l` 通过、PHP 7.2 语法兼容
- [x] 临时插件跑通「安装 / 升级 / 降级拦截 / 清理」全流程
