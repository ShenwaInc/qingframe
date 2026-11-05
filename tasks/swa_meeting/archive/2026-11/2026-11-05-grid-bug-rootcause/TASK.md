# [SM-003] 硬伤根因分析：宫格无画面 + 布局不更新（只分析不动手）

- **任务ID**：SM-003
- **状态**：已完成
- **创建日期**：2026-11-05
- **完成日期**：2026-11-05
- **关联任务**：SM-002（机制分析）、SM-004（后续修复，未建）

## 背景与目标

用户报告两个硬伤并要求只分析根因：
1. 创建视频会议后只看到头像无视频画面；TRTC 已连通能听到声音；点击头像能看全屏视频，关闭全屏又回到头像状态。
2. 宫格机制未生效：1 人占满，新参会者加入时布局不变，只在"大宫格"后面叠出小宫格，小宫格仍渲染头像。

## 根因结论

### 总根因：`updateLayout()` 永久失效（防抖守卫被 Vue methods 初始化毒化）

`room-meeting-1.0.3.js` 第 784 行 `layoutTimer: null` 写在了 **`methods` 对象内部**（同文件的 `syncTimer`/`keepAliveTimer` 正确写在 `data` 里，第 91-92 行）。

Vue 2.7.16 的 `initMethods` 对 methods 中的**非函数项**执行 `vm[key] = noop`（已从压缩源码实证：`t[n]="function"!=typeof e[n]?E:...`，E 即 noop 空函数）。因此 `vm.layoutTimer` 的初始值不是 null 而是 **truthy 的 noop 函数** → `updateLayout()` 第 787 行守卫 `if (this.layoutTimer) return;` **每次都命中、永远提前返回** → `_doUpdateLayout` 从未执行过任何一次。

**git 考古**：6-23（d7a356e9）抽出独立 JS 时防抖计时器名为 `_layoutTimer`；11-04（8ffb8f45）"data 属性去掉下划线前缀"一并把 `_layoutTimer` 改名为 `layoutTimer`，仍未搬离 methods——两个版本该守卫都不可用，11-04 的改名未引入也未修复此问题。11-03/04 的"默认宫格"重构把**所有**渲染与布局都汇入这条死管道。

### 症状 2 因果链（宫格布局不变）
1. `gridRows/gridCols` 只在 `_doUpdateLayout` 内更新 → 从未执行 → 永远保持 data 初始值 1×1 → `gridStyle` 永远 `repeat(1,1fr)/repeat(1,1fr)`。
2. 新人加入：`peer-join → addUser → audioUsers.push`（响应式✓）→ `gridCells` 重算 → v-for 确实渲染出第二格（用户看到"小宫格"出现）。
3. 但网格模板仍 1×1：第一格占唯一 1fr 行（"大宫格占满"），第二格落入隐式 auto 行、高度塌缩（"大宫格后面叠小宫格"）。与描述完全吻合。
4. 8 秒"布局兜底" `_syncTick → updateLayout()` 调的是同一个死函数 → 永不自愈。

### 症状 1 因果链（只显头像）
1. `rerenderGrid` 的常规唯一调用点是 `_doUpdateLayout` 的 `$nextTick`——死掉 → 自己视频从未 play 进格子、远端 `playRemoteTo` 从未被调用 → 格子只剩头像背景层（z1）。音频正常，因为 `subscribe({audio,video})` 与画面渲染无关。
2. 点击头像 → `focusOn` 是用户点击的直调路径（不经 updateLayout）→ 流未在播 → stop 抛错被吞 → 干净 play 进 focus 容器 → 成功。**这就是"聚焦有画面"的不对称来源**。
3. 关闭全屏 → `exitFocus → $nextTick → rerenderGrid()` 直调（这条会执行）：此时流正在 focus 容器播放 → `stop()` 成功 → 立即 `play(格子)`。TRTC 4.15.22 刚 stop 完立即重播同一流，内部 player 异步拆除存在竞态（c1bec0b8 提交史证明 duplicated-play 一族问题真实存在），失败仅 `.catch` 记 HUD 无重试 → 回到头像。**第二重独立缺陷**。

### 为什么 11-04 系列修复都没治好
全部修复都在管道下游（显式订阅 video 轨、data 属性名、stop/play 分离、SDK 4.15.22 升级、布局兜底），而管道唯一入口 updateLayout 从未执行。实机验证点"聚焦全屏"能出画面，造成"渲染已通"的误判。

## 验证方法（不动代码即可确认）

1. HUD 日志：整场会议**不会出现任何「布局: total=…」**日志（该行在 _doUpdateLayout 内）——0 条即证实。
2. 控制台执行 `vm.layoutTimer` → 返回 `ƒ noop()` 而非 null/数字。
3. 退出聚焦时 HUD 若出现「自己视频 play 失败 / playRemoteTo 失败」→ 证实第二重 stop→play 竞态。

## 附带发现（同文件相关缺陷，修复时一并处理）

- `stream-subscribed` 中 `self.remoteStreams[uid] = rs`（335 行）未用 `this.$set`；`cleanupUser` 的 `delete this.remoteStreams[uid]` 未用 `this.$delete` —— Vue 2 无法侦测键增删（当前靠 audioUsers 响应式间接补偿，属隐患）。
- `playRetries`（109 行）声明后**全文件无一处使用** —— 播放失败无重试机制。
- `playRemoteTo` 的 `if (!rs) return / if (!container) return` 静默退出，无日志无补救。

## 修复方向（留给 SM-004）

1. `layoutTimer` 挪入 `data()`（一行修复，治本）。改 JS 须升版本号 `room-meeting-1.0.4.js` + 同步 Blade 引用。
2. remoteStreams 增删改 `$set/$delete`。
3. play 失败重试 + 静默退出补日志。
4. 修复后回归：1/2/3-4 人网格切换、退出聚焦画面恢复。

## 验收标准

- [x] 两个症状的完整因果链闭环且与用户描述逐点吻合
- [x] 根因有代码行号 + git 历史 + Vue 源码行为三重实证
- [x] 给出不动代码的可验证判据

## 结果摘要

总根因：`layoutTimer: null` 误写在 `methods` 内（784 行），Vue 2.7 initMethods 将其替换为 truthy 的 noop 函数，`updateLayout()` 的防抖守卫永远提前返回，布局/渲染管道整体死亡。症状 1 另叠加 exitFocus 的 TRTC stop→play 竞态（第二重缺陷）。已给出 HUD 验证判据与修复方向，未动任何代码。
