---
name: qingframe-review
display_name: 轻如云应用审查
display_name_en: QingFrame App Review
description: "轻如云系统（QingFrame）应用审查技能。对已开发的应用模块（Addon）或微服务（MicroService）进行多维度合规审查并生成审查报告。覆盖结构合规、manifest.json 描述文件、主类 site.php、控制器/模型/服务类/辅助函数代码规范、数据库迁移、视图与前端、安全（SQL注入/XSS/硬编码平台ID/敏感信息）、框架约定等维度，逐项给出 PASS/WARN/FAIL 评级与修复建议。触发词：轻如云应用审查、审查应用、代码审查、合规审查、应用体检、审查报告。"
description_zh: "轻如云系统（QingFrame）应用审查技能，对已开发的应用模块/微服务进行多维度合规审查（结构、描述文件、代码、数据库、视图、安全、框架约定）并生成报告。触发词：轻如云应用审查、审查应用、合规审查、应用体检。"
description_en: "QingFrame application review skill. Perform multi-dimensional compliance review of developed addons/microservices (structure, manifest.json, code, database, views, security, conventions) and generate a report with PASS/WARN/FAIL ratings and fix suggestions. Triggers: QingFrame review, review addon, compliance review, code review."
category: development
version: 1.1.0
author: 神蛙科技
agent_created: true
---

# 轻如云系统（QingFrame）应用审查技能

> 本技能用于对**已开发**的轻如云应用模块（Addon）或微服务（MicroService）进行多维度合规审查，逐项检查是否符合框架规范，并输出结构化审查报告。

## 审查目标

审查一个应用模块/微服务的完整源码，判断其是否：

1. **符合轻如云框架规范**（目录、命名空间、manifest、主类、路由等）
2. **代码质量达标**（控制器/模型/服务类/辅助函数写法）
3. **数据库与迁移规范**（幂等、Schema、模型定义）
4. **视图与前端合规**（Blade、CSRF、转义、资源引用）
5. **安全无隐患**（SQL 注入、XSS、硬编码、敏感信息）
6. **可正确安装/卸载/升级**

## 审查对象定位

- **应用模块（内置）**：`addons/{identity}/`，主类 `Addons\{identity}\site` 继承 `App\Utils\WeModule`
- **应用模块（第三方）**：`addons/{identity}/`，主类继承 `App\Utils\QuickModule`
- **微服务**：`servers/{identity}/`，主类 `{Identity}Service` 继承 `App\Services\MicroService`

审查前先确认审查对象类型（内置应用 / 第三方应用 / 微服务），因为三者规范有差异。

## 七大审查维度

| # | 维度 | 检查重点 | 详情 |
| --- | --- | --- | --- |
| 1 | 结构合规 | 目录结构、命名空间、PSR-4、manifest、site.php 主类、路由 | [references/dimensions.md](references/dimensions.md) |
| 2 | 描述文件 | manifest.json 字段完整性、servers 依赖、permissions、安装脚本 | 同上 |
| 3 | 代码规范 | 控制器/模型/服务类/辅助函数写法 | 同上 |
| 4 | 数据库与迁移 | 迁移幂等、Schema 规范、模型定义、表命名 | 同上 |
| 5 | 视图与前端 | Blade 规范、CSRF、转义、内联 JS、资源引用 | 同上 |
| 6 | 安全审查 | SQL 注入、XSS、硬编码平台ID、敏感信息、文件上传 | 同上 |
| 7 | 框架约定合规 | 命名规范、禁止改框架源码、Composer、协作规范 | 同上 |

## 审查流程

1. **定位源码**：确认审查对象路径（`addons/{identity}/` 或 `servers/{identity}/`）及类型。
2. **逐维度扫描**：按 [references/dimensions.md](references/dimensions.md) 的检查项，读取相关文件逐一核对。
3. **评级**：每个检查项给出 `PASS`（通过）/ `WARN`（警告，建议改进）/ `FAIL`（不合规，必须修复）。
4. **汇总报告**：按 [references/report-template.md](references/report-template.md) 生成结构化审查报告。

## 评级标准

| 评级 | 含义 | 处理 |
| --- | --- | --- |
| `PASS` | 完全符合规范 | 无需处理 |
| `WARN` | 不符合最佳实践，但不影响运行 | 建议改进 |
| `FAIL` | 违反强制规范，可能导致功能异常/安全问题 | 必须修复 |

## 审查工具

- 用 `Read` 读取源码文件
- 用 `Grep`/`Glob` 搜索关键模式（如硬编码平台 ID、`response()->json`、原生 SQL、`$_POST` 等）
- 用 `Bash` 执行 `php -l` 做语法检查（若 PHP 可用）

## 常用搜索模式（快速定位问题）

```bash
# 硬编码平台/站点 ID
grep -rn "APP_UNIACID\|APP_SITEID\|uniacid.*=.*[0-9]" {目录}

# 直接 json 响应（应改用 message/success）
grep -rn "response()->json" {目录}

# 超全局变量（应依赖注入）
grep -rn "\$_POST\|\$_GET\|\$_REQUEST" {目录}

# 原生 SQL 拼接（应参数绑定/模型）
grep -rn "DB::select\|DB::statement\|->whereRaw\|tablename(.*\$" {目录}

# 硬编码密钥/密码
grep -rn "password.*=.*'\|secret.*=.*'\|key.*=.*'" {目录}

# 视图内联脚本/原生 PHP
grep -rn "<?php\|<script" {目录}/views 2>/dev/null
```

## 重要提醒

- 审查是**只读**操作，不得修改被审查的源码，只输出报告。
- 报告中的问题项必须给出**具体文件路径 + 行号 + 问题描述 + 修复建议**。
- 发现严重安全问题（如硬编码密钥、SQL 注入）应**优先突出**。
- 审查第三方应用时，维度 3/4/5（代码/数据库/视图）通常不适用（第三方应用仅做单点登录跳转），只需审查结构与描述文件。

---

*广西神蛙网络科技有限公司 · 轻如云系统（QingFrame）*
