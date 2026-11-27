# PROGRESS — WT-004 插件市场端点修复与本地闭环

## 2026-11-23

### 1. 现状复核

- `.env` 中 `WHOTALK_CLOUD_API` 已由用户改为 `http://qingframe.com/api/m/whotalk/cloud`，
  `WHOTALK_CLOUD_SITE_ID=897`、`WHOTALK_CLOUD_SECRET_KEY` 已配置，本地 cloud 插件已安装（1.0.27）。
- 本地货架 `whotalk_cloud_plugin` 有 9 条记录，仅 `essence` 有 `source_url`，其余 8 条 version / source_url 为空。

### 2. 代码改动

| 文件 | 改动 |
| --- | --- |
| `app/Services/DistributeService.php` | `DEFAULT_API` 补 `/cloud`；`localPlugins()` 改用 `getLocalPlugins(false, false)` 并补 `installed` 标记；`marketList()` 以 DB 登记判断已安装；`installToLocal()` 增加落盘前版本方向校验、去掉不存在的 `reldate` 字段 |
| `app/Services/PluginService.php` | `getLocalPlugins($installed, $withCloud = true)` / `loadLocalPlugins($installed, $withCloud = true)` 增加云端合并开关，`nocloud` 独立缓存 key；`clearPluginCache()` 同步清理新 key |
| `app/Controllers/web/PluginController.php` | `marketDetail()` 状态判定要求 DB 已安装，仅有目录时仍给「安装」 |
| `manifest.json` / `app/const.php` | 版本 3.5.9 → 3.5.10，`MODULE_RELEASE_DATE` → 2026112302 |
| `tests/distribute_probe.php`（本地，tests 目录被 gitignore） | 只读探针：配置/密钥/货架/市场列表/递归自检，`--deep` 跑预下单与令牌下载 |

### 3. 验证结果

只读探针（`php tests/distribute_probe.php`）：

- 接口根地址 `http://qingframe.com/api/m/whotalk/cloud`，`distribute/plugins` 返回 9 个插件；
- `marketList()` 正常返回，无递归、无 500；
- `getLocalPlugins(false,false)` 与 `getLocalPlugins(false)` 均正常返回。

闭环测试（临时插件 `probeplug`，测试后已清理）：

| 场景 | 结果 |
| --- | --- |
| 上架 v1.0.0 → 安装 | `action=install version=1.0.0`，DB 与磁盘清单均 1.0.0 |
| 上架 v1.0.1 → 升级 | `action=upgrade version=1.0.1`，DB 与磁盘清单均 1.0.1 |
| 货架回退 v1.0.0 再装 | 被拦截「云端插件包版本 1.0.0 不高于本地已安装版本 1.0.1」，磁盘仍 1.0.1（未覆盖） |
| 清理 | DB 记录 0、货架 0、目录与临时包均删除 |

过程中发现并修复的 `reldate` 字段错误：首次安装返回
`SQLSTATE[42S22] Unknown column 'reldate' in 'field list'`，说明真实客户站点「云端安装」此前必然 500
（文件已落盘、DB 已入库，只是最后一步更新版本号时抛异常）。
