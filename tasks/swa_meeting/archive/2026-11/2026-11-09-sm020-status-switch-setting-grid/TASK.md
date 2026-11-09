# SM-020 — 状态开关不跟数据 / 设置页两列（1.12.5）

## 问题

1. 套餐管理列表的【状态】开关永远显示下架
2. 加量包管理列表同样
3. 系统设置页三张卡片改两列

## 根因（1、2 同一）

**MySQL tinyint 经 PDO 返回字符串**：`status` 实际值是 `"1"`/`"0"`，模板写
`:class="p.status === 1 ? ..."` 严格比较恒为 false → 开关永远灰（下架态）；
JS 里 `p.status = p.status === 1 ? 0 : 1` 同样失效 —— 点了只会把自己设成 1，
视觉上翻不动。SM-016 在会员列表踩过一次（当时用 `isOn()` 修），
套餐/加量包两页没同步。

**同类扫描结果**（一并修复，都是「有数据也不对」的静默错误）：

| 位置 | 现场表现 |
|------|---------|
| package.blade.php ×3 | 开关恒下架（本次主诉） |
| boost.blade.php ×3 | 同上（本次主诉） |
| package-1.0.1.js / boost-1.0.2.js | toggle 翻转逻辑失效 |
| package_record.blade.php | 生效中记录的「作废」按钮不显示 |
| boost_buy.blade.php | 已作废记录的「恢复」按钮不显示 |
| log.blade.php ×3 | 进行中的会议显示「已结束」、结束按钮消失 |
| dashboard.blade.php ×2 | 最近会议状态徽章错、页面还额外报 Vue 渲染告警 |

## 修复

- 模板统一 `Number(x.status) === 1`（Vue 模板可访问全局 `Number`，与 SM-016 的
  `isOn()` 同思路，改动更局部）；
- JS toggle 翻转改 `Number(p.status) === 1`（赋值仍写数字，后续比较稳定）；
- 升版：package 1.0.1、boost 1.0.2（旧版删）。

### 3. 设置页两列

- 三张卡（基础设置 / TRTC / CDN）+ 自检提示条宽度 `max-w-2xl` → `max-w-4xl`；
- 卡片包进 `grid grid-cols-1 lg:grid-cols-2 gap-4 items-start`：桌面两列、窄屏自动单列，
  各卡高度独立不被拉伸；去掉单卡 `mb-4`（间距交给 gap）；保存按钮留在网格外。

## 测试

| 测试 | 之前 | 现在 | 说明 |
|------|------|------|------|
| console-package-page-test.js | 无 | **15 项**（新建） | 套餐页此前没有行为测试；覆盖列表/开关态/toggle 翻转/编辑/删除 |
| console-boost-pages-test.js | 47 | **49** | mock 数据 status 改**字符串**（真实 PDO 形态）+ A6.1/A6.2 开关态断言 |
| console-package-record-page-test.js | 40 | 40 | 数据字符串化，验证「作废」按钮不消失 |
| console-setting-page-test.js | 16 | **19** | 3.6/3.7/3.8 两列网格断言 |
| 其余（dashboard 29 / user 55 / image-picker 17） | — | 全绿 | |
| 后端冒烟（25 项）、Blade 15/15、契约 41/0、路由 | — | 全绿 | |

**关键教训**：jsdom mock 数据必须用**真实返回形态**（tinyint = 字符串）。
之前测试数据写数字 `status: 1`，所以模板里的严格比较 bug 一直测不出来 ——
线上返回字符串才暴露。

## 待实机确认

1. 套餐/加量包列表：上架的显示绿色开启，点击可正常切换并保持
2. 会议列表「进行中」徽章与「结束」按钮正常；概览最近会议状态正确
3. 开通记录「作废」、购买记录「作废/恢复」按钮按状态正常出现
4. 设置页卡片桌面两列、窄屏一列
