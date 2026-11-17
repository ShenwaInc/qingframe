# qingcloud 任务总索引

> 每次任务新建/状态变更时同步更新本表。状态：待开始 / 进行中 / 已完成 / 已搁置 / 已取消。
> **实时任务计划见 [ROADMAP.md](ROADMAP.md)**（菜单功能对照 + T1-T13 任务队列，随任务状态联动更新）。

| ID | 任务标题 | 状态 | 创建日期 | 完成日期 | 任务目录 |
| --- | --- | --- | --- | --- | --- |
| QC-001 | 修复 `public/addons/qingcloud` 失效软链接 | 已完成 | 2026-09-14 | 2026-09-14 | [archive/2026-09/2026-09-14-fix-public-addon-symlink](archive/2026-09/2026-09-14-fix-public-addon-symlink/TASK.md) |
| QC-002 | 进度差距分析：静态模板/需求/计划三方对照，判定剩余开发流程 | 已完成 | 2026-09-14 | 2026-09-14 | [archive/2026-09/2026-09-14-gap-analysis-dev-roadmap](archive/2026-09/2026-09-14-gap-analysis-dev-roadmap/TASK.md) |
| QC-003 | 菜单逐项功能核验 + 建立实时任务计划（ROADMAP） | 已完成 | 2026-09-14 | 2026-09-14 | [archive/2026-09/2026-09-14-menu-analysis-roadmap](archive/2026-09/2026-09-14-menu-analysis-roadmap/TASK.md) |
| QC-004 | 修复 5 个 404 菜单（ROADMAP T1） | 已完成 | 2026-09-14 | 2026-09-14 | [archive/2026-09/2026-09-14-fix-404-menus](archive/2026-09/2026-09-14-fix-404-menus/TASK.md) |

| QC-005 | 本地 Docker 基线验证：api-verify 重跑 + 31 菜单走查（ROADMAP T2） | 已完成 | 2026-09-14 | 2026-09-14 | [archive/2026-09/2026-09-14-docker-baseline-verify](archive/2026-09/2026-09-14-docker-baseline-verify/TASK.md) |

| QC-006 | 设计决策纪要：订单口径/授权码/用户体系/swa_mall（ROADMAP T3） | 已完成 | 2026-09-16 | 2026-09-16 | [archive/2026-09/2026-09-16-design-decisions](archive/2026-09/2026-09-16-design-decisions/TASK.md) |

| QC-007 | T3 结论落地：授权码预生成激活 + 用户体系桥接 ucenter + mall_goods_id 修复（ROADMAP T4） | 已完成 | 2026-09-16 | 2026-09-16 | [archive/2026-09/2026-09-16-t4-implement-decisions](archive/2026-09/2026-09-16-t4-implement-decisions/TASK.md) |

| QC-008 | 版本发布扫描流水线 + 测试/正式区分 + 卡密并发锁回归（ROADMAP T5） | 已完成 | 2026-09-16 | 2026-09-16 | [archive/2026-09/2026-09-16-t5-release-scan-pipeline](archive/2026-09/2026-09-16-t5-release-scan-pipeline/TASK.md) |

| QC-009 | 支付闭环：cashier 收银台 + payResult/refundResult 回调（ROADMAP T6） | 已完成 | 2026-09-16 | 2026-09-16 | [archive/2026-09/2026-09-16-t6-payment-loop](archive/2026-09/2026-09-16-t6-payment-loop/TASK.md) |

| QC-010 | API 账户查询类 4 端点：我的卡密/SecretKey/增值服务/额度套餐（ROADMAP T7） | 已完成 | 2026-09-16 | 2026-09-16 | [archive/2026-09/2026-09-16-t7-api-account-endpoints](archive/2026-09/2026-09-16-t7-api-account-endpoints/TASK.md) |

| QC-011 | API 开发者财务发票类 9 端点补全（ROADMAP T8） | 已完成 | 2026-09-16 | 2026-09-16 | [archive/2026-09/2026-09-16-t8-api-developer-endpoints](archive/2026-09/2026-09-16-t8-api-developer-endpoints/TASK.md) |

| QC-013 | 管理端需求补齐：购买记录导出 + 事项转结 + 工单动作（ROADMAP T10） | 已完成 | 2026-09-20 | 2026-09-20 | [archive/2026-09/2026-09-20-t10-admin-completion](archive/2026-09/2026-09-20-t10-admin-completion/TASK.md) |

| QC-014 | API 鉴权加固：x-auth-token 校验落地（ROADMAP T11） | 已完成 | 2026-09-20 | 2026-09-20 | [archive/2026-09/2026-09-20-t11-api-auth](archive/2026-09/2026-09-20-t11-api-auth/TASK.md) |

| QC-012 | 商品订阅制三表模型改造（ROADMAP T9） | 已完成 | 2026-09-20 | 2026-09-28 | [archive/2026-09/2026-09-20-t9-goods-spu-sku-plan](archive/2026-09/2026-09-20-t9-goods-spu-sku-plan/TASK.md) |

| QC-015 | 菜单审计任务切片规划与逐片执行（31 切片，ROADMAP T14） | 已完成 | 2026-09-28 | 2026-09-29 | [archive/2026-09/2026-09-28-menu-audit](archive/2026-09/2026-09-28-menu-audit/TASK.md) |

| QC-016 | qingcloud 应用 Docker 内升级：页面无效排查 + 容器内执行 | 已完成 | 2026-09-29 | 2026-09-29 | [archive/2026-09/2026-09-29-docker-module-upgrade](archive/2026-09/2026-09-29-docker-module-upgrade/TASK.md) |

| QC-019 | 多租户（uniacid）审计修复：身份绑定 P0/P1 修复 + 双层口径定案 + phone 唯一索引（MT-01~07 切片） | 已完成（7 切片全毕：MT-01 7cc04f3 基线矩阵/死属性 → MT-02 d254cfc 订单链会话化 → MT-03 f6ad029 横扫 P-158 闭合 → MT-04 23d39d4 API 收紧 P-159/P-162 闭合、api-verify 基线 77 → MT-05 93e80e8 方案A 钉 SITEACID P-160 闭合 → MT-06 4dde909 phone 唯一索引 P-161 闭合、manifest 1.0.9 → MT-07 回归收口 2026-10-12：五套回归 185 PASS/0 FAIL、矩阵终稿、数据卫生清零；P-164 等备案项移交后续） | 2026-10-08 | 2026-10-12 | [archive/2026-10/2026-10-08-multitenant-audit-fix](archive/2026-10/2026-10-08-multitenant-audit-fix/TASK.md) |

| QC-020 | dev-fei 分支合并到 dev-main（MT-01~06 多租户审计成果并入主干） | 已完成 | 2026-10-12 | 2026-10-12 | [archive/2026-10/2026-10-12-merge-devfei-to-devmain](archive/2026-10/2026-10-12-merge-devfei-to-devmain/TASK.md) |

| QC-021 | 门户客户端 API 诉求：支付发起（P0，orderCreate 无 pay_url）+ 账户安全 + 订单口径 + 市场排序 + 平台统计 + S-05 评估（S-01~S-05，来源客户端工作区 QCC-004） | 已完成 | 2026-10-20 | 2026-10-21 | [archive/2026-10/2026-10-20-portal-api-demands](archive/2026-10/2026-10-20-portal-api-demands/TASK.md) |

| QC-022 | dev-fei 分支合并到 dev-main（第二次：QC-021 门户 API 6 提交并入主干，合并提交 b9e70f7，未推送远程） | 已完成 | 2026-10-22 | 2026-10-22 | [archive/2026-10/2026-10-22-merge-devfei-to-devmain](archive/2026-10/2026-10-22-merge-devfei-to-devmain/TASK.md) |

| QC-038 | dev-main 分支合入 dev-fei（方向反转：快进同步 dev-wbd QC-022~QC-037 成果至 badffeb）+ 合并后回归（12 迁移升级 1.12.0、php -l 224 全过、api-verify 123 PASS 首轮即绿、两轮指纹清理含 QC-021 欠账补清；未推送远程） | 已完成 | 2026-11-02 | 2026-11-02 | [archive/2026-11/2026-11-02-merge-devmain-to-devfei](archive/2026-11/2026-11-02-merge-devmain-to-devfei/TASK.md) |

| QC-039 | 支付链路审查修复：票据载荷携带 uniacid + notify 失败信号上抛（v1.12.1，c99b151） | 已完成 | 2026-11-03 | 2026-11-03 | [archive/2026-11/2026-11-03-payment-ticket-uniacid-notify](archive/2026-11/2026-11-03-payment-ticket-uniacid-notify/TASK.md) |

| QC-040 | 本地 Docker 环境：mysql 初始化挂载改目录式，移除对已删 dump 的文件级 bind-mount（框架文件经用户授权修改，未提交） | 已完成 | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-mysql-init-dir-mount](archive/2026-11/2026-11-05-mysql-init-dir-mount/TASK.md) |

<!-- 新任务在此行上方插入，编号递增：QC-002、QC-003…（QC-023~037 已被 dev-wbd 在 dev-main 提交占用，本系统顺延 QC-038+） -->
