/**
 * console-package-page-test.js — 套餐列表页行为测试（SM-020）
 *
 * 覆盖：
 *  A. 列表渲染（含持有数列）：绑定契约、分页总数
 *  B. 状态开关与数据挂钩：tinyint 经 PDO 返回字符串 "1"，开关必须渲染为开启态；
 *     点击后提交 opt=toggle 并正确翻转（此前 `p.status === 1` 恒为 false → 永远下架）
 *  C. 编辑链接 / 删除入口
 *
 * 依赖：jsdom（未装时 mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom）
 * 运行：node tasks/swa_meeting/tools/console-package-page-test.js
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
    if (!m) throw new Error("未找到 @section('content')");
    return m[1]
        .replace(/\{\{--[\s\S]*?--\}\}/g, '')
        .replace(/\{\{[\s\S]*?\}\}/g, '')
        .replace(/\{!![\s\S]*?\}!!\}/g, '')
        .replace(/@(php|endphp)\b[^\n]*/g, '');
}

const confirmTexts = [];
const tick = (ms = 60) => new Promise((r) => setTimeout(r, ms));

function makePage(viewFile, jsFile, pageConfig, handleFetch) {
    const html = renderBlade(read(viewFile));
    const dom = new JSDOM(
        '<!DOCTYPE html><html><head><meta name="csrf-token" content="T"></head><body>' + html +
        '<script type="application/json" id="pageConfig">' + JSON.stringify(pageConfig) + '</script></body></html>',
        { pretendToBeVisual: true, runScripts: 'outside-only', url: 'http://localhost/' }
    );
    dom.window.eval(fs.readFileSync(path.join(ROOT, 'public/static/vue/vue.global.js'), 'utf8'));
    dom.window.eval(read('public/assets/js/console/vue3/console-core-1.0.2.js'));

    const requests = [];
    dom.window.fetch = function (u, init) {
        init = init || {};
        const method = (init.method || 'GET').toUpperCase();
        const isGet = method === 'GET';
        const params = new URLSearchParams(isGet ? String(u).split('?')[1] || '' : (init.body || '').toString());
        const opt = params.get('opt') || 'index';
        requests.push({ method, opt, params });
        const payload = handleFetch(opt, params) || { code: 0, data: null };
        return Promise.resolve({ status: 200, text: () => Promise.resolve(JSON.stringify(payload)) });
    };
    dom.window.MeetCore.confirmDialog = function (msg) { confirmTexts.push(msg); return Promise.resolve(true); };

    dom.window.eval(read(jsFile));
    return { dom, requests };
}

async function run() {
    console.log('\n套餐列表页行为测试（真实模板 + 真实 Vue3）');
    console.log('─'.repeat(66));

    // tinyint → PDO 字符串（真实返回形态）
    const PACKAGES = [
        {
            id: 1, title: '200 分钟标准包', minutes: 200, max_members: 10, validity_days: 30,
            original_price: '80.00', price: '60.00', member_price: '50.00',
            status: '1', displayorder: 0, remark: '入门款', holding_count: 3
        },
        {
            id: 2, title: '500 分钟专业包', minutes: 500, max_members: 0, validity_days: 0,
            original_price: '300.00', price: '260.00', member_price: '0.00',
            status: '0', displayorder: 1, remark: '', holding_count: 0
        }
    ];

    const page = makePage(
        'views/site/console/package.blade.php',
        'public/assets/js/console/vue3/package-1.0.1.js',
        { apiUrl: '/console/m/swa_meeting/package' },
        (opt) => opt === 'json'
            ? { code: 0, data: { list: PACKAGES, total: 2, page: 1, size: 20 } }
            : { code: 0, data: null }
    );
    const { dom, requests } = page;
    await tick(150);
    const doc = dom.window.document;

    console.log('\n【A】列表渲染');
    check('[A1] 首屏请求 opt=json', requests.some((r) => r.opt === 'json'));
    check('[A2] 渲染 2 个套餐', doc.querySelectorAll('tbody tr').length === 2);
    const body = doc.querySelector('tbody').textContent.replace(/\s+/g, ' ');
    check('[A3] 名称 / 时长 / 单场上限 / 有效期', /200 分钟标准包/.test(body) && /3 小时/.test(body) && /10 人/.test(body) && /30 天/.test(body), body.slice(0, 160));
    check('[A4] 持有人数展示', /3 人/.test(body), body.slice(0, 200));
    check('[A5] 无条件套餐显示「不限 / 永久」', /不限/.test(body) && /永久/.test(body));
    check('[A6] 分页总数', /共 2 个套餐/.test(doc.body.textContent.replace(/\s+/g, ' ')));

    console.log('\n【B】状态开关与数据挂钩（SM-020）');
    const toggles = doc.querySelectorAll('tbody button[role=switch]');
    check('[B1] 每行有开关', toggles.length === 2, 'count=' + toggles.length);
    const sw1 = toggles[0], sw2 = toggles[1];
    check('[B2] 字符串 status="1" 渲染为开启态（绿色 + aria-checked=true）',
        !!sw1 && /bg-emerald-500/.test(sw1.className) && sw1.getAttribute('aria-checked') === 'true',
        sw1 ? 'class=' + sw1.className + ' aria=' + sw1.getAttribute('aria-checked') : '未找到');
    check('[B3] 字符串 status="0" 渲染为下架态（灰色 + aria-checked=false）',
        !!sw2 && /bg-gray-300/.test(sw2.className) && sw2.getAttribute('aria-checked') === 'false',
        sw2 ? 'class=' + sw2.className : '未找到');

    if (sw1) {
        sw1.click();
        await tick(90);
    }
    const tog = requests.find((r) => r.opt === 'toggle');
    check('[B4] 点击提交 opt=toggle 且带 id', !!tog && tog.params.get('id') === '1', tog ? String(tog.params) : '未请求');
    const sw1After = doc.querySelectorAll('tbody button[role=switch]')[0];
    check('[B5] 已上架的点一下翻转为下架态（灰色）',
        !!sw1After && /bg-gray-300/.test(sw1After.className) && sw1After.getAttribute('aria-checked') === 'false',
        sw1After ? 'class=' + sw1After.className : '未找到');

    console.log('\n【C】操作入口');
    const editLink = doc.querySelector('tbody a');
    check('[C1] 编辑链接指向 opt=edit 且带 id', !!editLink && /opt=edit&id=1/.test(editLink.getAttribute('href')), editLink && editLink.getAttribute('href'));
    const delBtn = Array.from(doc.querySelectorAll('tbody button')).filter((b) => (b.textContent || '').trim() === '删除');
    check('[C2] 每行有删除按钮', delBtn.length === 2, 'count=' + delBtn.length);
    if (delBtn[0]) {
        delBtn[0].click();
        await tick(80);
    }
    check('[C3] 删除前二次确认提示仍被持有不可删', confirmTexts.some((t) => /持有/.test(t)), confirmTexts.join(' / '));
    check('[C4] 提交 opt=delete', requests.some((r) => r.opt === 'delete'));

    console.log('\n' + '─'.repeat(66));
    console.log('结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit(fail ? 1 : 0);
}

run().catch((e) => { console.error(e); process.exit(1); });
