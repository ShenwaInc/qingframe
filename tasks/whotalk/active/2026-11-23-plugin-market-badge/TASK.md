# [WT-007] 插件市场数字角标与「有可用更新时提醒我」开关

- **任务ID**：WT-007
- **状态**：已完成
- **创建日期**：2026-11-23
- **完成日期**：2026-11-23
- **关联任务**：WT-004 ~ WT-006

## 需求（原话）

> 1. /console/m/whotalk/plugin 页面打开时，异步请求云端插件列表接口对比本地获取可升级、未安装的插件总数，
>    显示数字角标在【插件市场】按钮上
> 2. 插件市场弹窗，在未安装、可升级的插件右上角显示红色徽标
> 3. 插件市场弹窗，在【刷新】按钮左边显示【有可用更新时提醒我】复选框，默认选中，如用户取消选中，
>    则不再在【插件市场】按钮上显示数字角标，直到用户重新勾选为止。未安装、可升级的应用红色徽标不受影响
> 4. 在插件市场所有相关 layer 弹窗增加 `skin: 'fui-layer'` 参数，包括提示层

## 方案

### 后端

| 文件 | 新增 |
| --- | --- |
| `DistributeService::marketSummary()` | 统计 `install` + `upgrade` 数量，返回 `{install, upgrade, total}`；优先复用 `getCloudPlugins()` 的 5 分钟缓存，缓存为空才直连；未开通/请求失败返回全 0 |
| `PluginController::marketSummary()` | AJAX 端点 `/console/m/whotalk/plugin/marketSummary`，超管校验，静默返回（角标不打断操作） |

### 前端

| 文件 | 变更 |
| --- | --- |
| `views/plugin.blade.php` | 按钮内加 `.js-market-badge` 角标节点（红色圆角、绝对定位）；进入页面异步取统计并渲染（>99 显示 `99+`）；`layer.open` 增加 `end` 回调，关闭市场弹窗后重新核对角标 |
| `views/plugin/market.blade.php` | 卡片 `position:relative` + `.card-badge`（右上角红色「未安装」/「可升级」）；刷新左侧加 `#noticeToggle` 复选框，默认勾选 |

开关状态用 `localStorage['whotalk.plugin.market.notice']`（`'0'` = 关闭，缺失/其它 = 开启）在两个页面间共享；
取不到 localStorage（隐私模式）时按开启处理。取消勾选只影响列表页角标，弹窗内卡片红色徽标照常渲染。

### 弹层皮肤统一

`market.blade.php`、`detail.blade.php`、`plugin.blade.php` 中与插件市场相关的全部 layer 调用均补 `skin: 'fui-layer'`：

- `layer.open`：插件市场弹窗、插件详情弹窗
- `layer.confirm`：付费购买确认、安装/升级确认
- `layer.msg` / `layer.load`：所有提示与加载层

## 验收

- [x] `marketSummary()` 与 `marketList()` 计数一致（实测 install=0 / upgrade=1 / total=1）
- [x] 弹窗渲染：仅未安装、可升级卡片带 `card-badge`（已安装卡片不带），文案分别为「未安装」「可升级」
- [x] 复选框默认勾选、位于刷新按钮左侧、读写同一 `localStorage` 键
- [x] 列表页按钮含角标节点与 `marketSummary` 请求，弹窗关闭后触发刷新
- [x] 两个模板 Blade 编译通过
- [x] 市场相关 layer 弹层（open/confirm/msg/load）全部带 `skin: 'fui-layer'`，无遗漏
