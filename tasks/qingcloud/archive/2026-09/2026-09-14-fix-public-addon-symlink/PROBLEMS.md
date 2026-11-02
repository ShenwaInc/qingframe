# 问题记录 · [QC-001] 修复 public/addons/qingcloud 失效软链接

## P-02 绝对路径软链接在 Docker 挂载内失效 + 首轮验证误判远程站（已解决）

- **现象**：首轮修复用 `mklink /D` 重建了指向 `D:\developer\php\qingframe\addons\qingcloud\public` 的**绝对路径**符号链接，Windows 侧可达；但本地运行环境实为 Docker（qingframe-nginx:8000 → 容器 root `/var/www/html/public`），`curl http://localhost:8000/addons/qingcloud/icon.png` 返回 404。容器内 `readlink` 显示链接目标被 Docker 文件共享层翻译为 `/mnt/host/d/developer/php/qingframe/addons/qingcloud/public`——该路径在容器内不存在（项目挂在 `/var/www/html`），链接悬空。
- **首轮验证误判**：`https://dev5.qingruyun.com/addons/qingcloud/icon.png` 返回 200 被当作 Web 验收通过；实际上该域名经公网 DNS 解析到远程服务器 120.79.218.132（本机 hosts 无记录、80/443 无监听），200 来自远程站点，不能证明本地环境恢复。当时把 localhost:8000 的 404 错误归类为"无关服务"，实为本地 Docker nginx。
- **原因**：① Windows 绝对路径目标的符号链接无法跨 Docker bind mount 翻译（绝对目标会映射到容器内不存在的 `/mnt/host/...`）；② 验收时未确认 dev5 域名的真实指向。
- **解决**：改用**相对目标**软链接 `..\..\addons\qingcloud\public`：Windows 侧从链接所在目录解析；容器内相对路径原样透传，从 `/var/www/html/public/addons/` 解析到 `/var/www/html/addons/qingcloud/public`（挂载点内），两侧均可达。验收以 `http://localhost:8000`（本地 Docker）为准。已实施并全部验证通过（2026-09-14）。
- **影响/遗留**：无数据影响；`swa_meeting` 链接为同类问题（旧路径 + 绝对目标双重失效），仍属 swa_meeting 应用范围。

## P-01 应用静态资源软链接指向不存在的旧路径（已解决，但首轮方案不适配 Docker）

- **现象**：`public/addons/qingcloud` 为符号链接，目标为 `D:\developer\php\www\wwwroot\qingframe\addons\qingcloud\public`，该路径不存在（框架实际位于 `D:\developer\php\qingframe`）；`ls public/addons` 透过链接无法列出任何文件。`swa_meeting` 链接同样失效。
- **原因**：框架目录整体搬迁（www/wwwroot/qingframe → qingframe）后，绝对路径软链接未随之更新。
- **解决**：删除失效链接，`mklink /D` 按新绝对路径重建（2026-09-14 首轮）。
- **影响/遗留**：qingcloud 所有 `app_asset()` 资源 URL 与应用 logo 加载失败；若以"本地安装"方式重装应用，安装器也可能因链接已存在而报错。→ 该绝对路径方案在 Docker 下失效，转入 P-02 处理。
