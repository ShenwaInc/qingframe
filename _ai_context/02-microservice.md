# 微服务系统 (MicroServers)

## 目录: `servers/`

微服务（轻服务）是可复用的业务逻辑单元，以统一的形式向应用模块、其他微服务、框架本身、甚至外部系统提供服务。每个微服务都是独立的，有自己的文件结构、路由和生命周期。

## 微服务概念

微服务偏向于业务型的逻辑服务，通常将高复用率、广泛使用、需要持续维护的功能独立为微服务：
- **用户服务** (ucenter) — 注册、登录、资料管理、积分
- **支付服务** (payment) — 统一下单、支付、退款
- **短信服务** (sms) — 短信验证码、模板短信
- **存储服务** (storage) — 文件上传、云存储、图片选择器
- **WebSocket 服务** (websocket) — 长连接、实时消息推送
- **单点登录服务** (sso) — 跨系统登录
- **推送服务** (unipush) — uni-push、极光推送
- **微信服务** (wechat) — 微信公众平台集成

## 微服务文件结构

```
servers/{identity}/
├── manifest.json             # ★ 描述文件（必须）
├── {Identity}Service.php     # ★ 服务主类（必须），必须继承 MicroService
├── install.php               # 安装脚本（可选）
├── upgrade.php               # 升级脚本（可选）
├── uninstall.php             # 卸载脚本（可选）
├── composer.json             # Composer 依赖（可选）
├── web/                      # 管理端控制器（可选）
│   └── XxxController.php
├── api/                      # API 接口控制器（可选）
│   └── XxxController.php
├── app/                      # 客户端控制器（可选）
│   └── XxxController.php
├── views/                    # Blade 视图文件（可选）
│   ├── web/
│   └── app/
├── template/                 # Smarty/HTML 模板文件（可选）
│   ├── web/
│   └── app/
└── res/                      # 资源文件（可选，通过 serv()->res() 访问）
```

## 描述文件 `manifest.json` ★

```json
{
    "application": {
        "identity": "ucenter",       // 唯一标识（必须）
        "name": "用户管理",           // 名称
        "cover": "server/ucenter/icon.png",
        "summary": "提供统一用户管理功能",
        "version": "1.0.7",          // 版本名称
        "releases": "2021123101"     // 版本号
    },
    "drive": "php",                  // 运行语言
    "entrance": "member",            // 后台入口路由
    "require": [                     // 依赖的其他微服务
        {"id": "weengine", "summary": "WeEngine框架兼容"}
    ],
    "apis": {
        "wiki": "https://...",       // API 文档地址
        "schemas": []               // API 接口实例
    },
    "methods": {                     // 内置方法定义
        "wiki": "",
        "register": {
            "name": "用户注册",
            "summary": "统一用户注册方法",
            "listener": "uc.register",   // 事件广播名
            "params": {
                "username": ["用户名，仅限手机号或邮箱", "string"],
                "password": ["登录密码", "string|null"]
            },
            "return": ["会员信息", "array|error"]
        }
    },
    "events": ["storage.remove"],   // 监听的事件列表
    "install": {"content": "install.php", "drive": "php"},
    "upgrade": {"content": "upgrade.php", "drive": "php"},
    "uninstall": {"content": "", "drive": "sql"}
}
```

### 关键字段
- `application.identity` — 唯一标识，全小写字母
- `entrance` — 后台入口路由名（为空且无 web/IndexController 则表示无需后台）
- `require` — 依赖的其他微服务，安装时自动检测
- `methods` — 内置方法定义，定义后开发者模式可查看调用示例
- `events` — 监听的广播事件列表，触发时调用 Processor() 方法
- `apis` — API 接口文档和实例

## 服务主类 `{Identity}Service.php` ★

必须继承 `App\Services\MicroService` 基类。

```php
namespace Server\ucenter;

class UcenterService extends MicroService {
    public $servername = 'ucenter';

    public function __construct($uniacid=0){
        parent::__construct($this->servername);
    }

    // 获取内置方法列表
    public function getMethods($data=array()){
        return parent::getMethods($data);
    }

    // 获取 API 接口文档
    public function getApis($data=array()){
        return parent::getApis($data);
    }

    // 接管 HTTP 路由（非必须，需要自定义路由时重写）
    public function HttpRequest($platform="web", $route=""){
        return parent::HttpRequest($platform, $route);
    }
}
```

## MicroService 基类公共方法

| 方法 | 说明 |
|------|------|
| `getApis($data)` | 获取 API 接口列表 |
| `getMethods($data)` | 获取内置方法列表 |
| `getEntry($entrance)` | 获取后台管理入口 URL |
| `error($msg, $code)` | 返回统一错误格式 |
| `success($msg, $redirect)` | 返回统一成功格式 |
| `api($route, $query, $platform)` | 生成 API 接口 URL |
| `url($route, $query, $full)` | 生成后台页面 URL |
| `HttpRequest($platform, $route)` | HTTP 请求路由入口 |
| `Event($listener, $data, $param)` | 事件广播 |
| `Processor($listener, $data)` | 事件处理器（监听其他服务事件）|
| `View($data, $template)` | 视图编译渲染 |
| `Composer()` | Composer 依赖自动加载 |
| `res($path)` | 获取资源文件 URL |
| `getAllSetting($uniacid)` | 获取所有设置 |
| `SettingLoad($key, $uniacid)` | 读取单个设置 |
| `SettingSave($key, $data, $uniacid)` | 保存设置 |

## 微服务路由

### 后台路由 (web)
- **URL 规范**: `/server/{identity}/{controller?}/{method?}`
- 默认控制器: `index`，默认方法: `main`
- 控制器目录: `servers/{identity}/web/`
- URL 生成: `serv("identity")->url("controller/method", $query, $full)`

### 前台 API 路由 (api)
- **URL 规范**: `/api/server/{identity}/{controller?}/{method?}`
- URL 生成: `serv("identity")->api("controller/method", $query, "api")`
- 控制器目录: `servers/{identity}/api/`
- 不验证 CSRF Token

### 前台客户端路由 (app)
- 控制器目录: `servers/{identity}/app/`
- URL 生成: `serv("identity")->api("controller/method", $query, "app")`

### HttpRequest() 方法
所有 HTTP 请求最终运行 `HttpRequest($platform, $route)`:
- `$platform`: `web`(后台) / `api`(接口) / `app`(客户端)
- `$route`: 控制器/方法路径 (如 `"member/post"`)

## 视图响应

微服务支持两种模板引擎：
- **Smarty** (默认) — 模板位于 `template/{platform}/{route}.html`
- **Blade** — 模板位于 `views/{platform}/{route}.blade.php`

通过 `$this->CompileDrive` 属性切换（`"smarty"` 或 `"blade"`）。

Blade 模板中使用 `@serverView('service:view')` 引入子视图。

## 事件广播机制

### 广播事件
```php
// 在微服务内部
$this->Event("uc.register", $data);

// 在其他位置
serv("ucenter")->Event("uc.register", $data);
```

### 监听事件
在 `manifest.json` 的 `events` 字段声明监听的事件列表，然后在主类中实现:
```php
public function Processor($listener, $data=array()){
    switch ($listener) {
        case "storage.remove":
            // 处理文件被删除事件
            break;
    }
    return true;
}
```

## 调用微服务 — `serv()` 函数 ★

```php
// 获取微服务实例并调用方法
serv("ucenter")->getUser($uid);
serv("ucenter", $uniacid)->register($username, $password, $profile);
serv("payment")->cashier($params, $moduleName);
serv("storage")->putFile($name);
serv("sms")->sendVerifyCode($phoneNumber);

// 带参数初始化
$websocket = serv("websocket", $uniacid);
$websocket->Send($key, $data);
```

## 当前已安装的微服务

| 标识 | 名称 | 版本 | 说明 |
|------|------|------|------|
| `websocket` | Websocket | 1.0.10 | 长链接协议及即时消息推送 |
| `sso` | 单点登录服务 | 1.0.6 | 跨系统单点登录 |
| `language` | 语言管理 | - | 多语言管理 |
