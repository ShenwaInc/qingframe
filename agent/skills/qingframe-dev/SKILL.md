---
name: qingframe-dev
display_name: 轻如云应用开发
display_name_en: QingFrame App Dev
description: "轻如云系统（QingFrame）应用开发技能。用于在轻如云开放平台上开发、生成、迁移应用模块（Addon）和微服务（MicroService）。覆盖应用模块/微服务的骨架生成、manifest.json 描述文件、site.php 主类、控制器/模型/迁移/视图规范、辅助函数（serv、message、wurl、murl、pdo_* 等）、缓存、事件广播、用户/支付/存储/短信/推送等内置服务调用、数据库字典、以及独立系统迁移到轻如云的完整规范。触发词：轻如云、QingFrame、开发应用模块、开发微服务、make:module、make:service、轻服务、addons、serv()、迁移到轻如云。"
description_zh: "轻如云系统（QingFrame）应用开发技能，覆盖应用模块与微服务的开发、生成与迁移规范。触发词：轻如云、QingFrame、开发应用模块、开发微服务、make:module、make:service、serv()、迁移到轻如云。"
description_en: "QingFrame (轻如云) application development skill covering addon and microservice development, generation and migration. Triggers: QingFrame, 轻如云, build addon, build microservice, make:module, make:service, serv(), migrate to QingFrame."
category: development
version: 1.1.0
author: 神蛙科技
agent_created: true
---

# 轻如云系统（QingFrame）应用开发技能

> 本技能用于指导在轻如云系统（广西神蛙网络科技出品，基于 Laravel 12 的多租户 SaaS 开放平台）上开发**应用模块（Addon）**与**微服务（MicroService）**，以及将独立系统迁移到轻如云。

## 核心概念速览

轻如云系统在 Laravel 基础上扩展了三大能力，理解它们即可上手：

| 概念 | 存放目录 | 主类 | 基类 | 用途 |
| --- | --- | --- | --- | --- |
| **应用模块（内置）** | `/addons/{identity}/` | `site.php` → `class site` | `App\Utils\WeModule` | 完整业务功能模块，`module_type=1` |
| **应用模块（第三方）** | `/addons/{identity}/` | `site.php` → `class site` | `App\Utils\QuickModule` | 仅做单点登录跳转，`module_type=2` |
| **微服务** | `/servers/{identity}/` | `{Identity}Service.php` | `App\Services\MicroService` | 跨模块复用的业务服务 |

- 命名空间规范（PSR-4）：
  - 应用模块：`Addons\{identity}\***`，物理路径 `/addons/{identity}/***`
  - 微服务：`Server\{identity}\***`，物理路径 `/servers/{identity}/***`
- 通过 `serv('{identity}')` 调用微服务；通过 `pdo_*` 或 Eloquent 操作数据库；通过 `message()` / `$this->success()` 抛出统一响应。

## 快速导航

| 任务类型 | 执行路径 |
| --- | --- |
| 开发**应用模块**（manifest、site.php、控制器、模型、迁移、视图、资源、安装脚本） | 阅读 [references/application-module.md](references/application-module.md) |
| 开发**微服务**（manifest、主类、路由、控制器、视图、事件广播、Composer） | 阅读 [references/microservice.md](references/microservice.md) |
| **辅助函数**、统一响应、缓存、数据库函数、内置服务（用户/支付/存储/短信/推送）调用 | 阅读 [references/helpers.md](references/helpers.md) |
| **数据库字典**与命名/迁移/ORM 规范 | 阅读 [references/database.md](references/database.md) |
| **独立系统迁移**到轻如云 + Agent 强制规范 + 开发工作流 | 阅读 [references/migration-and-agent-rules.md](references/migration-and-agent-rules.md) |
| **完整可运行示例**（留言板反馈应用，实机验证） | 阅读 [examples/README.md](examples/README.md)，示例文件拍平存放于 `examples/`（文件名前缀即原始路径） |

## 开发前必读（关键约束）

1. **环境**：PHP 7.2+（暂未完全兼容 PHP 8），Laravel 12 框架，MySQL 5.7+/8.0，Redis 可选。
2. **开发者模式**：在根目录 `.env` 中设置 `APP_DEVELOPMENT=1`，才能安装/更新本地应用和服务、使用 `make:module` / `make:service`。
3. **生产环境**：必须设 `APP_ENV=production`、`APP_DEBUG=false`、`APP_DEVELOPMENT=0`。
4. **单平台模式**：`.env` 中 `APP_UNIACID={平台ID}`。
5. **禁用硬编码**：禁止硬编码平台 ID（`APP_UNIACID`）或站点 ID（`APP_SITEID`），应从 session 或全局变量获取。
6. **开发应用时禁止改框架源码**；开发框架时禁止改应用/服务源码。
7. **系统账户/平台/应用/微服务操作必须调用系统 Artisan 工具**：涉及「系统用户（账户）、租户（平台）、应用模块、微服务」的创建/修改/删除/分配/启停等操作，**禁止在业务代码里自行拼写 SQL 或重写实现脚本**，一律通过系统预留的 Artisan 命令完成（见下方「系统管理 Artisan 工具」），必要时仅补充命令未覆盖的资料（如昵称、绑定关系、到期时间微调）。

## 骨架生成命令

```bash
# 生成应用模块骨架（identity 必须以英文字母开头，支持小写字母/数字/下划线）
php artisan make:module your_app '应用名称'          # type 默认 1（内置应用）
php artisan make:module third_app '名称' 2 --ssoUrl=https://example.com/sso   # 第三方应用

# 生成微服务骨架（identity 必须以英文字母开头，支持英文字母+数字，不支持符号）
php artisan make:service identity
```

## 常用命令

```bash
# 生成数据库迁移文件（放到应用目录下）
php artisan make:migration create_yourapp_users_table --path=addons/yourapp/database/migrations

# 运行指定应用的迁移（开发环境）
php artisan migrate --path=addons/your_app/database/migrations

# 生产环境迁移（加 --force）
php artisan migrate --path=addons/your_app/database/migrations --force

# 停用/启用应用云服务
php artisan module:manage maintenance --module=your_app --maintenance-state=1

# 生成附件软链接（迁移后上传异常时）
php artisan storage:link

# 系统升级
php artisan self:update
```

## 系统管理 Artisan 工具（账户/平台/应用/微服务操作唯一入口）

> ⚠️ **强约束**：涉及系统账户、租户（平台）、应用模块、微服务的增删改、分配、启停，**必须**调用以下系统预留的 Artisan 命令，**不要重新写实现脚本**（不要手写 `users`/`uni_account`/`account`/`uni_account_extra_modules` 等系统表的 SQL）。代码内调用方式：`Artisan::call('user:manage', ['action' => 'create', ...])`。

| 领域 | 命令 | 常用操作 |
| --- | --- | --- |
| 账户（系统用户/管理员） | `php artisan user:manage` | `create`（创建，`--username --password --mobile --email --owner-uid --expire-time --avatar`）、`update`、`delete`、`display`、`reset-password`、`restore` |
| 平台（租户） | `php artisan account:manage` | `create`（`--name --logo --description --uid`）、`edit`、`delete`、`display`、`setExpireTime`（`--uniacid --expire`）、`setFounderUid`、`setRole`/`removeRole`、`setDomain` |
| 应用（模块） | `php artisan module:manage` | `install`、`upgrade`、`uninstall`、`require`、`update`、`maintenance`、`allocate`（分配应用到租户，`--module --uniacid`）、`cancelAllocate`、`display`、`remove` |
| 微服务 | `php artisan microserver:manage` | `install`、`require`、`update`、`upgrade`、`uninstall`、`stop`、`enable`、`repair`、`remove`、`display`、`state` |

要点：
- 命令通过 `Artisan::call()` 在进程内执行（与当前请求共享 `global $_W`），执行结果以 `$this->info()` 输出到 `Artisan::output()`，**一般不返回值**；需要拿到创建结果（如新用户 `uid`、新租户 `uniacid`）时，按业务键反查系统表（如按 `username` 查 `users.uid`、按 `create_uid + name` 查 `uni_account.uniacid`）。
- `account:manage create` 内部 `UniAccount::account_create` 会读取 `$_W['user']['endtime']`（前端会员上下文该值为 null 会触发 `account.endtime` 非空约束报错），调用前需临时注入 `$_W['user']['endtime'] = 0` 与 `$_W['uid']`，调用后还原。
- 命令未覆盖的资料（如用户昵称、手机号绑定 `users_bind`、`users_profile` 补充字段）可在命令执行后按需补充写入，但核心实体（用户/租户/应用/微服务）的创建必须走命令。

## 最重要的三条响应/调用约定

1. **抛出响应**：控制器内用 `return $this->message($prompt, $redirect, $type)`（继承 `App\Http\Controllers\Controller`）；微服务控制器用 `return $this->success($data)` / `return $this->error($msg)`。禁止直接 `return response()->json()`。
2. **调用微服务**：`serv('ucenter')->getUser($uid)`，自动引用并初始化服务。
3. **返回视图**：应用控制器用 `return $this->moduleView($view, $data)`；微服务控制器用 `return $this->View($data, $template)`。

## ⚠️ 三个高频坑（务必注意）

1. **默认方法名是 `main()` 不是 `index()`**：URL 省略方法名时框架调用 `main()`；若控制器用 `index()`，直接访问省略方法名的 URL 会报「XxxController不支持main()方法」，须在 URL 补全方法名（如 `/app/m/feedback/message/index`）。建议入口方法统一用 `main()`。
2. **后台要提供前台入口**：应用若有前台（客户端）功能，管理端必须提供「直达按钮 + 复制链接按钮 + 入口二维码（H5/响应式时）」，否则使用者无法快速访问客户端功能。
3. **安装/升级脚本先于 migrations 执行，脚本里不要向「迁移建的表」写数据**：框架安装/升级顺序是「先执行 `install`/`upgrade` 脚本，再运行 `database/migrations`」。因此安装脚本中**不能**直接 `DB::table(...)->insert()` 向迁移创建的表写初始化/种子数据，否则会报 `SQLSTATE[42S02] 表不存在`。种子数据（seed）应写在对应迁移文件的 `up()` 里（`Schema::create` 之后 `insert`）；安装脚本只做不依赖迁移建表的事（环境/权限检测、核心表补列等）。详见 `references/application-module.md` §10。

---

*广西神蛙网络科技有限公司 · 轻如云系统（QingFrame）*
