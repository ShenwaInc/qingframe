# swa_meeting 视频会议页 · 宫格与渲染机制详析（SM-002）

> 分析基线：dev-main @ 63fc1bd9，v1.8.0。JS 版本 room-meeting-1.0.3.js。

## 一、文件地图

| 文件 | 行数 | 职责 |
| --- | --- | --- |
| `views/entry/room_meeting.blade.php` | 512 | 会议页主模板：布局骨架、样式、脚本引入、内联调试 HUD（400-511 行）、data-* 接口注入 |
| `views/entry/partials/_video_layout_html.blade.php` | 79 | 视频区 DOM：grid-stage（v-for 格子）、main-stage（废弃）、focus 聚焦层、成员弹窗 |
| `views/entry/partials/_video_layout_css.blade.php` | 54 | 宫格/PiP/聚焦/成员弹窗样式（grid-cell 分层、object-fit） |
| `public/assets/js/meeting/room-meeting.config-1.0.0.js` | 61 | 解析 meta[name=app-data] base64 → `window.__MEETING_CONFIG__` |
| `public/assets/js/meeting/room-meeting.bootstrap-1.0.0.js` | 42 | 合并 `#app` data-*（8 个接口 URL + CSRF）进配置 |
| `public/assets/js/meeting/room-meeting-1.0.3.js` | 1362 | Vue2 实例 + TRTC 全部逻辑（本分析主体） |
| `public/assets/js/trtc-4.15.22.js` | SDK | 腾讯云 TRTC Web SDK（11-04 从 4.11.3 升级） |

## 二、数据注入链（服务端 → 前端）

```
Blade 服务端 $userJson → base64 → <meta name="app-data">            （XSS 安全：不经内联 {!! !!}）
#app 元素 data-* 属性 → moburl() 生成的 8 个 API 地址 + csrf_token
        ↓ config.js 解析 meta、bootstrap.js 合并 data-*
window.__MEETING_CONFIG__ = {
  sdkAppId / userSig / userId / roomId / roomNo / roomProfile / isAudioOnly / isAdmin / adminUserid,
  socketSign / socketServer,          // SwaSocket 信令
  myAvatar / myNickname,
  closeUrl/usersUrl/muteAllUrl/muteAllStatusUrl/roomPingUrl/roomStatusUrl/roomLeaveUrl/roomJoinUrl, csrfToken
}
```

## 三、会议建立链（initMeeting）

```
mounted → initMeeting
  ├─ 校验 sdkAppId/userSig → TRTC.createClient({mode:'rtc', sdkAppId:Number(...), userSig, userId})
  ├─ 注册事件：error / client-banned / peer-join / peer-leave / stream-added /
  │            stream-subscribed / stream-removed / mute-audio / unmute-audio / sound-level
  ├─ client.join({roomId:parseInt}) → phase='joined'，audioUsers.push(自己)
  ├─ TRTC.createStream({audio:true, video:!isAudioOnly, mirror}) → initialize()
  ├─ setVideoProfile(CFG.roomProfile)（语音会议跳过）→ client.publish(localStream)
  └─ 发布后：200ms updateLayout 首渲染 + 计时器 + connectSocket + startRoomSync + _startKeepAlive
失败：自动重试 ≤3 次（2s/4s 退避），超限 → ended + 手动重试 toast
```

## 四、宫格逻辑

### 4.1 布局状态机

```
layoutMode: 'grid'（默认恒定）
   └─ 点击格子 → focusOn(userId) → 'focus'（focus_vid_<uid> 全屏，objectFit:contain）
        └─ 右上角 ✕ → exitFocus() → 'grid' + rerenderGrid
'pip' / 'mainOnly'：代码与 CSS 保留，但 _doUpdateLayout 强制 grid，永不进入（死代码）
```

### 4.2 格子数量与排序

- `memberCount = max(audioUsers.length, Object.keys(remoteStreams).length + 1)`（流兜底）
- `gridCells`：`Math.min(memberCount, 12)` 格，`audioUsers[i]` → cell：
  - cell.id = `remote_vid_<userid>`（空位 `empty_cell_i`）——**同时是视频 play 的容器 id**
  - 排序规则：自己恒第 1（join 时先 push）；主持人插到第 2 位（addUser splice(1,0)）；其余按出现顺序
- >12 人：`view-all-btn` → 成员弹窗（audioUsers 全量列表，点击可 focusOn）

### 4.3 网格算法（_doUpdateLayout）

| 人数 | 行×列 |
| --- | --- |
| 1 | 1×1 |
| 2 | 1×2 |
| 3-4 | 2×2 |
| 5-6 | 3×2 |
| 7-9 | 3×3 |
| 10-12 | 4×3 |

`gridStyle` computed 输出 `grid-template-columns/rows: repeat(N, 1fr)`；容器 padding 60px(顶栏)/75px(底栏)，gap 2px。

### 4.4 触发链与防抖

```
peer-join / peer-leave / stream-subscribed / stream-removed / _syncTick(8s轮询)
        → updateLayout()（150ms 防抖，多次触发只执行最后一次）
            → _doUpdateLayout：重算 rows/cols，layoutMode='grid'，清 focus
                → $nextTick（等 v-for 渲染 DOM）
                    → rerenderGrid()
```

## 五、视频画面渲染机制

### 5.1 直渲原则

11-04 前的方案是「隐藏容器 play + 移动 video DOM 到格子」；现改为 **stream 直接 play 到格子容器**：
- 自己：`local.stop() → local.play('remote_vid_<myUserId>', {objectFit:'contain'})`（镜像 mirror）
- 远端：`playRemoteTo(uid, 'remote_vid_'+uid)`（objectFit:cover）

### 5.2 playRemoteTo 幂等保护

```js
playRemoteTo(uid, containerId):
  1. rs = remoteStreams[uid]；容器必须已存在（v-for 渲染完）
  2. 幂等检查：container.querySelector('video[data-stream-userid="'+uid+'"]') 存在 → 跳过
  3. try{ rs.stop() }catch{}      ← stop 可能抛错（流未播放过），必须吞掉
  4. rs.play(containerId, {objectFit:'cover'})
       .then → 给 video 打 data-stream-userid 标记
       .catch → HUD 记录失败
```

**背景坑**：TRTC 对同一流重复 play() 会报 `duplicated play() call`（11-04 核心修复：stop 与 play 分离 + 幂等检查 + data 标记）。

### 5.3 订阅策略

- `stream-added` → **显式** `client.subscribe(rs, {audio:true, video:true})`：TRTC v4.11+ 不显式 video 则视频轨不订阅、`hasVideo()=false`，宫格只显头像（11-04 修复）
- `uid.startsWith('share_')`（屏幕分享辅流）→ `client.unsubscribe(rs)`：**屏幕分享画面展示未实现**，仅预留协议位
- `stream-subscribed` → 存 `remoteStreams[uid]` + addUser + updateLayout（**不在回调里直接 play**，因 v-for 容器可能尚未渲染）

### 5.4 格子视觉分层（_video_layout_html + css）

```
grid-cell（relative, overflow:hidden, 圆角8px）
 ├─ .cell-avatar        z-index:1   头像图/昵称首字兜底（视频未渲染时可见）
 ├─ #remote_vid_<uid>   z-index:2   TRTC play 目标容器（video object-fit:cover 盖住头像）
 ├─ .cell-label         左下角昵称条
 ├─ .cell-mic           右上角麦克风状态（红=闭麦）
 └─ .speaking           outline 2px 绿框（sound-level > 0.3）
```

### 5.5 成员一致性：三通道冗余

| 通道 | 机制 | 覆盖问题 |
| --- | --- | --- |
| ① TRTC 事件 | peer-join/leave、stream-added/removed | 正常网络下的实时增减 |
| ② SwaSocket 信令 | mute_all / unmute_all / room_end | 全员禁言、主持人结束广播 |
| ③ 8s 轮询 room_status | 心跳上报 room_ping + members 对账 + closed 检测 + mute_all 同步 | 事件丢失兜底；移除有 **12s 宽限**（防误杀刚进入还没心跳的成员） |

### 5.6 离开/结束（doLeave）防御式流程

```
点击「结束会议/离开」→ action sheet → endMeeting/leaveMeeting
  → doLeave(reason)：
     ① 第一优先级：phase='ended' 立即切 UI（绝不等异步清理）
     ② 后台清理（全部 try/catch，互不等待）：断信令、停保活/轮询/计时
     ③ fire-and-forget：room_leave 上报（他人 ≤8s 内移除我）
     ④ cleanupUser 全部远端 → unpublish/stream.stop/close/client.leave 并行
     ⑤ 主持人结束：closeUrl 关房 + room_end 广播给收集好的 endingUserIds
     ⑥ 3 秒后释放 rtcClient/rtcStream 引用（若期间未重入会）
页面级：beforeunload + pagehide（微信 webview 杀进程）双钩子调 doLeave('close')
       HUD 保底：点结束/离开 2s 后结束页仍未显示 → 纯 DOM 强制切换（防 Vue 崩溃）
```

## 六、风险与后续开发清单

1. **CDN 缓存约定**：改 `room-meeting-1.0.3.js` 必须 → `room-meeting-1.0.4.js` 并同步改 Blade 引用（room_meeting.blade.php:398）。CSS 走 `?t={{time()}}` 时间戳无此约束。
2. **死代码清理候选**：`rerenderPip`/`swapPip`/`rerenderSelf`/`_moveVideoTo`/`videoEls`/pip 系 computed（pipMainUserId/pipUserId/pipNickname/showMainSelf/showMainRemote）、`pip-container` CSS、main-stage 分支。
3. **>12 人**：只出 12 格但全部远端流仍订阅（音频全有、画面无格）；「查看所有成员」列表可聚焦。
4. **memberCount 与 gridCells 口径差**：流已订阅但用户信息未入 audioUsers 时渲染空格子（`empty_cell_i`），随后被 users 接口补齐——属预期兜底行为。
5. **临时调试代码**：HUD（Blade 400-511 行，默认显示，?debug=0 关）与 2s 保底强切，上线前移除。
6. **屏幕分享**：share_* 流被主动退订，展示端未实现；实现时需新增订阅分支 + 独立渲染容器（可复用 focus 层）。
7. `sound-level` 阈值 0.3 固定值；说话判定循环里 `$set(audioUsers, i, u)` 全量替换数组项（浅层可接受）。
8. 语音会议独立视图 room_meeting_voice.js（319 行 Blade + 独立 JS），头像墙 rectStyle/rectFontSize 按 1/3/5/10+ 人数分档缩放。

## 七、快速索引（后续任务按图索骥）

| 想改什么 | 去哪改 |
| --- | --- |
| 网格形状/上限 | `room-meeting-1.0.3.js` `_doUpdateLayout`（806-815 行） |
| 格子 DOM/信息展示 | `_video_layout_html.blade.php` + `gridCells` computed |
| 格子样式 | `_video_layout_css.blade.php` |
| 播放/重播逻辑 | `playRemoteTo`（906-928）+ `rerenderGrid`（930-953） |
| 成员增删 | `addUser`/`cleanupUser`/`handleMemberDiff` |
| 结束/离开 | `doLeave`（1032-1134） |
| 服务端配置 | `MeetingAppController::meeting()` + config.js 键位映射 |
