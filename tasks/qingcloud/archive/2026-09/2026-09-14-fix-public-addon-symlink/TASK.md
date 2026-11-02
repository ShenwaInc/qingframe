# [QC-001] 修复 `public/addons/qingcloud` 失效软链接

- **任务ID**：QC-001
- **状态**：已完成
- **创建日期**：2026-09-14
- **完成日期**：2026-09-14
- **关联任务**：无

## 背景与目标

2026-09-14 分析发现：`public/addons/qingcloud` 是目录软链接，但指向框架搬迁前的旧路径
`D:\developer\php\www\wwwroot\qingframe\addons\qingcloud\public`（当前框架位于
`D:\developer\php\qingframe`），链接已失效。后果：应用的静态资源（`icon.png`、CSS/JS，
即 `app_asset()` 生成的 `/addons/qingcloud/...` URL）全部无法访问，后台应用列表的 logo
也无法显示。同目录下 `swa_meeting` 的链接存在同样问题（属 swa_meeting 应用，本任务仅
顺手记录，不在本任务范围内处理）。

目标：重建软链接指向正确路径 `D:\developer\php\qingframe\addons\qingcloud\public`，
恢复静态资源访问。

## 范围

- **涉及**：`public/addons/qingcloud`（删除失效链接并重建，属 AGENTS.md 1.5 已授权的环境维护）
- **不涉及**：`addons/qingcloud/` 内任何文件；`swa_meeting` 及其它应用的链接（如需修复另立任务）

## 需求要点 / 实施方案

1. 删除失效链接 `public/addons/qingcloud`（只删链接本身，不涉及目标目录）。
2. 重建软链接：管理员权限下 `mklink /D "D:\developer\php\qingframe\public\addons\qingcloud" "D:\developer\php\qingframe\addons\qingcloud\public"`，或 Git Bash 下 `ln -s`。
3. 验证（见验收标准）。

## 验收标准

> 2026-09-14 返工修订：实际运行环境为 Docker（用户确认），Web 验收基准由远程 dev5 站改为本地 `http://localhost:8000`（qingframe-nginx）。

- [x] `public/addons/qingcloud` 为**相对目标**符号链接 `..\..\addons\qingcloud\public`，宿主机与容器内均可达
- [x] 本地 Docker Web 访问 `http://localhost:8000/addons/qingcloud/icon.png` 返回 200（image/png，17722 bytes）；nginx/php 两容器内均可读到该文件
- [x] 后台应用管理列表 qingcloud logo 恢复正常（manifest `logo: "icon.png"` 命中上述 URL）

## 关联文档

- 《AGENTS.md》1.5 环境须知（软链接维护授权）
- 《[16.开发指南-应用模块-规范（内置应用）](../../../docs/qingframe/16.开发指南-应用模块-规范（内置应用）.md)》"资源文件目录"一节

## 结果摘要（完结时填写）

- **最终方案**：在 `public/addons` 目录内以 `mklink /D qingcloud ..\..\addons\qingcloud\public` 建立**相对目标**符号链接（首轮绝对路径方案被否，见 P-02）。
- **为何相对路径**：实际运行环境为 Docker（compose 将 `./` 挂载到 `/var/www/html`）。绝对 Windows 目标会被文件共享层翻译成容器内不存在的 `/mnt/host/d/...` 导致 404；相对目标在容器内原样透传并解析到挂载点内，Windows 宿主侧亦从链接目录正常解析——一套链接两环境通用。
- **验证**：宿主机 `file` 识别有效 PNG；nginx 容器 readlink 为 `../../addons/qingcloud/public`、可读 17722 字节；php 容器 `is_readable()` 为真；`http://localhost:8000/addons/qingcloud/icon.png` → 200 / image/png / 17722 bytes。
- **首轮教训**（已记 PROBLEMS.md P-02）：验收时用 `https://dev5.qingruyun.com` 测得 200，实为远程服务器（120.79.218.132）响应，本地 Docker 仍是 404——验收必须指向真实运行环境。
- **遗留（不在本任务范围）**：`public/addons/swa_meeting` 软链接为旧路径绝对目标（双重失效），属 swa_meeting 应用，如需修复应另立任务并直接采用相对目标方案。
