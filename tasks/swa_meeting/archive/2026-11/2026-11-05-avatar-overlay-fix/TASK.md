# SM-006 · 头像层遮挡视频画面修复（1.0.6 / 1.8.3）

## 背景
实机（微信 webview）1.0.5 回归：HUD 显示「布局/播放成功」均正常、**声音正常**，画面仍是头像。
用户定性驳回「自动播放策略拦截」推测：TRTC 进房前已弹摄像头/麦克风授权确认，且声音正常——
若 play() 被拦，音频同样会失败。焦点容器（裸 div，无头像层）能出画面、宫格不出，
差异即宫格模板的头像层。

## 根因定位
- `_video_layout_html.blade.php`：`.cell-avatar` 为 `position:absolute; inset:0; z-index:1`
  **不透明全覆盖**（深色底 + 头像图 object-fit:cover），媒体容器 div `z-index:2`。
- 桌面浏览器层叠表现下视频可盖过头像，但实机 webview 中 SDK 播放器（div+video/canvas）
  的实际层叠/尺寸表现不同，画面被头像层压住 → 只见头像。
- play() resolve 只代表 SDK 挂载完成，不保证画面可见。

## 修复（JS 1.0.6 + 模板）
- data 新增 `cellVideoOn: {}`（containerId → 画面是否确认在渲染），`$set` 保证响应式。
- `_selfCheckAfterPlay` 自检发现容器内**确有媒体元素** → `_setCellVideo(containerId, true)` → 模板
  头像层 `v-show="!cellVideoOn[cell.id]"` 隐藏，画面露出。
- 反向恢复：播放失败 / `_purgeVideos` 清除残留 / 健康检查发现媒体丢失 → 头像层自动恢复显示，
  不出现空格子。
- 模板两处头像（真实头像 img / 文字 fallback）均挂 v-show。

## 验证
- node --check 通过；仿真测试 21/21 通过。
- 待实机回归：HUD 应出现「头像层隐藏: remote_vid_xxx」；画面出来即证实遮挡假说。

## 备注
1.0.5 的手势重放/健康检查/自检日志保留（无害且有诊断价值）；自动播放拦截假说在提交信息中已修正定性。
