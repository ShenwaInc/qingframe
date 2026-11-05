# [SM-009] 四项细节修复：语音会议无声回归 + 成员管理弹层对齐 + 角标显隐 + 关视频全房间同步

- **任务ID**：SM-009
- **状态**：已完成（待实机回归）
- **创建日期**：2026-11-05
- **完成日期**：2026-11-05
- **关联任务**：SM-006、SM-007、SM-008

## 背景与目标

用户实机反馈四项问题（原话）：
1. 成员管理弹层的样式和弹出方式要和邀请入会弹层对齐，且成员管理列表和底部按钮样式混乱
2. 单击有参会者的宫格时，宫格右下角并没有显示/隐藏麦克风和摄像头状态图标
3. 关闭视频后，仅自己的界面出现头像占位，其它参会者是全黑的宫格
4. 疑似把语音会议功能破坏了：有 TRTC 授权确认弹窗、退出和静音状态正常显示，但没有声音；成员管理仅限视频会议，语音会议要恢复原来的【全员静音】按钮

## 根因分析（动手前定位）

**问题 1、2 共同根因——CSS 断供事故**：SM-006/007 把新样式（`.cell-avatar`、`.cell-camoff`、`.cell-add`、`.empty-cell`、mm-* 成员管理样式）写进了 `_video_layout_css.blade.php`，但该 partial **从未被任何模板 include**——实际页面只加载 `meeting.css`（停留在早期版本：`.cell-mic` 还在右上角、无成员管理样式）。改 CSS partial 改了个寂寞。
- 角标：交互逻辑本身正确（本次用真实 Vue 挂载 + jsdom 派发点击验证通过），纯粹是样式没交付（`.cell-mic` 位置错、`.cell-camoff` 根本不存在）
- 成员管理：mm-* 样式整体缺失 → 列表/按钮"混乱"

**问题 3**：远端成员关摄像头（自己关或主持人 member_control 控制）后，本端无 `mute-video` 事件处理——远端流继续播放（muted video 轨 = 黑帧），`cellVideoOn` 仍为 true → 头像层不显示 → 全黑宫格。

**问题 4**：1.0.4 重写播放管线后，远端流只在宫格容器播放，而 `_doUpdateLayout` 对 `isAudioOnly` 直接 return → 语音会议远端音频**从未 play()**（TRTC 远端流必须 play 才出声）。旧版（170e1c1f 之前）始终播到 `remote_hidden_<uid>` 离屏容器，语音有声；SM-009 之前宫格直播方案漏掉了这个通道。

## 实施内容（1.0.8 / 1.8.6）

1. **CSS 唯一化**（治本）：删除孤立的 `_video_layout_css.blade.php`（防再次"改了不生效"），SM-006/007 全部样式真正合并进 `meeting.css`（cell-avatar 遮挡层、cell-mic/cell-camoff 右下角、cell-add/empty-cell、grid-stage box-sizing；顺手修正死选择器 `.grid-cell .cell-speaking` → `.grid-cell.speaking`）
2. **成员管理弹层**（问题 1）：重写为底部弹出 Action Sheet（`mm-overlay/mm-panel`：slideUp 动画、20px 顶圆角、#1e1e36、handle 柄、sa-btn 风格底部按钮），与邀请入会弹层同一交互语言；列表行头像/昵称/主持标签/36px 圆角控制按钮
3. **关视频全房间同步**（问题 3）：新增 TRTC `mute-video`/`unmute-video` 事件处理 `onRemoteCamChange()`——标记 camOff（角标）、摘除该格 video 元素（audio 元素保留继续出声）+ 头像层占位；恢复时重播。配套：`rerenderGrid` 跳过 camOff 成员（防 8 秒对账把黑帧重播回来盖住头像）、健康检查跳过、`_isRemoteCamOff()` 判断
4. **语音会议声音**（问题 4）：恢复 `_playAudioOnlyStream()`——远端流播到 `remote_hidden_<uid>` 离屏 1px 容器（id 与旧版一致，cleanupUser 已有清理）；`stream-subscribed` 时 isAudioOnly 分支调用；健康检查覆盖语音模式（音频元素丢失自动重播）
5. **按钮门控**（问题 4 附加）：成员管理按钮 `v-if="isAdmin && !isAudioOnly"`；语音会议恢复原【全员静音】按钮（`v-if="isAdmin && isAudioOnly"`，含原禁言喇叭图标与 off 态样式，toggleMuteAll 逻辑未动）

## 验收标准

- [x] 成员管理弹层底部弹出、样式与邀请弹层一致（模板交互测试断言 handle/列表/两按钮）
- [x] 单击宫格角标显隐切换（真实 Vue 挂载 + 派发 click 断言 display:none 切换、再点恢复）
- [x] 语音/视频会议按钮按 isAudioOnly 正确切换
- [x] 空格子点击弹邀请层（回归）
- [x] 语音会议远端流播到离屏容器、布局跳过、音频元素丢失自愈（仿真 5 项断言）
- [x] mute-video 摘 video 元素 + 头像占位；宫格重排/健康检查不回黑帧；unmute-video 恢复（仿真 7 项断言）
- [x] 既有 26 项断言全数通过（无回归）
- [ ] 实机回归：语音会议双人互听到声音；关视频后其它端显示头像；单击宫格角标切换；成员管理弹层观感

## 结果摘要

- 版本 1.8.5 → 1.8.6（version_code 2026110506），主 JS `room-meeting-1.0.8.js`（Blade 引用与 HUD VERSION 同步）
- 改动文件：`room-meeting-1.0.8.js`（新增）、`room_meeting.blade.php`、`_video_layout_html.blade.php`、`meeting.css`、`manifest.json`；删除 `_video_layout_css.blade.php`
- 测试：仿真测试 37/37（新增 12 项：语音播放 4 + 关视频同步 7 + $set 1）；模板测试升级为「编译 + 真实挂载交互」13/13
- 无服务端改动（问题 3 的全房间同步走 TRTC mute-video 事件，无需 member_control 广播化）
