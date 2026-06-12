# 数据库字典与开发规范

## 数据库配置

- 表前缀: 默认 `qing_`（在 `.env` 中通过 `DB_PREFIX` 配置）
- 存储引擎: InnoDB
- 字符集: utf8mb4

## 核心数据表（框架级）

### 系统表

| 表名 | 说明 | 关键字段 |
|------|------|----------|
| `pre_users` | 系统用户表 | uid (PK), username, password, salt, groupid, status, owner_uid |
| `pre_uni_account` | 统一账号/平台表 | uniacid (PK), name, description, logo, qrcode, create_uid |
| `pre_account` | 账号关联表 | acid (PK), uniacid (FK), type, isconnect, endtime |
| `pre_account_wechats` | 微信公众号账号表 | acid (PK), uniacid (FK), key(AppID), secret(AppSecret), token |
| `pre_modules` | 模块管理表 | mid (PK), name, type, version, permissions |
| `pre_microserver` | 微服务管理表 | id, identity, name, version, status, drive |
| `pre_sessions` | 用户会话表 | id, user_id, ip_address, user_agent, payload, last_activity |
| `pre_cache` | 框架缓存表 | key (UK), value, expiration |
| `pre_core_attachment` | 核心附件表 | id (PK), uniacid, uid, filename, attachment, type |
| `pre_attachment_group` | 附件分组表 | id (PK), pid, name, uniacid, uid, type |
| `pre_core_paylog` | 支付日志表 | - |
| `pre_core_settings` | 系统设置表 | key, value (序列化) |
| `pre_system_logs` | 系统日志表 | - |

### 命名规范

1. **表命名**: 同一业务逻辑/应用使用统一前缀，全小写字母
   - 框架表: `core_*`、`account*`
   - 应用表: `{app}_*`（如 `swa_mall_*`）
2. **字段命名**: 简洁英文小写
   - 外键: `{关联表名}_id` 或 `{关联表名缩写}id`（如 `uniacid`、`uid`）
   - 时间戳: `createtime`、`updatetime`、`deletetime`
3. **配置表字段**: `key` + `value`（序列化存储）

### 表字段常见模式

- 主键: `id` / `{表名单数}_id`（自增 unsigned integer）
- 租户标识: `uniacid`（unsigned integer）
- 用户标识: `uid`（unsigned integer）
- 时间戳: 使用 integer 类型存储 Unix 时间戳（非 datetime）
- 状态字段: `status`（boolean/tinyint）
- 软删除: `isdeleted`（boolean）

---

## 开发规范

### PSR-4 命名空间

| 命名空间前缀 | 文件路径 | 说明 |
|-------------|---------|------|
| `App\` | `app/` | 框架核心 |
| `Addons\{module}\` | `addons/{module}/` | 应用模块 |
| `Server\{service}\` | `servers/{service}/` | 微服务 |

### 命名规范

- **类和方法**: PSR-4 规范，驼峰命名法
- **控制器**: 以 `Controller` 结尾（如 `IndexController`）
- **服务类**: 以 `Service` 结尾（如 `StorageService`）
- **模型**: 单数形式（如 `User` 而非 `Users`）
- **数据库表**: 全小写 + 下划线（如 `swa_mall_seller`）
- **变量/常量**: 略

### 数据库规范（必须）

1. **必须**为每个数据表创建 Eloquent ORM 模型，定义:
   - `$table` — 表名
   - `$primaryKey` — 主键
   - `$fillable` 或 `$guarded` — 批量赋值字段
   - `$casts` — 字段类型转换
   - 关联关系方法 (`belongsTo`, `hasMany` 等)
2. **必须**为每个数据表创建迁移文件，遵循幂等原则
3. 模型文件**禁止**包含业务逻辑
4. 应用模块新增的表名需遵循统一前缀

### Git 协作规范

- **主分支**: `master`（生产环境）、`dev-main`（开发环境）
- **长期分支**: `main`（生产）、`develop`（集成）、`dev-*`（个人开发）、`release`（发布）
- **临时分支**: `feature-*`、`bugfix-*`、`hotfix-*`
- **提交格式**: `<类型>(<范围>): <描述>`（feat, fix, docs 等）
- 合并到 develop/main 必须通过 PR/MR，至少一人审查
- 禁止向主分支强制提交

### .gitignore 必须项

`/vendor/`, `/node_modules/`, `/tests/`, `/bootstrap/cache/`, `.env`, `*.log`, `.idea/`, `.DS_Store`, `*.zip`, `*.tgz`, 编辑器编译产物

---

## 微服务开发流程

1. `php artisan make:service {identity}` — 生成骨架
2. 编辑 `manifest.json` — 填写服务信息、方法、依赖
3. 编写 `{Identity}Service.php` — 实现业务逻辑
4. 编写控制器（可选） — `web/`、`api/`、`app/`
5. 编写视图/模板（可选）
6. 编写安装/升级/卸载脚本（可选）
7. 后台 → 服务管理 → 安装/更新

## 应用模块开发流程

1. `php artisan make:module {identity} {name?}` — 生成骨架
2. 编辑 `manifest.json` — 填写应用信息、依赖、权限
3. 编写 `site.php` 主类 — 实现回调方法
4. 创建数据库迁移文件: `php artisan make:migration ... --path=addons/{app}/database/migrations`
5. 创建 Eloquent 模型 → `app/Models/`
6. 创建控制器 → `app/Controllers/{api|app|web}/`
7. 创建视图 → `views/`
8. 编写安装/升级/卸载脚本
9. 后台 → 应用管理 → 安装/更新
