# [SM-004] 修复宫格无画面 / 布局不更新两大硬伤

- **任务ID**：SM-004
- **状态**：已完成（代码已实施并通过仿真验证；待实机回归）
- **创建日期**：2026-11-05
- **完成日期**：2026-11-05
- **关联任务**：SM-002（机制分析）、SM-003（根因分析）

## 背景与目标

实机反馈两个硬伤（用户原话）：

1. 创建视频会议后只看到头像看不到视频画面，但 TRTC 已实际连通、能听到声音；点击头像能看到全屏画面，关闭全屏又回到头像。
2. 宫格机制未生效：一个人时占满宫格，有新参会者时宫格布局不变，只是在大宫格后面叠小宫格，且仍渲染头像而非视频画面。

SM-003 已定位总根因：`room-meeting-1.0.3.js` 把 `layoutTimer: null` 写在 `methods` 里，Vue 2.7.16 `initMethods` 会将非函数项替换为 truthy 的 `noop`，导致 `updateLayout()` 的防抖守卫永久短路，`_doUpdateLayout` 从未执行——布局形状与视频渲染管道整体死亡。

本任务目标：治本修复 + 补齐由此暴露的次生缺陷，交付 1.8.1 版本。

## 范围

- **涉及**：
  - `public/assets/js/meeting/room-meeting-1.0.4.js`（新增，取代 1.0.3）
  - `views/entry/room_meeting.blade.php`（脚本引用 + HUD 版本号）
  - `views/entry/partials/_video_layout_html.blade.php`（移除废弃 pip 主画面块）
  - `manifest.json`（1.8.0 / 2026110402 → 1.8.1 / 2026110501）
- **不涉及**：框架主仓库、其它应用模块、TRTC SDK 本体、后台与 API 层

## 需求要点 / 实施方案

### 1. 治本：layoutTimer 归位 data（总根因）

- 从 `methods` 删除 `layoutTimer: null`，改在 `data` 声明。
- 防抖语义由「首次调用生效、后续丢弃」改为「尾随防抖」：`clearTimeout` 后重设 150ms，执行时读取最新成员/流状态。
- 在原位置留下显著注释，防止后人再次写回 methods。

### 2. 症状 1：聚焦退出后只剩头像（渲染竞态 + 失效标记）

原实现有三处硬伤，全部重写为统一播放管线：

| 原缺陷 | 修复 |
| --- | --- |
| 用「容器里已有 `video[data-stream-userid]`」判断已播放；流被移到聚焦容器后，宫格里那个节点已失效，回来时误判为「已播放」而永不再播 | 新增 `playTargets` 记录每路流**当前实际所在容器**，容器 ID 不一致即重播 |
| `stop()` 后立即 `play()`，命中 TRTC 4.15.x 的异步拆除竞态（duplicated play / 画面黑掉） | `stop` → 等待 ≥120ms → `play`；`stop` 抛错/拒绝都不阻断 `play` |
| 播放失败只写 HUD，静默放弃 | `playRetries` 生效：最多重试 3 次（间隔 300/600/900ms），全链路打日志 |

附加：`_playPending`（同 key 同容器去重）+ `_playSeq`（新请求取代旧流程，防止「先发后至」把流播回旧容器）。

### 3. 症状 2：宫格布局不变（根因在第一项，另补两处）

- `gridRows/gridCols` 恢复随 `memberCount` 更新（1→1×1、2→1×2、≤4→2×2、≤6→3×2、≤9→3×3、>9→4×3）。
- `remoteStreams` 增删改 `$set`/`$delete`，保证 `memberCount`/`gridCells` 真正响应。
- 聚焦期间不重排宫格（否则会把流从聚焦容器抢走），退出聚焦时统一重播。
- 聚焦状态保护：成员进出/8 秒对账不再把用户踢回宫格；被聚焦者离开才自动回落。同时不再重置 `showMemberList`（避免成员面板被强行关闭）。

### 4. 连带清掉的隐患

- **id 冲突（会直接抵消本次修复）**：`_video_layout_html` 里废弃的 pip 主画面块生成了 `id="remote_vid_<uid>"`，与宫格格子同名且位于 DOM 更前，`getElementById` 会取到隐藏的那个 → 画面只进隐藏容器、格子只剩头像。整块移除，并同步删除 `pipMainUserId/pipUserId/pipNickname/showMainSelf/showMainRemote/pipSwapped` 等死代码。
- 删除 `rerenderPip/swapPip/_moveVideoTo/rerenderSelf` 等 pip 时代残留（含两处绕过新管线的裸 `play()`）。
- `playRemoteTo`/`playLocalTo` 的静默 `return` 全部改为带原因的 HUD 日志，便于实机排查。

## 验收标准

- [x] `layoutTimer` 位于 `data`，`updateLayout()` 能真正触发 `_doUpdateLayout`（仿真断言）
- [x] 宫格行列：1→1×1、2→1×2、4→2×2、6→3×2、9→3×3、12→4×3（仿真断言）
- [x] 远端/本地流「宫格 → 聚焦 → 退出聚焦」全程有画面，且无 duplicated play（仿真断言）
- [x] `node --check` 语法通过；旧版 1.0.3 在同样测试下复现全部故障（对照证据）
- [ ] **实机回归**（需用户执行）：创建会议 → 自己画面正常出画；第二人加入 → 宫格立即变 1×2 且双人都有画面；点任意格子全屏有画面，✕ 退出后宫格恢复画面；第三人/第四人加入 → 2×2。

## 关联文档

- 根因分析：[../archive/2026-11/2026-11-05-grid-bug-rootcause/TASK.md](../archive/2026-11/2026-11-05-grid-bug-rootcause/TASK.md)
- 机制分析：[../archive/2026-11/2026-11-05-video-grid-analysis/ANALYSIS.md](../archive/2026-11/2026-11-05-video-grid-analysis/ANALYSIS.md)
- 仿真测试脚本：[../tools/room-meeting-sim-test.js](../tools/room-meeting-sim-test.js)

## 结果摘要（完结时填写）

**代码已实施**，应用版本升至 1.8.1（2026110501），会议页 JS 升级为 `room-meeting-1.0.4.js`。

改动 4 个文件：

1. `public/assets/js/meeting/room-meeting-1.0.4.js`（新增 1.0.3 的修复版，含头部版本说明）
2. `views/entry/room_meeting.blade.php`（引用改 1.0.4；HUD `VERSION` 改 1.0.4）
3. `views/entry/partials/_video_layout_html.blade.php`（移除 pip 主画面块 → 消除 `remote_vid_*` id 冲突）
4. `manifest.json`（1.8.0/2026110402 → 1.8.1/2026110501）

**验证方式**：编写 `tasks/swa_meeting/tools/room-meeting-sim-test.js`，在 Node 中模拟 Vue 2 `initMethods` 语义 + TRTC 单容器播放语义 + 极简 DOM，对新旧两版跑同一组 21 项断言——

- 1.0.3（对照）：`layoutTimer` 被替换为 `function noop(){}`、`_doUpdateLayout` 执行 0 次、各人数宫格恒为 1×1、聚焦→退出后 0 个视频节点并连续报 `duplicated play() call`。
- 1.0.4：**21/21 全部通过**。

**遗留**：实机回归待用户验证（HUD 会打印「布局: total=…」与「播放成功/失败」日志，可据此定位）。调试 HUD 与结束流程的 2 秒保底强切仍为临时手段，上线前另开任务清理。
