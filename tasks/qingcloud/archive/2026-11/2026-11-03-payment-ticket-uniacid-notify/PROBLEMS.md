# 问题记录 · [QC-039] 支付链路审查修复：票据载荷携带 uniacid + notify 失败信号上抛

> 每个问题一节，编号递增（P-01、P-02…）。状态：待处理 / 已解决 / 遗留。

## P-03 首轮本地回归 11 FAIL（已解决——冷启动瞬态）

- **现象**：改用 `--base=http://nginx` 后首轮回归 112 PASS / 11 FAIL，第二/三轮均 123 PASS / 0 FAIL。
- **原因**：mysql 容器刚恢复 + 首轮触发脚本冷启动路径（与记忆备案的「php 容器重启后首跑 20 FAIL token 级联，未复现，后续全绿」同形态）。
- **解决**：重跑两轮确认稳定全绿；判定以连续两轮 123 PASS 为准。
- **影响/遗留**：无。后续收口沿用「首轮异常重跑确认」惯例。

## P-04 误跑远程站与数据对账差 2 行（已澄清，无损）

- **现象**：① 首两次回归用默认基址 `https://dev5.qingruyun.com`，容器内解析到 120.79.218.132 远程站——PDO 播种写本地、HTTP 用例打远程（种子读写分裂型 FAIL，形态与记忆备案 2026-10-08 完全一致）。② 清理复核 goods=53 与中期读数 55 差 2。
- **原因**：① 忘记记忆中 QC-015/QC-019 固化的 `--base=http://nginx` 规程。② 「55/3/3」是本地 run1 执行后采的中间态读数，真基线为 53/1/1（原生 52 行 + id=93 QC-038 遗留行）；以 53 基线回代，59 → 清理 6 → 53 全对账平。
- **解决**：① 改用正确基址并重跑。② 用 QC-038 档案终态核验项（users=1/orders=6/apps=1/id=1 夹具链完好）逐项比对，全部吻合；binlog 未开无法逐行对账，但清理谓词 `created_at >= '2026-11-03'` 结构性排除任何存量行。
- **影响/遗留**：误跑向远程 dev5 写入少量测试数据（记忆已备案：设计内测试库，无需清理但须知晓）；本地无任何 pre-today 数据损失。

## P-05 qingframe-mysql 容器启动失败：OCI 挂载报错（已解决——环境维护）

- **现象**：`docker start qingframe-mysql` 报 `error mounting .../dev5_qingruyun_2026-09-08_...sql to rootfs at /docker-entrypoint-initdb.d/01-init.sql ... not a directory`，exit 127。
- **原因**：原初始化 dump 文件已被删除；今日启动尝试时 Docker Desktop 在原路径生成**空目录**占位，文件型 bind-mount 落在目录上即报此错。
- **解决**：确认占位目录为空后 `rmdir`，同路径写入注释性占位 .sql 文件（数据卷 `qingframe_qingframe-mysql-data` 已初始化，mysql 镜像跳过 initdb，占位内容永不执行）；容器恢复 healthy，api-verify 正常连库。
- **影响/遗留**：docker-compose.yml 未动（框架保护）；占位文件留有 QC-039 注释可溯源。**教训入记忆**：再遇此容器启动失败先查挂载源路径是否为空目录占位。

## P-01 平台 ID 兜底默认硬编码为 1（已解决）

- **现象**：`AccountController::pay()` L614 `$request->input('i', 1)`；`issuePayTicket` 3 个调用点（AccountController L446/L488、DistributionController L687）同模式。请求缺 `i` 时静默落到平台 1，多租户下可指向错误平台。
- **原因**：票据签发时未把 uniacid 写入载荷，支付端只能信任 URL 上的 `i`，缺失时随手给了默认 1。
- **解决**：签发时 uniacid 入载荷（权威源）；支付端从载荷取，缺失 fail-closed；签发调用点兜底由硬编码 1 改为 `SITEACID`（对齐 MT-05/P-160 方案A 与框架 AppRuntime「缺失回退 SITEACID」语义）。
- **影响/遗留**：切换瞬间在途的旧格式票据（≤10 分钟 TTL）fail-closed，用户重发起支付即可；无 DB 变更。

## P-02 notify 回调失败信号被吞，渠道重试链路断裂（已解决，附已知限制）

- **现象**：`site.php::payResult` notify 分支 catch 异常仅记日志，最终 `return $params`（非 error 结构）。
- **原因**：框架 `PaymentService::payResult()`（L1398-1423）会把模块回调返回值沿 notify 链路透传（微信路径 L1736-1741 `return $this->payResult($payLog, $from)`），error 返回是框架/渠道失败重试的判定信号；吞掉后渠道视作已消费。且框架在调模块回调**前**已置 `core_paylog.status=1`（L1733），retry 与否取决于渠道对失败应答的重试策略。
- **解决**：notify 分支 catch 后 `return error(-1, 'qingcloud paySuccess: ' . $e->getMessage())`；同步 return 分支不动。`paySuccess` 幂等（paid 直接 true），重试安全。
- **影响/遗留**：**已知限制**——即使 error 上抛，标准微信 notify 链路是否对渠道应答 FAIL 由框架侧渠道 handler 决定，本次不改框架（框架保护）；兜底自愈路径（用户重发支付 → cashier 发现 paylog 已支付 → 重触发 payResult → paySuccess 幂等补偿，PaymentService L194-197）不受影响。金额不符类永久性错误上抛后若渠道无限重试，会重复记录 error 日志（幂等保证不会重复发权益），可接受。
