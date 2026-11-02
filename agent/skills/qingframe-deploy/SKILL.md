---
name: qingframe-deploy
display_name: 轻如云部署
display_name_en: QingFrame Deploy
description: "轻如云系统（QingFrame）本地部署技能。在客户端本机自动探测运行环境，交互式收集安装参数（安装路径、本地域名、数据库名、超级管理员账号密码、是否启用 Redis 等），支持三种安装方式——① node+npm 构建 Nginx+PHP+MySQL 环境；② 容器（Docker）部署运行环境；③ 复用本机已有的 NMP/AMP 环境或集成工具（PHPstudy、宝塔、Wamp、Mamp 等），最终封装 .env 并执行 php artisan self:setup 完成安装，返回访问地址、账号密码及环境信息。触发词：轻如云部署、QingFrame 安装、部署轻如云、安装轻如云系统、本地部署、self:setup。"
description_zh: "轻如云系统（QingFrame）本地部署技能，支持三种安装方式（node+npm 构建环境 / 容器部署 / 复用本机 NMP-AMP 环境），交互式收集安装参数并自动封装 .env、执行 self:setup 完成安装。触发词：轻如云部署、QingFrame 安装、部署轻如云、本地部署。"
description_en: "QingFrame local deployment skill. Auto-detect the runtime environment, interactively collect install parameters (path, domain, DB, admin account, Redis), and support three install methods: node+npm Nginx+PHP+MySQL, Docker containers, or reusing an existing NMP/AMP environment (PHPstudy/BT/Wamp/Mamp). Generates .env, runs php artisan self:setup, and returns the access URL, credentials and environment info. Triggers: QingFrame deploy, install QingFrame, local deploy, self:setup."
category: development
version: 1.0.0
author: 神蛙科技
agent_created: true
---

# 轻如云系统（QingFrame）本地部署技能

> 本技能用于在**当前客户端**自动安装并成功运行轻如云系统（广西神蛙网络科技出品，基于 Laravel 的多租户 SaaS 开放平台）。根据客户端环境让用户自由选择安装方式，交互式收集参数，最终封装 `.env` 并执行 `php artisan self:setup` 完成安装。

## 核心目标与交付物

安装成功后，必须向用户返回：

1. **访问地址**（本地重定向域名/端口）
2. **超级管理员用户名、密码**
3. **本次安装环境信息**（安装路径、数据库信息、是否启用 Redis、容器/面板信息等）

## 环境要求（硬性约束）

| 组件 | 要求 |
| --- | --- |
| PHP | 7.2 / 7.3 / 7.4（**暂未完全兼容 PHP 8**），必须装扩展 `fileinfo`、`exif` |
| PHP 函数 | 不得禁用 `putenv`、`proc_open`、`symlink`、`readlink`、`proc_get_status` |
| Web 服务器 | Nginx 1.21+（推荐）或 Apache 2.4.0+ |
| MySQL | 5.7+ / 8.0 |
| Composer | 2.0+（完整安装包自带 vendor，通常无需安装） |
| Redis | 7（可选，建议启用缓存） |

> PHP 版本说明：官方文档标注支持 7.2 / 7.3 / 7.4。**完整安装包（发布版）基于 Laravel 6，PHP 7.4 完全兼容**；若部署的是开发库源码（可能已升级到更高版本 Laravel），则 vendor 平台校验可能要求 PHP ≥ 7.4。部署完整安装包时**优先选 PHP 7.4** 最稳妥。

## 完整安装包

- 下载地址：`https://swarelease.oss-cn-shenzhen.aliyuncs.com/r/master/qingframe-laster-full.zip`
- 命令行一键部署脚本：`https://dl.gxswa.com/sh/install.sh`
- 安装包解压到站点根目录，站点运行目录指向 `/public/`。

## 三种安装方式（让用户自由选择）

| 方式 | 适用场景 | 详情 |
| --- | --- | --- |
| **① node + npm 构建环境** | 客户端有 Node/npm，希望脚本化自动搭建 Nginx+PHP+MySQL | [references/install-methods.md](references/install-methods.md) |
| **② 容器部署（Docker）** | 客户端有 Docker，追求环境隔离与可复现 | [references/install-methods.md](references/install-methods.md) |
| **③ 复用本机 NMP/AMP 环境** | 本机已有 PHPstudy/宝塔/Wamp/Mamp 或原生 Nginx/Apache+PHP+MySQL | [references/install-methods.md](references/install-methods.md) |

## 安装总流程（务必按序执行）

1. **环境探测**：检测客户端已有的 Node/npm、Docker、PHP、MySQL、Nginx/Apache、集成工具（PHPstudy/宝塔/Wamp/Mamp），据此向用户推荐可用方式。详见 [references/environment.md](references/environment.md)。
2. **交互式收集参数**：向用户确认安装方式及以下参数（缺省给出默认值，允许用户逐项决定）：
   - 安装路径
   - 本地重定向域名（hosts 映射）
   - 数据库名、数据库账号、密码
   - 超级管理员用户名、密码
   - 是否安装/启用 Redis（及 Redis 密码）
   - （容器方式）容器端口映射、数据卷路径
3. **准备运行环境**：按所选方式搭建/复用 Nginx/Apache + PHP + MySQL（+ 可选 Redis）。
4. **部署源码**：下载并解压完整安装包到安装路径，运行目录设为 `/public/`，配置伪静态。
5. **封装 .env**：根据用户参数生成 `.env` 文件。详见 [references/setup.md](references/setup.md)。
6. **执行安装**：运行 `php artisan self:setup {user} {pwd} {appName?} --authKey=default`，必要时补 `storage:link`、`key:generate`。
7. **返回结果**：输出访问地址、账号密码、环境信息。

## 关键命令速查

```bash
# 自动安装（核心命令，自动完成迁移/建账户/建平台/初始化）
php artisan self:setup admin 123456 '轻如云系统' --authKey=default
#   user=超级管理员用户名  pwd=密码  appName=站点标题

# 附件软链接（迁移/上传异常时）
php artisan storage:link

# 生成应用密钥
php artisan key:generate

# 系统升级
php artisan self:update
```

## 交互式参数收集规范（重要）

安装前**必须**用交互式方式让用户决定以下参数，禁止擅自使用默认值直接安装：

1. 安装方式（三选一）
2. 安装路径（默认 `D:\qingframe` 或 `/www/wwwroot/qingframe`）
3. 本地域名（默认 `qingframe.test`，需写入 hosts）
4. 数据库名（默认 `qingframe`）、用户名（默认 `qingframe`）、密码
5. 超级管理员用户名（默认 `admin`）、密码（默认 `123456`，**强烈建议修改**）
6. 是否启用 Redis（默认否），启用则需 Redis 密码
7. （容器方式）HTTP 端口映射、MySQL 端口映射、数据卷路径

> 通过 `AskUserQuestion` 或对话逐项确认；参数收集完成后先向用户复述完整安装方案，确认后再执行。

---

*广西神蛙网络科技有限公司 · 轻如云系统（QingFrame）*
