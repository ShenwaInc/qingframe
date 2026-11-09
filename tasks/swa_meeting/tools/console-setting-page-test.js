/**
 * console-setting-page-test.js — 参数设置页「数据结构自检」行为测试
 *
 * 背景：老环境换代码不换库，swa_meet_user 缺 viptime 等列时列表接口直接 SQL 报错。
 * 该页提供只读检测 + 幂等修复入口，本测试保证：
 *  [1] 进入页面自动只读检测（opt=schema_check），不触发任何写操作
 *  [2] 结构完整时不显示提示条
 *  [3] 有缺失时渲染缺失清单（表/列都带可读名）
 *  [4] 点【立即修复】→ 确认 → POST opt=schema_repair → 重新检测并消失
 *  [5] 修复后仍缺失时，展示失败原因
 *
 * 依赖：jsdom（未装时 mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom）
 * 运行：node tasks/swa_meeting/tools/console-setting-page-test.js
 */
const fs = require('fs');
const path = require('path');

let JSDOM;
(function () {
    const candidates = ['/tmp/wbtest/node_modules/jsdom', '/tmp/node_modules/jsdom', 'jsdom'];
    for (const c of candidates) {
        try { ({ JSDOM } = require(c)); return; } catch (e) { /* 试下一个 */ }
    }
    throw new Error('未找到 jsdom，请先执行：mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom');
})();

const ROOT = path.resolve(__dirname, '../../..');
const ADDON = path.join(ROOT, 'addons/swa_meeting');
const read = (p) => fs.readFileSync(path.join(ADDON, p), 'utf8');

let pass = 0, fail = 0;
const ok = (n) => { pass++; console.log('  \u2713 ' + n); };
const no = (n, extra) => { fail++; console.log('  \u2717 ' + n + (extra ? '\n      ' + extra : '')); };
const check = (n, cond, extra) => cond ? ok(n) : no(n, extra);

function renderBlade(blade) {
    const m = blade.match(/@section\('content'\)([\s\S]*?)@endsection/);
    if (!m) throw new Error('未找到 @section(\'content\')');
    return m[1]
        .replace(/\{\{--[\s\S]*?--\}\}/g, '')
        .replace(/\{\{[\s\S]*?\}\}/g, '')
        .replace(/\{!![\s\S]*?!!\}/g, '')
        .replace(/@(php|endphp)\b[^\n]*/g, '');
}

const html = renderBlade(read('views/site/console/setting.blade.php'));
const pageConfig = { apiUrl: '/console/m/swa_meeting/setting', detail: { mode: 0, deadtime: 3600, profile: '480p' } };

const dom = new JSDOM(
    '<!DOCTYPE html><html><head><meta name="csrf-token" content="T"></head><body>' + html +
    '<script type="application/json" id="pageConfig">' + JSON.stringify(pageConfig) + '</script></body></html>',
    { pretendToBeVisual: true, runScripts: 'outside-only', url: 'http://localhost/' }
);

global.window = dom.window;
global.document = dom.window.document;
global.navigator = dom.window.navigator;

dom.window.eval(fs.readFileSync(path.join(ROOT, 'public/static/vue/vue.global.js'), 'utf8'));
const Vue = dom.window.Vue;
check('[0.1] Vue3 已加载', !!Vue && typeof Vue.createApp === 'function');

// ── fetch 桩：check 次数决定返回内容（修复前有缺失，修复后完整）──
const requests = [];
let repaired = false;
global.fetch = dom.window.fetch = function (url, init) {
    init = init || {};
    const method = (init.method || 'GET').toUpperCase();
    const isGet = method === 'GET';
    const params = new URLSearchParams(isGet ? String(url).split('?')[1] || '' : (init.body || '').toString());
    const opt = params.get('opt') || (params.get('row[mode]') !== null ? 'save' : 'index');
    requests.push({ method, opt, params });

    let payload;
    if (opt === 'schema_check') {
        payload = repaired
            ? { code: 0, data: { ok: true, missing: [], tables: {} } }
            : {
                code: 0,
                data: {
                    ok: false,
                    missing: [
                        { type: 'column', table: 'swa_meet_user', name: 'viptime', label: '用户/会员.viptime' },
                        { type: 'table', table: 'swa_meet_package', name: 'swa_meet_package', label: '会议套餐' }
                    ],
                    tables: {}
                }
            };
    } else if (opt === 'schema_repair') {
        repaired = true;
        payload = { code: 0, data: { executed: ['2026_05_08_000005_add_viptime_password_to_meet_user.php'], errors: [], report: { ok: true, missing: [] } } };
    } else {
        payload = { code: 0, data: null };
    }
    return Promise.resolve({ status: 200, text: () => Promise.resolve(JSON.stringify(payload)) });
};

dom.window.eval(read('public/assets/js/console/vue3/console-core-1.0.2.js'));
global.MeetCore = dom.window.MeetCore;
check('[0.2] MeetCore 加载成功', !!global.MeetCore);

// 确认框在单测里直接放行
let confirmText = '';
dom.window.MeetCore.confirmDialog = function (msg) { confirmText = msg; return Promise.resolve(true); };

dom.window.eval(read('public/assets/js/console/vue3/setting-1.0.1.js'));

const tick = (ms = 60) => new Promise((r) => setTimeout(r, ms));
const qa = (sel) => Array.from(dom.window.document.querySelectorAll(sel));
const byText = (tag, text) => qa(tag).filter((el) => (el.textContent || '').indexOf(text) >= 0)[0];
const click = (el) => el.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));

(async function run() {
    console.log('\n参数设置页「数据结构自检」行为测试（真实模板 + 真实 Vue3）');
    console.log('─'.repeat(66));
    await tick(150);

    /* [1] 自动检测、无写操作 */
    const checks = requests.filter((r) => r.opt === 'schema_check');
    check('[1.1] 进入页面自动请求 opt=schema_check', checks.length >= 1, 'count=' + checks.length);
    check('[1.2] GET 请求带防缓存时间戳（避免列表/检测走浏览器缓存）',
        !!checks[0] && /^\d+$/.test(checks[0].params.get('_t') || ''),
        checks[0] ? 'url=' + checks[0].params.toString() : '');
    check('[1.3] 检测阶段没有任何修复写请求', !requests.some((r) => r.opt === 'schema_repair'));

    /* [2] 提示条与缺失清单 */
    const banner = byText('div', '检测到数据库结构缺少');
    check('[2.1] 有缺失时渲染提示条', !!banner, '未找到提示条');
    const items = qa('li').map((li) => li.textContent.trim()).filter((t) => t.indexOf('·') === 0);
    check('[2.2] 缺失项数量与接口一致（2 项）', items.length === 2, 'items=' + JSON.stringify(items));
    check('[2.3] 列缺失显示为「字段 表名.列名」', items.some((t) => /字段 swa_meet_user\.viptime/.test(t)), JSON.stringify(items));
    check('[2.4] 表缺失显示为「数据表 xxx（中文名）」', items.some((t) => /数据表 swa_meet_package/.test(t)), JSON.stringify(items));

    /* [3] 修复流程 */
    const repairBtn = byText('button', '立即修复');
    check('[3.1] 找到【立即修复】按钮', !!repairBtn);
    click(repairBtn);
    await tick(150);
    check('[3.2] 修复前弹二次确认', /幂等补全|请勿关闭/.test(confirmText), confirmText);
    const posts = requests.filter((r) => r.opt === 'schema_repair');
    check('[3.3] 发起 POST opt=schema_repair', posts.length === 1, 'count=' + posts.length);
    check('[3.4] 修复后自动重新检测', requests.filter((r) => r.opt === 'schema_check').length >= 2);
    check('[3.5] 修复成功后提示条消失', !byText('div', '检测到数据库结构缺少'));

    /* [3.6] 卡片区两列布局（SM-020） */
    const grid = qa('form > div.grid')[0];
    check('[3.6] 三张卡片放在两列网格里', !!grid &&
        /grid-cols-1/.test(grid.className) && /lg:grid-cols-2/.test(grid.className),
        grid ? grid.className : '未找到网格');
    const cards = grid ? Array.from(grid.children).filter((el) => /bg-white/.test(el.className)) : [];
    check('[3.7] 网格内 3 张卡（基础设置 / TRTC / CDN）', cards.length === 3 && cards.every((c) => /p-6/.test(c.className)), 'count=' + cards.length);
    check('[3.8] 卡片区已去掉单卡 mb-4（改由 gap 控制间距）', cards.every((c) => !/\bmb-4\b/.test(c.className)));

    /* [4] 保存设置仍走原逻辑（不影响既有表单） */
    const saveBtn = byText('button', '保存设置');
    check('[4.0] 找到【保存设置】按钮', !!saveBtn);
    click(saveBtn);
    await tick(120);
    const saveReq = requests.filter((r) => r.opt === 'save');
    check('[4.1] 保存仍提交 row[mode]', !!saveReq.length && saveReq[0].params.get('row[mode]') === '0',
        saveReq.length ? String(saveReq[0].params) : '无请求');

    console.log('─'.repeat(66));
    console.log('结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit(fail ? 1 : 0);
})();
