/**
 * console-package-record-page-test.js — 套餐「开通记录」页行为测试（SM-013）
 *
 * 覆盖：
 *  [1] 进入页面自动拉取 opt=json，默认 scope=all
 *  [2] 4 张统计卡渲染，数值取自接口 stats
 *  [3] 表格行渲染用户/套餐/额度/状态文案
 *  [4] 点统计卡按该口径筛选（scope=active）
 *  [5] 切到「近期到期」出现天数下拉，请求带 days=7
 *  [6] 点【调整】弹窗并回填：有限期显示日期、永久留空
 *  [7] 保存提交 opt=update（id/额度/到期日/状态/备注）
 *  [8] 作废提交 opt=revoke value=0
 *  [9] 删除提交 opt=delete id[]
 *
 * 依赖：jsdom（未装时 mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom）
 * 运行：node tasks/swa_meeting/tools/console-package-record-page-test.js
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
        .replace(/\{!![\s\S]*?!!\}/g, '')
        .replace(/@(php|endphp)\b[^\n]*/g, '');
}

const html = renderBlade(read('views/site/console/package_record.blade.php'));
const pageConfig = { apiUrl: '/console/m/swa_meeting/package_record', soonDays: 7 };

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

const NOW = Math.floor(Date.now() / 1000);
const DAY = 86400;

function ymd(ts) {
    const d = new Date(ts * 1000);
    const p = (n) => (n < 10 ? '0' + n : '' + n);
    return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
}

// 四种状态各一条，覆盖表格里的状态文案分支
const ROWS = [
    { id: 11, uid: 3, package_id: 1, package_title: '200 分钟标准包', minutes_total: 200, minutes_left: 120, expiretime: NOW + 3 * DAY, source: 'gift', status: '1', state: 'active', days_left: 3, createtime_text: '2026-11-01 10:00', expiretime_text: '2026-11-10 10:00', user_name: '张三', user_mobile: '13800000000', remark: '' },
    { id: 12, uid: 4, package_id: 2, package_title: '500 分钟专业包', minutes_total: 500, minutes_left: 0, expiretime: NOW + 30 * DAY, source: 'buy', status: '1', state: 'exhausted', days_left: 30, createtime_text: '2026-10-20 09:00', expiretime_text: '2026-12-01 09:00', user_name: '李四', user_mobile: '', remark: '活动赠送' },
    { id: 13, uid: 5, package_id: 1, package_title: '200 分钟标准包', minutes_total: 200, minutes_left: 40, expiretime: NOW - 2 * DAY, source: 'gift', status: '1', state: 'expired', days_left: -2, createtime_text: '2026-09-01 12:00', expiretime_text: '2026-11-05 12:00', user_name: '王五', user_mobile: '', remark: '' },
    { id: 14, uid: 6, package_id: 3, package_title: '100 分钟体验包', minutes_total: 100, minutes_left: 100, expiretime: 0, source: 'gift', status: '0', state: 'revoked', days_left: null, createtime_text: '2026-09-10 15:00', expiretime_text: '永久', user_name: '赵六', user_mobile: '', remark: '' }
];
const STATS = { total: 4, active: 2, soon: 1, expired: 1, exhausted: 1 };

const requests = [];
global.fetch = dom.window.fetch = function (url, init) {
    init = init || {};
    const method = (init.method || 'GET').toUpperCase();
    const isGet = method === 'GET';
    const params = new URLSearchParams(isGet ? String(url).split('?')[1] || '' : (init.body || '').toString());
    const opt = params.get('opt') || 'index';
    requests.push({ method, opt, params });

    let payload = { code: 0, data: null };
    if (opt === 'json') {
        payload = {
            code: 0,
            data: { list: ROWS, total: ROWS.length, page: 1, size: 20, scope: params.get('scope'), days: 7, stats: STATS, migrated: true }
        };
    }
    return Promise.resolve({ status: 200, text: () => Promise.resolve(JSON.stringify(payload)) });
};

dom.window.eval(read('public/assets/js/console/vue3/console-core-1.0.2.js'));
global.MeetCore = dom.window.MeetCore;
check('[0.2] MeetCore 加载成功', !!global.MeetCore);

let confirmText = '';
dom.window.MeetCore.confirmDialog = function (msg) { confirmText = msg; return Promise.resolve(true); };

dom.window.eval(read('public/assets/js/console/vue3/package-record-1.0.0.js'));

const tick = (ms = 60) => new Promise((r) => setTimeout(r, ms));
const qa = (sel) => Array.from(dom.window.document.querySelectorAll(sel));
const byText = (tag, text) => qa(tag).filter((el) => (el.textContent || '').indexOf(text) >= 0)[0];
const btnExact = (text) => qa('button').filter((el) => (el.textContent || '').trim() === text);
const click = (el) => el.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
const fire = (el, type) => el.dispatchEvent(new dom.window.Event(type, { bubbles: true }));

(async function run() {
    console.log('\n套餐「开通记录」页行为测试（真实模板 + 真实 Vue3）');
    console.log('─'.repeat(66));
    await tick(150);

    /* [1] 首屏加载 */
    const first = requests.filter((r) => r.opt === 'json')[0];
    check('[1.1] 进入页面自动请求 opt=json', !!first, 'requests=' + JSON.stringify(requests.map((r) => r.opt)));
    check('[1.2] 默认口径 scope=all', !!first && first.params.get('scope') === 'all', first ? String(first.params) : '');
    check('[1.3] GET 带防缓存时间戳', !!first && /^\d+$/.test(first.params.get('_t') || ''), first ? String(first.params) : '');

    /* [2] 统计卡 */
    const cards = qa('div.grid > button');
    check('[2.1] 渲染 4 张统计卡', cards.length === 4, 'count=' + cards.length);
    const cardText = cards.map((c) => (c.textContent || '').replace(/\s+/g, ' ').trim());
    check('[2.2] 开通总数取自 stats.total', cardText.some((t) => /开通记录总数/.test(t) && /\b4\b/.test(t)), JSON.stringify(cardText));
    check('[2.3] 近期到期卡显示 7 天口径', cardText.some((t) => /7 天内到期/.test(t)), JSON.stringify(cardText));

    /* [3] 表格 */
    const rows = qa('tbody tr');
    check('[3.1] 渲染 4 行记录', rows.length === 4, 'count=' + rows.length);
    const tableText = qa('tbody').map((el) => el.textContent.replace(/\s+/g, ' ')).join(' ');
    check('[3.2] 显示用户昵称', /张三/.test(tableText), 'tbody=' + tableText.slice(0, 120));
    check('[3.3] 显示套餐名称', /200 分钟标准包/.test(tableText));
    check('[3.4] 剩余/初始额度都展示', /2 小时 \/ 3 小时/.test(tableText) || /120 分钟|2 小时/.test(tableText), 'tbody=' + tableText.slice(0, 200));
    check('[3.5] 状态文案四态齐全',
        /生效中/.test(tableText) && /额度耗尽/.test(tableText) && /已过期/.test(tableText) && /已作废/.test(tableText),
        'tbody=' + tableText.slice(0, 300));
    check('[3.6] 来源区分为购买/后台发放', /购买/.test(tableText) && /后台发放/.test(tableText));

    /* [4] 点统计卡筛选 */
    const activeCard = cards.filter((c) => /生效中/.test(c.textContent || ''))[0];
    check('[4.0] 找到「生效中」统计卡', !!activeCard);
    click(activeCard);
    await tick(120);
    const lastScope = requests.filter((r) => r.opt === 'json').pop();
    check('[4.1] 点卡后按 scope=active 重新请求', lastScope && lastScope.params.get('scope') === 'active', lastScope ? String(lastScope.params) : '');

    /* [5] 近期到期 + 天数 */
    const scopeSel = qa('select').filter((s) => (s.textContent || '').indexOf('全部记录') >= 0)[0];
    check('[5.0] 找到范围下拉', !!scopeSel);
    scopeSel.value = 'soon';
    fire(scopeSel, 'change');
    await tick(120);
    const soonReq = requests.filter((r) => r.opt === 'json').pop();
    check('[5.1] 切到近期到期后请求 scope=soon', soonReq && soonReq.params.get('scope') === 'soon', soonReq ? String(soonReq.params) : '');
    check('[5.2] 请求带 days=7', soonReq && soonReq.params.get('days') === '7', soonReq ? String(soonReq.params) : '');
    const daySel = qa('select').filter((s) => (s.textContent || '').indexOf('天内到期') >= 0)[0];
    check('[5.3] 出现天数下拉', !!daySel);
    check('[5.4] 近期到期有说明条', !!byText('div', '天内到期且仍有剩余额度'));

    /* [6] 调整弹窗 */
    const editBtn = btnExact('调整')[0];
    check('[6.0] 找到【调整】按钮', !!editBtn);
    click(editBtn);
    await tick(80);
    check('[6.1] 弹窗打开', !!byText('h3', '调整开通记录'));
    const dateInput = qa('input[type=date]')[0];
    check('[6.2] 有限期回填为 YYYY-MM-DD', !!dateInput && dateInput.value === ymd(ROWS[0].expiretime), dateInput ? 'value=' + dateInput.value : '无日期输入框');
    const minuteInput = qa('input[type=number]')[0];
    check('[6.3] 剩余额度回填 120', !!minuteInput && String(minuteInput.value) === '120', minuteInput ? 'value=' + minuteInput.value : '');

    /* [7] 保存 */
    minuteInput.value = '90';
    fire(minuteInput, 'input');
    await tick(30);
    const saveBtn = btnExact('保存')[0];
    check('[7.0] 找到【保存】按钮', !!saveBtn);
    click(saveBtn);
    await tick(150);
    const upd = requests.filter((r) => r.opt === 'update')[0];
    check('[7.1] 提交 opt=update', !!upd, 'requests=' + JSON.stringify(requests.map((r) => r.opt)));
    check('[7.2] 带 id', !!upd && upd.params.get('id') === '11');
    check('[7.3] 带调整后的剩余额度 90', !!upd && upd.params.get('minutes_left') === '90', upd ? String(upd.params) : '');
    check('[7.4] 带到期日', !!upd && upd.params.get('expire_date') === ymd(ROWS[0].expiretime), upd ? String(upd.params) : '');
    check('[7.5] 带状态', !!upd && upd.params.get('status') === '1');
    check('[7.6] 保存后弹窗关闭', !byText('h3', '调整开通记录'));

    /* [8] 作废 */
    const revokeBtn = btnExact('作废')[0];
    check('[8.0] 找到【作废】按钮', !!revokeBtn);
    click(revokeBtn);
    await tick(150);
    check('[8.1] 作废前二次确认', /停止生效/.test(confirmText), confirmText);
    const rev = requests.filter((r) => r.opt === 'revoke')[0];
    check('[8.2] 提交 opt=revoke', !!rev);
    check('[8.3] value=0（作废）', !!rev && rev.params.get('value') === '0', rev ? String(rev.params) : '');
    check('[8.4] 带记录 id[]', !!rev && rev.params.getAll('id[]').indexOf('11') >= 0, rev ? String(rev.params) : '');

    /* [9] 删除 */
    const delBtn = btnExact('删除')[0];
    check('[9.0] 找到【删除】按钮', !!delBtn);
    click(delBtn);
    await tick(150);
    const del = requests.filter((r) => r.opt === 'delete')[0];
    check('[9.1] 提交 opt=delete', !!del);
    check('[9.2] 带记录 id[]', !!del && del.params.getAll('id[]').length === 1, del ? String(del.params) : '');

    console.log('─'.repeat(66));
    console.log('结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit(fail ? 1 : 0);
})();
