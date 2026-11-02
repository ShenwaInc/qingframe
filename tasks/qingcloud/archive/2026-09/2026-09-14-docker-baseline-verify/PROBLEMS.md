# 问题记录 · [QC-005] 本地 Docker 基线验证（T2）

> 每个问题一节，编号递增（P-01、P-02…）。状态：待处理 / 已解决 / 遗留。

## P-01 登录请求 419/422（已解决）

- **现象**：POST /login 先 419（CSRF token mismatch），补 token 后 422（username: auth.failed）。
- **原因**：①POST /login 未带 _token（框架 CSRF 中间件拦截）；②正确登录端点是 `POST /auth/login`
  （routes/web.php auth 前缀组），裸 /login 打到框架默认路由。
- **解决**：GET 安全入口 /TcVXTaTI（302 种 securityEntrance session）→ GET /login/1 取表单 _token
  → POST /auth/login 带 _token。
- **影响/遗留**：无。已沉淀为登录走查标准流程（见 TASK 结果摘要）。

## P-02 模块路由 200"假阳性"：返回平台选择外壳页（已解决）

- **现象**：登录后访问 /console/m/qingcloud/* 全部 200，但页面是 console 工作台外壳（grep qingcloud = 0）。
- **原因**：ModuleController::HttpRequest 首行检查 `$_W['uniacid']`，为空时 return moduleAccount()
  （平台选择页，200）。本地 admin 会话未选平台。
- **解决**：`GET /console/account/{uniacid}` checkout 平台（本地用 1=轻如云）后正常进入模块分发。
  走查判定标准升级为"200 + 页面含模块内容（m/qingcloud 引用 >3）"。
- **影响/遗留**：本地环境 qingcloud 未在 ims_uni_account_modules 绑定平台（仅 swa_education@2 有绑定），
  但 ims_modules 已注册（v1.0.3），checkout 任一平台即可访问。如需规范绑定可在后台"应用管理"安装到
  指定平台（属运营操作，未在本任务执行）。

## P-03 密码哈希生成转义污染导致登录失败一轮（已解决）

- **现象**：按 sha1("密码-salt-authkey") 更新库后登录仍失败。
- **原因**：生成命令 php -r "echo sha1("Dev\@12345-...")" 双引号内 `\@` 反斜杠进入了实际字符串，
  与登录提交的明文不一致。
- **解决**：改用纯字母数字密码 Dev123456 重新生成（单引号避免转义），登录成功。
- **影响/遗留**：admin 当前密码为 Dev123456（开发用）。原哈希备份于本目录 admin_pw_backup.txt，
  恢复命令：`update ims_users set password='b1962efbb1bc7c52bb32d9fa2c92903429dd7b50' where uid=1;`
  （原密码明文未知，恢复后等同旧密码继续生效）。
