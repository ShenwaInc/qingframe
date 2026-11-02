# 示例应用：留言板反馈（feedback）

本目录包含一个**经过实机验证、可正常运行**的完整轻如云应用模块，作为开发参考范例。

> 注意：受技能包「两级目录结构」限制，本目录所有文件拍平存放，文件名以 `-` 连接原始路径。
> 例如 `app-Controllers-web-IndexController.php` 对应应用内的 `app/Controllers/web/IndexController.php`。

## 功能闭环

```
前台提交留言 → 后台查看/审核/回复/删除 → 前台查看留言与管理员回复
```

## 文件与原始目录映射表

| 本目录文件 | 应用内原始路径 | 说明 |
| --- | --- | --- |
| `manifest.json` | `manifest.json` | 描述文件（含权限清单） |
| `site.php` | `site.php` | 应用主类（继承 `App\Utils\WeModule`） |
| `install.php` | `install.php` | 安装脚本 |
| `uninstall.php` | `uninstall.php` | 卸载脚本（`Schema::dropIfExists` 删表） |
| `app-Models-FeedbackMessage.php` | `app/Models/FeedbackMessage.php` | Eloquent 模型（`$fillable` + `$casts`） |
| `app-Services-FeedbackService.php` | `app/Services/FeedbackService.php` | 业务服务类（`final class` + `static`） |
| `app-Controllers-web-IndexController.php` | `app/Controllers/web/IndexController.php` | 后台控制器（列表/详情/回复/删除） |
| `app-Controllers-app-MessageController.php` | `app/Controllers/app/MessageController.php` | 前台控制器（提交/我的留言） |
| `database-migrations-create_feedback_message_table.php` | `database/migrations/2026_10_09_000001_create_feedback_message_table.php` | 迁移文件（幂等建表/删表） |
| `views-layout-main.blade.php` | `views/layout/main.blade.php` | 后台公共布局（Tailwind） |
| `views-web-index.blade.php` | `views/web/index.blade.php` | 后台留言列表（含前台入口三按钮） |
| `views-web-detail.blade.php` | `views/web/detail.blade.php` | 后台留言详情/回复 |
| `views-app-form.blade.php` | `views/app/form.blade.php` | 前台提交表单 |
| `views-app-list.blade.php` | `views/app/list.blade.php` | 前台我的留言列表 |
| `public-icon.png` | `public/icon.png` | 应用图标 |

## 如何复用到你的项目

1. 按上表在 `addons/你的标识/` 下还原目录结构（文件名去掉路径前缀）。
2. 修改 `manifest.json` 中的 `identifier`、`name`、`author` 等字段。
3. 全局替换命名空间 `Addons\feedback` → `Addons\你的标识`（含 site.php、控制器、模型、服务类）。
4. 运行迁移：`php artisan migrate --path=addons/你的标识/database/migrations --force`
5. 安装模块：`php artisan module:manage install --module=你的标识`

## 本示例体现的关键规范

| 规范 | 体现位置 |
| --- | --- |
| 默认方法名 `main()`（非 `index()`） | 前台 `MessageController::main()` |
| 后台提供前台入口（直达+复制链接+二维码） | `views-web-index.blade.php` |
| 复制/二维码用完整域名 URL | `murl('m/feedback/message', [], true, true)` |
| 二维码不变形 | `shrink-0 object-contain` |
| 静态服务类 `final class` + `static` 方法 | `app-Services-FeedbackService.php` |
| 模型 `$fillable` + `$casts` | `app-Models-FeedbackMessage.php` |
| 幂等迁移 | `database-migrations-create_feedback_message_table.php` |
| 卸载脚本 `Schema::dropIfExists` | `uninstall.php` |
