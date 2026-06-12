# 开发指南 — 环境、命令与工作流

## 开发者模式

### 开启开发者模式

在 `.env` 文件中添加：
```ini
APP_DEVELOPMENT=1
```

### 开发者模式功能
- 可从本地安装/更新应用和微服务
- 可查看微服务内置方法及接口文档（后台→服务管理→选择服务→查看方法）
- 可安装测试版应用/服务
- 可使用 `php artisan make:service` / `make:module` 生成骨架

### 关闭开发者模式（生产环境必须）
```ini
APP_ENV=production
APP_DEBUG=false
APP_DEVELOPMENT=0
```
**警告**: 生产环境禁止更改 `APP_DEVELOPMENT` 的值。

### 单平台模式
```ini
APP_UNIACID=1  # 设为指定平台ID即可单平台运行
```

---

## 关键 Artisan 命令

### 开发命令

```bash
# 生成微服务骨架（标识必须英文字母开头，仅支持字母+数字）
php artisan make:service {identity}

# 生成应用模块骨架
php artisan make:module {identity} {name?} {type=1}
# type: 1=内置应用, 2=第三方应用

# 生成应用资源软链接
php artisan make:app-link

# 生成自定义路由文件
php artisan make:custom-route
```

### 运维命令

```bash
# 系统升级
php artisan self:update

# 系统修复
php artisan self:repair

# 系统迁移
php artisan self:migrate

# 系统初始化安装
php artisan self:setup

# 系统清理
php artisan self:clear

# 进入/退出维护模式
php artisan self:maintenance

# 生成 storage 软链接
php artisan storage:link
```

### 微服务管理

```bash
# 安装服务
php artisan service:install {identity}

# 更新服务
php artisan service:update {identity}

# 运行服务
php artisan service:run {identity}

# 管理服务
php artisan service:manage {action} --service={identity}
```

### 模块管理

```bash
# 管理模块
php artisan module:manage {action} --module={identity}

# 停用/启用云服务
php artisan module:manage maintenance --module=your_app --maintenance-state=1

# 卸载模块
php artisan module:remove {identity}
```

### 用户与平台管理

```bash
# 用户管理
php artisan user:manage {action}

# 平台管理
php artisan account:manage {action}
php artisan account:restore {uniacid}
```

### 数据维护

```bash
# 清理数据
php artisan data:clear

# 清理日志
php artisan log:clear
```

---

## 数据库迁移

### 生成迁移文件

```bash
php artisan make:migration create_your_app_users_table --path=addons/your_app/database/migrations
```

### 运行迁移

```bash
# 开发环境
php artisan migrate --path=addons/your_app/database/migrations

# 生产环境
php artisan migrate --path=addons/your_app/database/migrations --force
```

### 在 PHP 脚本中运行
```php
Artisan::call('migrate', ['--path' => $migrationPath, '--force' => true]);
```

---

## 统一响应格式

### JSON API 响应结构

```json
{
    "code": 0,           // 状态码 (0=成功, -1=失败)
    "message": "OK",     // 说明文字
    "redirect": "",      // 跳转地址
    "type": "success",   // success | error | redirect | login
    "data": {}           // 返回数据（可选）
}
```

### 使用方式

```php
// 在控制器中（继承自 Controller）
return $this->message('操作成功', wurl('server'), 'success');
return $this->message($settings, '', 'success');
return $this->message("保存失败，请重试", "", 'error');

// 在任意位置
message("保存成功！", referer(), "success");

// 在微服务控制器（继承自微服务主类）中
return $this->success($data);
return $this->error("暂无操作权限");
```

---

## 前端视图

### 框架 UI 框架
- 后台管理: **Layui** 框架
- 用户端: 自定义 Vue/uni-app 项目

### 框架自带静态资源

| 资源 | 路径 |
|------|------|
| Tailwind CSS | `/static/tailwind/tailwind3.4.17.js` |
| Layui | `/static/layui/css/layui.css` |
| Bootstrap | `/static/bootstrap/css/bootstrap.min.css` |
| jQuery | `/static/js/jquery-1.11.1.min.js` |
| require.js | `/static/js/require.js` |
| Font-Awesome | `/static/css/font-awesome.min.css` |
| core.jquery.js | `/static/js/core.jquery.js` ★ |

### 模块视图回退 (Layout)

```blade
@extends('layouts.console')  {{-- 后台管理布局 --}}
```

---

## 支付集成流程

1. **生成订单**（系统订单 / 应用直付 / 统一下单接口）
2. **唤起支付工具**（统一收银台 / 微信支付 / 支付宝）
3. **支付结果回调** → `site::payResult($params)`
4. **退款结果回调** → `site::refundResult($params)`

```php
// 应用直付（内置应用客户端控制器中）
return serv('payment')->cashier([
    'tid' => $paylog['tid'],
    'fee' => $paylog['amount'],
    'title' => "测试充值{$paylog['amount']}元",
    'openid' => $_W['openid'],
], 'your_app');
```

## 用户服务集成

```php
// 获取用户
$user = serv('ucenter')->getUser($uid);

// 用户注册
$user = serv('ucenter')->register($username, $password, $profile);

// 更新资料
serv('ucenter')->UpdateInfo($uid, $profile);

// 账户变动（积分/余额）
serv('ucenter')->UpdateCredit($uid, 'credit2', 1000.00, ['remark' => '...']);

// 用户选择器（后台表单）
{!! serv('ucenter')->tpl_form_user('user_id', $user->id ?? 0, [...]) !!}
```

## 存储服务集成

```php
// 保存上传文件
$file = serv('storage', $uniacid)->putFile($name);
// 返回: ['path' => '...', 'url' => '...']

// 保存到本地
$file = serv('storage')->saveFile($name);

// 删除文件
serv('storage')->removeFile($file['path']);

// 图片选择器
{!! serv('storage')->tpl_form_image($name, $value, $options) !!}

// 文件选择器
{!! serv('storage', $uniacid)->tpl_form_file($name, $value, $options) !!}
```

## 短信服务集成

```php
serv('sms')->sendVerifyCode($phoneNumber);
serv('sms')->checkVerifyCode($phoneNumber, $verifyCode);
serv('sms')->sendSms($phoneNumbers, $templateId, $templateParamValues);
```

## 推送服务集成

```php
// uni-push
$res = serv('unipush')->uniPush($client_id, $payload, $config);

// 极光推送
$res = serv('unipush')->jPush($toUser, $payload, $config, $userType);
```

## WebSocket 即时通讯

```php
$websocket = serv('websocket');

// 向单个客户端发送数据
$websocket->Send($key, $data);

// 向多个客户端发送数据
$websocket->SendGroup($keys, $data);

// 通过 UID 发送
$websocket->Send2Uid($uid, $data);
$websocket->Send2Uids($uids, $data);
```

## Swoole WebSocket 服务

位于 `swasocket/` 目录，通过 Swoole 扩展运行 WebSocket 服务端。
与 `servers/websocket` 微服务配合使用，实现长连接实时消息推送。

---

## Docker 环境

```bash
# Docker Compose 配置位于
docker-compose.yml
docker/

# 服务栈:
# - PHP 7.4
# - MySQL 8.0
# - Redis 7
# - Nginx
```
