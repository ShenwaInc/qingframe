# 进度日志 · [QC-001] 修复 public/addons/qingcloud 失效软链接

---

### 2026-09-14 16:10 —— P-02 返工：适配 Docker 运行环境，任务完成
- 用户指出实际运行为 Docker 环境（docker-compose：qingframe-nginx 宿主 8000→80，root `/var/www/html/public`；php 容器 `php artisan serve`；mysql 3307）。
- 根因确认：首轮绝对路径链接被 Docker 文件共享层翻译为容器内 `/mnt/host/d/...`（不存在）→ nginx 404。**纠正首轮误判**：`https://dev5.qingruyun.com` 的 200 来自远程服务器（公网 DNS → 120.79.218.132），与本机无关；localhost:8000 的 404 实为本地 Docker nginx，首轮将其错标为"无关服务"。
- 15:50 删除绝对链接，重建为**相对目标**：`mklink /D qingcloud ..\..\addons\qingcloud\public`（在 `public/addons` 目录内执行）。
- 验证（本地 Docker 为准，全部通过）：
  - 宿主机：透过链接 `file icon.png` 识别为有效 PNG（250×250）。
  - nginx 容器：`readlink` = `../../addons/qingcloud/public`（相对路径原样透传），`wc -c icon.png` = 17722。
  - php 容器：`is_readable()` = true（17722 bytes）。
  - HTTP：`http://localhost:8000/addons/qingcloud/icon.png` → **200，content-type=image/png，17722 bytes**。
- 相对链接原理：Windows 从链接所在目录解析 `..\..\...`；容器内相对路径不经过宿主翻译，从 `/var/www/html/public/addons/` 解析到挂载点内的 `/var/www/html/addons/qingcloud/public`，两侧均可用。
- 状态改为已完成，目录再次移入 `archive/2026-09/`。

### 2026-09-14 15:55 —— 首轮修复（后被判定不适配 Docker，见 P-02）
- 15:46 删除失效链接：Git Bash `rm public/addons/qingcloud`（`cmd //c rmdir` 报"目录名称无效"，弃用；`rm` 只删链接本身，目标目录不受影响）。
- 15:46 重建链接：`cmd //c mklink /D D:\developer\php\qingframe\public\addons\qingcloud D:\developer\php\qingframe\addons\qingcloud\public`，成功创建 `<SYMLINKD>`。
- 验证（三项验收标准全部通过）：
  - `dir /AL` 确认链接指向新路径；透过链接 `file icon.png` 识别为有效 PNG（250×250 RGBA，20K）。
  - `https://dev5.qingruyun.com/addons/qingcloud/icon.png` → **HTTP 200**（17722 bytes）。
  - `manifest.json` 的 `logo: "icon.png"` 与上述 URL 一致，后台应用列表 logo 可正常显示。
- 备注：本机 8000 端口另有一服务对该路径返回 404，经确认为无关服务（dev5 站点为 nginx/BT 面板，APP_URL 指向它），不影响验收。
- 状态改为已完成，目录移入 `archive/2026-09/`。

### 2026-09-14 15:35 —— 任务创建
- 会话分析阶段发现软链接失效（指向旧路径 `www/wwwroot/qingframe`），据此建立任务 QC-001 并登记至 INDEX.md，状态：待开始。
- 中断点：尚未执行任何修复操作；下一步为按 TASK.md「实施方案」重建链接并逐项核对验收标准。
