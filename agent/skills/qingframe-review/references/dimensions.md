# 七大审查维度与检查项

> 本文件是审查的核心依据，逐维度列出检查项。审查时逐项核对，给出 PASS/WARN/FAIL 评级。
> 符号约定：`[必须]`=违反即 FAIL，`[建议]`=违反即 WARN。

---

## 维度 1：结构合规

### 1.1 目录结构

| 检查项 | 评级依据 |
| --- | --- |
| 应用位于 `addons/{identity}/`（微服务 `servers/{identity}/`） | `[必须]` 位置错误即 FAIL |
| 目录含 `manifest.json` | `[必须]` 缺失即 FAIL |
| 目录含 `site.php`（应用）或 `{Identity}Service.php`（微服务） | `[必须]` 缺失即 FAIL |
| 控制器在 `app/Controllers/{api\|app\|web}/` 下 | `[建议]` 符合 PSR-4 与路由规范 |
| 模型在 `app/Models/`、服务类在 `app/Services/` | `[建议]` |
| 迁移在 `database/migrations/`、视图在 `views/` | `[建议]` |
| 资源在 `public/` 目录 | `[必须]` 否则无法通过 URL 访问 |

### 1.2 命名空间与 PSR-4

| 检查项 | 评级依据 |
| --- | --- |
| 应用命名空间 `Addons\{identity}\***` | `[必须]` 错误即 FAIL |
| 微服务命名空间 `Server\{identity}\***` | `[必须]` 错误即 FAIL |
| 类文件名与类名完全一致（大小写敏感） | `[必须]` PSR-4 规范 |
| 控制器以 `Controller` 结尾、服务类以 `Service` 结尾 | `[建议]` |
| 模型名单数（`User` 而非 `Users`） | `[建议]` |

### 1.3 主类 site.php（应用）

| 检查项 | 评级依据 |
| --- | --- |
| 定义 `class Addons\{identity}\site` | `[必须]` |
| 内置应用继承 `App\Utils\WeModule` | `[必须]` |
| 第三方应用继承 `App\Utils\QuickModule` | `[必须]` |
| 微服务主类继承 `App\Services\MicroService` 并 `parent::__construct($servername)` | `[必须]` |
| 内置应用实现 `payResult($params)` / `refundResult($params)` | `[建议]` 涉及支付时必须 |

### 1.4 路由

| 检查项 | 评级依据 |
| --- | --- |
| 后台路由 `/console/m/{module}/{controller}/{method}` 对应 `app/Controllers/web/` | `[必须]` |
| 前台路由 `/app/m/...` 对应 `app/Controllers/app/` | `[必须]` |
| API 路由 `/api/m/...` 对应 `app/Controllers/api/` | `[必须]` |
| 控制器入口方法命名为 `main()`（默认方法） | `[建议]` 用 `index()` 需 URL 补全方法名 |
| 自定义路由写在 `custom_routes.php` 且符合 RESTful | `[建议]` |

---

## 维度 2：描述文件（manifest.json）

### 2.1 application 字段

| 检查项 | 评级依据 |
| --- | --- |
| `identifier`（唯一标识，小写字母/数字/下划线，字母开头） | `[必须]` |
| `name`（应用名称） | `[必须]` |
| `logo` 为 `public` 目录下的**相对路径** | `[必须]` 硬编码绝对路径/外链即 FAIL |
| `module_type`（1=内置 / 2=第三方） | `[必须]` |
| `version`（版本名称）+ `version_code`（版本号） | `[必须]` |
| `author`、`description`、`ability` | `[建议]` 发布应用必须 |

> 兼容性：旧字段 `identifie`/`releasedate` 应已升级为 `identifier`/`version_code`（框架向下兼容，但新开发应用必须用新字段）。

### 2.2 依赖与权限

| 检查项 | 评级依据 |
| --- | --- |
| `servers` 声明依赖的微服务（id/version/description） | `[建议]` 有依赖必须声明 |
| `permissions` 权限清单（支持 2 级） | `[建议]` 后台应用建议声明 |

### 2.3 安装脚本

| 检查项 | 评级依据 |
| --- | --- |
| `install` / `upgrade` / `uninstall` 节点配置 `content` + `drive` | `[必须]` |
| `drive` 为合法值（php/phpscript/sql/shell/shellscript） | `[必须]` |
| 卸载脚本存在且包含 `Schema::dropIfExists()` 清理表 | `[必须]` 否则残留数据 |
| 安装/升级脚本**未**向「由 `database/migrations` 创建的表」写入种子数据（`DB::table(...)->insert`） | `[必须]` 脚本先于迁移执行，此时表未建，会报 `42S02 表不存在`；种子数据应放迁移 `up()` 内 |

---

## 维度 3：代码规范

### 3.1 控制器

| 检查项 | 评级依据 |
| --- | --- |
| 继承 `App\Http\Controllers\Controller`（或自定义基础控制器） | `[必须]` |
| 依赖注入获取 Request/Service，禁止 `$_POST`/`$_GET` | `[必须]` 直接使用超全局变量即 FAIL |
| 抛出响应用 `$this->message()` / `$this->success()` / `$this->error()` | `[必须]` 禁止直接 `return response()->json()` |
| 返回视图用 `$this->moduleView($view, $data)` | `[必须]` |
| 微服务控制器继承服务模型文件，用 `$this->success()` / `$this->error()` | `[必须]` |

### 3.2 模型

| 检查项 | 评级依据 |
| --- | --- |
| 声明 `$table`、`$primaryKey`（非 id 时） | `[建议]` |
| 声明 `$fillable` 或 `$guarded` | `[必须]` 否则批量赋值漏洞 |
| 声明 `$casts` 字段类型转换 | `[建议]` |
| 声明 `$timestamps`（是否需要时间戳） | `[建议]` |
| 正确定义关联关系（belongsTo/hasMany 及外键） | `[必须]` |
| 禁止在模型中写业务逻辑 | `[必须]` |

### 3.3 服务类

| 检查项 | 评级依据 |
| --- | --- |
| `final class` + `public static` 方法 | `[建议]` 静态服务类规范 |
| 不操作 Request/Session/Cookie，只接收参数返回结果 | `[必须]` |

### 3.4 辅助函数

| 检查项 | 评级依据 |
| --- | --- |
| 常见名称函数用 `if (!function_exists(...))` 包裹 | `[必须]` 避免重复定义 |
| 禁止在辅助函数中写复杂业务逻辑 | `[建议]` |
| 复用框架已有辅助函数（serv/message/pdo_* 等），避免重复造轮子 | `[建议]` |

---

## 维度 4：数据库与迁移

### 4.1 迁移文件

| 检查项 | 评级依据 |
| --- | --- |
| 每个表有对应迁移文件，含 `up()` 和 `down()` | `[必须]` |
| 建表遵循幂等：`if(!Schema::hasTable()){}` | `[必须]` |
| 删表用 `Schema::dropIfExists()` | `[必须]` |
| 字段用 `Blueprint` 类型，禁止原生 SQL 定义字段 | `[必须]` |
| 多表可写同一迁移文件（按依赖顺序） | `[建议]` |

### 4.2 表与字段命名

| 检查项 | 评级依据 |
| --- | --- |
| 表名统一前缀（如 `pre_xxx`，系统自动补前缀） | `[必须]` |
| 表名小写、同业务统一开头 | `[必须]` |
| 外部关联字段用「表名+id」（如 `application_id`），禁止缩写（`aid`） | `[必须]` |
| 字段名小写简洁 | `[建议]` |

### 4.3 卸载清理

| 检查项 | 评级依据 |
| --- | --- |
| 卸载脚本手动 `Schema::dropIfExists()` 删除所有表 | `[必须]` 框架不会自动逆向迁移 |
| 清理应用运行产生的数据 | `[必须]` |

---

## 维度 5：视图与前端

### 5.1 Blade 规范

| 检查项 | 评级依据 |
| --- | --- |
| 视图用 `.blade.php` 扩展名，无原生 `<?php ... ?>` | `[必须]` |
| 后台布局继承 `@extends('layouts.console')`（或应用自定义布局） | `[建议]` |
| 文本输出用 `{{ }}`（默认转义），富文本用 `{!! !!}` 且已安全过滤 | `[必须]` |

### 5.2 表单与 CSRF

| 检查项 | 评级依据 |
| --- | --- |
| 非 API 表单加 `@csrf` | `[必须]` |
| AJAX 提交带 `X-CSRF-TOKEN` 请求头 | `[必须]` |

### 5.3 前端资源

| 检查项 | 评级依据 |
| --- | --- |
| 内联 JS 提取到独立 `.js` 文件（`public/js/`） | `[必须]` |
| 资源引用用 `app_asset()` / `app_assetPath()`，禁止硬编码路径 | `[必须]` |
| 优先复用框架自带样式库（Layui/Tailwind/Bootstrap/jQuery） | `[建议]` |
| 禁止污染 `window` 全局对象（除约定全局对象） | `[建议]` |

---

## 维度 6：安全审查（重点）

### 6.1 SQL 注入

| 检查项 | 评级依据 |
| --- | --- |
| 禁止字符串拼接 SQL，必须用参数绑定或 Eloquent/Query Builder | `[必须]` |
| 原生 SQL 用 `pdo_fetch($sql, $params)` 传参绑定 | `[必须]` |
| 禁止把用户输入直接拼进 SQL | `[必须]` |

### 6.2 XSS

| 检查项 | 评级依据 |
| --- | --- |
| 用户输入输出到视图必须转义（`{{ }}`） | `[必须]` |
| 富文本 `{!! !!}` 前必须 `strip_tags`/`purify` 过滤 | `[必须]` |

### 6.3 硬编码与敏感信息

| 检查项 | 评级依据 |
| --- | --- |
| 禁止硬编码平台 ID（`APP_UNIACID`）或站点 ID（`APP_SITEID`） | `[必须]` 用 session/全局变量获取 |
| 禁止硬编码密钥/密码/AppSecret | `[必须]` 从配置/`.env` 读取 |
| `.env`、数据库密码不写入源码/日志 | `[必须]` |

### 6.4 文件上传

| 检查项 | 评级依据 |
| --- | --- |
| 上传文件校验类型/大小 | `[必须]` |
| 用 `serv('storage')->putFile()` 统一处理，不直接 `move_uploaded_file` | `[建议]` |

---

## 维度 7：框架约定合规

### 7.1 命名规范

| 检查项 | 评级依据 |
| --- | --- |
| 表名/字段名/类名/方法名符合规范（见维度 4.2 + 1.2） | `[必须]` |

### 7.2 源码边界

| 检查项 | 评级依据 |
| --- | --- |
| 应用/微服务内禁止修改框架源码 | `[必须]` |
| 应用逻辑全部在应用目录内，不依赖修改系统其它源码 | `[必须]` |
| 引入第三方 Composer 依赖在应用内 `composer.json` 声明，不污染主框架 | `[必须]` |

### 7.3 Composer 与依赖

| 检查项 | 评级依据 |
| --- | --- |
| 应用含 `composer.json` 时，依赖声明完整 | `[建议]` |
| 发布包不含 `vendor/` 和 `composer.lock` | `[必须]` |
| 微服务 `composer.json` 的 `name` 为 `microserver/{identity}` | `[必须]` |

### 7.4 事件与微服务（微服务专项）

| 检查项 | 评级依据 |
| --- | --- |
| `manifest.json` 的 `events` 声明监听事件，主类实现 `Processor()` | `[必须]` 有监听时 |
| 广播事件名唯一 | `[必须]` |
| 事件处理器内慎用 `exit()`/`die()`，避免死循环 | `[必须]` |

---

## 审查优先级提示

按严重程度优先报告：

1. **P0（严重）**：安全漏洞（SQL 注入、XSS、硬编码密钥）、可导致无法安装/运行的结构错误
2. **P1（重要）**：违反 `[必须]` 规范、缺失 manifest/主类、卸载不清理
3. **P2（一般）**：违反 `[建议]` 最佳实践、命名不规范
4. **P3（提示）**：可优化项、文档缺失
