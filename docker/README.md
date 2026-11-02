# Docker 本地运行环境

按项目配置搭建的本地环境：**PHP 7.4 + MySQL 8.0 + Nginx**（反向代理）。

| 服务 | 容器 | 说明 |
|---|---|---|
| nginx | qingframe-nginx | 入口 `http://localhost:8000`，负责静态文件与伪静态，动态请求反代给 php |
| php | qingframe-php | PHP 7.4（gd/exif/zip/pdo_mysql/bcmath/mbstring 等），`php artisan serve` 承载，项目目录直接挂载 |
| mysql | qingframe-mysql | MySQL 8.0，宿主机 `localhost:3307` 可直连 |

## 使用

```bash
docker compose up -d        # 启动（首次会自动导入 SQL，约 1 分钟）
docker compose ps           # 查看状态
docker compose logs -f php  # 看应用日志（含 laravel.log 需进容器看）
docker compose exec php php artisan <command>   # 在容器内执行 artisan
docker compose down         # 停止（数据保留在卷 qingframe-mysql-data）
```

## 数据库

- 库名/用户/密码与 `.env` 一致：`dev5_qingruyun` / `dev5_qingruyun` / `GFa3sYfCDGW5TaD2`，root 密码 `root`
- 首次启动时通过 `/docker-entrypoint-initdb.d` 自动导入根目录的 `dev5_qingruyun_*.sql`
- **重新导入**：`docker compose down -v && docker compose up -d`（`-v` 会删除数据卷，注意备份）

## 与本机直跑的差异（重要）

1. `.env` 中 `DB_HOST` 已改为 `mysql`（容器服务名）。若要脱离 Docker 在宿主机直跑，需改回 `localhost`。
2. PHP 未采用 php-fpm：本机 Docker Desktop 的文件共享（9p/drvfs）下，php-fpm worker 打开脚本恒报
   `Operation not permitted`（CLI 方式正常），因此用 `php artisan serve`（多 worker）承载，nginx 反代。
   如后续 Docker Desktop 切换为 VirtioFS 文件共享，可改回 php-fpm。
3. nginx 反代**必须原样传递原始 URI**（`@laravel` 兜底转发，不能重写成 `/index.php`）：
   proxy 模式下若沿用 fastcgi 时代的 `try_files ... /index.php` 重写，Laravel 收到的 REQUEST_URI
   会全部变成 `/`，导致所有路由失效、所有页面都渲染首页。
4. opcache 已关闭（9p 挂载下行为不稳定，且开发环境无需字节码缓存）。
5. `/storage/*` 附件由 nginx 直接映射到 `storage/app/public/`，替代 `php artisan storage:link`
   软链（Windows 挂载目录内无法创建软链）。
6. `APP_URL` 仍为原站 `https://dev5.qingruyun.com`，数据库中存量绝对链接也指向原域名；
   如需本地域名跳转，可自行修改 `.env`。

## 后台入口

`.env` 的 `APP_SECURITY_ENTRANCE=TcVXTaTI`：先访问 `http://localhost:8000/TcVXTaTI`，再进入 `/login`。

## 已知说明

- 未安装 SG11（SourceGuardian）扩展：全代码库无 `sg_load` 加密文件，不需要。
- Redis 未部署：`.env` 中 cache=session=file/database，队列 sync，均不依赖 Redis。
- OPENCLAW websocket（`.env` 中 18076 端口相关）未部署，属于可选的 agent 服务。
- `qingrucloud-framework-*` 三个Exited 容器是此前另一套 Sail 环境遗留，与本环境无关。
