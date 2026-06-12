# QingFrame Docker 运行环境搭建指南

> 基于 Docker Compose 的一键部署方案：PHP 7.4 + Nginx + MySQL 8.0 + Redis 7

---

## 1. 环境要求

| 工具 | 最低版本 | 说明 |
|------|----------|------|
| Docker | 20.10+ | 容器引擎 |
| Docker Compose | 2.0+ | 容器编排 |
| Git | 2.0+ | 代码管理 |
| Composer | 2.0+ | PHP 依赖管理（宿主机可选） |

---

## 2. 克隆项目

```bash
git clone <仓库地址> qingframe
cd qingframe
git checkout dev-openclaw    # 切换到开发分支
```

---

## 3. 项目目录结构（运行相关）

```
qingframe/
├── docker/
│   ├── php/Dockerfile           # PHP 7.4 镜像构建文件
│   └── nginx/default.conf       # Nginx 站点配置
├── docker-compose.yml           # 容器编排定义
├── .env                         # 环境变量（需从 .example.env 创建）
├── .example.env                 # 环境变量示例
├── composer.json                # Composer 依赖定义
├── public/                      # Web 根目录
├── storage/                     # 存储目录（日志/缓存/附件）
├── addons/                      # 应用模块
└── servers/                     # 微服务
```

---

## 4. 环境配置

### 4.1 创建 .env 文件

```bash
cp .example.env .env
```

编辑 `.env`，Docker 环境关键配置如下：

```ini
APP_NAME="轻如云"
APP_ENV=local
APP_DEBUG=true
APP_KEY=                            # 首次运行会自动生成，留空即可
APP_URL=http://localhost:8080        # Nginx 映射端口
APP_DEVELOPMENT=1                   # 开发者模式
APP_TIMEZONE=Asia/Shanghai
APP_ADDON_DIR=addons                # 模块目录

# 数据库（Docker 内部网络，host 写容器名）
DB_CONNECTION=mysql
DB_HOST=mysql                       # Docker 内部服务名
DB_PORT=3306
DB_DATABASE=qingframe
DB_USERNAME=qingframe
DB_PASSWORD=qingframe
DB_PREFIX=qing_

# Redis（Docker 内部网络）
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_PASSWORD=null

# 缓存与会话
CACHE_DRIVER=database               # 用数据库缓存（无需 Redis 扩展）
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
```

### 4.2 生成 APP_KEY

```bash
docker compose run --rm php php artisan key:generate
```

---

## 5. Docker 容器架构

```
                   ┌──────────────┐
    localhost:8080 │   Nginx      │  port 80 → 8080
                   │   1.25-alpine│
                   └──────┬───────┘
                          │ fastcgi_pass php:9000
                   ┌──────▼───────┐
                   │   PHP-FPM    │  port 9000 (内部)
                   │   7.4        │
                   │   + Composer │
                   └──┬──────┬────┘
                      │      │
              ┌───────▼┐  ┌──▼───────┐
              │ MySQL  │  │  Redis   │
              │ 8.0    │  │  7-alpine│
              │ :3306  │  │  :6379   │
              └────────┘  └──────────┘
```

四个容器通过 `qingframe` bridge 网络互联，PHP 容器通过服务名 `mysql` / `redis` 访问数据库和缓存。

---

## 6. 启动与停止

### 6.1 首次启动（构建 + 启动）

```bash
# 构建镜像并启动所有容器（后台运行）
docker compose up -d --build

# 查看启动日志
docker compose logs -f

# 确认容器状态
docker compose ps
```

### 6.2 日常操作

```bash
# 启动
docker compose up -d

# 停止
docker compose stop

# 重启
docker compose restart

# 停止并删除容器（数据卷保留）
docker compose down

# 停止并删除容器 + 数据卷（完全重置）
docker compose down -v
```

### 6.3 查看状态

```bash
# 容器运行状态
docker compose ps

# 实时日志
docker compose logs -f php
docker compose logs -f nginx

# 进入容器
docker exec -it qingframe-php bash
```

---

## 7. Composer 依赖管理

```bash
# 进入 PHP 容器执行 Composer
docker exec -it qingframe-php bash

# 安装依赖
composer install

# 更新依赖
composer update

# 生产环境安装
composer install --no-dev --optimize-autoloader
```

> 如果宿主机已安装 Composer 2.0+，也可以在宿主机直接运行 `composer install`。

---

## 8. Laravel Artisan 命令

所有 Artisan 命令需要在 PHP 容器内执行：

```bash
# 基础格式
docker exec qingframe-php php artisan <命令>

# 常用命令
docker exec qingframe-php php artisan route:list          # 查看路由
docker exec qingframe-php php artisan key:generate         # 生成 APP_KEY
docker exec qingframe-php php artisan storage:link         # 生成 storage 软链接
docker exec qingframe-php php artisan migrate              # 运行数据库迁移
docker exec qingframe-php php artisan config:cache         # 缓存配置
docker exec qingframe-php php artisan make:module demo     # 生成模块骨架
docker exec qingframe-php php artisan make:service demo    # 生成微服务骨架
docker exec qingframe-php php artisan self:update          # 系统升级
```

> 提示：在宿主机 `.bashrc` / `.zshrc` 添加别名更方便：
> ```bash
> alias art="docker exec qingframe-php php artisan"
> # 使用：art route:list
> ```

---

## 9. 访问入口

| 入口 | URL | 说明 |
|------|-----|------|
| 首页 | `http://localhost:8080/` | 欢迎页 |
| 登录 | `http://localhost:8080/login` | 用户登录 |
| 管理后台 | `http://localhost:8080/console` | 超级管理员后台 |
| API | `http://localhost:8080/api/*` | 接口入口 |
| 客户端 | `http://localhost:8080/app/*` | 用户端入口 |
| 安装向导 | `http://localhost:8080/installer` | 在线安装 |

---

## 10. 数据库连接

### 10.1 宿主机连接容器 MySQL

```bash
# 通过映射端口连接（宿主机工具如 Navicat、DataGrip）
Host: 127.0.0.1
Port: 3306
User: qingframe / Password: qingframe
Database: qingframe

# 或者用 docker exec
docker exec -it qingframe-mysql mysql -u qingframe -pqingframe qingframe
```

### 10.2 导入/导出数据

```bash
# 导出
docker exec qingframe-mysql mysqldump -u qingframe -pqingframe qingframe > backup.sql

# 导入
docker exec -i qingframe-mysql mysql -u qingframe -pqingframe qingframe < backup.sql
```

---

## 11. 文件权限

Docker 容器内 PHP 以 `www-data` 用户运行。在宿主机上确保以下目录可写：

```bash
chmod -R 775 storage bootstrap/cache
# macOS 通常无需额外操作
```

---

## 12. Docker 配置文件详情

### 12.1 docker-compose.yml

```yaml
services:
  php:
    build:
      context: ./docker/php
      dockerfile: Dockerfile
    container_name: qingframe-php
    volumes:
      - .:/var/www/html
    environment:
      - TZ=Asia/Shanghai
    restart: unless-stopped
    networks:
      - qingframe

  mysql:
    image: mysql:8.0
    container_name: qingframe-mysql
    ports:
      - "3306:3306"
    environment:
      MYSQL_ROOT_PASSWORD: qingframe
      MYSQL_DATABASE: qingframe
      MYSQL_USER: qingframe
      MYSQL_PASSWORD: qingframe
      TZ: Asia/Shanghai
    volumes:
      - mysql_data:/var/lib/mysql
    command: --default-authentication-plugin=mysql_native_password
    restart: unless-stopped
    networks:
      - qingframe

  redis:
    image: redis:7-alpine
    container_name: qingframe-redis
    ports:
      - "6379:6379"
    volumes:
      - redis_data:/data
    restart: unless-stopped
    networks:
      - qingframe

  nginx:
    image: nginx:1.25-alpine
    container_name: qingframe-nginx
    ports:
      - "8080:80"
    volumes:
      - .:/var/www/html
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf
    restart: unless-stopped
    depends_on:
      - php
    networks:
      - qingframe

volumes:
  mysql_data:
  redis_data:

networks:
  qingframe:
    driver: bridge
```

### 12.2 PHP Dockerfile

```dockerfile
FROM php:7.4-fpm

RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libfreetype6-dev \
    libzip-dev libxml2-dev libcurl4-openssl-dev \
    unzip git \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd exif pdo_mysql mysqli zip bcmath \
        opcache xml simplexml json fileinfo

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# SG11 loader（可选，下载超时不阻塞构建）
RUN cd /tmp \
    && timeout 3 curl -L -o sg11.tar.gz \
       "https://www.sourceguardian.com/loaders/download/loaders.linux-x86_64.tar.gz" \
       2>/dev/null || true \
    && if [ -s sg11.tar.gz ]; then \
         tar -xzf sg11.tar.gz \
         && PHP_EXT_DIR=$(php -r "echo ini_get('extension_dir');") \
         && cp "$(find . -name 'ixed.7.4.lin' | head -1)" \
               "$PHP_EXT_DIR/ixed.7.4.lin" 2>/dev/null || true; \
       fi \
    && rm -rf /tmp/*

RUN { \
    echo "memory_limit = 256M"; \
    echo "upload_max_filesize = 50M"; \
    echo "post_max_size = 50M"; \
    echo "max_execution_time = 300"; \
    echo "date.timezone = Asia/Shanghai"; \
} > /usr/local/etc/php/conf.d/qingframe.ini

WORKDIR /var/www/html
```

### 12.3 Nginx 配置

```nginx
server {
    listen 80;
    server_name localhost;
    root /var/www/html/public;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass php:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
    }

    location ~ /\. {
        deny all;
    }
}
```

---

## 13. 常见问题

### PHP 容器缺少 Redis 扩展

容器未安装 PHPRedis 扩展，框架默认使用 `database` 缓存驱动，无需 Redis 扩展也能正常运行。如需启用 Redis 缓存，改 `.env` 中 `CACHE_DRIVER=redis` 并给 PHP Dockerfile 添加：

```dockerfile
RUN pecl install redis && docker-php-ext-enable redis
```

### Storage 软链接失效

```bash
docker exec qingframe-php php artisan storage:link
# 如果提示已存在，先删除：
docker exec qingframe-php rm -rf public/storage
docker exec qingframe-php php artisan storage:link
```

### 端口冲突

修改 `docker-compose.yml` 的 ports 映射：
```yaml
ports:
  - "8081:80"    # 改用 8081 端口
```
同时修改 `.env` 中 `APP_URL=http://localhost:8081`。

### 数据库连接失败

确认 `.env` 中 `DB_HOST=mysql`（不是 `localhost` 或 `127.0.0.1`）。Docker 内部通过服务名访问。

### 首次启动后页面空白

```bash
# 检查 APP_KEY 是否已生成
docker exec qingframe-php php artisan key:generate

# 检查 storage 权限
docker exec qingframe-php chmod -R 775 storage bootstrap/cache
```

---

## 14. 快速启动检查清单

```bash
# 1. 克隆并进入项目
git clone <仓库地址> qingframe && cd qingframe

# 2. 创建 .env（如果是首次）
cp .example.env .env

# 3. 构建并启动容器
docker compose up -d --build

# 4. 等待 MySQL 就绪（约 10 秒）
sleep 10

# 5. 安装 Composer 依赖
docker exec qingframe-php composer install

# 6. 生成 APP_KEY
docker exec qingframe-php php artisan key:generate

# 7. 生成 storage 软链接
docker exec qingframe-php php artisan storage:link

# 8. 运行数据库迁移
docker exec qingframe-php php artisan migrate

# 9. 验证
curl -s -o /dev/null -w "HTTP %{http_code}\n" http://localhost:8080/
# 应返回 HTTP 200

# 10. 打开浏览器
open http://localhost:8080/
```
