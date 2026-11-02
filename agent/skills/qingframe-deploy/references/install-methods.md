# 三种安装方式详解

> 三种方式的共同目标：得到一套可用的「Web 服务器 + PHP 7.4 + MySQL 5.7/8.0（+ 可选 Redis）」环境，并把轻如云完整安装包部署到 `/public/` 运行目录。下面分别说明。

---

## 方式一：node + npm 构建 Nginx + PHP + MySQL

适用于客户端已装 Node/npm，希望脚本化自动搭建。核心思路：用 npm 包或自写脚本，把 PHP、MySQL、Nginx 作为本地依赖拉起。

### 1. 依赖准备

```bash
node -v && npm -v   # 确认可用
```

可选依赖包（用于进程管理/端口代理）：

```bash
npm install -g pm2              # 进程守护（可选）
npm install -g local-web-server # 可选静态服务（不推荐替代 Nginx）
```

### 2. 关键点与替代策略

由于 Nginx/PHP/MySQL 不是 npm 生态原生组件，「node+npm 构建」在实践中通常落地为以下三种形式（按推荐度排序）：

1. **npm 脚本 + 本机已装的 PHP/MySQL 二进制**：用 npm 脚本编排 PHP 内置服务器 `php -S` + 本机 MySQL，最轻量。
2. **npm 安装便携版运行时**：如通过 `@php-wasm` 或社区提供的便携 PHP/MySQL 包（需自行验证可用性）。
3. **npm 编排 Docker**：本质是方式二的变体，用 npm 脚本调 `docker compose up`。

> 推荐落地为「npm 脚本编排 + PHP 内置服务器」作为开发/本地预览，生产仍建议 Nginx 反代。

### 3. PHP 内置服务器启动（最简可用）

```bash
# 进入安装目录，用 PHP 内置服务器以 public 为根目录启动
php -S 0.0.0.0:8000 -t public
```

- 轻如云基于 Laravel，PHP 内置服务器可直接跑（入口 `public/index.php`）。
- 缺点：无伪静态重写、单线程，仅适合本地预览/演示。
- 若需 Nginx 反向代理，用 npm 脚本或手动写 nginx.conf。

### 4. npm 编排脚本示例（package.json）

```json
{
  "name": "qingframe-local",
  "scripts": {
    "start": "php -S 0.0.0.0:8000 -t public",
    "db:init": "mysql -uroot -e \"CREATE DATABASE IF NOT EXISTS qingframe DEFAULT CHARACTER SET utf8mb4\""
  }
}
```

---

## 方式二：容器（Docker）部署

适用于客户端已装 Docker，追求环境隔离与可复现。核心：用 `docker-compose.yml` 编排 Nginx + PHP-FPM + MySQL +（可选 Redis），源码挂载进容器。

### 1. 确认 Docker 可用

```bash
docker --version
docker compose version
docker info   # 确认守护进程正常
```

### 2. docker-compose.yml 模板

```yaml
version: "3.8"

services:
  php:
    image: php:7.4-fpm
    container_name: qingframe-php
    volumes:
      - ./qingframe:/var/www/html
    environment:
      - TZ=Asia/Shanghai
    # 需安装扩展：pdo_mysql、fileinfo、exif 等
    command: >
      sh -c "docker-php-ext-install pdo_mysql fileinfo exif &&
             docker-php-ext-enable pdo_mysql fileinfo exif &&
             php-fpm"

  nginx:
    image: nginx:1.21
    container_name: qingframe-nginx
    ports:
      - "${HTTP_PORT:-80}:80"
    volumes:
      - ./qingframe:/var/www/html
      - ./nginx.conf:/etc/nginx/conf.d/default.conf
    depends_on:
      - php

  mysql:
    image: mysql:8.0
    container_name: qingframe-mysql
    ports:
      - "${MYSQL_PORT:-3306}:3306"
    environment:
      MYSQL_ROOT_PASSWORD: "${MYSQL_ROOT_PASSWORD}"
      MYSQL_DATABASE: qingframe
      MYSQL_USER: qingframe
      MYSQL_PASSWORD: "${MYSQL_PASSWORD}"
    volumes:
      - mysql_data:/var/lib/mysql

  redis:
    image: redis:7
    container_name: qingframe-redis
    ports:
      - "${REDIS_PORT:-6379}:6379"
    command: redis-server --requirepass "${REDIS_PASSWORD}"

volumes:
  mysql_data:
```

### 3. nginx.conf 模板

```nginx
server {
    listen 80;
    server_name qingframe.test;
    root /var/www/html/public;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass php:9000;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 4. 启动流程

```bash
# 进入部署目录
cd /path/to/deploy
# 下载并解压源码到 qingframe/
# 启动
docker compose up -d
# 进入 php 容器执行安装（见 setup.md）
docker exec -it qingframe-php php artisan self:setup admin '密码' '轻如云系统'
```

> 注意：容器内 `storage:link` 的软链接、`proc_open` 等需容器内 PHP 支持；MySQL 首次启动需等待就绪。

---

## 方式三：复用本机 NMP / AMP 环境

适用于本机已有 PHPstudy、宝塔、Wamp、Mamp 或原生 Nginx/Apache+PHP+MySQL，直接复用，最省事。

### 1. 定位现有环境

```bash
# 定位 PHP 可执行文件（优先 7.4）
# PHPstudy:  D:\phpstudy_pro\Extensions\php\php7.4.3nts\php.exe
# 宝塔:      D:\BtSoft\php\74\php.exe  或  /www/server/php/74/bin/php
# Wamp:      D:\wamp\bin\php\php7.4.x\php.exe
# Mamp:      /Applications/MAMP/bin/php/php7.4.x/bin/php
```

### 2. 创建站点（面板方式）

- **PHPstudy**：站点 → 创建网站 → 域名填 `qingframe.test` → 根目录指向安装包的 `public/` → PHP 版本选 7.4。
- **宝塔**：网站 → 添加站点 → 域名 `qingframe.test` → 根目录 `/www/wwwroot/qingframe/public` → PHP 选 7.4 → 伪静态选 Laravel。
- **Wamp/Mamp**：在 `www`/`htdocs` 下放源码，编辑虚拟主机 `ServerName qingframe.test`，`DocumentRoot` 指向 `public/`。
- **原生 Apache**：编辑 `httpd-vhosts.conf`：

```apache
<VirtualHost *:80>
    ServerName qingframe.test
    DocumentRoot "D:/wamp/www/qingframe/public"
    <Directory "D:/wamp/www/qingframe/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

- **原生 Nginx**：编辑 conf，`root` 指向 `public/`，加伪静态：

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### 3. 创建数据库

```bash
# 用面板或命令行建库（库名/账号/密码来自交互式收集的参数）
mysql -uroot -p -e "CREATE DATABASE IF NOT EXISTS qingframe DEFAULT CHARACTER SET utf8mb4;"
```

### 4. 复用环境下的 PHP 版本注意

- 集成工具常有多版本 PHP，**优先选 7.4**（完整安装包基于 Laravel 6，PHP 7.4 完全兼容；PHP 8 暂未完全兼容，避免使用）。
- 确认所选 PHP 已装 `fileinfo`、`exif`，未禁用 `putenv`/`proc_open`/`symlink` 等函数。

---

## 三种方式对比与选择建议

| 维度 | 方式一（node+npm） | 方式二（Docker） | 方式三（复用 NMP/AMP） |
| --- | --- | --- | --- |
| 环境隔离 | 弱 | 强 | 无（直接复用） |
| 安装速度 | 中 | 中（需拉镜像） | 最快 |
| 可复现性 | 中 | 高 | 低 |
| 适用 | 有 Node 无面板 | 有 Docker | 有面板/原生环境 |
| 复杂度 | 高（需自拼 Nginx/PHP/MySQL） | 中 | 低 |

> 综合推荐：**优先方式三**（有面板最省事）→ **方式二**（有 Docker 隔离最干净）→ **方式一**（仅当只有 Node 时）。
