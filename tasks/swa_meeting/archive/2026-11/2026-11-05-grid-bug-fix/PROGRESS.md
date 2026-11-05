# 进度日志 · [SM-004] 修复宫格无画面 / 布局不更新两大硬伤

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-11-05 16:10 —— 实施完成，转实机验证

- 新增 `room-meeting-1.0.4.js`（自 1.0.3 复制后修改），四类改动：layoutTimer 归位 data、统一播放管线（playTargets + stop→等待→play + 重试 + 序号防错位）、`$set/$delete` 响应式、聚焦状态保护。
- 同步修 `views/entry/room_meeting.blade.php`（脚本引用、HUD 版本）、`_video_layout_html.blade.php`（删除 pip 主画面块，消除 `remote_vid_*` id 冲突）、`manifest.json`（1.8.1 / 2026110501）。
- 删除 pip 时代死代码：`rerenderPip` / `swapPip` / `_moveVideoTo` / `rerenderSelf` 及 5 个 pip 相关 computed/data 字段。
- 建立仿真测试 `tasks/swa_meeting/tools/room-meeting-sim-test.js`：新版 21/21 通过；旧版对照组复现「layoutTimer=noop / 布局恒 1×1 / 退出聚焦 0 视频 / duplicated play」。
- 下一步：用户在实机（含微信 webview）按验收清单回归，重点看 HUD 是否出现「布局: total=…」与「播放成功 …」日志。

### 2026-11-05 15:55 —— 任务创建

- 承接 SM-003 结论，登记 SM-004，进入实施。
