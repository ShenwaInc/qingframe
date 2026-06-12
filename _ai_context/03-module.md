# 应用模块系统 (Addon Modules)

## 目录: `addons/`

应用模块（Addon）是轻如云系统的完整业务功能单元，面向终端用户。模块享有高自由度，除了安装描述文件和统一入口外，其余环节均由开发者自由设计。

## 模块类型

- **内置应用** (module_type=1) — 在应用内实现完整功能逻辑，最大化使用框架机制和微服务
- **第三方应用** (module_type=2) — 独立的第三方应用，通过 API 对接

## 模块文件结构

```
addons/{module}/
├── manifest.json                # ★ 应用描述文件（必须）
├── site.php                     # ★ 应用主类文件（必须）— class site extends WeModule
├── install.php                  # 安装脚本（可选）
├── upgrade.php                  # 升级脚本（可选）
├── uninstall.php                # 卸载脚本（可选）
├── composer.json                # Composer 依赖（可选）
├── custom_routes.php            # 自定义路由（可选）
├── receiver.php                 # 消息接收器（可选）
├── webapp.php                   # WebApp 入口（可选）
├── defines.php                  # 常量定义（可选）
├── app/
│   ├── Controllers/             # 控制器
│   │   ├── api/                 #   API 接口控制器
│   │   ├── app/                 #   客户端控制器
│   │   └── web/                 #   管理端控制器
│   ├── Models/                  # Eloquent 模型
│   ├── Services/                # 静态服务类
│   ├── Helpers/                 # 辅助函数
│   └── Jobs/                    # 队列任务
├── database/
│   └── migrations/              # 数据库迁移文件
├── views/                       # Blade 视图文件
│   ├── app/
│   └── web/
├── public/                      # 资源文件（CSS/JS/图片/字体/H5）
│   ├── css/
│   ├── js/
│   ├── images/
│   └── h5/
├── locale/                      # 国际化语言包
├── payment/                     # 支付网关扩展
└── plugin/                      # 插件
```

## 描述文件 `manifest.json`

```json
{
    "application": {
        "name": "应用模块示例",
        "identifier": "your_app",        // 唯一标识
        "version": "1.0.1",             // 版本名称
        "version_code": "202303011001", // 版本号
        "type": "business",             // 分类
        "module_type": "1",             // 1=内置应用, 2=第三方应用
        "ability": "Your Application",
        "description": "Your Application",
        "author": "轻如云计算",
        "url": "https://www.qingruyun.com/",
        "logo": "/static/icon200.jpg"
    },
    "servers": [                        // 依赖的微服务
        {"id": "ucenter", "version": "", "description": "用户相关服务"},
        {"id": "payment", "version": "", "description": "支付服务"}
    ],
    "permissions": [                    // 权限清单（同时作为默认主菜单）
        {
            "name": "会员管理",
            "route": "member",
            "subPerm": [
                {"name": "新增会员", "route": "post"},
                {"name": "会员等级", "route": "group"}
            ]
        }
    ],
    "install": {"content": "install.php", "drive": "php"},
    "upgrade": {"content": "upgrade.php", "drive": "php"},
    "uninstall": {"content": "uninstall.php", "drive": "php"}
}
```

### manifest 字段说明
- `application.identifier` — 唯一标识，全小写，对应 addons/ 下的目录名
- `application.module_type` — 1=内置应用，2=第三方应用
- `servers` — 依赖的微服务列表，安装时自动检测并安装
- `permissions` — 权限定义（2级），同时渲染为后台左侧菜单

## 应用主类 `site.php` ★

必须继承 `App\Utils\WeModule` 基类。

```php
namespace Addons\your_app;
use App\Utils\WeModule;
use Illuminate\Http\Request;

class site extends WeModule {
    function __construct(){
        // 初始化：加载 vendor/autoload.php、定义常量等
    }

    // 重写后台路由（可选）
    public function ConsoleRequest(Request $request, $controller='index', $method=''){
        return "[Console]Hello World.";
    }

    // 重写客户端路由（可选）
    public function AppRequest(Request $request, $controller='index', $method=''){
        return "[App]Hello World.";
    }

    // 重写 API 路由（可选）
    public function ApiRequest(Request $request, $controller='index', $method=''){
        return "[Api]Hello World.";
    }

    // 支付结果回调（必须）
    public function payResult($params){
        if ('success' == $params['result'] && 'notify' == $params['from']) {
            // 异步通知 — 处理支付成功的业务逻辑
        }
        if ('return' == $params['from']) {
            // 同步通知 — 页面跳转
        }
    }

    // 退款结果回调（必须）
    public function refundResult($params){
        // 处理退款订单
        return true;
    }
}
```

### WeModule 基类公共方法

| 方法 | 说明 |
|------|------|
| `createApiUrl($route, $query)` | 生成 API 接口 URL |
| `createAppUrl($route, $query, $noredirect)` | 生成客户端 URL |
| `createWebUrl($do, $query, $full)` | 生成管理端 URL |
| `payResult($params)` | 支付结果回调 |
| `refundResult($params)` | 退款结果回调 |
| `ConsoleRequest($request, $controller, $method)` | 重写后台路由 |
| `AppRequest($request, $controller, $method)` | 重写客户端路由 |
| `ApiRequest($request, $controller, $method)` | 重写 API 路由 |

## 模块路由

### 默认路由规则

| 端口 | URL 模式 | 控制器位置 |
|------|---------|-----------|
| API | `/api/m/{module}/{controller?}/{method?}` | `app/Controllers/api/` |
| 客户端 | `/app/m/{module}/{controller?}/{method?}` | `app/Controllers/app/` |
| 管理端 | `/console/m/{module}/{controller?}/{method?}` | `app/Controllers/web/` |

默认控制器: `index` (IndexController)，默认方法: `main`

### 路由 Fallback 机制
如果对应控制器文件不存在，系统会依次尝试：
1. 模块主类的 `doWeb{Controller}()` 方法（管理端）
2. 模块主类的 `doMobile{Controller}()` 方法（客户端）
3. 模块主类的 `doApi{Controller}()` 方法（API）
4. 最终 fallback 方法

### 自定义路由 `custom_routes.php`
```php
// 在模块根目录创建 custom_routes.php
// 编写规范与 Laravel routes 一致
Route::get('/custom/path', 'CustomController@method');
```

## 控制器开发规范

```php
namespace Addons\my_app\app\Controllers\web;
use App\Http\Controllers\Controller;

class IndexController extends Controller {
    // $this->moduleSite — 指向应用主类实例

    public function main(){
        // 返回视图
        return $this->moduleView('web/index', ['title' => 'my-page']);
        // 渲染 addons/my_app/views/web/index.blade.php
    }

    public function save(){
        // 统一响应
        return $this->message('保存成功', wurl('m/my_app/index'), 'success');
    }
}
```

## 视图系统

### 视图文件
- 位置: `addons/{module}/views/{platform}/{name}.blade.php`
- 必须使用 Blade 模板引擎

### 返回视图
```php
// 使用基类控制器的 moduleView() 方法
return $this->moduleView('web/index', $data);
// → addons/my_app/views/web/index.blade.php
```

### 引入模块子视图
```blade
@moduleView('my_app:web.header')
@moduleView('my_app:header')       {{-- 后台请求时可缺省通道 --}}
@moduleView('header')              {{-- 本模块内引用 --}}
```

## 数据库操作（三种方式）

### 1. Eloquent ORM（推荐）
```php
use Addons\huiyun\app\models\SwaMallSellerModel;
$seller = SwaMallSellerModel::query()->with('stores')->find($id);
```

### 2. 查询构建器 (DB)
```php
use Illuminate\Support\Facades\DB;
$sellers = DB::table('swa_mall_seller')->where('status', 1)->get();
```

### 3. 辅助函数 (pdo_*)
```php
$user = pdo_get('users', ['id' => 1]);
$users = pdo_getall('users', ['status' => 1], ['id', 'name'], 'id');
pdo_update('users', ['name' => 'Jane'], ['id' => 1]);
$id = pdo_insert('users', ['name' => 'John']);
pdo_delete('users', ['id' => 1]);
```

## 安装、升级、卸载脚本

- 安装/升级脚本先于数据库迁移执行（用于环境检测、权限检测）
- 可通过 `defined('MODULE_INSTALL')` / `defined('MODULE_UPGRADE')` 判断操作类型
- 卸载脚本必须手动删除应用创建的数据表和数据（框架不会自动回滚迁移）

## 资源文件

- 存放在 `addons/{module}/public/` 目录
- 安装时自动在 `public/addons/{module}` 创建软链接
- 生成 URL: `app_asset("icon.jpg", "your_app")` → `https://your-domain.com/addons/your_app/icon.jpg`
- 生成路径: `app_assetPath("icon.jpg", "your_app")` → `/your-root/qingframe/addons/your_app/public/icon.jpg`

## 框架自带前端资源

可直接引用（避免重复引入）:
- **Tailwind CSS**: `/static/tailwind/tailwind3.4.17.js`
- **Layui**: `/static/layui/css/layui.css`
- **Bootstrap**: `/static/bootstrap/css/bootstrap.min.css`
- **jQuery**: `/static/js/jquery-1.11.1.min.js`
- **require.js**: `/static/js/require.js`
- **Font-Awesome**: `/static/css/font-awesome.min.css`
- **core.jquery.js**: `/static/js/core.jquery.js` (框架核心 JS)

## 当前已安装模块

| 标识 | 名称 | 版本 | 说明 |
|------|------|------|------|
| `whotalk` | Whotalk即时通讯 | 3.4.0 | SaaS-IM即时通讯系统 (V2架构迁移版) |
| `swa_exam` | 考试系统 | - | 在线考试模块（迁移中） |
