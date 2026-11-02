# 进度日志 · [QC-004] 修复 5 个 404 菜单（T1）

> 追加式时间线，**最新条目写在最上方**。条目格式：

```
### YYYY-MM-DD HH:mm —— 阶段小结
- 具体做了什么 / 改了哪些文件
- 结论或下一步
```

会话中断时必须补一条「中断点」条目，写明当前状态与下一步，保证新会话可接续。

---

### 2026-09-14 —— 任务完结
- 代码实施 + 提交 `42a322d`（dev-main，9 文件 +244/-2）：
  - secretKey/team/system 三控制器补 `main()` 别名；download 页三件套（控制器/服务/视图）；invoice 入口 + 两视图 tab。
- 验证：
  - 容器 `php -l` 6 个 PHP 文件全过。
  - CLI bootstrap 直调 5 方法全部渲染成功（34418/35004/45144/33560/33232 bytes）——
    中途踩坑：CLI 环境缺 `QingRelease` 常量（Web 入口由 `app/Http/Middleware/App.php:18` define），
    验证脚本手动补 define 后通过，非代码缺陷。
  - application_id=999999 筛选正确返回空态；invoice 页 tab 导航与互切链接存在。
  - HTTP 层 5 路由 404 → 302（未登录跳登录）。登录态浏览器走查归 T2/QC-005。
- 归档至 archive/2026-09/，INDEX/ROADMAP 同步（T1 已完成，菜单表 5 项 ❌→✅）。

### 2026-09-14 —— 任务创建
- 从模板初始化任务文档，登记至 INDEX.md，ROADMAP T1 置为进行中。
- 勘察结论：5 处缺口定位完毕——
  - secretKey/team/system 控制器均只有 `index()`；ApplicationController 已有 `main()→index()` 委托先例可仿。
  - 下载记录：模型 `CloudApplicationDownload`（关联 site/application/version 齐备）与表迁移均在，仅缺列表服务/控制器方法/视图；仪表盘 `IndexController:48` 已挂 `applicationDownloadUrl` 入口。
  - 发票：`invoiceRecord/invoiceTitle` 方法与视图齐备，仅缺菜单入口 `invoice()`。
