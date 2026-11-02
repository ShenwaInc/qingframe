# 问题记录 · [QC-007] T4 结论落地

> 每个问题一节，编号递增（P-01、P-02…）。

## P-01 迁移首跑 bridged=0：框架 PDO assoc fetch（已解决）

- **现象**：迁移 000003 首跑输出 bridged: 0，12 条存量无一桥接且无报错。
- **原因**：框架 PDO 选项设为 FETCH_ASSOC（微擎风格），查询构建器结果元素是关联数组而非
  stdClass；迁移里 `$u->phone` 属性访问触发 notice（首次被静默），phone 得空值 → 12 行全部
  continue。调试脚本（`$u->phone` 直接报 non-object）证实。
- **解决**：迁移改数组访问 `($u['phone'] ?? $u->phone ?? '')` 兼容两种 fetch；rollback 后重跑
  bridged 12/12。
- **影响/遗留**：qingcloud 后续写迁移/查询构建器遍历时注意元素是数组不是对象（Eloquent 模型不受影响）。

## P-02 Laravel 6 无全局 str_random()（已解决）

- **现象**：迁移重跑报 `Call to undefined function str_random()`。
- **原因**：str_random 等 Laravel 5 全局助手在 6.0 移除（除非装 laravel/helpers，框架未装）。
- **解决**：迁移与 AccountController::makeToken 改用 `\Illuminate\Support\Str::random(16)`。
- **影响/遗留**：后续开发禁用 str_random/str_slug 等旧助手（array_get 之类同理）。
