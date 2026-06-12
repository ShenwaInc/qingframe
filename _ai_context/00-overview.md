# QingFrame (轻如云系统) — 项目概述

> 神蛙科技的 SaaS 多租户框架，基于 Laravel 6.20 (PHP 7.2–7.4)

## 项目定位

轻如云应用服务开发框架（QingFrame）是一款多租户（SaaS）、模块化的 WEB 系统集成开放平台。核心能力有：集成各类通讯协议（HTTP、TCP、MQTT、WebSocket）、聚合第三方服务和生态（微信、阿里云、腾讯云、AI大模型等）、将第三方服务集成为即装即用的微服务，并向开放平台内的所有应用模块和租户提供服务。

## 核心特性

- **微服务架构** — 可复用的业务逻辑服务（支付、用户、短信、存储等）
- **模块化应用** — 自由的应用模块开发规范，高内聚低耦合
- **深度集成** — 微信生态、阿里云生态、腾讯云生态、Dcloud生态、AI生态
- **多租户 SaaS** — 支持多平台（uniacid）同时运营，独立管理
- **即装即用** — 通过服务市场和模块市场一键安装/升级/卸载

## 技术栈

| 层级 | 技术 |
|------|------|
| 语言 | PHP 7.2–7.4（暂不兼容 PHP 8） |
| 框架 | Laravel 6.20 LTS |
| 数据库 | MySQL 5.7+/8.0（表前缀默认 `qing_`） |
| 缓存 | Redis 7（推荐）/ MySQL / Memcache |
| Web服务器 | Nginx 1.21+ / Apache 2.4+ |
| 前端 | Blade 模板引擎 / Smarty 模板引擎 / Layui / Tailwind CSS |
| 通讯协议 | HTTP / WebSocket (Swoole) / TCP / MQTT |

## 核心概念

### 三驾马车架构

```
┌─────────────────────────────────────────────────────┐
│                   QingFrame                         │
│  ┌──────────┐  ┌──────────────┐  ┌──────────────┐  │
│  │ Framework│  │  MicroServers│  │ Addon Modules│  │
│  │  app/    │  │   servers/   │  │   addons/    │  │
│  │ Laravel  │  │  微服务      │  │  应用模块     │  │
│  └──────────┘  └──────────────┘  └──────────────┘  │
│       ↓               ↓                  ↓          │
│   管理后台       可复用业务逻辑      终端用户功能      │
│   系统配置       向模块/服务/外部    业务应用交付       │
│   租户管理       提供统一接口                         │
└─────────────────────────────────────────────────────┘
```

1. **框架核心 (Framework)** — `app/` 目录，基于 Laravel，提供管理后台、路由、中间件、服务管理、模块管理等
2. **微服务 (MicroServers)** — `servers/` 目录，可复用的业务逻辑服务（支付、用户、短信、存储等）
3. **应用模块 (Addon Modules)** — `addons/` 目录，面向终端用户的功能模块（IM通讯、考试系统、商城等）

## 目录结构

```
qingframe/
├── app/                    # 框架核心 (App\)
│   ├── Console/Commands/   # Artisan 命令
│   ├── Helpers/            # 辅助函数（core.php 自动加载）
│   ├── Http/Controllers/   # 控制器
│   │   ├── Console/        #   管理端控制器
│   │   ├── App/            #   客户端/API 控制器
│   │   └── Auth/           #   认证控制器
│   ├── Http/Middleware/    # 中间件 (App, Auth, Permission等)
│   ├── Models/             # 框架级数据库模型
│   ├── Providers/          # 服务提供者
│   ├── Services/           # 框架级服务类
│   │   ├── MicroService.php # 微服务基类 ★
│   │   ├── ModuleService.php
│   │   ├── UserService.php
│   │   └── ...
│   └── Utils/              # 工具类
│       ├── WeModule.php    # 模块基类 ★
│       └── ...
├── servers/                # 微服务目录 (Server\)
│   ├── websocket/          # WebSocket 即时通讯服务
│   ├── sso/                # 单点登录服务
│   ├── language/           # 多语言管理服务
│   └── {new_service}/      # 新微服务
├── addons/                 # 应用模块目录 (Addons\)
│   ├── whotalk/            # 即时通讯模块
│   ├── swa_exam/           # 考试模块
│   └── {new_module}/       # 新应用模块
├── config/                 # 配置文件
│   ├── app.php             # 应用主配置
│   ├── system.php          # 系统关键配置 (★)
│   ├── database.php        # 数据库配置
│   └── ...
├── routes/                 # 路由定义
│   ├── web.php             # Web 路由（管理端 + 前台）
│   ├── api.php             # API 路由
│   └── app.php             # 客户端路由
├── resources/views/        # 框架公共视图
├── public/                 # Web 根目录
│   ├── static/             # 静态资源 (jQuery, Layui, Bootstrap等)
│   └── addons/             # 应用模块资源软链接
├── bootstrap/              # Laravel 启动
├── database/               # 框架数据库迁移
├── storage/                # 存储 (日志、缓存、附件)
├── swasocket/              # Swoole WebSocket 服务端
├── docker/                 # Docker 配置文件
└── docs/qingframe/         # 框架文档（24份开发文档）
```

## 运行环境

- **PHP**: 7.2–7.4，需安装 `fileinfo`、`exif`、`SG11` 扩展
- **PHP 函数解禁**: `putenv`、`proc_open`、`symlink`、`readlink`、`proc_get_status`
- **数据库**: MySQL 5.7+/8.0，表前缀默认 `qing_`（可自定义）
- **Composer**: 2.0+
- **Web服务器**: Nginx 1.21+（推荐），root 指向 `/public/`
- **Docker 环境**: PHP 7.4 + MySQL 8.0 + Redis 7 + Nginx

## 关键 Artisan 命令

```bash
php artisan make:service {identity}    # 生成微服务骨架
php artisan make:module {identity}     # 生成应用模块骨架
php artisan self:update               # 系统升级
php artisan storage:link              # 生成 storage 软链接
php artisan module:manage maintenance --module={app} --maintenance-state=1  # 停用/启用云服务
```

## 当前状态

- 分支: `dev-openclaw`，开发环境已配置
- Docker 环境已启动 (PHP 7.4 + MySQL 8.0 + Redis 7 + Nginx)
- 已安装微服务: websocket、sso、language
- 已安装模块: whotalk (IM即时通讯)、swa_exam (考试系统)
