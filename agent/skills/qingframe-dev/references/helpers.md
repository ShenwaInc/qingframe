# 辅助函数、统一响应、缓存与内置服务调用

> 轻如云系统基于 Laravel，除 Laravel 自带辅助函数外，框架在 `app/Helpers/core.php` 中封装了大量辅助函数。开发时请尽量复用，避免重复定义。

## 1. 统一响应

### API 响应结构

```json
{
  "code": 0,
  "message": "操作成功",
  "redirect": "",
  "type": "success",
  "data": []
}
```

| 参数 | 类型 | 说明 |
| --- | --- | --- |
| `code` | Integer | 状态码，一般 0 或 200 |
| `message` | String | 返回说明，默认 `OK` |
| `redirect` | String | 跳转 URL |
| `type` | String | `success` / `error` / `redirect` / `login` |
| `data` | Object | 返回数据（非必须） |

### 抛出响应

```php
// 控制器内（继承 App\Http\Controllers\Controller）
return $this->message('操作成功', wurl('server'), 'success');
return $this->message($settings, "", 'success');
return $this->message("保存失败，请重试", "", 'error');

// 后台任意位置（辅助函数）
message("保存成功！", referer(), "success");
message("保存失败，请重试");
message(["debug"=>1, "done"=>"yes"], "", "success");

// 前台控制器
\App\Helpers\message($message, $redirect, $type);

// 非控制器位置
abort(403);   // 或 throw new \Exception(...)
```

`message($message, $redirect='', $type='error')`：`$message` 可为提醒字符串或数据（数组/对象）；`$type` 常见值 `success`/`error`/`redirect`。

## 2. 核心辅助函数速查

### 调用服务

```php
serv('ucenter')->getUser($uid);          // 自动引用并初始化微服务
serv('ucenter', 1)->foo();               // 第二个参数为平台 ID
$ucenter = serv("ucenter"); $ucenter->foo();  // 赋值到变量
```

### URL 生成

```php
wurl('m/your_app/index', ['text'=>'Welcome']);          // 控制台 URL → /console/m/your_app/index?text=Welcome
murl('m/your_app/index', ['text'=>'Welcome']);          // 客户端 URL → /app/m/...?text=Welcome&i=1
murl('m/your_app/index', ['t'=>'w'], false, true);      // 含域名 + 微信后缀
assets('css/style.css');                                 // 资源 URL
tomedia('uploads/image.jpg');                            // 媒体文件 URL
globalMedia('uploads/global/image.jpg');                 // 全局媒体 URL
res_path('images/logo.png');                             // 资源文件绝对路径
app_asset('icon.jpg', 'your_app');                       // 应用资源 URL
app_assetPath('icon.jpg', 'your_app');                   // 应用资源绝对路径
referer();                                               // 来源页 URL
```

### 请求与表单

```php
post_var(['name','email','phone']);            // 从 request()->all() 提取字段
checksubmit();                                 // 检查表单是否已提交（默认 _token）
```

### 数据与字符串

```php
error(1, "操作失败");                          // → ['errno'=>1,'message'=>'操作失败']
is_error($data);                               // 判断是否为 error 格式
strexists($url, 'http://');                    // 判断是否含子串
array_elements(['name','email'], $data, 'N/A'); // 提取键
random(10); random(6, true);                   // 随机字符串 / 数字
session_exit("完成");                          // 保存会话并退出
script_run(['drive'=>'php','content'=>'script.php']);  // 运行脚本（php/sql/shell）
```

### 缓存

```php
Cache::get('key'); Cache::get('key','default');
Cache::has('key');
Cache::put('key','value'); Cache::put('key','value',3600);
Cache::forget('key'); Cache::flush();
CacheService::flush();                          // 重建缓存
CacheService::system_key('key');                // 站点缓存 KEY
CacheService::system_key('key', 1);             // 平台缓存 KEY（第二个参数 uniacid）
```

> 系统缓存 KEY 必须用 `CacheService::system_key()` 生成，区分站点缓存、平台缓存、模块缓存，避免多开平台 KEY 冲突。

## 3. 数据库辅助函数（pdo_*）

> 与微擎/微擎 2.x 的 `pdo_*` 系列一致，开发时可直接使用。表名需用 `tablename()` 封装。

```php
tablename('users');                                  // → `prefix_users`

pdo_get('users', ['id'=>1]);                         // 查单条
pdo_getall('users', ['status'=>1], ['id','name'], 'id', ['id','desc'], [0,10]); // 查多条
pdo_fetch("SELECT * FROM ".tablename('users')." WHERE id=?", [1]);   // SQL 单条
pdo_fetchall("SELECT * FROM ".tablename('users')." WHERE status=?", [1], 'id'); // SQL 多条
pdo_fetchcolumn("SELECT COUNT(*) FROM ".tablename('users'));  // 取单列
pdo_getcount('users', ['status'=>1]);                // 统计
pdo_getcolumn('users', ['id'=>1], 'name');           // 取字段值
pdo_insert('users', ['name'=>'John']);               // 插入（返回 ID）
pdo_insertgetid('users', $data);                     // 插入并返回 ID
pdo_insertid();                                      // 最后插入 ID
pdo_update('users', ['name'=>'Jane'], ['id'=>1]);    // 更新
pdo_delete('users', ['id'=>1]);                      // 删除
pdo_truncate('users');                               // 清空表
pdo_tableexists('users');                            // 表是否存在
pdo_fieldexists('users', 'email');                   // 字段是否存在
pdo_indexexists('users', 'idx_email');               // 索引是否存在
pdo_run("ALTER TABLE ...");                          // 执行 SQL（无返回）
pdo_query("CREATE TABLE ...");                       // 执行 SQL（自动替换表前缀/引擎）
```

## 4. 内置服务调用

### 用户服务（ucenter）

```php
serv('ucenter')->register($username, $password, $profile);   // 注册（须监听注销事件）
serv('ucenter')->cancellation($uid);                          // 注销
serv('ucenter')->UpdateCredit($uid, 'credit2', 1000.00, ['remark'=>'备注']); // 积分/余额变动（最多6币种）
serv('ucenter')->ResetPassword(10086, '123456aaaa', random(8)); // 改密码
serv('ucenter')->CheckUni($value, $field);                    // 唯一性检测（返回 UID）
serv('ucenter')->UpdateInfo($uid, $profile);                  // 更新资料（不含积分）
serv('ucenter')->sendEmailCode($to, $code, $name);            // 邮件验证码
serv('ucenter')->getUser($uid);                               // 获取用户
serv('ucenter')->getUsers($condition, $page);                 // 获取多用户（返回 list($users,$total,$pager)）
serv('ucenter')->avatar($uid);                                // 获取头像
serv('ucenter')->tpl_form_user('user_id', $uid, $options);    // 后台用户选择器 HTML
```

对外开放接口：`/api/server/ucenter/register`、`/login`、`/code`（均 POST，需传平台 `i`）。

### 支付服务（payment）

```php
serv('payment')->orderBuild($params, $module);       // 生成系统订单（$module 微服务加 server: 前缀）
serv('payment')->cashier($params, $moduleName);      // 统一收银台（H5，返回视图响应对象）
serv('payment')->WechatCreate($params, $config);     // 微信 JS-SDK 下单
serv('payment')->WechatH5($params, $config);         // 微信 H5 下单
serv('payment')->WechatApp($params, $config);        // 微信 APP 下单
serv('payment')->AliPayCreate($orderInfo, $config);  // 支付宝网页下单
serv('payment')->AlipayApp($params, $config);        // 支付宝 APP 下单
```

订单参数：`tid`（内部订单号）、`amount`/`total_amount`（金额）、`subject`/`tag`（描述）、`openid`、`uniontid`（外部订单号）。

### 存储服务（storage）

```php
serv('storage', $uniacid)->putFile($name);     // 保存上传文件（自动判断本地/云存储）
serv('storage')->saveFile($name);              // 保存到本地
serv('storage')->removeFile($file['path']);    // 删除文件
// 返回 ['path'=>'存储路径名','url'=>'完整URL']
```

图片/文件选择器（视图内）：
```html
{!! serv('storage')->tpl_form_image($name, $value, $options); !!}
{!! serv('storage', $uniacid)->tpl_form_file($name, $value, $options); !!}
```

### 短信服务（sms）

```php
serv('sms')->getTemplateList();
serv('sms')->sendSms($phoneNumbers, $templateId, $templateParamValues);
serv('sms')->sendVerifyCode($phoneNumber);
serv('sms')->checkVerifyCode($phoneNumber, $verifyCode);
```

### 推送服务（unipush）

```php
serv('unipush')->uniPush($client_id, $payload, $config);      // uniPush
serv('unipush')->jPush($toUser, $payload, $config, $userType); // 极光推送
```

### 单点登录（sso）

```php
serv('sso')->getCode();         // 平台级 code
serv('sso')->getMasterCode();   // 全局 code
// 拼接第三方入口：$url = "https://xxx/sso.php?i=1&code=" . $code; return redirect($url);
```

### WebSocket 信令（websocket）

```php
$socket = serv('websocket');
$userSign = $socket->getKey($_W['uid']);
$server = $socket->settings['server'] ?? 'wss://...';
$socket->Send("消息", ["toUserSign1", "toUserSign2"], $myUserSign);
```

## 5. 缓存机制说明

- 安装向导用文件缓存驱动，安装完成后用数据库缓存驱动。
- 用 `Cache` 门面处理缓存即可。
- 自定义缓存 key 无限制，但需避免不同平台/模块同 key 冲突。
