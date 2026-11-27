# [WT-009] 插件市场弹窗改用 ajax 片段（去 iframe）

- **任务ID**：WT-009
- **状态**：已完成
- **创建日期**：2026-11-23
- **完成日期**：2026-11-23
- **关联任务**：WT-008（替换其 iframe 内的布局方案）

## 背景

WT-008 通过「去掉 body padding + 内部滚动」规避 iframe 与 `.fui-layer{padding:15px}` 的叠加，
但视觉上仍显空、且受 iframe 边界限制。改为项目自带的 ajax 弹窗方式（同 `ajaxshow`：片段 + `layer type:1`）。

## 方案

| 文件 | 变更 |
| --- | --- |
| `views/plugin/market.blade.php` | 由整页 HTML 改为片段：无 `<!DOCTYPE>/<html>/<head>/<body>`、无 `<script>`、无 layui 资源引用；样式全部限定在 `.whotalk-market` 下；按钮/开关改用 `js-` 类名选择器 |
| `views/plugin/detail.blade.php` | 同上改为片段（`.whotalk-detail`），底部操作条用 `position: sticky; bottom: 0` |
| `views/plugin.blade.php` | 新增 `openAjaxLayer()`（`$.get` 取片段 → `layer.open({type:1})`，并在 success 里给 `.layui-layer-content` 设 `overflow:auto`）；市场/详情的全部交互（验证码、登记、安装、支付轮询、详情）收归本页的 `bindMarketEvents / openPluginDetail / doPluginInstall / pollPluginPurchase` |

要点：

- 片段里的 `<style>` 用 `.whotalk-market xxx` / `.whotalk-detail xxx` 作用域，注入主文档后不污染后台其它页面；
- 片段内不再有脚本，避免 `innerHTML` 注入不执行 script 的问题（这正是项目 ajax 页面的既有约束）；
- 返回 JSON（会话过期等）时先解析提示，不把 JSON 当页面渲染；
- 安装成功、登记成功后关闭所有层并刷新列表页，角标随之更新。
- 详情弹层高度自适应：`area: '660px'`（layui 对单字符串只设宽、高度 auto），
  并传 `maxHeight: 窗口高 × 0.8`，内容超高时由 layui 封顶并在内容区滚动；市场弹层仍固定 `['940px','84%']`。

## 验收

- [x] 市场/详情渲染结果不含 `<!DOCTYPE>`、`<html>`、`<head>`、`<body>`、`<script>`
- [x] 市场片段含 `.whotalk-market` 作用域根与限定样式；验证表单在未登记态正常输出
- [x] 详情三种状态均为片段，底部操作条 `position: sticky`，已安装态无安装按钮
- [x] 列表页使用 `type: 1`，全仓已无 `type: 2` 与 `parent.location` 依赖
- [x] 三个模板 Blade 编译通过
