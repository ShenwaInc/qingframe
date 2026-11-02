# 微服务（MicroService）开发规范

> 微服务是轻如云系统对传统微服务的另一种表现形式，偏向于特定场景业务逻辑的服务（如支付、短信、第三方登录、消息推送）。每个微服务自成体系，向应用模块、其它微服务、框架甚至外部程序提供服务。默认放在站点根目录 `/servers/` 下（路径定义在常量 `MICRO_SERVER`）。

## 1. 骨架生成

```bash
php artisan make:service identity
# identity 为微服务标识，支持英文字母+数字，必须英文字母开头，不支持符号
```

## 2. 目录结构

```
servers/{identity}/
├─ res/                     # 资源文件目录（示例，非必须）
├─ views/                   # Blade 视图（示例，非必须）
├─ web/                     # 后台控制器目录
│  └─ IndexController.php
├─ api/                     # 前台接口控制器目录
├─ composer.json            # Composer 依赖（示例，非必需）
├─ {Identity}Service.php    # 服务主类文件（必须）
├─ install.php / setup.php  # 安装脚本（可选）
└─ manifest.json            # 描述文件（必须）
```

> 必含的文件只有 **描述文件（manifest.json）** 和 **模型文件（主类）**，其它由服务提供者自由设计。

## 3. 描述文件（manifest.json）

```json
{
  "application": {
    "identity": "ucenter",
    "name": "用户管理",
    "cover": "server/ucenter/icon.png",
    "summary": "提供统一用户管理功能...",
    "version": "1.0.7",
    "releases": "2021123101"
  },
  "drive": "php",
  "entrance": "member",
  "require": [
    { "id": "weengine", "summary": "WeEngine框架兼容" }
  ],
  "apis": {
    "wiki": "https://xxx",
    "schemas": []
  },
  "methods": {
    "wiki": "",
    "register": {
      "name": "用户注册",
      "summary": "统一用户注册方法",
      "wiki": "",
      "listener": "uc.register",
      "params": {
        "username": ["用户名，仅限手机号或邮箱", "string"],
        "password": ["登录密码", "string|null"],
        "profile": ["会员资料", "array|null"]
      },
      "return": ["会员信息", "array|error"]
    }
  },
  "components": { "wiki": "" },
  "resources": [],
  "events": ["storage.remove"],
  "install":   { "content": "install.php", "drive": "php" },
  "upgrade":   { "content": "upgrade.php", "drive": "php" },
  "uninstall": { "content": "",           "drive": "sql" }
}
```

### 字段说明

- `application`：`identity`（唯一标识）、`name`、`cover`、`summary`、`version`、`releases`（发布号）。
- `drive`：主要运行语言，默认 `php`。
- `entrance`：后台入口路由，也可在模型文件 `getEntry()` 返回，支持第三方链接。
- `require`：依赖的其它微服务，安装时自动判断是否已安装。
- `apis`：API 接口文档（`wiki` 外链 + `schemas` 实例），系统自动生成接口文档。
- `methods`：内置方法说明（`listener` 为广播事件名）。
- `events`：监听的事件列表。
- `install`/`upgrade`/`uninstall`：脚本，`drive` 可选 `php`/`phpscript`/`sql`/`shell`/`shellscript`。

### 注意事项

1. manifest.json 必须严格按结构，去掉注释。
2. 升级时调高 `version`/`releases` 并写好升级脚本。
3. 避免服务相互依赖。
4. 内置方法的广播事件名务必保证唯一。

## 4. 服务主类文件

主类必须继承 `App\Services\MicroService`，在 `__construct` 中初始化。

```php
<?php
namespace Server\ucenter;

use App\Services\MicroService;

class UcenterService extends MicroService {

    public $servername = 'ucenter';

    public function __construct($uniacid = 0){
        parent::__construct($this->servername);
        // Todo
    }

    // 获取内置方法（默认从 manifest 读取）
    public function getMethods($data = array()){
        return parent::getMethods($data);
    }

    // 获取 API 接口文档（默认从 manifest 读取）
    public function getApis($data = array()){
        return parent::getApis($data);
    }

    // 接管默认路由（非必须，仅重写路由规则时定义）
    public function HttpRequest($platform = "web", $route = ""){
        // Todo
        return parent::HttpRequest($platform, $route);
    }
}
```

> 注意：真实源码中主类 `use App\Services\MicroService;` 后直接 `extends MicroService`（文档旧示例里 `extends MicroService` 无命名空间前缀，以源码为准）。

## 5. 路由

所有 HTTP 访问微服务都会运行主类的 `HttpRequest($platform, $route)`，`$platform` 区分通道：`web`（后台）、`app`（前台视图）、`api`（前台接口）及自定义通道。

### 后台路由

- 规范：`/server/{identity}/{controller?}/{foo?}`，控制器默认 `index`，方法默认 `main`。
- 生成 URL：`serv("storage")->url("index", ["type"=>1], true)` → `http://domain/server/storage/index?type=1`
- 控制器文件：`web/{Controller}Controller.php`，默认 `web/IndexController.php`。

```php
<?php
class IndexController extends StorageService {
    public function main(){
        // Todo
    }
}
// 文件位置：servers/storage/web/IndexController.php
// URL：/server/storage/index
// 生成：serv("storage")->url();
```

### 前台路由

- 规范：`/{route}/server/{identity}/{controller?}/{foo?}`，`{route}` 默认 `api`（不校验 CSRF），`app` 为视图页面路由。
- 生成 URL：`serv("ucenter", 1)->api("connect/register")` → `https://domain/api/server/ucenter/connect/register?i=1`
- 控制器文件：`{route}/{Controller}Controller.php`，默认 `api/IndexController.php`。

```php
<?php
class ConnectController extends UcenterService {
    public function register(){
        return $this->success("Hello World.");
    }
}
// 文件位置：servers/ucenter/api/ConnectController.php
// URL：https://domain/api/server/ucenter/connect/register?i=1
// 生成：serv("ucenter", 1)->api("connect/register");
```

## 6. 响应

### 抛出响应

继承 MicroService 主类的控制器内：

```php
class MemberController extends UcenterService {
    public function post(){ return $this->success($member); }                 // 返回带数据成功
    public function update(){ return $this->success("更新成功", $this->url("member")); } // 带跳转
    public function remove(){ return $this->error("暂无操作权限"); }           // 失败
}
```

> 调用时控制器务必继承服务的模型文件。

### 视图响应

```php
class IndexController extends DummyService {
    public function foo(){
        $this->CompileDrive = 'blade';   // 或 'smarty'（默认 smarty）
        return $this->View(['title'=>'x', 'detail'=>$content], 'foo');
        // Blade：/servers/dummy/views/web/foo.blade.php
        // Smarty：/servers/dummy/template/web/foo.html
    }
}
```

- Blade 视图路径：`/servers/{service}/views/{platform}/{route}.blade.php`（后台 `web`，前台 `app`）。
- Smarty 视图路径：`/servers/{service}/template/{platform}/{route}.html`。
- 引入微服务子视图：`@serverView('{$service}:{$view}')`（Blade）、`{template 'server/{$service}:tabs'}`（Smarty）。
- 未继承微服务模型的控制器可用 `serv('dummy')->View()` 返回视图。

## 7. 事件广播

### 广播事件（发）

```php
// 主类或继承主类的代码块内
$this->Event("listener", $data);
// 其它代码块
serv('ucenter')->Event("listener", $data);
```

### 监听事件（收）

在 `manifest.json` 声明 `"events": ["storage.remove"]`，并在主类定义 `Processor()`：

```php
public function Processor($listener, $data = array()){
    switch ($listener){
        case "storage.remove": {
            // 处理逻辑
            break;
        }
        default:
    }
    return true;
}
```

> 处理器内慎用 `exit()`/`die()`；严谨处理广播逻辑避免事件死循环。

## 8. Composer 依赖

- 微服务根目录放 `composer.json`，`name` 必须为 `microserver/{identity}`，必须指定 `version`。
- 开发环境：依赖装到服务目录下，类库不自动加载，需先 `$this->Composer()` 判断/触发安装。
- 生产环境：在项目根目录 `composer require microserver/{identity}`。
- 使用第三方类前先 `$this->Composer()` 判断是否已加载，未加载自动进入安装引导。
- 发布时安装包**不能**含 `vendor` 目录和 `composer.lock` 文件。
- 多个服务/模块需单独装依赖时，用 Composer `Repositories` 工具统一管理，避免冗余。

## 9. 其它规范

- **PSR-4**：服务目录内所有 PHP 文件支持 PSR-4 自动引用，命名空间 `Server\{identity}\***`。
- **静态文件**：建议放云存储；必须放项目内的放 `res/` 目录，用 `serv($identity)->res($path)` 获取 URL。
  ```php
  $avatar = serv("ucenter")->res("avatar.png");
  // https://yourdomain.com/resource/server/ucenter/avatar.png
  ```

## 10. 主类公共方法速查

| 方法 | 用途 |
| --- | --- |
| `getApis($data)` | 获取 API 接口列表/文档 |
| `getMethods($data)` | 获取内置方法列表 |
| `getEntry($entrance)` | 获取后台入口 URL（默认读 manifest 的 entrance） |
| `error($msg, $code=-1)` | 返回统一错误格式 |
| `success($msg, $redirect="")` | 返回统一成功格式 |
| `api($route, $query=[], $platform="")` | 生成接口 URL |
| `url($route='', $query=[], $full=false)` | 生成后台 URL |
| `HttpRequest($platform, $route)` | 接管路由 |
| `Event($listener, $data=[], $param=null)` | 事件广播 |
| `Processor($listener, $data=[])` | 事件处理器 |
| `View($data, $template='')` | 视图编译 |
| `Composer($className)` | 检测/加载第三方依赖 |
| `res($path)` | 获取服务内资源文件 URL |
