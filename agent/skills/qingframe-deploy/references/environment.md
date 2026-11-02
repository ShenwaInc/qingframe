# 环境探测与前置检查

> 安装前必须先探测当前客户端的运行环境，据此判断三种安装方式的可行性，并向用户推荐。探测命令需在目标操作系统（Windows / macOS / Linux）下分别适配。

## 1. 探测 Node 与 npm

```bash
node -v && npm -v
```

- 有输出 → 具备「方式一：node+npm 构建环境」条件。
- 无输出或命令不存在 → 方式一不可用，需先装 Node 或改选其它方式。

## 2. 探测 Docker / Docker Compose

```bash
docker --version          # Docker 引擎
docker compose version    # Compose v2（新）
docker-compose --version  # Compose v1（旧版独立命令，需单独探测）
docker info               # 确认守护进程可连接
```

- 有输出且 `docker info` 能连上守护进程 → 具备「方式二：容器部署」条件。
- **注意**：旧版 Docker（如 19.x）可能没有 `docker compose`（v2）命令，也没有独立的 `docker-compose`，此时 Compose 不可用，需改用 `docker run` 逐个容器启动，或放弃方式二。
- Windows 还需确认是否已启用 WSL2 / Hyper-V 后端，否则容器无法启动。

## 3. 探测 PHP

```bash
php -v
php -m | grep -iE "fileinfo|exif|pdo_mysql|mysqli|redis|gd|mbstring|openssl|curl"
php -r "echo ini_get('disable_functions');"
```

- 版本必须为 7.2 / 7.3 / 7.4（完整安装包基于 Laravel 6，PHP 7.4 完全兼容）。
- 必须存在扩展 `fileinfo`、`exif`、`pdo_mysql`。
- `disable_functions` 中**不得**包含 `putenv`、`proc_open`、`symlink`、`readlink`、`proc_get_status`。

## 4. 探测 MySQL

```bash
mysql --version
# Windows 下可能需全路径，或通过面板确认
```

- 版本需 5.7+ / 8.0。
- 需确认 root 或专用账号可创建数据库。

## 5. 探测 Nginx / Apache

```bash
nginx -v          # Nginx
httpd -v          # Apache
# Windows 下 Apache 通常随 Wamp/PHPstudy 提供
```

## 6. 探测集成工具（重点：方式三）

按平台常见路径探测以下集成环境，找到即代表「方式三」可用：

| 工具 | Windows 常见路径 | 备注 |
| --- | --- | --- |
| PHPstudy | `D:\phpstudy_pro\` | 内含 Apache/Nginx + PHP + MySQL，可切换 PHP 版本 |
| 宝塔面板 | `C:\BtSoft\`（Linux 为 `/www/server/`） | `C:\BtSoft\php\{版本}\php.exe` |
| Wamp | `D:\wamp\` 或 `C:\wamp64\` | 内含 Apache + PHP + MySQL |
| Mamp | `C:\MAMP\`（macOS `/Applications/MAMP/`） | 内含 Apache/Nginx + PHP + MySQL |
| XAMPP | `C:\xampp\` | 内含 Apache + MySQL + PHP |

```bash
# Linux 检测宝塔
ls /www/server/php/ 2>/dev/null && echo "宝塔存在"
# Windows 检测
ls "/d/BtSoft/php/" 2>/dev/null || ls "/c/BtSoft/php/" 2>/dev/null
```

> 注意：集成工具通常自带多个 PHP 版本，优先选 **PHP 7.4**（完整安装包完全兼容，且最接近官方推荐上限）。

## 7. 探测结果 → 推荐方式映射

| 探测结果 | 推荐方式 |
| --- | --- |
| 有 Docker 且可用 | 方式二（容器，隔离最干净） |
| 无 Docker，有 Node/npm | 方式一（脚本化搭建） |
| 有 PHPstudy/宝塔/Wamp/Mamp | 方式三（复用现有，最省事） |
| 有原生 PHP+MySQL+Nginx/Apache | 方式三（直接复用） |
| 均无 | 提示需先安装任一依赖，建议先装 Docker 或 Node |

## 8. hosts 映射（本地域名）

三种方式都需要把本地域名指向 `127.0.0.1`，否则浏览器无法访问：

```bash
# Windows（管理员权限编辑 C:\Windows\System32\drivers\etc\hosts）
# 追加一行：
127.0.0.1  qingframe.test

# Linux / macOS
sudo sh -c 'echo "127.0.0.1 qingframe.test" >> /etc/hosts'
```

## 9. 前置检查清单

安装前逐项确认：

- [ ] PHP 版本 7.4（或 7.2/7.3），扩展 fileinfo/exif 已装
- [ ] 关键函数未禁用（putenv/proc_open/symlink/readlink/proc_get_status）
- [ ] MySQL 5.7+/8.0 可连接，账号可建库
- [ ] Web 服务器（Nginx/Apache）可运行
- [ ] Composer 2.0+（容器方式可跳过，安装包已含 vendor）
- [ ] 本地域名已写入 hosts
- [ ] 安装目录可写
