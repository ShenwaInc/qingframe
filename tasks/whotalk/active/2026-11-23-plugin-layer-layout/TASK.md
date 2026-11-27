# [WT-008] 弹层内距修复 + 详情页底部操作区

- **任务ID**：WT-008
- **状态**：已完成
- **创建日期**：2026-11-23
- **完成日期**：2026-11-23
- **关联任务**：WT-007（弹层统一 fui-layer）

## 需求（原话）

> 1. 优化应用市场弹窗页面与 fui-layer 皮肤样式冲突问题：应用市场页面的 body 间距 15px，与
>    `.fui-layer .layui-layer-content{padding: 15px}` 冲突，当页面高度溢出时，页面超出 .fui-layer 画布边界。
>    （不更改 .fui-layer 原有样式）
> 2. 优化【插件详情】弹窗，把操作按钮放在弹窗底部，居中、突出展示。

## 方案

### 1. 弹层内距冲突

不改 `.fui-layer`，只让页面自身不再叠一层间距：

- `html, body { margin:0; padding:0; height:100% }`，删除 `body{padding:16px}`（市场）/ `18px`（详情）；
- `body` 改为 `display:flex; flex-direction:column; overflow:hidden`，页面高度恒等于 iframe 可用高度，不再向外顶；
- 新增内部滚动容器：市场 `.market-page`、详情 `.detail-scroll`（`flex:1; overflow-y:auto`）；
- 留白完全由 `.fui-layer` 的 15px padding 提供，视觉间距不变但不再叠加 31px。

### 2. 详情页底部操作区

- 页面结构改为「内容滚动区 + 固定底部操作条」；
- `.detail-footer`：`flex:0 0 auto`，上边框 + 白色背景，内容区滚动时始终贴底；
- 操作条内 `.foot-hint` 一行说明（已安装/当前版本/价格），`.foot-btns` 居中排布；
- 主操作（安装 / 升级到 x.y.z）用 `.layui-btn.main`：`min-width:168px; height:40px; font-size:15px`，
  关闭按钮降级为 `layui-btn-primary` 次按钮；
- 已安装态只显示「关闭」，不再出现安装按钮。

## 验收

- [x] 市场页无 `padding: 16px`，`html/body` 高度 100%，存在 `.market-page` 滚动容器，body `overflow:hidden`
- [x] 详情页无 `padding: 18px`，`.detail-footer` 位于 `.detail-scroll` 之后
- [x] 三种状态（installed / upgrade / install）底部操作条均渲染，按钮在 `.foot-btns` 居中容器内
- [x] 已安装态无安装按钮、提示「本地版本已是最新」；升级态文案「升级到 2.0.0」
- [x] 两个模板 `div` 标签闭合平衡，Blade 编译通过
