# 数据库字典与命名/迁移/ORM 规范

> 表名中 `pre_` 表示统一表前缀，可通过 `.env` 自定义，默认 `qing_`。开发新表时请遵循命名规范并使用迁移文件。

## 1. 命名规范

- **表命名**：除系统前缀外，同一业务/应用的表用统一开头，强制小写。如应用表 `cloud_application`、版本表 `cloud_application_version`。
- **字段命名**：简洁小写英文。外部关联字段用「关联表名+id」，如关联 `cloud_application` 主键用 `application_id` 或 `appid`，**不能**缩略为 `aid`。
- **类/方法命名**：符合 PSR-4，多词用驼峰。
- **模型命名**：单数形式（`User` 而非 `Users`）；控制器以 `Controller` 结尾；服务类以 `Service` 结尾。

## 2. 数据库规范

- 每个表**必须**建对应 Eloquent 模型，定义差异化属性、字段格式转换（`$casts`）、可批量填充字段（`$fillable`）、关联关系。
- 每个表**必须**建迁移文件，包含建表与卸载逻辑，遵循幂等原则。
- 数据表前缀：应用新增表用 `pre_yourapp_xxx`，系统大多自动补全前缀。

## 3. 核心系统表速查

| 表名 | 用途 |
| --- | --- |
| `pre_users` | 系统用户表（`uid` 主键，含 `owner_uid`、`groupid`、`openid` 等） |
| `pre_users_profile` | 用户资料表（真实姓名、昵称、手机、邮箱等） |
| `pre_users_group` | 用户组表（权限套餐与资源限制） |
| `pre_uni_account` | 统一账号表（`uniacid` 主键） |
| `pre_uni_account_users` | 账号-用户关联（`uniacid` + `uid` + `role`） |
| `pre_uni_account_modules` | 账号-模块关联（启用状态、配置、排序） |
| `pre_uni_settings` | 账号设置（OAuth、支付、通知、积分等） |
| `pre_account` | 账号关联表（公众号/小程序等，`acid` 主键） |
| `pre_account_wechats` | 微信公众号配置表 |
| `pre_modules` | 模块管理表（`name` 唯一标识、版本、权限等） |
| `pre_mc_members` | 会员中心会员表（`uid` 主键，积分 credit1~credit6） |
| `pre_mc_groups` | 会员组表 |
| `pre_mc_mapping_fans` | 会员粉丝映射表（`openid` 唯一） |
| `pre_mc_credits_record` | 会员积分记录表 |
| `pre_core_attachment` | 核心附件表（文件管理中心） |
| `pre_core_paylog` | 支付日志表（`plid` 主键、`tid` 订单号、`fee` 金额） |
| `pre_core_cache` / `pre_core_settings` | 缓存 / 全局设置（键值对） |
| `pre_microserver` | 微服务表（`identity`、`name`、`version`、`entrance` 等） |
| `pre_microserver_data` | 微服务配置数据（`uniacid` + `name` 键值） |
| `pre_system_logs` | 系统操作日志 |
| `pre_jobs` / `pre_failed_jobs` | Laravel 队列表 / 失败任务表 |
| `pre_cache` | Laravel 数据库缓存驱动表 |
| `pre_sessions` | 用户会话表 |

## 4. 迁移文件规范

```bash
php artisan make:migration create_yourapp_users_table --path=addons/yourapp/database/migrations
```

```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateYourappUsersTable extends Migration {
    public function up() {
        if (!Schema::hasTable('yourapp_users')) {
            Schema::create('yourapp_users', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->integer('uniacid')->unsigned();
                $table->integer('uid')->unsigned();
                $table->string('username');
                $table->timestamps();
            });
        }
    }

    public function down() {
        Schema::dropIfExists('yourapp_users');
    }
}
```

- 多个表可写在同一个迁移文件中（按依赖顺序）。
- 所有字段必须用 `Blueprint` 支持的类型，禁止写原生 SQL 定义字段。
- 卸载脚本中手动 `Schema::dropIfExists()`，禁止命令行回滚。
- **种子数据写在迁移 `up()` 里**：表的初始化/种子数据（如广告位、默认分组）在 `Schema::create()` 之后直接 `DB::table(...)->insert()`。**不要**写在安装脚本里——安装/升级脚本先于迁移执行，此时表尚未创建，插入会报 `SQLSTATE[42S02] 表不存在`。

## 5. Eloquent 模型规范

```php
<?php
namespace Addons\your_app\app\Models;

use Illuminate\Database\Eloquent\Model;

class YourModel extends Model {
    protected $table = 'your_table';        // 表名
    protected $primaryKey = 'id';            // 主键
    public $incrementing = true;             // 是否自增
    protected $keyType = 'string';           // 主键类型
    public $timestamps = false;              // 是否自动维护 created_at/updated_at

    protected $fillable = ['uniacid','uid','name','status'];
    // 或 protected $guarded = [];

    protected $casts = [
        'id' => 'integer',
        'status' => 'integer',
        'price' => 'decimal:2',
    ];

    public function stores() {               // 关联关系
        return $this->hasMany(Store::class, 'sellerUid', 'id');
    }
}
```

- 模型仅用于数据表交互和关联定义，**禁止**在模型中写业务逻辑。

## 6. 数据库操作三种方式

1. **Eloquent 模型（ORM）**：`YourModel::query()->find($id)`、`->get()`、`->save()`、`::create()`、`->delete()`。
2. **查询构建器（DB 类）**：`DB::table('table')->where(...)->first()/get()/update()/insert()/delete()`。
3. **辅助函数（pdo_*）**：见 [helpers.md](helpers.md)，无需引用，用 `tablename()` 封装表名。

> 优先使用模型（ORM），符合规范且可维护性强；辅助函数适合快速脚本式操作。
