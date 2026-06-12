# 框架核心 — 路由、中间件、配置

## 目录: `app/`

框架核心代码位于 `app/` 目录，命名空间为 `App\`。这是 Laravel 标准结构 + 轻如云扩展。

### 核心子目录

```
app/
├── Console/Commands/    # 21个 Artisan 命令
├── Exceptions/          # 异常处理
├── Exports/             # 数据导出 (Excel)
├── Helpers/             # 辅助函数 (core.php 由 composer.json autoload 自动加载)
├── Http/
│   ├── Controllers/     # 控制器（按端口分：Console/ App/ Auth/）
│   ├── Kernel.php       # HTTP 内核（中间件注册）
│   └── Middleware/      # 中间件（App, Authenticate, ConsolePermission等）
├── Jobs/                # 队列任务
├── Mail/                # 邮件
├── Models/              # 框架级 Eloquent 模型
├── Providers/           # 服务提供者
├── Services/            # 框架级服务类
├── Utils/               # 工具类 (WeModule, Agent, Code等)
└── User.php             # 用户模型
```

## 路由系统

路由分三个文件，对应三个入口路径：

### 1. `routes/web.php` — Web 端路由

主要路由组：

| 路由前缀 | 控制器命名空间 | 中间件 | 说明 |
|----------|---------------|--------|------|
| `/` | - | - | 首页 |
| `/auth/*` | Auth | `app` | 登录/登出 API |
| `/wem/*` | App | `app`, `runtime` | 微擎兼容入口 |
| `/console/*` | Console | `auth`, `app`, `permission` | 管理后台 ★ |
| `/server/*` | Console | `auth`, `app`, `permission` | 微服务后台路由 |
| `/payment/*` | App | `app` | 支付回调 |
| `/installer/*` | - | `app` | 在线安装向导 |
| `/home` | - | - | 用户首页 |
| `/admin/{module}` | - | - | 模块管理入口 |

管理后台路由 (`/console/*`):
- `/console/` → PlatformController@index (总览)
- `/console/m/{module}/{segment1}/{segment2}` → ModuleController (模块管理入口)
- `/console/server` → ServerController (微服务管理)
- `/console/account/{action}` → AccountController (平台/租户管理)
- `/console/user/{op?}` → UserController (用户管理)
- `/console/setting/{op?}` → SettingController (系统设置)
- `/console/logs` → LogController (系统日志)
- `/console/report/{option?}` → ReportController (数据报表)
- `/console/module/{option?}` → ModuleController (应用管理)

### 2. `routes/api.php` — API 路由

| 路由前缀 | 说明 |
|----------|------|
| `/api/auth/{uniacid}/*` | 认证接口（登录/注册/找回密码/短信验证码） |
| `/api/server/{server}/*` | 微服务外部 API 接口 |
| `/api/server/run/*` | 微服务运行入口 |
| `/api/m/{module}/*` | 模块 API 接口 |
| `/api/payment/*` | 支付异步通知 |
| `/api/report/*` | 数据上报 |
| `/api/member/{uid?}` | 会员相关接口 |

### 3. `routes/app.php` — 客户端路由

| 路由前缀 | 说明 |
|----------|------|
| `/app/m/{module}/*` | 模块客户端入口（H5页面） |
| `/app/server/{server}/*` | 微服务客户端路由 |
| `/app/auth` | 客户端认证 |
| `/app/util/{option}` | 工具方法 |

## 中间件体系

`app/Http/Kernel.php` 注册的中间件：

### 全局中间件（每个请求都执行）
- `TrustProxies` — 信任代理
- `CheckForMaintenanceMode` — 维护模式检测
- `ValidatePostSize` — 验证 POST 大小
- `TrimStrings` — 修剪字符串
- `ConvertEmptyStringsToNull` — 空字符串转 null
- `StartSession` — 启动 Session

### 路由中间件（按需使用）
| 别名 | 类 | 说明 |
|------|-----|------|
| `auth` | `Authenticate` | 登录验证 |
| `app` | `App` | 应用初始化（加载全局变量 `$_W`、`$_GPC`）★ |
| `runtime` | `AppRuntime` | 运行时环境初始化 |
| `permission` | `ConsolePermission` | 管理后台权限验证 |
| `installer` | `Installer` | 安装向导检测 |
| `guest` | `RedirectIfAuthenticated` | 已登录用户重定向 |

### `App` 中间件（最关键的框架中间件）
初始化核心全局变量：
- `$_W` — 全局环境变量（包含 `uniacid`、`uid`、`siteroot`、`isajax`、`isapi` 等）
- `$_GPC` — 请求参数（GET + POST + COOKIE 合并）
- 加载模块相关配置

## 配置系统 (`config/`)

### `config/system.php` — 系统核心配置 ★

关键配置项：

```php
'setting' => [
    'development' => env('APP_DEVELOPMENT', 0),  // 开发者模式开关
    'authkey' => env('APP_AUTHKEY', ''),          // 站点认证密钥
    'founder' => env('APP_FOUNDER', 1),           // 创始人 UID
    'addon_dir' => env('APP_ADDON_DIR', 'public/addons'), // 模块安装目录
    'force_https' => env('APP_FORCE_HTTPS', 0),
],
'site' => [
    'id' => env('APP_SITEID', 0),      // 站点 ID
    'uniacid' => env('APP_UNIACID', 0), // 单平台模式下的默认平台 ID
],
'safe' => [
    'min_password_len' => 6,
    'security_entrance' => env('APP_SECURITY_ENTRANCE', ''), // 安全入口路径
],
'upload' => [
    'image' => ['extentions' => ['gif','jpg','jpeg','png'], 'limit' => 5000],
    'media' => ['extentions' => ['mp3','mp4','mov','avi',...], 'limit' => 5000],
],
'log' => [
    'slow_query_threshold' => env('LOG_SLOW_QUERY', 0),
],
```

### `.env` 关键环境变量

```ini
APP_ENV=local                  # 环境：local / production
APP_DEBUG=true                 # 调试模式
APP_DEVELOPMENT=1              # 开发者模式（仅开发环境开启）
APP_UNIACID=0                  # 单平台模式下的平台 ID
APP_SITEID=10086               # 站点 ID
APP_ADDON_DIR=addons           # 模块安装目录
APP_SECURITY_ENTRANCE=         # 安全入口路径
APP_AUTHKEY=                   # 站点认证密钥
APP_FOUNDER=1                  # 创始人 UID
APP_MODULE=whotalk             # 默认模块
```

## Composer 自动加载

```json
{
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Addons\\": "addons/",
            "Server\\": "servers/"
        },
        "files": ["app/Helpers/core.php"]
    }
}
```

三个顶级命名空间：
- `App\` → `app/`（框架核心）
- `Addons\` → `addons/`（应用模块）
- `Server\` → `servers/`（微服务）

`app/Helpers/core.php` 文件自动加载，包含 `serv()`、`pdo_*()`、`cache_*()` 等所有核心辅助函数。

## Artisan 命令清单 (`app/Console/Commands/`)

| 命令 | 文件 | 说明 |
|------|------|------|
| `self:setup` | selfSetup.php | 系统初始化安装 |
| `self:update` | SelfUpdateCommand.php | 系统升级 |
| `self:repair` | selfRepair.php | 系统修复 |
| `self:migrate` | selfmigrate.php | 系统迁移 |
| `self:maintenance` | selfMaintenance.php | 维护模式 |
| `self:clear` | selfClearCommand.php | 系统清理 |
| `make:service` | MakeServiceCommand.php | 生成微服务骨架 ★ |
| `make:module` | MakeModuleCommand.php | 生成应用模块骨架 ★ |
| `make:custom-route` | MakeCustomRouteCommand.php | 生成自定义路由 |
| `make:app-link` | MakeAppLinkCommand.php | 生成应用资源软链接 |
| `service:install` | InstallServiceCommand.php | 安装微服务 |
| `service:update` | UpdateServiceCommand.php | 更新微服务 |
| `service:run` | RunServiceCommand.php | 运行微服务 |
| `service:manage` | MicroServerManageCommand.php | 微服务管理 |
| `module:manage` | moduleManageCommand.php | 模块管理 |
| `module:remove` | ModuleRemoveCommand.php | 卸载模块 |
| `account:manage` | AccountManageCommand.php | 平台管理 |
| `account:restore` | accountRestore.php | 平台恢复 |
| `user:manage` | UserManageCommand.php | 用户管理 |
| `data:clear` | DataClearCommand.php | 数据清理 |
| `log:clear` | LogClearCommand.php | 日志清理 |
