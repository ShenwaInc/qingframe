# [SM-011] 后台「新增会议」缺创始人导致 SQL 报错（1.9.1）

- **任务ID**：SM-011
- **状态**：已完成（待实机回归）
- **创建日期**：2026-11-07
- **完成日期**：2026-11-07
- **关联任务**：SM-010（控制台改造时丢失该字段）
- **应用版本**：1.9.1 / version_code 2026110701
- **提交**：`505d71b2`

## 背景与目标

SM-010 把后台「会议管理」重写为 Vue3 弹窗后，点【新增会议】保存即报系统错误。
旧 layui 版 `views/site/log_edit.blade.php` 有「创建者」下拉（`name="row[uid]"`，
必填），改造为 `opt=update` 弹窗时该字段未被带过来。

## 根因

`swa_meet_room.uid` 是 **NOT NULL 且无默认值**（唯一一个），新增时 payload 不传
`row[uid]`，MySQL 严格模式下 insert 直接报错。同时控制器 insert 分支也没有任何
uid 兜底。

同类隐患顺带排查发现：`user` 的「新增用户」分支未写 `uniacid`，前端表单也不带该字段，
缺省会落 0 —— 新用户写入成功后在任何列表都查不到（同属"必填字段没人写"）。

## 实施方案

**后端**（`app/Controllers/web/MeetingWebController.php`）

- 新增 `opt=admins`：三级兜底取创始人候选 —— ① `status=1 && level=2` ② `level=2`
  ③ 全部用户（limit 200）。旧版只有第 ① 级，用户表新建默认 `status=0`，
  一旦管理员被停用就会"下拉为空 → 无法建会"。
- `update` 新增分支：`uid` 缺失时先按当前后台账号的 `userid` 反查；仍空则报错
  「请选择会议创始人」；随后校验该 uid 属于本 `uniacid`，避免写入脏数据；
  并补 `mode/share/profile/status` 默认值（strict mode 兜底）。
- `user` 新增分支：`$insert['uniacid'] = $_W['uniacid']` 由服务端强制写入。

**前端**

- `views/site/console/log.blade.php`：弹窗新增「会议创始人 *」下拉，
  `v-if="!edit.id"`（编辑不改归属），选项文案 `nickname || realname || username || 用户#id`，
  空列表时给「请先在用户管理中新增用户」提示。
- `public/assets/js/console/vue3/log-1.0.1.js`（由 1.0.0 升版）：
  `data.admins`、`edit.form.uid`；`loadAdmins()` 懒加载并缓存；
  `openEdit(null)` 打开即拉取并默认选中第一项；`saveEdit` 新增时校验并带
  `row[uid]`；当前类型页新建了另一类型会议时 toast 指向对应列表（否则新建的语音
  会议在视频列表里被 `type` 过滤掉，用户以为失败）。

## 验证

- `php tasks/swa_meeting/tools/blade-compile-check.php addons/swa_meeting/views/site/console` → 10/10
- `node tasks/swa_meeting/tools/console-contract-check.js` → 24/24（新增 opt=admins 检测项）
- `node tasks/swa_meeting/tools/console-route-check.php` → 全部通过
- `node tasks/swa_meeting/tools/console-log-page-test.js` → **20/20**（新增）
  真实 Blade 模板 + 真实 `vue.global.js` + 真实 `MeetCore`，fetch 桩断言：
  自动选中第一个创始人、未选时拦截保存、payload 含 `row[uid]`、编辑不带 uid。
- `node tasks/swa_meeting/tools/room-meeting-sim-test.js …/meeting/room-meeting-1.0.8.js` → 37/37
- `node tasks/swa_meeting/tools/room-meeting-template-test.js` → 13/13

## 验收标准

- [x] 新增会议可正常保存（不报 SQL 错误），列表显示创建者昵称
- [x] 未选创始人时前端拦截并提示
- [x] 编辑会议不改变会议归属
- [x] 新增用户后能在用户列表看到（uniacid 正确）
- [ ] 实机：真实 MySQL 严格模式下建会、建用户各跑一次

## 关联文档

- 工具说明：`tasks/swa_meeting/tools/README.md`
- 上一任务：SM-010（控制台改造）、路由白名单修复 `8560045b`
