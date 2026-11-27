# [WT-006] 后台插件页与云端解耦 + 加密插件包清单解析

- **任务ID**：WT-006
- **状态**：已完成
- **创建日期**：2026-11-23
- **完成日期**：2026-11-23
- **关联任务**：WT-004 / WT-005

## 需求（原话）

> 1. /console/m/whotalk/plugin 页面展示的插件均仅包含当前的本地插件，不要包含任何云端插件市场的穿插，
>    我已手动修复【未安装的插件】的读取，请检查其它部分。
> 2. 从插件市场安装新插件提示业务报错【插件包清单信息不完整】，但上传的 zip 包是完整的插件目录
>    （在目录外打包，压缩包内仅包含1个以插件 identity 命名的文件夹）

## 一、检查出的「云端穿插」残留

用户已手动把 `getLocalPlugins()` 固定为只读本地（`loadLocalPlugins($installed, false)`），但仍有四处：

| 位置 | 问题 | 处理 |
| --- | --- | --- |
| `PluginService::loadLocalPlugins($installed, $withCloud = true)` | 参数默认 true，且 `CacheStore::rebuild` 只用 `[installed]` 回放 → 缓存重建时又把云端插件写进本地列表 | 删除云端合并分支与参数，函数只读本地目录 |
| `PluginController::parsePlugins()` | `main()`/`display()` 传 `$check_upgrade=true` 时会 `getCloudPlugins()`，并把 `upgrade_from` 标成 `cloud` | 去掉云端拉取；升级只比本地清单 |
| `PluginService::canUpgrade()` | 本地清单不更高时回落查云端版本 | 只比本地清单版本 |
| `PluginController::upgrade()` | 本地升级失败后自动 `upgradeByCloud()` 从云端下载 | 删除回落，只走本地升级（`installByCloud`/`upgradeByCloud` 一并移除） |
| `views/plugin.blade.php` | 未安装卡片按 `from=cloud` 指向 `plugin/buy`；升级按 `upgrade_from=cloud` 指向 `plugin/update` | 统一指向本地 `plugin/install` / `plugin/upgrade` |

## 二、加密插件包「清单信息不完整」根因

用用户上传的真实包 `DGs5AKZ…zip`（插件 `applePay`）复现：包结构正确
（`applePay/ApplePayManifest.php`），但该清单被 **SourceGuardian 加密**，源码里只有 `sg_load('…')`，
没有 `'version' => '1.0.7'` 字面量 → `readManifestMeta()` 的文本正则取不到版本 → 报
「插件包清单信息不完整」。

修复：

1. `readManifestMeta()` 文本解析后若版本为空，回退 `readManifestObject()` 实例化清单读取 `plugin` 数组；
2. `readManifestObject()` 两条安全红线：
   - 同名类已由「已安装目录」声明时，用 `ReflectionClass::getFileName()` 比对，非同一文件则放弃（读到旧版本无意义）；
   - 加密文件在缺失 loader 时绝不 `include`（SG 桩代码会 `die()` 掉整个请求），
     以 `function_exists('sg_load')` 判断（本机 PHP 已装 SourceGuardian）；
3. `installToLocal()`：清单取不到版本时回退云端 `install` 接口声明的版本；错误提示区分「未识别标识 / 未声明版本」；
   包内多清单时按目录名与插件标识匹配，避免取错；`srcDir` 同步改用选中的清单路径。

## 验收

- [x] 加密包解析出 `identity=applePay`、`version=1.0.7`（真实包实测）
- [x] 明文清单仍走文本解析（`essence` 1.0.7），未被实例化回退影响
- [x] 无身份字面量的清单按目录名兜底，版本留空交云端兜底
- [x] 后台已安装/未安装列表 `from=cloud` 条目数为 0（26 个本地插件）
- [x] 升级判断仅比本地清单：1.0.0 < 清单 1.0.7 → 可升级；相同 → 不可升级
- [x] 落盘后 `getManifest('applePay')` 正常加载（installer/upgrader 均存在），测试目录已删除
- [x] 市场列表 10 个插件，`applePay` 未安装 → `state=install`
