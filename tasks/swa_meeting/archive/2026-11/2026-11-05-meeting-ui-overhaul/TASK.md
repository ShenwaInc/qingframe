# SM-007 · 会议界面 5 项交互优化（1.0.7 / 1.8.4）

## 改动清单
1. **宫格规则**：≤4人一律 2×2（含 1/2 人，竖屏不再细长分屏）；5-9人 3×3；10-12人 4×3。
   gridCells 按网格容量补空格；.grid-stage 增加 box-sizing/overflow:hidden，
   高度严格限定在标题栏下到底部操作栏上（原 padding 60px/75px 结构未动）。
2. **单击/双击**：单击宫格 = 切换该格右下角麦克风/摄像头角标显隐（micBadgeHidden + $set）；
   双击（260ms 内两次点击）= focusOn 放大。聚焦容器边界不变（absolute inset:0 于 video-stage 内）。
3. **关视频 BUG**：根因 = 8 秒健康检查把 muteVideo 造成的 track.enabled=false 误判为异常并自动
   unmuteVideo（黑屏几秒后自动恢复）。修复：camOn=false 时健康检查跳过自愈；_setCam(false)
   清 playTargets + _purgeVideos（不用 stop()，避免连音频一起停）→ 头像占位（cellVideoOn=false）+
   右下角摄像头禁用角标；playLocalTo 增加 camOn 守卫；重新开启后 updateLayout 重播。
4. **空格加号占位**：宫格未满时空格显示加号（cell-add），点击 → showSharePanel() 邀请弹层。
5. **成员管理**：主持人底部按钮【全员静音】→【成员管理】，弹层列成员（含主持标记），
   行右侧麦克风/摄像头按钮（状态色：off 红），点击调服务端新接口 member_control
   （信令推送到目标成员，其本人端执行开关；全员禁言期间不开麦）；弹层底部
   【全员静音】(toggleMuteAll) + 【关闭】。

## 涉及文件
- public/assets/js/meeting/room-meeting-1.0.7.js（新增）
- public/assets/js/meeting/room-meeting.bootstrap-1.0.1.js（新增，加 memberControlUrl 映射）
- views/entry/room_meeting.blade.php（引用、成员管理按钮、data-member-control-url、HUD 默认关闭）
- views/entry/partials/_video_layout_html.blade.php（宫格模板 + 成员管理弹层）
- views/entry/partials/_video_layout_css.blade.php（角标右下、cell-add、mm-*、边界）
- app/Controllers/api/MeetingApiController.php（member_control action）
- manifest.json → 1.8.4 / 2026110504

## 调试信息撤下
HUD 面板默认关闭（仅 ?debug=1 开启）；内部诊断日志（__meetLog）保留但默认不显示。

## 验证
- php -l / node --check 通过；仿真测试 26/26 通过（新增关视频不重播/不自愈/恢复 4 项断言，
  宫格断言更新为 ≤4→2×2、6→3×3）。
- 待实机回归：1/2 人 4 宫格、双击放大、关视频头像占位、空格加号邀请、主持人成员管理。

## 已知边界（后续任务候选）
- 主持人关成员摄像头后，其他观众端画面不会退回头像（仅目标成员本人与主持人端知道状态），
  如需全员感知可把 member_control 同时广播给房间（与 mute_all 同模式）。
- 聚焦自己且摄像头关闭时聚焦区域为深色背景（无头像层），如需可加头像占位。
