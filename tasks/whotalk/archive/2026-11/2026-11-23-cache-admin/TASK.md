# [WT-003] 后台缓存管理页（system/cache，仅超管）

- **任务ID**：WT-003
- **状态**：已完成
- **创建日期**：2026-11-23
- **完成日期**：2026-11-23
- **关联任务**：WT-002（缓存追踪与临期自动重建）

## 需求（原话）

> 后台系统管理菜单增加【缓存管理】（system/cache）页面（仅超管可见），页面展示已追踪的缓存列表
> （包括缓存命中情况，只判断不重建或生成），并在页面增加批量重建、批量清除、移除追踪（单次）
> 以及常驻命令行的运行指引等

## 范围

- **涉及**：`addons/whotalk/app/Controllers/web/`（新增 CacheController、SystemController 加门面）、
  `app/Services/CacheStore.php`、`app/Services/MenuService.php`、`views/system/cache.blade.php`、
  `app/const.php` + `manifest.json`（版本号）
- **不涉及**：框架本体、插件仓库

## 交付

### 新增
- `app/Controllers/web/CacheController.php`
  - `main()`：列表（筛选 scope/status/keyword + 分页）+ 实时命中判断（`Cache::has`，只判断不重建）
  - `handleOperation()`：批量重建 / 批量清除 / 单条移除追踪，统一 `guardPost`（POST+CSRF）+ `opLog`
  - `formatTtl / formatExpire / formatSource`：TTL、剩余有效期、来源短路径
- `views/system/cache.blade.php`
  - 常驻命令运行指引卡片（常驻/单次/参数/失败降级说明）
  - 筛选表单、全选本页、批量重建/清除（隐藏 op 字段 + layer 确认，因 submit 按钮的 data-confirm 不生效）
  - 表格：KEY、作用域徽标、TTL、有效期、命中状态、来源、最近刷新、行内「重建 / 移除追踪」

### 修改
- `CacheStore::untrace($key)`：仅删追踪记录、保留缓存（与 `forget` 删缓存+停用追踪区分）
- `SystemController::cache()`：门面转发到 `CacheController::main()`
- `MenuService::loadUserMenu()`：`isFounder` 分支追加「缓存管理」菜单项
- `MenuService::getUserMenu()`：菜单缓存 key 增加版本段（`MODULE_RELEASE`），菜单变更自动失效
- 版本号 3.5.8 → 3.5.9，`MODULE_RELEASE_DATE` → 2026112301

## 语义约定

| 操作 | 缓存 | 追踪记录 |
|---|---|---|
| 批量重建 | 反射回放 loader 写入；失败不动原缓存 | 保留，`expire_at` 顺延 |
| 批量清除 | 删除 | `status=0`（停用） |
| 移除追踪（单条） | **保留** | 记录删除 |

## 验证

- `php -l` 全部通过；blade 编译通过（`CompilesString` + `php -l`）
- CLI 逻辑验证：命中判断（hit=Y/N）、`untrace` 只删追踪、`forget` 删缓存+停用、`rebuild` 成功重建
- 路由验证：`GET /console/m/whotalk/system/cache` → 302（重定向登录页），非 404/500

## 注意

- 菜单缓存 key 已带版本段，旧 key 会在 1 小时内自然过期，无需手动清理
- 命中判断用 `Cache::has`，不会触发 loader，也不会生成缓存
- 批量操作为表单 POST（`js-post` 只支持 `<a>` 且只传 `_token`，无法传 ids 数组）
