# [SM-005] 实机回归：管线已通但画面仍不出（自动播放策略 + iOS17 canvas 兼容）

- **任务ID**：SM-005
- **状态**：已完成（代码已推送；待实机复测）
- **创建日期**：2026-11-05
- **完成日期**：2026-11-05
- **关联任务**：SM-004

## 背景与目标

SM-004 修复后实机复测（1.8.1 / JS 1.0.4，微信 webview，单人会议）：HUD 显示管线已活
（`布局: total=1`、`播放成功 __self__ → remote_vid_68160`），但屏幕仍是头像。HUD 还记录到
`播放失败 __self__ (4/4): Audio play failed ... NotAllowedError ... <PLAY_NOT_ALLOWED 0x4043>`
以及用户点击了 TRTC 自带的「恢复播放」弹窗按钮。

## 根因取证（读 trtc-4.15.22.js 源码）

1. `stream.play()` = `Promise.all([playAudio(), playVideo()])`；播放器 div 自带 `background-color:black`。
   **画面里看到的是头像而非黑色 → 播放器 div 不在格子容器里，或媒体元素透明**。
2. `play()` 被自动播放策略拒绝（NotAllowedError）后，SDK 内部 `isPlaying_` 不会复位；手势发生前的重试全部注定失败。
3. **iOS 17 上本地流由 SDK 用 `<canvas>` 渲染**（`17===WR && initCanvasElement`），容器内没有 `<video>`；
   1.0.4 的幂等判断与清理只找 `video`，在这类设备上幂等失效、清理无效。
4. 进页即加入会议，没有任何本页手势 → 首次 play 必被拦。

## 实施内容（JS 1.0.5 / 1.8.2）

1. **首次用户手势钩子**：`touchstart/click` 触发一次 `_onFirstGesture` → 清空重试计数 →
   `updateLayout()` 重放所有未成功流（手势后 play 必然放行）。被 NotAllowed 拦截的播放不再空耗 4 次重试，直接等手势。
2. **iOS 17 canvas 兼容**：幂等判断与 `_purgeVideos` 的选择器 `video` → `video,canvas`。
3. **播放器健康检查**（随 8 秒对账执行 `_healthCheck`）：
   - 每路已播流的容器内媒体元素丢失 → 清 playTargets → 自动重播（自愈 Vue 重渲染清空 DOM 等未知情况）；
   - 本地视频轨 `enabled=false` → 自动 `unmuteVideo`；`readyState!=='live'` → HUD 明确告警。
4. **播放成功自检 `_selfCheckAfterPlay`**（延迟 300ms）：输出容器尺寸、重复 id 数、子节点清单、
   媒体元素标签/分辨率/readyState/paused、视频轨 readyState/enabled —— 下次实机截图即可直接定位「成功但不出画」。

## 验收标准

- [x] 仿真测试 21/21 通过（工具已升级支持 `video,canvas` 选择器）
- [x] `node --check` 通过
- [ ] 实机复测：进会议 → 直接看到自己画面（或在 TRTC 弹窗点「恢复播放」后画面立刻出现）；
      HUD 出现「自检 __self__」一行，媒体元素为 video/canvas 且轨道=live

## 结果摘要

已提交推送（1.8.2 / JS 1.0.5）。若复测仍不出画，「自检」日志会给出决定性线索：
- `无媒体元素` → SDK 播放器没挂进容器（需查 SDK play 容器解析）；
- `video 0x0 ready=0` → 轨道无数据（采集侧问题）；
- `轨道=ended` → 本地轨被释放（需查 close 调用链）；
- `⚠重复id=2` → 仍有 id 冲突。
