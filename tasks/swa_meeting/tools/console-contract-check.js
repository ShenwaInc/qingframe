#!/usr/bin/env node
/**
 * 控制台页面「绑定契约」检查器（SM-010）
 *
 * 解决的问题：Vue 模板里绑定的方法/数据若在 JS 中不存在，浏览器只在控制台
 * 打一条 warning，页面照常渲染 —— 按钮点了没反应，极难在代码评审中发现。
 * 另外前端发出的 opt 动作若后端没有分支，会静默返回列表页 HTML。
 *
 * 检查两类契约：
 *   A. 模板绑定 → JS 定义：@click/@change/v-model/v-model 等的根标识符必须存在于对应 JS
 *   B. 前端 opt → 后端分支：JS 里 opt:'xxx' 必须在控制器源码中有 === 'xxx' 分支
 *
 * 用法：
 *   node tasks/swa_meeting/tools/console-contract-check.js
 *   node tasks/swa_meeting/tools/console-contract-check.js --verbose
 */

const fs = require('fs');
const path = require('path');

const ADDON = '/Users/shenwa/dev/qingframe/addons/swa_meeting';
const VIEW_DIR = path.join(ADDON, 'views/site/console');
const JS_DIR = path.join(ADDON, 'public/assets/js/console/vue3');
const CTRL_DIR = path.join(ADDON, 'app/Controllers/web');

const VERBOSE = process.argv.includes('--verbose');

let pass = 0;
let fail = 0;
const failures = [];

function ok(msg) {
  pass++;
  if (VERBOSE) console.log('  ✓ ' + msg);
}
function bad(msg, detail) {
  fail++;
  failures.push({ msg, detail });
  console.log('  ✗ ' + msg);
  if (detail) console.log('      ' + detail);
}

// ── 工具：去掉字符串字面量与模板字符串，避免把文案里的词当标识符 ──
function stripLiterals(expr) {
  return expr
    .replace(/'(?:[^'\\]|\\.)*'/g, "''")
    .replace(/"(?:[^"\\]|\\.)*"/g, '""')
    .replace(/`(?:[^`\\]|\\.)*`/g, '``');
}

// Vue/JS 内置或无需在 data/methods 中声明的标识符
const BUILTIN = new Set([
  'true', 'false', 'null', 'undefined', 'this', '$event', '$refs', '$emit',
  'Math', 'Date', 'Number', 'String', 'Boolean', 'Array', 'Object', 'JSON',
  'parseInt', 'parseFloat', 'isNaN', 'console', 'window', 'document',
  'length', 'typeof', 'in', 'of', 'new', 'function', 'return',
]);

/**
 * 解析模板中所有 Vue 绑定表达式
 * 返回 [{ kind, expr, raw }]
 */
function extractBindings(html) {
  const out = [];
  // 属性型绑定：@xxx="..."  :xxx="..."  v-xxx="..."
  const attrRe = /(?:^|\s)((?:@[\w.:-]+|v-[\w.:-]+|:[\w.-]+))="([^"]*)"/g;
  let m;
  while ((m = attrRe.exec(html)) !== null) {
    out.push({ kind: m[1], expr: m[2] });
  }
  // 插值（理论不该出现，Blade 会吃掉；出现即提示）
  return out;
}

/**
 * 从表达式中提取需要检查的根标识符
 * - 取第一个标识符作为根
 * - v-for="item in list" 特殊处理：别名本身不检查，in 后面的集合要检查
 */
function rootIdentifiers(binding) {
  const kind = binding.kind;
  let expr = stripLiterals(binding.expr).trim();
  if (!expr) return { roots: [], aliases: [] };

  // v-for：`(item, idx) in list` / `item in list`
  if (/^v-for$/.test(kind)) {
    const inIdx = expr.search(/\s+(in|of)\s+/);
    if (inIdx < 0) return { roots: [], aliases: [] };
    const head = expr.slice(0, inIdx).trim();
    const tail = expr.slice(inIdx).replace(/^\s+(in|of)\s+/, '').trim();
    const aliases = head.replace(/[()]/g, '').split(',').map(s => s.trim()).filter(Boolean);
    const root = (tail.match(/^([A-Za-z_$][\w$]*)/) || [])[1];
    return { roots: root ? [root] : [], aliases };
  }

  // 事件处理器允许内联语句：`checkedIds = []`、`goPage(query.page - 1)`
  const root = (expr.match(/^([A-Za-z_$][\w$]*)/) || [])[1];
  return { roots: root ? [root] : [], aliases: [] };
}

/**
 * 该标识符是否在 JS 源码中「被定义/被引用」
 * 用词边界匹配即可：data 字段、computed、methods 都会出现该名字
 */
function definedInJs(js, ident) {
  const re = new RegExp('(^|[^\\w$.])' + ident.replace(/\$/g, '\\$') + '\\b');
  return re.test(js);
}

// ────────────────────────────────────────────────────────────────
// A. 模板 ↔ JS
// ────────────────────────────────────────────────────────────────
console.log('\n【A】模板绑定 → JS 定义');

const templates = fs.readdirSync(VIEW_DIR).filter(f => f.endsWith('.blade.php') && !f.startsWith('_'));

for (const tpl of templates) {
  const html = fs.readFileSync(path.join(VIEW_DIR, tpl), 'utf8');

  // 只检查带 #app 的页面模板
  if (!/id="app"/.test(html)) continue;

  // 找该页引用的 JS 文件
  const jsMatch = html.match(/<script src="\{\{\s*app_asset\('([^']+)'/);
  if (!jsMatch) {
    bad(`${tpl} 未引用页面 JS（page_scripts 段缺失？）`);
    continue;
  }
  const jsFile = path.basename(jsMatch[1]);
  const jsPath = path.join(JS_DIR, jsFile);
  if (!fs.existsSync(jsPath)) {
    bad(`${tpl} 引用的 JS 不存在: ${jsFile}`);
    continue;
  }
  const js = fs.readFileSync(jsPath, 'utf8');

  const bindings = extractBindings(html);
  // 收集本模板所有 v-for 别名（跨元素生效于作用域内，做宽松全局豁免）
  const aliasSet = new Set();
  for (const b of bindings) {
    if (b.kind === 'v-for') {
      rootIdentifiers(b).aliases.forEach(a => aliasSet.add(a));
    }
  }

  const missing = new Set();
  for (const b of bindings) {
    // 纯静态/非表达式属性跳过
    if (/^v-cloak$|^v-pre$|^v-once$/.test(b.kind)) continue;
    const { roots } = rootIdentifiers(b);
    for (const r of roots) {
      if (!r || BUILTIN.has(r) || aliasSet.has(r)) continue;
      if (r.startsWith('$')) continue;
      if (!definedInJs(js, r)) missing.add(`${r}  (来自 ${b.kind}="${b.expr.slice(0, 60)}")`);
    }
  }

  if (missing.size) {
    bad(`${tpl} → ${jsFile}：${missing.size} 个绑定在 JS 中找不到定义`);
    [...missing].slice(0, 8).forEach(s => console.log('      - ' + s));
  } else {
    ok(`${tpl} → ${jsFile}：${bindings.length} 个绑定全部有定义`);
  }
}

// ────────────────────────────────────────────────────────────────
// B. 前端 opt ↔ 后端分支
// ────────────────────────────────────────────────────────────────
console.log('\n【B】前端 opt 动作 → 后端 action 分支');

// 页面 JS → 控制器（按 page_json 的 apiUrl 路由到 site.php 的 doWeb 方法 → 控制器）
// 这里用「全部控制器源码合并」做存在性检查：动作名只要在任一控制器有分支即视为已实现，
// 因为不同页面共用 MeetingWebController 的不同方法。
const controllers = {};
for (const f of fs.readdirSync(CTRL_DIR).filter(f => f.endsWith('.php'))) {
  controllers[f] = fs.readFileSync(path.join(CTRL_DIR, f), 'utf8');
}
const allCtrl = Object.values(controllers).join('\n');

for (const jsFile of fs.readdirSync(JS_DIR).filter(f => f.endsWith('.js'))) {
  const js = fs.readFileSync(path.join(JS_DIR, jsFile), 'utf8');
  const opts = new Set();
  const re = /opt:\s*'([a-zA-Z_]+)'/g;
  let m;
  while ((m = re.exec(js)) !== null) opts.add(m[1]);

  if (!opts.size) continue;

  const missing = [];
  for (const o of opts) {
    // 匹配 === 'opt' 或 case 'opt'
    const branch = new RegExp("(===|==|case)\\s*'" + o + "'");
    if (!branch.test(allCtrl)) missing.push(o);
  }

  if (missing.length) {
    bad(`${jsFile}：${missing.length} 个 opt 无后端分支`);
    console.log('      - ' + missing.join(', '));
  } else {
    ok(`${jsFile}：${opts.size} 个 opt 均有后端分支 (${[...opts].join(', ')})`);
  }
}

// ────────────────────────────────────────────────────────────────
// C. 页面 JS 读取的 cfg.<key> ↔ 模板 page_json 输出的键
// ────────────────────────────────────────────────────────────────
console.log('\n【C】cfg.<key> → 模板 page_json 键');

for (const tpl of templates) {
  const html = fs.readFileSync(path.join(VIEW_DIR, tpl), 'utf8');
  if (!/id="app"/.test(html)) continue;

  const jsMatch = html.match(/<script src="\{\{\s*app_asset\('([^']+)'/);
  if (!jsMatch) continue;
  const jsFile = path.basename(jsMatch[1]);
  const jsPath = path.join(JS_DIR, jsFile);
  if (!fs.existsSync(jsPath)) continue;
  const js = fs.readFileSync(jsPath, 'utf8');

  // JS 侧：cfg.xxx（cfg 由 MeetCore.cfg() 读 #pageConfig 得到）
  const used = new Set();
  const reUse = /\bcfg\.([A-Za-z_$][\w$]*)/g;
  let mm;
  while ((mm = reUse.exec(js)) !== null) used.add(mm[1]);
  if (!used.size) continue;

  // 模板侧：所有 'key' => 形式，以及 @php 中 $cfg['key'] = ... 动态赋值
  const provided = new Set();
  const reKey = /'([A-Za-z_$][\w$]*)'\s*=>/g;
  while ((mm = reKey.exec(html)) !== null) provided.add(mm[1]);
  const reAssign = /\[\s*'([A-Za-z_$][\w$]*)'\s*\]\s*=/g;
  while ((mm = reAssign.exec(html)) !== null) provided.add(mm[1]);

  const missing = [...used].filter(k => !provided.has(k));
  if (missing.length) {
    bad(`${tpl} → ${jsFile}：cfg.${missing.join(', cfg.')} 未在 page_json 中输出`);
  } else {
    ok(`${tpl}：${used.size} 个 cfg 键均有输出 (${[...used].join(', ')})`);
  }
}

// ────────────────────────────────────────────────────────────────
console.log('\n' + '─'.repeat(66));
console.log(`结果: ${pass} 通过 / ${fail} 失败`);
if (fail) {
  console.log('\n失败明细:');
  failures.forEach(f => console.log('  • ' + f.msg));
}
process.exit(fail ? 1 : 0);
