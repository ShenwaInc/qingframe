# PROBLEMS — QC-038

> 过程问题、原因分析、解决方式。最新在最上。

## P1：本地库迁移记录表名与预期不符（已解决）

- **现象**：查 `migrations` 表报 1146 不存在，一度误判"从未执行过任何迁移"。
- **原因**：框架对迁移记录表也施加 `ims_` 表前缀，实际表名 `ims_migrations`
  （config/database.php 仅配 `'migrations' => 'migrations'`，前缀由连接层拼接）。
- **解决**：以 `ims_migrations` 实查——记录齐整至 MT-06（125 条），待执行即合并带入的
  12 个新迁移；`SHOW TABLES LIKE '%migration%'` 先探表再下结论。

## P2：MySQL 5.x 临时表同语句二次引用报 1137（已解决）

- **现象**：`CREATE TEMPORARY TABLE` 后在 UNION 多分支引用同一临时表 →
  `Can't reopen table: 'tmp_app'`。
- **原因**：容器内 MySQL 版本对临时表的同语句重开限制。
- **解决**：改用真实暂存表 `z_tmp_*`（用后 DROP），清理 SQL 落任务目录存档
  （cleanup.sql / cleanup2.sql）。

## P3：长 SQL 嵌套引号在 docker exec sh -c 下断裂（已解决）

- **现象**：超长 `-e "..."` 语句报 `unexpected EOF while looking for matching "`。
- **解决**：SQL 写文件 + `docker exec -i ... sh -c "mysql ..." < file` 管道执行；
  注意宿主侧 `<` 重定向用绝对路径（/d/...），cwd 易漂移。

## P4：表键名与假设不符三连（已解决，实勘习惯再确认）

- cloud_users 主键是 `user_id` 不是 id；cloud_work_log/work_report 的工单外键叫
  `order_id`（P-87"键名漂移"同族）；cloud_goods 无归属列（user/developer），测试商品
  只能按 id 段（72~92）+ created_at 窗口双重指纹圈定；cloud_goods_sku 键为 goods_id。
- **教训**：清理/盘点前先 SHOW COLUMNS 实勘，勿按惯例假设键名。

## P5：ModuleService::upgrade 过程出现 PHP Warning（备案，不修）

- **现象**：升级过程 `ModuleService.php on line 300` 三次 `Invalid argument supplied
  for foreach()`，最终返回 bool(true)。
- **分析**：框架云端组件分支对空 `unserialize($component['online'])` 迭代，
  无云端组件数据时的既有噪音（框架本体代码，超出本仓库授权范围）。
- **处置**：升级结果已多路实勘验证（版本号/新表/新列），警告不影响结论；登记备忘。

## P6：QC-021 时期遗留测试数据未按规清理（已补清）

- **现象**：号段指纹清理后仍有 8 用户（226~290 段）+ 6 笔待支付订单残留。
- **原因**：QC-021（10-20/21）联调用过非脚本号段（130~136/159 手工手机号），当时的
  收口未做数据清理（MT-07 备案的"每轮清"在 QC-021 未执行）。
- **解决**：补窗口指纹（created_at 2026-10-20~23）第二轮清理。
- **教训**：api-verify 脚本号段（137/138/139）只覆盖脚本自注册用户，**手工联调数据
  要按时间窗口指纹兜底**；每轮收口必须清数据，欠账会在下轮盘点时暴露。
