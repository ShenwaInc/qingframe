# .env 封装与安装执行

> 本文件说明如何根据交互式收集的参数生成 `.env`，以及如何执行 `php artisan self:setup` 完成安装，最后返回安装结果。

## 1. .env 字段封装规范

根据用户参数生成 `.env`。**必填字段**如下（以 `.example.env` 为基准）：

```ini
APP_NAME=qingframe
APP_ENV=production
APP_DEBUG=false
APP_URL=http://{本地域名}
APP_FOUNDER=1
APP_LANGUAGE=zh
APP_SITEID=0
APP_UNIACID=0
APP_TIMEZONE=Asia/Shanghai
APP_AUTHKEY=              # self:setup 会通过 --authKey 自动生成并写回，可留空

DB_CONNECTION=mysql
DB_HOST={数据库主机}
DB_PORT={数据库端口, 默认3306}
DB_DATABASE={数据库名}
DB_USERNAME={数据库账号}
DB_PASSWORD={数据库密码}
DB_PREFIX=qing_           # 表前缀，完整安装包默认 qing_，重要！

CACHE_DRIVER={file 或 redis}
SESSION_DRIVER=file
QUEUE_CONNECTION=database

# 若启用 Redis（CACHE_DRIVER=redis 时必填）
REDIS_HOST={redis主机, 默认127.0.0.1}
REDIS_PORT={redis端口, 默认6379}
REDIS_PASSWORD={redis密码, 无则 null}
```

### 关键字段说明

- `APP_URL`：本地重定向域名，如 `http://qingframe.test`（需已写入 hosts）。
- `APP_ENV=production` + `APP_DEBUG=false`：生产模式（安装后如需调试可临时开 true，但要及时关闭）。
- `DB_PREFIX`：表前缀。**完整安装包默认 `qing_`**（开发库可能用 `ims_`，以安装包自带 `.env` 为准）。
- `APP_AUTHKEY`：`self:setup` 的 `--authKey` 参数默认 `default` 时自动生成 12 位随机串写回；登录密码哈希 `sha1(pwd-salt-authKey)` 依赖此值，勿手动改动。
- `APP_DEVELOPMENT`：本地开发者模式可设为 `1`，生产**必须为 0**。
- **完整安装包自带 `vendor`**（Laravel 6.20.x），无需再跑 `composer install`；开发库可能升级到更高版本 Laravel。

### 生成方式

用 Write 工具直接把上述内容写入安装目录的 `.env`（若已有 `.env` 需先 Read 再覆写）。**禁止把任何真实密钥/密码泄露到日志或回复中**，`.env` 属敏感文件。

## 2. 部署源码

```bash
# 下载完整安装包（约需网络）
# 方式A：直接下载 zip
curl -o qingframe.zip https://swarelease.oss-cn-shenzhen.aliyuncs.com/r/master/qingframe-laster-full.zip

# 方式B：命令行一键部署脚本（Linux）
cd /www/wwwroot/qingframe/
wget https://dl.gxswa.com/sh/install.sh && sh install.sh
# 提示 "Continue as root/super user [yes]?" 时输入 yes

# 解压到安装目录，确保运行目录为 public/
```

安装后目录结构应包含：`public/`（运行目录）、`artisan`、`.env`、`app/`、`servers/`、`addons/`、`storage/`、`vendor/` 等。

## 3. 目录权限

```bash
# Linux 下将以下目录设为可写
chmod -R 755 storage bootstrap/cache
# 安装包要求 755 的目录：app/ config/ public/addons/ resources/ routes/ servers/ storage/
```

## 4. 执行安装（核心）

```bash
cd {安装目录}
php artisan self:setup {用户名} {密码} '轻如云系统' --authKey=default --no-interaction
```

> ⚠️ **关键坑（实机验证）**：`self:setup` 内部会调用 `key:generate`，而 `key:generate` 在 `APP_ENV=production` 时会**交互式询问**「Do you really wish to run this command? (yes/no)」。若不处理，命令会卡住等待输入，表现为超时/无响应（SIGTERM）。
> **解法（二选一）**：
> 1. 执行 `self:setup` 时加 `--no-interaction` 参数；
> 2. 或临时把 `.env` 的 `APP_ENV` 改为 `local` 再执行，装完改回 `production`。
>
> 另注意：`self:setup` 一旦成功会生成安装锁 `storage/installed.bin` 并写回 `APP_AUTHKEY`，**再次运行会报「The system has been installed.」**，属于正常保护，勿误判为失败。

### self:setup 命令说明

签名：`self:setup {user=admin} {pwd=123456} {appName?} {--authKey=default}`

自动完成：
1. 数据库迁移（`migrate --force`）
2. 创建超级管理员账户（默认用户名/密码来自参数）
3. 创建默认平台（uni_account）
4. 初始化云服务、默认设置
5. 执行 `storage:link` + `key:generate`
6. 写回 `APP_AUTHKEY`、写入安装锁 `storage/installed.bin`
7. 输出「安装完成」及账号密码

### 前置条件

- `.env` 数据库配置正确（`self:setup` 会读 `config('database.connections.mysql')`）。
- 数据库已创建、账号可连接。
- PHP 版本 7.2 / 7.3 / 7.4（完整安装包基于 Laravel 6，PHP 7.4 完全兼容；文档标注「暂未完全兼容 PHP 8」）。

### 可能遇到的命令

```bash
php artisan storage:link    # 生成附件软链接（迁移/上传异常时）
php artisan key:generate    # 生成 APP_KEY
php artisan self:update     # 后续系统升级
```

## 5. 验证安装成功

```bash
# 检查安装锁
ls storage/installed.bin

# 检查数据库表是否生成（表前缀以 .env 的 DB_PREFIX 为准，默认 qing_）
mysql -u{账号} -p{密码} {库名} -e "SHOW TABLES LIKE 'qing_users';"

# 浏览器访问
curl -I http://{本地域名}/
```

## 6. 返回安装结果（必须包含）

安装成功后，向用户清晰输出：

1. **访问地址**：`http://{本地域名}`（及后台入口 `/console`）
2. **超级管理员**：用户名、密码
3. **环境信息**：
   - 安装路径
   - 安装方式（node+npm / 容器 / 复用 NMP-AMP）
   - 数据库（库名、主机、端口、表前缀）
   - Redis（是否启用、主机、端口）
   - 容器信息（容器名、端口映射、数据卷）或面板信息（如宝塔/PHPstudy 站点名）
   - PHP / MySQL / Web 服务器版本

### 返回示例

```
✅ 轻如云系统安装成功
- 访问地址：http://qingframe.test（后台：http://qingframe.test/console）
- 超级管理员：admin / 你设置的密码
- 安装路径：D:\qingframe
- 安装方式：复用本机 PHPstudy 环境
- 数据库：qingframe @ localhost:3306（前缀 ims_）
- Redis：已启用 127.0.0.1:6379
- 环境：PHP 7.4 / MySQL 8.0 / Apache 2.4
```

## 7. 常见问题排查

| 问题 | 处理 |
| --- | --- |
| `vendor` 报 PHP 版本 ≥ 7.4 | 切换 PHP 7.4 |
| 缺扩展 fileinfo/exif | 安装并重启 PHP |
| 函数被禁用（putenv/proc_open 等） | 从 disable_functions 移除 |
| 上传附件异常 | `php artisan storage:link` |
| `self:setup` 报数据库连接失败 | 检查 .env 的 DB_* 与数据库是否已创建 |
| 访问 404（伪静态） | 确认 Nginx 加了 `try_files` 规则 / Apache 开 AllowOverride |
| 端口占用 | 修改映射端口 / 关闭占用进程 |

## 8. 安全提醒

- 超级管理员默认密码 `123456` 仅用于本地首次安装，**必须提示用户修改**。
- 生产环境 `APP_DEBUG=false`、`APP_DEVELOPMENT=0`。
- `.env` 含数据库密码等敏感信息，不得提交到 Git 或泄露到日志。
