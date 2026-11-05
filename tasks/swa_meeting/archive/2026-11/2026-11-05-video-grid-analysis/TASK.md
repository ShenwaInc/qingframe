# [SM-002] 视频会议页分析：多参会者宫格逻辑与视频画面渲染机制

- **任务ID**：SM-002
- **状态**：已完成
- **创建日期**：2026-11-05
- **完成日期**：2026-11-05
- **关联任务**：SM-001

## 背景与目标

进入开发阶段第一项：用户要求「分析视频会议页面，当前的多参会者宫格逻辑，以及视频画面渲染机制」。为后续宫格/渲染相关开发（布局优化、屏幕分享、性能改进等）建立准确的机制认知。

## 范围

- **涉及**（只读分析）：`addons/swa_meeting/views/entry/room_meeting.blade.php`、`views/entry/partials/_video_layout_html/_video_layout_css.blade.php`、`public/assets/js/meeting/room-meeting{.config,.bootstrap}-1.0.0.js`、`room-meeting-1.0.3.js`、`public/assets/css/meeting.css`
- **不涉及**：任何代码改动、后端控制器（另行分析）

## 分析结论（详版见本目录 ANALYSIS.md）

### 1. 页面与脚本加载链
`room_meeting.blade.php` → meta[name=app-data]（base64 服务端 JSON）→ `room-meeting.config-1.0.0.js` 解析为 `window.__MEETING_CONFIG__` → `room-meeting.bootstrap-1.0.0.js` 合并 `#app` data-* 接口地址/CSRF → `room-meeting-1.0.3.js`（Vue2 + TRTC 逻辑主体，1362 行）。另带调试 HUD（默认开，?debug=0 关闭）与「结束页 2 秒保底 DOM 强切」防线。

### 2. 宫格逻辑（核心状态）
- **布局状态机** `layoutMode`：`grid`（默认，1人也是1格）→ 点击格子 `focus`（全屏聚焦，右上角退出）→ 回宫格。`pip`/`mainOnly` 代码仍在但已被「一律宫格」策略废弃（死代码）。
- **格子数量**：`memberCount = max(audioUsers.length, remoteStreams数+1)`，上限 12 格；`gridCells` computed 按 audioUsers 顺序生成格子（cell id = `remote_vid_<userid>`），主持人在第 2 位插队，自己恒在第 1 位；多余成员走「查看所有成员」弹窗。
- **网格形状**（`_doUpdateLayout`）：1→1×1，2→1×2，≤4→2×2，≤6→3×2，≤9→3×3，>9→4×3。
- **触发时机**：peer-join/leave、stream-added/subscribed/removed、8 秒轮询对账 `_syncTick`、发布后 200ms 首渲染；`updateLayout` 150ms 防抖 → `$nextTick` → `rerenderGrid`（v-for 容器动态渲染，必须等 DOM 就绪）。
- **格子视觉分层**：头像/首字背景（z1）→ 视频容器 div（z2，视频盖上）→ 昵称标签、麦克风角标、说话绿框（说话判定：sound-level > 0.3）。

### 3. 视频渲染机制
- **直渲模式**（弃用「隐藏容器+移 DOM」旧方案）：本地流直接 `play('remote_vid_<自己的userid>')`（objectFit:contain）；远端流经 `playRemoteTo(uid, 容器id)`（objectFit:cover）。
- **幂等与防重**：play 前查容器内是否已有 `video[data-stream-userid=uid]`；`try{rs.stop()}catch{}` 与 play 分离（stop 对未播放流抛错不能阻断 play；play 重复调用会报 duplicated play() call——11-04 修复的核心）。
- **订阅**：`stream-added` 显式 `subscribe(rs, {audio:true, video:true})`（v4.11+ 必须显式 video，否则只显头像）；`share_*` 屏幕分享流**主动 unsubscribe**（屏幕分享展示未实现，仅预留）。
- **延迟播放**：`stream-subscribed` 不直接 play（v-for 容器可能未渲染），统一交给 updateLayout→rerenderGrid。
- **成员一致性（三通道冗余）**：① TRTC 事件（peer-join/leave、stream-removed）；② SwaSocket 信令（mute_all/room_end）；③ 8 秒轮询 room_status（心跳上报 + members 对账 + closed 检测 + 禁言同步，移除有 12 秒宽限防误杀）。会议结束/离开以「先切 UI 后清理」+ room_end 信令 + 3 秒引用释放的防御式流程执行。

### 4. 开发注意点 / 风险
1. **改 JS 必须改文件名版本号**（CDN 缓存约定）：当前 `room-meeting-1.0.3.js`，模板引用在 `room_meeting.blade.php:398`。
2. **死代码可清理**：`rerenderPip`/`swapPip`/`rerenderSelf`/`_moveVideoTo`/`videoEls`/pip 相关 computed、`pip-container` CSS——宫格策略下不可达。
3. `gridCells` 只按 audioUsers 前 12 个出格，但远端流全部保持订阅（>12 人时音频仍在，画面无格）。
4. `memberCount` 与 `gridCells` 口径不同（前者含 remoteStreams 兜底），流已到但用户未入列表时会渲染空格子占位。
5. 调试 HUD 与 2 秒保底强切为临时代码，上线前需移除（HUD 在 Blade 内联，位于模板 400-511 行）。
6. 语音会议（isAudioOnly）不走宫格，走头像墙（`_audio_avatar` partial + rectStyle/rectFontSize 动态尺寸）。

## 验收标准

- [x] 完整梳理宫格布局的数据来源、状态机、网格算法与触发链路
- [x] 完整梳理本地/远端视频的 play 生命周期、幂等保护与成员一致性机制
- [x] 识别后续开发风险点与死代码清单

## 结果摘要

- 输出详版分析文档 `ANALYSIS.md`（含文件地图、调用链、逐方法说明、风险清单）。
- 核心结论：宫格 = Vue computed（audioUsers 驱动）+ 防抖布局算法 + $nextTick 直渲；渲染 = stop/play 分离的幂等直渲 + 三通道成员对账冗余。机制在 11-04 冲刺后已收敛，主要遗留为死代码清理、HUD 移除、>12 人策略与屏幕分享流未消费。
