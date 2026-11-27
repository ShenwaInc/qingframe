# PROBLEMS — WT-004

## 1. 云端货架数据不完整（阻塞真实插件安装，非代码问题）

本地 `whotalk_cloud_plugin` 9 条记录：

| identity | version | source_url |
| --- | --- | --- |
| commission / advertisement / ranking / redpacket / supergroup / passcode / mall / cityhub | 空 | 无 |
| essence | 1.0.5 | `files/1/2026/04/4LGt75m1l8UEHhiGkIQ3HewDISRMGz1P.zip` |

- `version` 为空 → 市场列表「云端版本」空白，`version_compare('', 本地版本)` 恒为 -1，
  状态只能落到「已安装」，看不到升级入口。
- `essence` 的 `source_url` 指向的 zip 解压后是 **H5/小程序前端产物**
  （顶层 `pages/`、`uni_modules/`、`App.wxml`，647 个条目，0 个 Manifest），
  不是插件包，`installToLocal` 会报「插件包内未找到清单文件」。

**处理建议**：在云端后台「插件货架」逐条补齐 `version` 与插件源码包（包内需含
`{identity}/{Identity}Manifest.php`，与 `PluginService::readManifestMeta` 的解析规则一致）。

## 2. 云端 purchase 与 preorder 的判重口径不一致（轻微，未改，属云端仓库）

- `DistributeService::ownedPurchase()` 按 `plugin_id` 判重；
- `CloudService::createPluginOrder()` 内 `getMyPlugins()` 按 `identity` 判重。

货架记录被删除重建（id 变化）后，会出现「按 id 查不到已购 → 触发下单 → 按 identity 又判定已购」
的矛盾提示「您已购买该插件，请勿重复购买」。正常运营不会删货架记录，故本次未动云端代码，
测试脚本改为清理购买记录规避。

## 3. 遗留：生产云端常量仅作预置，开发环境仍读 config/cloud.php

`config/cloud.php` 的默认值仍是旧的 `.../api/m/whotalk`（缺 `/cloud`）。本地因 `.env` 覆盖未受影响，
但该文件属框架本体（`config/` 在禁改清单内），本次未修改；如需彻底消除歧义，需用户授权后同步。
