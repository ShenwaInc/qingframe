# SM-017 会员头像改用存储服务图片选择器（1.12.2 / version_code 2026110903）

- 日期：2026-11-09
- 版本：1.12.1 → 1.12.2
- 关联：SM-010（控制台改造）、SM-013/014（持包与加量包）、SM-016（会员管理缺陷）

## 起因

用户原话：

> 还有个大问题就是用户头像的保存和渲染，表单没有使用存储服务的图片选择器来实现而是保存完整 url，
> 并且列表也没有使用 tomedia 方法获取图片实际url

拆成两个问题：

1. **保存**：编辑/新增会员的头像是一个纯文本输入框（placeholder `https://…`），
   运营把 `https://站点/storage/2026/11/a.jpg` 整串贴进去，库里就存整串 URL。
   换域名、迁移站点、切 CDN 之后历史头像全部裂图。
2. **渲染**：列表页直接 `<img :src="u.avatar">`。而从客户端上传的旧流程
   （`MeetingApiController::uploadAvatar`）入库的是**相对路径**（`2026/11/a.jpg`），
   相对路径直接进 `src` 会按当前页面地址解析 → 必然 404。

同一列存在两种形态（完整 URL / 相对路径），渲染端还不区分，所以「有的能看、有的裂」。

## 根因

不是某一处写错，而是**图片字段缺少统一的写入与输出约定**：

| 环节 | 现状 | 问题 |
|---|---|---|
| 客户端上传 | `serv('storage')->putFile()` 存 `$result['path']`（相对路径） | 正确 |
| 客户端返回 | `tomedia($path)` 给前端预览 | 正确 |
| 后台表单 | 手填完整 URL，直接入库 | 与客户端写入形态不一致 |
| 后台列表 | 直接输出 `avatar` 原值 | 相对路径裂图；完整 URL 换域名裂图 |
| 后台详情 | 直接输出 `avatar` 原值 | 同上 |

框架本身有标准做法：`serv('storage')->tpl_form_image($name, $value, $options)` +
`tomedia()`（见 `resources/views/console/pageset.blade.php`、`user/profile.blade.php`），
值只存 attachment 相对路径。但 `tpl_form_image` 输出的是 layui/jQuery 表单结构
（`Core.StoragePicker` 依赖 layer + core.jquery.js），而 swa_meeting 控制台是
Tailwind + Vue3、刻意不加载 jQuery/layui，无法直接套用。

## 方案

### 后端：一个字段只有一个入库形态

`MeetingWebController::user()` 新增两个私有方法，编辑/新增两个分支共用：

- `attachmentPath($value)` —— 把各种形态归一化成 attachment 相对路径：
  - `https://站点/storage/2026/11/a.jpg` → `2026/11/a.jpg`
  - `https://cdn站点/attachments/2026/11/a.jpg`（attachurl 前缀）→ `2026/11/a.jpg`
  - `storage/2026/11/a.jpg`（tomedia 的输出形态）→ `2026/11/a.jpg`
  - `2026/11/a.jpg` / `/addons/swa_meeting/icon.jpg` → 原样
  - `https://mmbiz.qpic.cn/...`（微信外链头像）→ 原样保留，交给 tomedia 走图片代理
  - 本站域名下但既不是 storage 附件、也不是 public 静态文件 → **保留完整 URL**
    （硬转相对路径只会更糟）
- `checkAttachmentValue($value)` —— 长度 ≤255，只放行 http(s)/协议相对/安全相对路径，
  拒绝 `javascript:`、`data:` 之类可执行协议（头像会被直接塞进 `src`）。

新增用户且未选头像时本表留空，前端统一用内置 SVG 占位图
（不写 `MEET_DEFAULT_LOGO`：`/addons/swa_meeting/icon.jpg` 在部分部署里并没有映射到 public，
写进库反而多一条坏路径）。

### 后端：输出统一 tomedia

- `opt=json`：每行补 `avatar_url = tomedia(avatar)`。
- `opt=edit`：详情补 `avatar_url`（模型内存属性，不写库）。

`avatar`（原始值）保留下发，前端要显示「当前入库值」时用；渲染只用 `avatar_url`。

### 后端：图片选择器接口

在 `user()` 内新增两个 action（`user` 已在 `site.php` 的 `$consoleActions` 白名单，无需改路由）：

| action | 说明 |
|---|---|
| `opt=attachment_list` | 读 `core_attachment`（`uniacid` + `type=1` 图片），支持 `keyword` 模糊搜索、分页（默认 24/页）。每项返回 `path`（入库值）与 `url`（tomedia 后预览地址） |
| `opt=attachment_upload` | `serv('storage')->putFile('file')` 落盘，再写一条 `core_attachment`，返回 `{path,url}`。扩展名白名单 + `getimagesize` 真实内容校验 + 5MB 上限 |

不按 `module_upload_dir` / `group_id` 过滤：控制台要能选到「这个平台上传过的任何图片」，
而不是只看到某个分组里的。

### 前端：console-core 1.0.2

新增两个能力（`console-core-1.0.1.js` → `1.0.2`，旧文件删除）：

- `MeetCore.upload(url, formData)` —— multipart 提交。**不能手写 Content-Type**，
  否则浏览器不会补 boundary，PHP 解析不出 `$_FILES`。
- `MeetCore.imagePicker({ value, valueUrl, apiUrl, title })` —— Promise 化选图弹窗：
  「我的图片」网格 + 文件名搜索 + 分页 / 「上传图片」点击或拖拽 / 底部手填地址兜底。
  确定返回 `{path,url}`，取消返回 `null`。纯 DOM 实现，不污染 Vue 的响应式树
  （与 SM-015 二维码弹窗同一思路：jQuery/DOM 直接管的节点不让 Vue 接管）。

### 前端：页面接入

- `user_edit.blade.php`：文本输入框 → 头像预览（56px）+「选择图片」+「清除」+
  一行小字显示当前入库值（`已选：2026/11/a.jpg`）。表单只提交 `row[avatar]` = path。
- `user-edit-1.0.2.js`：`form.avatar` 存路径，`avatarUrl` 存预览地址，`avatarPreview`
  计算属性兜底内置 SVG 占位图；`pickAvatar()` 调 `imagePicker`。
- `user.blade.php` + `user-1.0.2.js`：列表 `<img :src="u.avatar_url || defaultAvatar">`；
  加载失败同样回落占位图，不再把相对路径塞进 `src`。

## 数据兼容

- **不需要数据迁移**：老数据是完整 URL 时 `tomedia()` 原样返回，照常显示；
  下次在后台保存该用户时会自动归一化成相对路径。
- 老数据是相对路径时，列表靠新增的 `avatar_url` 正常显示。
- 外链头像（微信 mmbiz）既不改写也不报错。

## 改动清单

```
app/Controllers/web/MeetingWebController.php        头像归一化/校验、avatar_url、attachment_list/attachment_upload
public/assets/js/console/vue3/console-core-1.0.2.js 新增 upload() + imagePicker()（删 1.0.1）
public/assets/js/console/vue3/user-1.0.2.js         头像用 avatar_url + 占位图（删 1.0.1）
public/assets/js/console/vue3/user-edit-1.0.2.js    头像选择器接入（删 1.0.1）
views/site/console/_layout.blade.php                引用 console-core-1.0.2.js
views/site/console/user.blade.php                   列表头像 src、引用 user-1.0.2.js
views/site/console/user_edit.blade.php              头像区改选择器、引用 user-edit-1.0.2.js
manifest.json                                       1.12.1 → 1.12.2 / 2026110902 → 2026110903
tasks/swa_meeting/tools/console-image-picker-test.js 新增（17 项）
tasks/swa_meeting/tools/console-user-pages-test.js  46 → 55 项（新增头像 9 项）
```

## 验证

| 检查 | 结果 |
|---|---|
| `blade-compile-check.php` | 15 通过 / 0 失败 |
| `console-contract-check.js` | 42 通过 / 0 失败 |
| `console-route-check.php` | 全部通过（2 项既有提示） |
| `console-image-picker-test.js`（新增） | 17 通过 / 0 失败 |
| `console-user-pages-test.js` | 55 通过 / 0 失败 |
| 其余控制台页面测试（setting/boost/log/dashboard/package-record） | 16 / 38 / 20 / 29 / 40，全绿 |
| `attachmentPath()` 反射单测（9 组输入） | 站点 URL / CDN URL / storage 前缀 / 外链 / 空值 全部符合预期 |

## 待实机确认

- [ ] 编辑会员 → 选择图片 → 从「我的图片」选一张 → 保存 → 列表与编辑页头像正常显示
- [ ] 上传一张新图 → 立即出现在「我的图片」第一页并被选中
- [ ] 选图后查看页面源码 / 网络请求：`row[avatar]` 提交的是相对路径，不是完整 URL
- [ ] 把本地图片拖到上传面板 → 能上传并自动选中
- [ ] 手填外链地址（如微信头像）→ 保存后能显示
- [ ] 未选头像的新增用户 → 列表显示默认头像（不裂图）
- [ ] 老数据（库里是完整 URL）打开编辑页 → 头像正常显示；保存后库里变成相对路径
