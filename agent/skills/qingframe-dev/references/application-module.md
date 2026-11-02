# 应用模块（Addon）开发规范

> 轻如云系统（基于 Laravel 12）的应用模块分为**内置应用**（`module_type=1`）和**第三方应用**（`module_type=2`）。本文档说明二者的安装包结构、描述文件、主类与开发规范。除本文约束的文件外，模块目录结构均由开发者自由设计。

## 1. 安装路径与命名空间

- 应用源码放在项目根目录 `/addons/{identity}/` 下。
- 命名空间必须为 `Addons\{identity}\***`。
- `identity`：模块唯一标识，支持小写字母、数字、下划线，必须以英文字母开头。

## 2. 目录结构（内置应用）

```
addons/your_app/
├─ app/
│  ├─ Controllers/
│  │  ├─ api/XxxController.php     # API 控制器（接口请求）
│  │  ├─ app/XxxController.php     # 客户端控制器（前台）
│  │  └─ web/XxxController.php     # 管理端控制器（后台）
│  ├─ Models/XxxModel.php          # Eloquent 模型
│  ├─ Jobs/                        # 队列任务（可选）
│  ├─ Helpers/                     # 辅助函数（可选）
│  └─ Services/XxxService.php      # 静态服务类（可选）
├─ database/migrations/            # 数据库迁移
├─ public/                         # 可公开访问的资源（CSS/JS/图片）
├─ views/                          # Blade 视图（web/、app/ 子目录）
├─ composer.json                   # Composer 依赖（可选）
├─ custom_routes.php               # 自定义路由（可选）
├─ install.php / upgrade.php / uninstall.php   # 安装/升级/卸载脚本
├─ manifest.json                   # 描述文件
└─ site.php                        # 应用主类
```

第三方应用仅需 `manifest.json`、`site.php`、可选 `resource/`、`install.php`、`uninstall.php`。

## 3. 描述文件（manifest.json）

### 内置应用示例

```json
{
  "application": {
    "name": "应用模块示例",
    "identifier": "your_app",
    "version": "1.0.1",
    "version_code": "202303011001",
    "type": "business",
    "module_type": "1",
    "ability": "Your Application",
    "description": "Your Application",
    "author": "轻如云计算",
    "url": "https://www.qingruyun.com/",
    "logo": "icon.png"
  },
  "servers": [
    { "id": "ucenter", "version": "", "description": "用户相关服务" }
  ],
  "permissions": [
    {
      "name": "会员管理",
      "route": "member",
      "subPerm": [
        { "name": "新增会员", "route": "post" },
        { "name": "会员等级", "route": "group" }
      ]
    }
  ],
  "install":  { "content": "install.php",   "drive": "php" },
  "upgrade":  { "content": "upgrade.php",   "drive": "php" },
  "uninstall":{ "content": "uninstall.php", "drive": "php" }
}
```

### 字段说明

- `application`：
  - `identifier`：唯一标识
  - `name`：应用名称
  - `logo`：应用 `public` 目录下的**相对路径**（如 `icon.png`）
  - `module_type`：`1`=内置应用，`2`=第三方应用
  - `version`：版本名称（如 1.0.1）
  - `version_code`：版本号
  - `type`：应用分类；`ability`：一句话说明；`description`：描述；`author`：作者
- `servers`：依赖的微服务列表。不指定 `version` 表示任意版本。安装应用时会自动安装/更新依赖的微服务（自动装 Composer 依赖可能超时，非必需服务建议后台引导安装）。
- `permissions`：权限清单，支持 2 级；同时也表示模块默认主菜单。
- `install`/`upgrade`/`uninstall`：`content` 支持文件路径（相对模块根目录）或脚本代码；`drive` 支持 `php`（PHP 文件）、`phpscript`（PHP 脚本，不建议）、`sql`（MySQL 脚本）、`shell`（.sh 文件路径）、`shellscript`（shell 脚本，不建议）。

### 新版本字段变化（V1 迁移）

- `identifie` → `identifier`；`releasedate` → `version_code`
- `logo` 必须为应用 `public` 目录下的相对路径
- 安装目录从 `public/addons` 改为 `addons`
- composer.json PSR-4：`"Addons\\": "addons/"`
- `.env` 增加 `APP_ADDON_DIR=addons`
- 资源 URL 用 `app_asset($path, $module)`，绝对路径用 `app_assetPath($path, $module)`
- 系统保留对低版本应用的向下兼容

## 4. 应用主类（site.php）

`site.php` 必须定义 `class Addons\{identity}\site`，运行应用任何逻辑都会先实例化它。

- **内置应用**：继承 `App\Utils\WeModule`
- **第三方应用**：继承 `App\Utils\QuickModule`

```php
<?php
namespace Addons\your_app;

use App\Utils\WeModule;
use Illuminate\Http\Request;

class site extends WeModule {

    function __construct(){
        // 加载应用运行必需的 vendor/autoload.php、常量定义等
    }

    // 重写后台路由（非必须）
    public function ConsoleRequest(Request $request, $controller='index', $method=''){
        return "[Console]Hello World.";
    }

    // 重写客户端路由（非必须）
    public function AppRequest(Request $request, $controller='index', $method=''){
        return "[App]Hello World.";
    }

    // 重写接口路由（非必须）
    public function ApiRequest(Request $request, $controller='index', $method=''){
        return "[Api]Hello World.";
    }

    // 支付结果回调（只有支付成功才调用，一般执行两次：同步 return + 异步 notify）
    public function payResult($params){
        if ('success' == $params['result'] && 'notify' == $params['from']) {
            // 异步通知：处理支付成功的业务
        }
        if ('return' == $params['from']) {
            // 同步通知：提示用户
            if ('success' == $params['result']) {
                message('成功支付', $redirect, 'success');
            } else {
                message('支付失败，请重试', referer(), 'error');
            }
        }
        return $params;
    }

    // 退款结果回调（只有退款成功才调用）
    public function refundResult($params){
        // Todo：处理退款订单
        return true;
    }
}
```

### 主类公共方法

- `payResult($params)`：支付成功回调。`$params['result']`（success=成功）、`$params['from']`（return=同步 / notify=异步）、`$params['tid']`（内部订单号）、`$params['type']`（wechat/alipay/credit）。
- `refundResult($params)`：退款成功回调。`$params['out_trade_no']`、`$params['tid']`、`$params['total_amount']`、`$params['refund_amount']`。
- `createApiUrl($route="", $query=[])`：生成 API 接口 URL。
- `createAppUrl($route, $query=[], $noredirect)`：生成客户端 URL。
- `createWebUrl($do="", $query=[], $full=false)`：生成管理端 URL。
- `ConsoleRequest()` / `AppRequest()` / `ApiRequest()`：重写对应端路由。

### 第三方应用（QuickModule）特殊说明

第三方应用只需定义跳转逻辑，默认入口 `/console/m/{module}/index` 会运行 `doWebIndex()` 实现单点登录跳转。

```php
<?php
namespace Addons\third_app;

use App\Utils\QuickModule;

class site extends QuickModule {
    public $WebIndex = 'https://example.com/sso';  // 第三方入口链接（可留空，由后台配置）
    public $SsoMaster = true;  // true=系统级 masterSecret 签名；false=租户级 secret
}
```

## 5. 路由

| 端 | URI | 对应控制器 | CSRF |
| --- | --- | --- | --- |
| 接口（API） | `/api/m/{module}/{controller?}/{method1?}` | `app/Controllers/api/XxxController.php` | 否 |
| 客户端（前台） | `/app/m/{module}/{controller?}/{method1?}` | `app/Controllers/app/XxxController.php` | 是 |
| 管理端（后台） | `/console/m/{module}/{controller?}/{method1?}` | `app/Controllers/web/XxxController.php` | 是 |

- 未指定控制器名时运行 `IndexController`，未指定方法名时默认运行 `main()`。
- 控制器文件不存在时，依次尝试运行主类的 `doApiXxx()` / `doMobileXxx()` / `doWebXxx()`，都不存在则运行 `doMobileApi()`（API 端）。
- **自定义路由**：在应用内创建 `custom_routes.php`，规范与 Laravel 路由一致。

### ⚠️ 默认方法名是 main()，不是 index()（重要）

轻如云系统的控制器**默认方法是 `main()`**，与 Laravel 常见的 `index()` 约定不同。

- URL 省略方法名时，框架会调用 `main()`：
  ```
  /app/m/{module}/{controller}            → 调用 {controller}Controller::main()
  /app/m/{module}                         → 调用 IndexController::main()
  ```
- 如果控制器里定义的是 `index()` 而不是 `main()`，**直接访问省略方法名的 URL 会报错**，例如访问 `/app/m/feedback/message` 会报 `MessageController不支持main()方法`。
- **要使用 `index()`，必须在 URL 中补全方法名**：
  ```
  /app/m/feedback/message/index?i={uniacid}   → 调用 MessageController::index()
  ```

> **开发建议**：为符合框架约定、避免混淆，控制器入口方法统一命名为 `main()`；若业务上确实想用 `index()` 命名，务必在生成 URL 时显式带上方法名（如 `murl('m/feedback/message/index')`），并注意文档/跳转链接的一致性。

## 6. 控制器规范

- 控制器放在 `app/Controllers/{api|app|web}/` 下，命名以 `Controller` 结尾。
- 建议继承基类控制器 `App\Http\Controllers\Controller`（或自定义基础控制器）。
- 符合 PSR-4 的控制器实例化时会自动把主类赋值到公共属性 `public $moduleSite`，可用 `$this->moduleSite` 访问主类方法。
- 依赖注入获取 Request/Service，禁止直接使用 `$_POST`、`$_GET`。

```php
<?php
namespace Addons\my_app\app\Controllers\web;

use App\Http\Controllers\Controller;

class IndexController extends Controller {
    public function main(){
        return $this->moduleView('web/index', ['title' => 'my-page']);
        // 返回 addons/my_app/views/web/index.blade.php
    }
}
```

## 7. 视图规范

- 统一使用 Blade 模板，`.blade.php` 扩展名，禁止原生 PHP 代码。
- 视图文件放在 `addons/{identity}/views/` 下，按 `web/`（后台）、`app/`（前台）子目录划分。
- 返回视图用 `$this->moduleView($view, $data)`（继承基类控制器后可用）。
- 后台布局建议 `@extends('layouts.console')`，配合 `@section('titleExtra')`、`@section('content')`。
- 引用模块子视图用 `@moduleView('{$module}:{$platform}.{$view}')`，本模块内可简写 `@moduleView('header')`。
- 数据传递用 `compact()` 或数组；文本输出用 `{{ }}`（默认转义），富文本用 `{!! $html !!}`（须先经安全过滤）。
- 表单必须加 `@csrf`；AJAX 提交需在请求头带 `X-CSRF-TOKEN`。
- 资源引用用 `app_asset()` / `app_assetPath()`，禁止硬编码路径。

## 8. 数据库与迁移

- 迁移文件放在 `addons/{identity}/database/migrations/`，安装/升级时自动运行 `migrate`。
- 迁移必须包含 `up()`（建表）和 `down()`（删表），遵循幂等原则（`if(!Schema::hasTable()){}`、`Schema::dropIfExists()`）。
- 数据表命名用统一前缀，如 `pre_yourapp_users`（系统自动补全 `pre` 前缀）。
- 每个表都要建对应 Eloquent 模型，声明 `$fillable`/`$guarded`、`$casts`、关联关系。
- **卸载不会自动逆向迁移**，卸载脚本中必须手动 `Schema::dropIfExists()` 删除应用的表并清理数据。

## 9. 资源文件

- 需要公开访问的资源放 `addons/{identity}/public/`，安装时在 `public/addons/{identity}` 生成软链接。
- 生成 URL：`app_asset("icon.jpg", "your_app")` → `https://domain.com/addons/your_app/icon.jpg`
- 生成绝对路径：`app_assetPath("icon.jpg", "your_app")` → `{root}/addons/your_app/public/icon.jpg`
- Windows 环境软链接失败时，管理员运行：
  ```bash
  mklink /D "D:\wwwroot\qingframe\public\addons\your_app" "D:\wwwroot\qingframe\addons\your_app\public"
  ```

## 10. 安装/升级/卸载脚本

- 通过 `manifest.json` 的 `install`/`upgrade`/`uninstall` 节点配置。
- 可指向同一文件（如 `setup.php`），用 `if(defined('MODULE_INSTALL'))` / `if(defined('MODULE_UPGRADE'))` 判断。
- **执行顺序**：安装/升级脚本**先于**数据库迁移执行（框架 `ModuleService::install/upgrade` 先 `script_run(install/upgrade 脚本)`，再 `Artisan::call('migrate')`）。因此安装/升级脚本中应只做环境检测、权限检测，以及不依赖迁移建表的操作（如给核心表补列）。
- ⚠️ **高频坑**：安装/升级脚本里**禁止**直接 `DB::table(...)->insert()` 向「由 `database/migrations` 创建的表」写入初始化/种子数据——此时表尚未建出来，会报 `SQLSTATE[42S02]: Base table or view not found`。种子数据（seed）必须写在对应迁移文件的 `up()` 里，在 `Schema::create(...)` 之后 `insert`（例如建表同时写入广告位、默认分组等初始化数据）。
- 卸载脚本必须完全卸载应用新增的表、字段并清理应用运行数据。
- 安装/升级脚本中**无需**运行 `php artisan migrate`；卸载脚本中**必须**写 `Schema::dropIfExists()`，禁止用命令行回滚。

## 11. 支付接入（内置应用）

```php
// 客户端控制器内直接返回收银台视图
$params = [
    'tid'    => $paylog['tid'],      // 内部订单号，必须
    'fee'    => $paylog['amount'],   // 订单金额，必须
    'title'  => "测试充值",          // 商品描述，必须
    'user'   => $_W['member']['uid'],
    'openid' => $_W['openid'],       // 微信 JS-SDK 内必须
];
return serv('payment')->cashier($params, 'your_app');
```

支付结果通过主类 `payResult()` / `refundResult()` 回调（见上文）。

## 12. 快速开始

```bash
php artisan make:module your_app '应用名称' 1
```

生成骨架后**必须**补全 `manifest.json` 的详细信息（名称、版本、作者、依赖等）。

## 13. 后台提供前台入口（重要设计约定）

应用如果同时具备前台（客户端）功能，**管理端（后台）必须提供进入/分享前台的入口**，否则实际使用者无法快速访问客户端功能。常规做法是三者并用：

1. **直达按钮**：跳转到客户端首页。
2. **复制链接按钮**：一键复制客户端入口 URL（含平台 ID `i={uniacid}`）。
3. **入口二维码**：当用户端是 H5 端或响应式设计时，生成二维码供手机扫码直达（需框架或应用内集成二维码生成能力）。

### 生成客户端入口 URL

前台入口 URL 使用 `murl()` 生成，注意**方法名是否可省略**（见上文「默认方法名」），以及**是否要完整域名**：

```php
// 相对路径 URL（仅站内跳转用），平台 ID i 由 murl 内部自动追加 $_W['uniacid']
$appUrl = murl('m/feedback/message');

// 完整域名 URL（复制、转发、扫码、外部分享必须用这个）
// murl 第 3 参 $noredirect 默认 true（不加微信后缀），第 4 参 $addhost=true 时补全域名
$fullUrl = murl('m/feedback/message', [], true, true);
// → https://yourdomain.com/app/m/feedback/message?i=1
```

> ⚠️ 关键：**复制链接 / 二维码必须用完整域名 URL**（`$addhost=true`），否则复制出来的是相对路径，转发或扫码后无法直接访问。
> 平台 ID `i` 由 `murl()` 内部自动追加，无需显式传 `['i'=>$_W['uniacid']]`（传了也会被覆盖，且违背「禁止硬编码平台 ID」的规范）。

### 后台视图示例（直达 + 复制 + 二维码）

```html
{{-- 在后台页面顶部/工具栏放置前台入口，$appUrl 使用完整域名 URL --}}
<div class="flex items-center gap-3">
    {{-- 直达按钮 --}}
    <a href="{{ $appUrl }}" target="_blank" class="btn-primary">
        <i class="fas fa-external-link-alt mr-1"></i>访问前台
    </a>

    {{-- 复制链接按钮（复制的是完整 URL） --}}
    <button type="button" class="btn-default" onclick="copyAppUrl()">
        <i class="fas fa-copy mr-1"></i>复制链接
    </button>

    {{-- 入口二维码（H5/响应式时），加 shrink-0 防止 flex 压缩变形，保持正方形 --}}
    @if($qrUrl)
        <img src="{{ $qrUrl }}" alt="前台入口二维码" class="w-24 h-24 shrink-0 object-contain border rounded"/>
    @endif
</div>

<script>
function copyAppUrl(){
    var url = "{{ $appUrl }}";   // 完整 URL，含域名
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function(){ alert('链接已复制'); });
    } else {
        // 降级方案
        var t = document.createElement('input'); t.value = url; document.body.appendChild(t); t.select();
        document.execCommand('copy'); document.body.removeChild(t); alert('链接已复制');
    }
}
</script>
```

> 说明：
> - 二维码可在应用内用二维码生成库生成，或复用框架已集成的二维码能力；二维码内容必须用完整域名 URL，否则扫码无法访问。
> - 二维码 `<img>` 必须加 `shrink-0`（或 `flex-none`）防止在 flex/grid 容器中被压缩变形，配合 `object-contain` 保证始终按正方形显示。
