# AGENTS.md — 轻如云系统（QingFrame）AI 协作开发守则

> 本文件是 AI-Agent 在本仓库工作的最高行为准则，每次会话必须遵守。
> 本仓库为轻如云系统框架主仓库，**业务开发只发生在 `addons/` 目录下的应用模块内**。
> 《[24.开发指南-应用迁移指南-Agent必读](docs/qingframe/24.开发指南-应用迁移指南-Agent必读.md)》要求 Agent 将其规范加入永久记忆，本文件即承载该职责。

---

## 一、开发范围与边界（最高优先级）

### 1.1 开发范围
- **仅允许对 `addons/` 目录下的应用模块进行开发**（新增、修改、删除代码与资源文件）。
- 现有应用：`qingcloud`（轻如云服务中台）、`swa_account`、`swa_education`、`swa_meeting`、`swa_quickai`、`whotalk`。

### 1.2 框架保护（非必要、未授权不修改）
以下目录/文件属于框架本体，**未经用户明确授权禁止修改**（允许阅读、引用、调试参考）：

```
app/  bootstrap/  config/  routes/  resources/  database/  servers/（微服务）
agent/  public/（例外：public/addons/ 下应用资源软链接可建立/修复）
artisan  composer.json  composer.lock  .env  docker-compose.yml  docker/
```

- 应用需求与框架能力冲突时，按框架规范"**在应用内重新实现或引用此类逻辑**"，而非改动框架源码。
- 确有必要修改框架时，必须先向用户说明理由并获得明确授权，改动单独说明并列出清单。

### 1.3 任务话术约定（应用定向）
任务中出现 **"`<应用标识>`应用 + 调整 / 分析 / 开发 / 修复 / 优化"** 等话术时，工作范围自动限定为 `addons/<应用标识>/`。例如：

| 用户话术 | 生效范围 |
| --- | --- |
| "qingcloud 应用调整…"、"分析 qingcloud 应用" | 仅 `addons/qingcloud/` |
| "swa_meeting 应用修复…" | 仅 `addons/swa_meeting/` |
| 未指明应用标识 | 先向用户确认目标应用，不得跨应用改动 |

任务执行全程还须遵守「**四、任务管理机制**」：在 `tasks/<应用标识>/` 中登记并持续更新任务文档。

### 1.4 版本控制约定
- `addons/` 下每个应用是**独立 git 仓库**（父仓库通过 `addons/.gitignore` 全量忽略 `*`）。
  - 例：`qingcloud` → 远程 `e.coding.net/shenwa/qingrucloud/qingcloud.git`，开发分支 `dev-main`。
- git 提交**只针对目标应用自身的仓库**（在应用目录内执行 git）；**禁止向框架主仓库提交**，除非用户明确授权。
- 提交信息沿用应用仓库既有风格：`fix(qingcloud): …`、`feat(阶段N): …`、`docs(qingcloud): …`。

### 1.5 环境须知
- **Windows + Git Bash**。`public/addons/<app>` 是指向 `addons/<app>/public` 的目录软链接，Windows 建链需管理员权限（`mklink /D`）；发现软链接指向失效路径时，先修复再继续（属于已授权的环境维护）。
- 本代码库实际运行 **Laravel 6 / PHP ^7.2**（见 `composer.json`）。`docs/` 中涉及 Laravel 12 的表述属升级规划（另见 `docs/LARAVEL_12_UPGRADE_FEASIBILITY.md`），**编码以当前代码库实际版本为准**，且必须兼容 PHP 7.2+（禁用 PHP 8 独有语法）。
- 本地安装/升级应用需开发者模式：`.env` 中 `APP_DEVELOPMENT=1`；单平台调试可加 `APP_UNIACID=<平台ID>`。
- 开发中常用命令（在框架根目录执行）：
  - 生成应用骨架：`php artisan make:module <app> '应用名称'`
  - 生成迁移：`php artisan make:migration xxx --path=addons/<app>/database/migrations`
  - 运行迁移：`php artisan migrate --path=addons/<app>/database/migrations`
  - 停用/启用应用云服务：`php artisan module:manage maintenance --module=<app> --maintenance-state=1|0`

---

## 二、应用模块核心规范（摘要）

> 完整规范以《[16.开发指南-应用模块-规范（内置应用）](docs/qingframe/16.开发指南-应用模块-规范（内置应用）.md)》为准；迁移/新开应用另须遵守《[24.开发指南-应用迁移指南-Agent必读](docs/qingframe/24.开发指南-应用迁移指南-Agent必读.md)》。

### 2.1 目录结构与强制文件
```
addons/<app>/
├─ app/
│  ├─ Controllers/{api,app,web}/   # api=接口(免CSRF)  app=用户端  web=管理端
│  ├─ Models/                      # 每表一模型；禁止写业务逻辑
│  ├─ Services/                    # final class + public static；不碰请求/Session/Cookie
│  └─ Helpers/                     # 必须 if(!function_exists()) 包裹
├─ database/migrations/            # 全部结构变更必须走迁移
├─ public/                         # 唯一可公开访问的资源目录（安装时软链到 public/addons/<app>）
├─ views/                          # Blade 视图
├─ manifest.json                   # 应用描述文件（强制）
├─ site.php                        # 应用主类（强制）
├─ install.php / upgrade.php / uninstall.php
├─ custom_routes.php               # 非标准路由（可选），RESTful
└─ composer.json                   # 模块独立依赖（可选）
```
- 命名空间必须以 `Addons\<app>` 开头；类文件名与类名大小写完全一致（PSR-4）；控制器以 `Controller` 结尾、服务类以 `Service` 结尾、模型用单数。
- `manifest.json`：`identifier` 与目录名一致；`logo` 必须为应用 `public` 目录下的相对路径；数据库结构变化或需执行升级脚本时，**必须**提升 `version` 与 `version_code`。
- `site.php`：`class Addons\<app>\site extends App\Utils\WeModule`；可重写 `ConsoleRequest()/AppRequest()/ApiRequest()` 自定义路由；支付回调 `payResult($params)`、退款回调 `refundResult($params)`。
- 安装/升级/卸载脚本必须**幂等**（`Schema::create()` 用 `if(!Schema::hasTable())` 包裹、用 `dropIfExists()` 代替 `drop()`）；**卸载脚本必须** `Schema::dropIfExists()` 清理本应用全部数据表与运营数据，禁止用命令行回滚迁移。

### 2.2 路由约定
| 端 | URI | 控制器位置 | CSRF |
| --- | --- | --- | --- |
| 接口 | `/api/m/{module}/{controller?}/{method?}` | `app/Controllers/api/` | 否 |
| 用户端 | `/app/m/{module}/{controller?}/{method?}` | `app/Controllers/app/` | 是 |
| 管理端 | `/console/m/{module}/{controller?}/{method?}` | `app/Controllers/web/` | 是 |

未指定方法时默认执行 `main()`；控制器不存在时回退到 `site.php` 的 `doApi*/doMobile*/doWeb*` 方法。

### 2.3 控制器与响应
- 控制器必须继承 `App\Http\Controllers\Controller`（或继承自它的应用级基类），通过 `$this->moduleSite` 访问应用主类。
- 必须使用依赖注入获取 `Request` 等，禁止 `$_POST/$_GET` 等超全局变量。
- 接口/抛出响应用统一方法 `$this->message($prompt, $redirect, $type)`（type：success/error/info/redirect），统一 JSON 结构 `{code, message, redirect, type, data}`；禁止裸 `response()->json()` 输出自定义结构。
- 视图响应用 `$this->moduleView('web/index', $data)`（对应 `views/web/index.blade.php`）；Blade 内引用模块子视图用 `@moduleView()`。
- 中断运行（exit/die/强跳转）前必须 `session()->save()`。

### 2.4 数据库
- 结构变更**必须**走迁移文件，字段全部用 `Blueprint` 定义，禁止原生 SQL 建表；表名带应用前缀（如 `qingcloud_xxx`，系统自动补全 `pre` 前缀）。
- 每表必须建 Eloquent 模型，显式声明 `$table`/`$fillable`（或 `$guarded`）/`$incrementing`/`$timestamps`/`$casts` 及关联关系。
- 数据操作优先用模型，其次 DB 查询构建器或 `pdo_*` 辅助函数（原生 SQL 表名必须用 `tablename()` 包裹）。

### 2.5 用户 / 支付 / 缓存等服务
- **用户与积分必须走用户服务**：`serv('ucenter')->getUser()/register()/UpdateInfo()/UpdateCredit()/ResetPassword()/avatar()` 等，禁止直写系统用户表。
- **支付必须走支付服务**：客户端控制器 `return serv('payment')->cashier($params, '<app>')` 唤起统一收银台；结果回调实现在 `site.php` 的 `payResult()/refundResult()`。
- 缓存用 `Cache` 门面；保存系统设置的缓存 KEY 必须经 `CacheService::system_key('key'[, 平台ID])` 生成，区分站点/平台/模块缓存。
- 优先复用框架自带能力：`Cache/Session/Log/Queue/Event` 门面、存储服务、短信、推送等（见文档索引 8–14、21–23）。
- 视图资源：静态文件只放应用 `public/`，引用必须用 `app_asset('path','<app>')` / `app_assetPath()`，禁止硬编码路径；优先复用框架自带样式库（TailWind/Layui/Bootstrap/jQuery 等，见文档 18/19）。

### 2.5.1 应用自定义 Artisan 命令命名（强制）

框架 `App\Console\Kernel` 只 `load(app/Console/Commands)`，不会自动发现应用目录内的命令，因此应用命令必须由安装/升级脚本发布（复制）到框架目录。为**避免这些产物被框架 git 仓库追踪**，强制约定：

| 项 | 规范 | 示例 |
|---|---|---|
| 文件名 | 必须以 `App` 开头 | `AppWhotalkCacheRebuildCommand.php` |
| 类名 | 与文件名一致 | `class AppWhotalkCacheRebuildCommand extends Command` |
| 命名空间 | `App\Console\Commands` | — |
| `$signature` | 同步带 `app` 前缀 | `appWhotalk:cacheRebuild` / `app:account` |

原因：框架根 `.gitignore` 含 `/app/Console/Commands/App*.php`。不带 `App` 前缀的文件会出现在框架仓库 untracked 列表，易被误提交污染版本库。

- 源码放应用内 `app/Commands/`，安装/升级脚本 `publishCommand()` 幂等复制（`md5_file` 比对），并清理历史遗留旧命名文件。
- 命令内若依赖应用运行时（常量、helper、插件实例），需自行补齐引导，不能假定 CLI 已加载。
- 校验：`php artisan list | grep <signature>`；`git check-ignore -v app/Console/Commands/App*.php` 应命中 `.gitignore`。
- 参考先例：`AppAccountCommand.php`（`app:account`）、`AppWhotalkClearH5Command.php`（`appWhotalk:clearH5`）、`AppWhotalkCacheRebuildCommand.php`（`appWhotalk:cacheRebuild`）。

### 2.6 提交前自检清单（来自文档 24，逐项核对）
- [ ] `manifest.json` 信息完整、版本号已按需提升
- [ ] 迁移文件含 `up()`/`down()` 且幂等；卸载脚本可完整清理
- [ ] 所有数据表都有模型，`$fillable`/`$casts`/关联齐全
- [ ] 控制器继承基类、依赖注入、统一响应、无超全局变量
- [ ] 视图全部 Blade 化：无原生 PHP、无内联 JS、表单带 `@csrf`、输出经 `{{ }}` 或安全过滤
- [ ] 前端资源位于 `public/` 且经 `app_asset()` 引用
- [ ] 用户/支付/缓存均走服务与规范方法；代码兼容 PHP 7.2+
- [ ] **应用自定义 Artisan 命令以 `App` 开头（文件名+类名+签名），`git check-ignore` 命中**

---

## 三、框架开发文档索引

主索引目录：[`docs/qingframe/`](docs/qingframe/)（`docs/` 根下的 `.docx` 为同源文档）。开发前**必读**第 3、16、24 篇；涉及对应能力时再查对应篇目。文档 24 要求定期（每周）复查其更新时间，晚于上次读取时须重新读取。

| 文档 | 摘要 |
| --- | --- |
| [1. 系统介绍](docs/qingframe/1.轻如云系统（QingFrame）%20·%20介绍.md) | 系统定位、整体架构与应用模块生态 |
| [2. 安装手册](docs/qingframe/2.轻如云系统（QingFrame）·%20安装手册.md) | 环境要求、部署与安装向导 |
| [3. 开发前必读](docs/qingframe/3.开发指南-开发前必读.md) ★ | 开发者模式（APP_DEVELOPMENT）、单平台模式、骨架生成命令、本地应用安装 |
| [4. 数据库字典](docs/qingframe/4.开发指南-数据库字典.md) | 系统核心数据表结构字典（查表手册） |
| [5. 响应(补充)](docs/qingframe/5.开发指南-响应%28补充%29.md) | 统一响应结构 `{code,message,redirect,type,data}`、`message()` 方法 |
| [6. 缓存(补充)](docs/qingframe/6.开发指南-缓存%28补充%29.md) | Cache 用法、`CacheService::system_key()` 站点/平台/模块 KEY 隔离 |
| [7. 辅助函数(补充)](docs/qingframe/7.开发指南-辅助函数%28补充%29.md) | `error/is_error/message/wurl/murl/serv/assets/pdo_*` 等公共函数 |
| [8. 微服务-概述](docs/qingframe/8.开发指南-微服务-概述.md) | 微服务体系总览：用户/支付/存储/短信等服务 |
| [9. 微服务-规范](docs/qingframe/9.开发指南-微服务-规范.md) | 微服务开发通用规范 |
| [10. 微服务-请求](docs/qingframe/10.开发指南-微服务-请求.md) | 微服务请求格式与调用约定 |
| [11. 微服务-响应](docs/qingframe/11.开发指南-微服务-响应.md) | 微服务响应结构 |
| [12. 微服务-事件广播](docs/qingframe/12.开发指南-微服务-事件广播.md) | 跨服务事件广播机制 |
| [13. 微服务-Composer](docs/qingframe/13.开发指南-微服务-Composer.md) | 微服务依赖与 Composer 包规范 |
| [14. 微服务-主类公共方法](docs/qingframe/14.开发指南-微服务-主类公共方法.md) | 微服务主类内置方法参考 |
| [15. 应用模块-概述](docs/qingframe/15.开发指南-应用模块-概述.md) | 应用模块设计理念：高内聚、低耦合、多元化，忌"全家桶" |
| [16. 应用模块-规范（内置应用）](docs/qingframe/16.开发指南-应用模块-规范（内置应用）.md) ★★ | **核心规范**：目录结构、manifest.json、site.php、路由、控制器、响应、迁移/模型、用户/支付、资源目录 |
| [17. 应用模块-第三方应用](docs/qingframe/17.开发指南-应用模块-第三方应用.md) | 第三方应用（module_type=2）规范差异 |
| [18. 视图-Web端UI框架](docs/qingframe/18.开发指南-视图-Web端UI框架.md) | 后台公共布局与框架自带样式库（TailWind/Layui/Bootstrap/jQuery 等），优先复用 |
| [19. 视图-用户端UI框架](docs/qingframe/19.开发指南-视图-用户端（Client）UI框架.md) | 移动端 FulUI / ColorUI 组件规范 |
| [20. 视图-HTML模板](docs/qingframe/20.开发指南-视图-HTML模板%28即将弃用%29.md) | 旧模板方案（即将弃用，勿用于新开发） |
| [21. 用户服务开发文档](docs/qingframe/21-开发指南-用户服务开发文档.md) | `serv('ucenter')` 全量方法：注册/查询/资料/积分/头像/用户选择器 |
| [22. 支付服务开发文档](docs/qingframe/22.开发指南-支付服务开发文档.md) | 统一下单、收银台、微信/支付宝、退款流程 |
| [23. 单点登录服务流程](docs/qingframe/23.开发指南-单点登录服务流程.md) | SSO 同步登录机制 |
| [24. 应用迁移指南-Agent必读](docs/qingframe/24.开发指南-应用迁移指南-Agent必读.md) ★★ | **Agent 强制规范**：骨架/迁移/模型/服务类/辅助函数/控制器/视图/资源的迁移要求与自检清单 |
| [25. SwaSocket 信令服务](docs/qingframe/25.%20开发指南-SwaSocket%20信令服务文档.md) | WebSocket 信令服务 |

其他参考资料：`docs/LARAVEL_12_UPGRADE_FEASIBILITY.md`、`docs/ORM_MIGRATION_PLAN.md`（升级规划，非当前规范）、`README_DATABASE.md`、`docs/更新日志-*.md`。在线文档站：语雀 `shenwa/qingru`（文档内链接均指向语雀）。

---

## 四、任务管理机制（每次开发任务必须使用）

应用开发任务的过程记录统一存放在框架根目录 `tasks/<应用标识>/`（当前已建：`tasks/qingcloud/`），
机制说明见 [`tasks/qingcloud/README.md`](tasks/qingcloud/README.md)。`tasks/` 目录与本文件
属于 Agent 工作区文件，允许自由维护，**不属于框架修改**。

每次开发任务（开发/修复/调整，含授权的环境维护）必须遵守：

1. **任务开始**：先读 `tasks/<app>/INDEX.md` 恢复上下文；属新任务则从 `templates/` 复制创建
   `active/YYYY-MM-DD-<slug>/` 任务目录（TASK / PROGRESS / PROBLEMS 三文档），分配递增任务
   ID 并在 INDEX.md 登记。
2. **任务过程**：阶段性进展追加到 PROGRESS.md（最新在最上）；问题、原因分析、解决方式记入
   PROBLEMS.md；需求/方案/验收标准变更同步更新 TASK.md。随手更新，不结业补写；会话中断时
   在 PROGRESS.md 记录「中断点」与「下一步」。
3. **任务完结**：TASK.md 填写结果摘要并逐项核对验收标准，状态改为已完成/已搁置/已取消，
   目录移入 `archive/<完结年月>/`，INDEX.md 同步。
4. 纯问答、纯分析且无代码改动与后续跟进的，可不建任务文档；否则一律留痕。
