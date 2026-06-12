# 辅助函数与工具类参考

## 核心辅助函数 (`app/Helpers/core.php`)

由 `composer.json` 的 `autoload.files` 自动加载，在所有代码中可直接调用。

### 微服务调用

#### `serv(...$params)`
调用微服务的内置方法，自动引用并初始化微服务。★
```php
serv("ucenter")->getUser($uid);
serv("ucenter", $uniacid)->register($username, $password, $profile);
serv("payment")->cashier($params, $moduleName);
serv("storage")->putFile($name);
serv("sms")->sendVerifyCode($phoneNumber);
```

### 错误与响应

#### `error($errno, $message)`
返回统一格式的报错信息
```php
return error(1, "操作失败");
// 返回: array('errno' => 1, 'message' => '操作失败')
```

#### `is_error($data)`
判断数据是否为 error() 返回的错误格式
```php
$result = serv("ucenter")->register(...);
if (is_error($result)) {
    // 处理错误
}
```

#### `message($message, $redirect, $type)`
在任意位置抛出响应，自动根据请求方式（AJAX/API/普通）返回不同格式
```php
message("保存成功！", referer(), "success");
message("保存失败，请重试");  // type 默认 'error'
message(['debug' => 1], "", "success");
```

### URL 生成

#### `wurl($path, $params, $contain_domain)`
获取控制台（管理后台）URL
```php
wurl('m/your_app/index', ['text' => 'Welcome']);
// → /console/m/your_app/index?text=Welcome
wurl('m/your_app/index', ['text' => 'Welcome'], true);
// → https://yourdomain.com/console/m/your_app/index?text=Welcome
```

#### `murl($segment, $params, $noredirect, $addhost)`
获取客户端 URL
```php
murl('m/your_app/index', ['text' => 'Welcome']);
// → /app/m/your_app/index?text=Welcome&i=1

murl('m/your_app/index', ['text' => 'Welcome'], false, true);
// → https://yourdomain.com/app/m/your_app/index?text=Welcome&i=1&wxref=mp.weixin.qq.com#wechat_redirect
```

#### `referer()`
获取并验证来源页面 URL
```php
message("保存成功！", referer(), "success");
```

### 资源与媒体

#### `assets($path, $secure)`
获取资源文件的 URL 路径
```php
$cssUrl = assets('css/style.css');
$imageUrl = assets('images/logo.png', true);
```

#### `tomedia($src, $local_path, $is_cahce)`
将媒体文件路径转换为可访问的 URL
```php
$imageUrl = tomedia('uploads/image.jpg');
```

#### `globalMedia($src)`
获取全局媒体文件的 URL
```php
$globalImageUrl = globalMedia('uploads/global/image.jpg');
```

#### `res_path($path)`
获取资源文件目录绝对路径
```php
$resourcePath = res_path('images/logo.png');
```

#### `app_asset($path, $name)`
生成应用模块资源文件 URL ★
```php
app_asset("icon.jpg", "your_app");
// → https://your-domain.com/addons/your_app/icon.jpg
```

#### `app_assetPath($path, $name)`
生成应用模块资源文件绝对路径
```php
app_assetPath("icon.jpg", "your_app");
// → /your-root/qingframe/addons/your_app/public/icon.jpg
```

### 请求处理

#### `post_var($keys, $params)`
从请求数据中提取指定键值
```php
$data = post_var(['name', 'email', 'phone']);
// 从 request()->all() 中提取三个字段
```

#### `checksubmit($var)`
检查表单是否已提交（默认检查 `_token` 字段）
```php
if (checksubmit()) {
    // 处理表单提交
}
```

### 字符串与数组

#### `strexists($string, $find)`
检查字符串是否包含指定子串
```php
if (strexists($url, 'http://')) { ... }
```

#### `array_elements($keys, $src, $default)`
从源数组中提取指定键的元素
```php
$result = array_elements(['name', 'email'], $data, 'N/A');
```

#### `random($len, $is_number)`
生成随机字符串或数字
```php
$str = random(10);      // 10位随机字符串
$num = random(6, true); // 6位随机数字
```

#### `e($str)`
HTML 实体编码（Laravel 辅助函数，防 XSS）

### 调试与会话

#### `debugInfo()`
获取调试信息（仅在调试模式下返回）
```php
$debug = debugInfo();
```

#### `session_exit($print)`
保存会话并退出脚本
```php
session_exit("操作完成");
```

### 脚本执行

#### `script_run($params, $basedir)`
运行脚本，支持 php、phpscript、sql、shell、shellscript
```php
script_run(['drive' => 'php', 'content' => 'script.php']);
script_run(['drive' => 'sql', 'content' => 'SELECT * FROM users']);
```

---

## 缓存辅助函数

全部基于 Laravel Cache 门面封装。

```php
cache_read($key, $default)        // 读取缓存
cache_write($key, $data, $expire) // 写入缓存（$expire 为 null 表示永久）
cache_set($key, $data, $expire)   // cache_write() 别名
cache_load($key, $unserialize, $default) // 加载缓存（支持反序列化）
cache_delete($key)                // 删除缓存
```

---

## 数据库辅助函数 (pdo_*)

基于 Laravel Query Builder 封装的便捷函数，与微擎框架的数据库函数签名兼容。

### 查询

```php
// 单条查询
pdo_get($tablename, $condition, $fields)
pdo_get('users', ['id' => 1]);
pdo_get('users', ['id' => 1], ['name', 'email']);

// 多条查询
pdo_getall($tablename, $condition, $fields, $keyfield, $orderBy, $limit)
pdo_getall('users', ['status' => 1], ['id', 'name'], 'id', ['id', 'desc'], [0, 10]);

// 原生 SQL 查询
pdo_fetch($sql, $params)          // 单条
pdo_fetchall($sql, $params, $keyfield) // 多条
pdo_fetchcolumn($sql, $params, $column) // 单列值

// 统计与字段
pdo_getcount($tablename, $condition) // 计数
pdo_count($tablename, $condition)    // 同 getcount（兼容）
pdo_getcolumn($tablename, $condition, $field) // 获取单字段值
```

### 写入

```php
// 插入
$id = pdo_insert('users', ['name' => 'John', 'email' => 'john@example.com']);
$id = pdo_insertgetid('users', $data);

// 更新
$affected = pdo_update('users', ['name' => 'Jane'], ['id' => 1]);

// 删除
$affected = pdo_delete('users', ['id' => 1]);
```

### DDL 操作

```php
pdo_run($sql)               // 执行 SQL（不返回结果）
pdo_query($sql, $params)    // 执行 SQL（支持表前缀替换）
pdo_truncate($tablename)    // 清空表
pdo_tableexists($tablename) // 检测表是否存在
pdo_fieldexists($tablename, $fieldname)   // 检测字段是否存在
pdo_indexexists($tablename, $indexname)   // 检测索引是否存在
```

### 工具

```php
tablename($table)  // 获取带前缀的表名 → `qing_users`
pdo_insertid()     // 获取最后插入的自增 ID
```

---

## 全局变量

通过 `App` 中间件初始化：

```php
$_W       // 全局环境变量数组
$_W['uniacid']      // 当前平台/租户 ID
$_W['uid']          // 当前用户 ID
$_W['siteroot']     // 站点根 URL
$_W['isajax']       // 是否 AJAX 请求
$_W['isapi']        // 是否 API 请求
$_W['attachurl']    // 附件 URL 前缀
$_W['member']       // 当前会员信息
$_W['openid']       // 微信 OpenID

$_GPC     // 请求参数 (GET + POST + COOKIE 合并)
```

---

## 工具类 (`app/Utils/`)

| 类 | 说明 |
|----|------|
| `WeModule` | 应用模块基类 ★ |
| `WeAccount` | 微信账户相关 |
| `Agent` | 用户代理解析 |
| `Code` | 验证码生成/验证 |
| `Image` | 图片处理 |
| `QuickModule` | 快速模块操作 |
| `Random` | 随机数生成 |
