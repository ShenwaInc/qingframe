/**
 * console-log-page-test.js — 会议管理列表页（Vue3 + 真实模板 + 真实 vue.global.js）行为测试
 *
 * 覆盖 SM-011：后台「新增会议」必须带 uid
 *   根因：swa_meet_room.uid NOT NULL 且无默认值，改造时丢掉了旧表单的创始人下拉，
 *         insert 缺 uid → MySQL 严格模式直接报错。
 *
 * 断言：
 *  [1] 页面挂载后列表正常渲染（opt=json）
 *  [2] 点「新增会议」→ 请求 opt=admins → 自动选中第一项
 *  [3] 清空创始人 → 点保存被拦截（不发 POST）
 *  [4] 选回创始人 → 点保存 → POST body 含 row[uid] 与 row[title]
 *  [5] 编辑已有会议 → 不显示创始人下拉、POST 不带 row[uid]（不改归属）
 *
 * 依赖：jsdom（本地未安装时先 npm install jsdom）
 * 运行：node tasks/swa_meeting/tools/console-log-page-test.js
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
const ok = (name) => { pass++; console.log('  \u2713 ' + name); };
const no = (name, extra) => { fail++; console.log('  \u2717 ' + name + (extra ? '\n      ' + extra : '')); };
const check = (name, cond, extra) => cond ? ok(name) : no(name, extra);

/* ── 1. 从真实 Blade 模板抽 content 区块（去掉 Blade 语法，保留 Vue 指令）── */
function renderBlade(blade) {
    const m = blade.match(/@section\('content'\)([\s\S]*?)@endsection/);
    if (!m) throw new Error('未找到 @section(\'content\')');
    let s = m[1];
    s = s.replace(/\{\{--[\s\S]*?--\}\}/g, '');   // Blade 注释
    s = s.replace(/\{\{[\s\S]*?\}\}/g, '');       // Blade 输出
    s = s.replace(/\{!![\s\S]*?!!\}/g, '');
    s = s.replace(/@(php|endphp)\b[^\n]*/g, '');
    return s;
}

const html = renderBlade(read('views/site/console/log.blade.php'));

const pageConfig = {
    apiUrl: '/console/m/swa_meeting/log',
    type: 'video',
    frontendUrl: '/addons/swa_meeting/room'
};

const dom = new JSDOM(
    '<!DOCTYPE html><html><head><meta name="csrf-token" content="TESTCSRF"></head><body>' +
    html +
    '<script type="application/json" id="pageConfig">' + JSON.stringify(pageConfig) + '</script>' +
    '</body></html>',
    { pretendToBeVisual: true, runScripts: 'outside-only', url: 'http://localhost/' }
);

global.window = dom.window;
global.document = dom.window.document;
global.navigator = dom.window.navigator;
global.Node = dom.window.Node;
global.HTMLElement = dom.window.HTMLElement;

// 真实 Vue3（与控制台页面引用同一份 /static/vue/vue.global.js）
// UMD 包在 Node 的 require 下不会挂到 window，必须在 window 上下文里执行
dom.window.eval(fs.readFileSync(path.join(ROOT, 'public/static/vue/vue.global.js'), 'utf8'));
const Vue = dom.window.Vue;
global.Vue = Vue;
check('[0.1] Vue3 已加载（createApp 可用）', !!Vue && typeof Vue.createApp === 'function');

/* ── 2. fetch 桩：按 opt 返回，并记录请求 ── */
const requests = [];
global.fetch = dom.window.fetch = function (url, init) {
    init = init || {};
    const method = (init.method || 'GET').toUpperCase();
    const bodyStr = init.body ? init.body.toString() : '';
    const params = new URLSearchParams(method === 'GET' ? String(url).split('?')[1] || '' : bodyStr);
    const opt = params.get('opt') || 'json';
    requests.push({ method, url: String(url), opt, params: params });

    let payload;
    if (opt === 'admins') {
        payload = { code: 0, data: [{ id: 7, nickname: '张三' }, { id: 8, nickname: '李四' }] };
    } else if (opt === 'update') {
        payload = { code: 0, data: 99 };
    } else {
        payload = {
            code: 0,
            data: {
                list: [{
                    id: 1, title: '周会', share: 's', room_no: 'ABC123456',
                    meeting_type: 'video', uid: 7, nickname: '张三', realname: '',
                    endtime: 0, status: 0, createtime: 1762400000
                }],
                total: 1, page: 1, size: 20
            }
        };
    }
    return Promise.resolve({
        status: 200,
        text: () => Promise.resolve(JSON.stringify(payload))
    });
};

// MeetCore 真实实现（与页面同源），依赖上面的 document/fetch
dom.window.eval(read('public/assets/js/console/vue3/console-core-1.0.2.js'));
global.MeetCore = dom.window.MeetCore;
check('[0] MeetCore 加载成功', !!global.MeetCore && typeof MeetCore.api === 'function');

/* ── 3. 加载页面 JS 并挂载 ── */
dom.window.eval(read('public/assets/js/console/vue3/log-1.0.1.js'));

const tick = (ms = 40) => new Promise((r) => setTimeout(r, ms));
const q = (sel) => dom.window.document.querySelector(sel);
const qa = (sel) => Array.from(dom.window.document.querySelectorAll(sel));
const byText = (tag, text) => qa(tag).filter((el) => (el.textContent || '').indexOf(text) >= 0)[0];
const click = (el) => el.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
const setInput = (el, val) => {
    el.value = val;
    el.dispatchEvent(new dom.window.Event('input', { bubbles: true }));
};
const setSelect = (el, val) => {
    el.value = val;
    el.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
};

(async function run() {
    console.log('\n会议管理列表页行为测试（真实模板 + 真实 Vue3）');
    console.log('─'.repeat(66));

    await tick(120);

    /* [1] 列表渲染 */
    const rows = qa('tbody tr');
    check('[1] 挂载后请求 opt=json 并渲染列表', requests.some((r) => r.opt === 'json') && rows.length === 1,
        'rows=' + rows.length);

    /* [2] 新增会议 → 创始人下拉自动选中第一个 */
    const addBtn = byText('button', '新增会议');
    check('[2.0] 找到「新增会议」按钮', !!addBtn);
    click(addBtn);
    await tick(120);

    const sel = qa('select').filter((s) => (s.getAttribute('v-model') === null) &&
        Array.from(s.options).some((o) => /创始人|请选择创始人|张三/.test(o.textContent)))[0];
    const founderSel = qa('select').filter((s) => Array.from(s.options || []).some((o) => /张三|请选择创始人/.test(o.textContent)))[0];

    check('[2.1] 新增时请求了 opt=admins', requests.some((r) => r.opt === 'admins'));
    check('[2.2] 创始人下拉已渲染选项', !!founderSel && founderSel.options.length === 3,
        founderSel ? 'options=' + founderSel.options.length : '未找到下拉');
    check('[2.3] 默认选中第一个创始人(id=7)', !!founderSel && founderSel.value === '7',
        founderSel ? 'value=' + founderSel.value : '');
    check('[2.4] 下拉同时显示管理员昵称', !!founderSel && /张三/.test(founderSel.textContent) && /李四/.test(founderSel.textContent));

    /* [3] 主题为空 → 拦截 */
    const before = requests.filter((r) => r.opt === 'update').length;
    click(byText('button', '保存'));
    await tick(80);
    check('[3.1] 主题为空时拦截保存（不发 POST）',
        requests.filter((r) => r.opt === 'update').length === before);

    /* [4] 填主题 + 清空创始人 → 拦截 */
    const titleInput = q('input[maxlength="32"]');
    setInput(titleInput, '后台新建会议');
    await tick(20);
    setSelect(founderSel, '');
    await tick(20);
    click(byText('button', '保存'));
    await tick(80);
    check('[4.1] 未选创始人时拦截保存（不发 POST）',
        requests.filter((r) => r.opt === 'update').length === before);

    /* [5] 选回创始人 → 保存，payload 必含 row[uid] */
    setSelect(founderSel, '8');
    await tick(20);
    click(byText('button', '保存'));
    await tick(120);

    const posts = requests.filter((r) => r.opt === 'update');
    const last = posts[posts.length - 1];
    check('[5.1] 保存发出 POST opt=update', posts.length === before + 1, 'posts=' + posts.length);
    check('[5.2] payload 含 row[uid]=8（否则后端 insert 缺 uid 报错）',
        !!last && last.params.get('row[uid]') === '8',
        last ? 'row[uid]=' + last.params.get('row[uid]') : '无请求');
    check('[5.3] payload 含 row[title]', !!last && last.params.get('row[title]') === '后台新建会议');
    check('[5.4] payload 含 row[meeting_type]=video', !!last && last.params.get('row[meeting_type]') === 'video');
    check('[5.5] 新增时不带 id', !!last && (last.params.get('id') === '' || last.params.get('id') === null));
    check('[5.6] 保存成功后关闭弹窗并刷新列表',
        qa('h3').every((h) => !/新增会议/.test(h.textContent)) &&
        requests.filter((r) => r.opt === 'json').length >= 2);

    /* [6] 编辑已有会议：不显示创始人下拉，POST 不带 row[uid] */
    const editBtn = byText('button', '编辑');
    check('[6.0] 找到列表「编辑」按钮', !!editBtn);
    click(editBtn);
    await tick(80);
    const selInModal = qa('select').filter((s) => Array.from(s.options || []).some((o) => /张三|请选择创始人/.test(o.textContent)));
    check('[6.1] 编辑时隐藏创始人下拉', selInModal.length === 0, 'count=' + selInModal.length);

    const titleInput2 = q('input[maxlength="32"]');
    setInput(titleInput2, '改过的主题');
    await tick(20);
    click(byText('button', '保存'));
    await tick(120);
    const lastEdit = requests.filter((r) => r.opt === 'update').pop();
    check('[6.2] 编辑保存不带 row[uid]（不改归属）',
        !!lastEdit && lastEdit.params.get('row[uid]') === null, lastEdit ? 'row[uid]=' + lastEdit.params.get('row[uid]') : '无请求');
    check('[6.3] 编辑保存带 id', !!lastEdit && lastEdit.params.get('id') === '1');

    console.log('─'.repeat(66));
    console.log('结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit(fail ? 1 : 0);
})();
