/**
 * console-image-picker-test.js — 控制台图片选择器（MeetCore.imagePicker）行为测试
 *
 * 背景（SM-017）：会员头像原来是个纯文本输入框，让运营手填完整图片 URL：
 *   - 库里存的是 https://站点/storage/... 整串地址，换域名 / 迁移 / 切 CDN 后全部裂图
 *   - 列表页直接把库里的值塞进 <img src>，相对路径根本加载不出来
 * 现在改为存储服务图片选择器：从附件库选图 / 上传新图 / 手填地址，
 * 表单只提交 attachment 相对路径，展示统一 tomedia()。
 *
 * 覆盖：
 *  [1] 打开选择器即请求 opt=attachment_list
 *  [2] 附件库网格渲染
 *  [3] 已有值打开时预先选中
 *  [4] 点击缩略图选中 → 确定返回 { path, url }
 *  [5] 取消返回 null
 *  [6] 手填地址 → 确定原样返回
 *  [7] 搜索传 keyword
 *  [8] 翻页传 page=2
 *  [9] 切到上传面板
 *
 * 依赖：jsdom（未装时 mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom）
 * 运行：node tasks/swa_meeting/tools/console-image-picker-test.js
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
const check = (n, cond, extra) => {
    if (cond) { pass++; console.log('  \u2713 ' + n); }
    else { fail++; console.log('  \u2717 ' + n + (extra ? '\n      ' + extra : '')); }
};

const ITEMS = [
    { id: 2, filename: 'banner.png', path: '2026/11/banner.png', url: 'http://localhost/storage/2026/11/banner.png', createtime: 1762000000 },
    { id: 1, filename: 'a.jpg', path: '2026/11/a.jpg', url: 'http://localhost/storage/2026/11/a.jpg', createtime: 1762000001 }
];

function makeDom(cfg) {
    const dom = new JSDOM(
        '<!DOCTYPE html><html><head><meta name="csrf-token" content="T"></head><body>' +
        '<script type="application/json" id="pageConfig">' + JSON.stringify(cfg || {}) + '</script>' +
        '</body></html>',
        { pretendToBeVisual: true, runScripts: 'outside-only', url: 'http://localhost/' }
    );
    const w = dom.window;
    const requests = [];
    w.fetch = function (url, init) {
        init = init || {};
        const method = (init.method || 'GET').toUpperCase();
        const raw = method === 'GET' ? (String(url).split('?')[1] || '') : (init.body ? init.body.toString() : '');
        const params = new URLSearchParams(raw);
        requests.push({ method, url: String(url), params });
        const data = (cfg && cfg.fetchData) ? cfg.fetchData(params) : { list: ITEMS, total: 2, page: 1, size: 24 };
        return Promise.resolve({
            status: 200,
            text: () => Promise.resolve(JSON.stringify({ code: 0, data }))
        });
    };
    w.eval(read('public/assets/js/console/vue3/console-core-1.0.2.js'));

    const tick = (ms = 60) => new Promise((r) => setTimeout(r, ms));
    const q = (sel) => w.document.querySelector(sel);
    const qa = (sel) => Array.from(w.document.querySelectorAll(sel));
    const click = (el) => el.dispatchEvent(new w.MouseEvent('click', { bubbles: true }));
    return { dom, w, requests, tick, q, qa, click };
}

(async function run() {
    console.log('\n控制台图片选择器行为测试（真实 JS + 真实 DOM）');
    console.log('─'.repeat(70));

    console.log('\n[1-5] 附件库选择流程');
    const A = makeDom({
        apiUrl: '/console/m/swa_meeting/user',
        fetchData: (params) => {
            const page = Number(params.get('page') || 1);
            if (page > 1) {
                return { list: [{ id: 9, filename: 'p2.jpg', path: '2026/11/p2.jpg', url: 'http://localhost/storage/2026/11/p2.jpg' }], total: 30, page };
            }
            return { list: ITEMS, total: 30, page };
        }
    });

    // 已有值打开：预先选中 a.jpg
    const promise = A.w.MeetCore.imagePicker({
        value: '2026/11/a.jpg',
        valueUrl: 'http://localhost/storage/2026/11/a.jpg',
        apiUrl: '/console/m/swa_meeting/user'
    });
    await A.tick(120);

    check('[1] 打开即请求 opt=attachment_list',
        A.requests.some((r) => r.params.get('opt') === 'attachment_list'),
        A.requests.map((r) => r.params.toString()).join(' | '));
    const imgs = A.qa('[data-role=grid] img');
    check('[2] 附件库渲染 2 张缩略图', imgs.length === 2, 'count=' + imgs.length);
    check('[2b] 缩略图用后端给的 url（不是 path）',
        imgs.length > 0 && imgs[0].getAttribute('src') === 'http://localhost/storage/2026/11/banner.png',
        imgs.length ? 'src=' + imgs[0].getAttribute('src') : '');

    const selectedBefore = A.qa('[data-path]').filter((el) => /border-primary-500/.test(el.className));
    check('[3] 已有值打开时预先选中对应图片',
        selectedBefore.length === 1 && selectedBefore[0].getAttribute('data-path') === '2026/11/a.jpg',
        'selected=' + selectedBefore.map((el) => el.getAttribute('data-path')).join(','));

    // 点另一张 → 确定
    const banner = A.qa('[data-path]').filter((el) => el.getAttribute('data-path') === '2026/11/banner.png')[0];
    A.click(banner);
    await A.tick(40);
    const selectedAfter = A.qa('[data-path]').filter((el) => /border-primary-500/.test(el.className));
    check('[4a] 点击缩略图切换选中态',
        selectedAfter.length === 1 && selectedAfter[0].getAttribute('data-path') === '2026/11/banner.png',
        'selected=' + selectedAfter.map((el) => el.getAttribute('data-path')).join(','));

    A.click(A.q('[data-act=ok]'));
    const result = await promise;
    check('[4b] 确定返回 { path, url }',
        !!result && result.path === '2026/11/banner.png' && result.url === 'http://localhost/storage/2026/11/banner.png',
        JSON.stringify(result));
    check('[5a] 关闭后弹窗从文档移除', !A.q('[data-role=grid]'));

    // 取消 → null
    const p2 = A.w.MeetCore.imagePicker({ apiUrl: '/console/m/swa_meeting/user' });
    await A.tick(100);
    A.click(A.q('[data-act=cancel]'));
    check('[5b] 取消返回 null', (await p2) === null);

    console.log('\n[6-9] 手填地址 / 搜索 / 翻页 / 上传面板');
    const B = makeDom({
        apiUrl: '/console/m/swa_meeting/user',
        fetchData: (params) => {
            const page = Number(params.get('page') || 1);
            return { list: page > 1 ? [{ id: 9, filename: 'p2.jpg', path: '2026/11/p2.jpg', url: 'http://localhost/storage/2026/11/p2.jpg' }] : ITEMS, total: 30, page };
        }
    });
    const p3 = B.w.MeetCore.imagePicker({ apiUrl: '/console/m/swa_meeting/user' });
    await B.tick(120);

    // 手填外链
    const manual = B.q('[data-role=manual]');
    manual.value = 'https://cdn.example.com/avatar.png';
    B.click(B.q('[data-act=ok]'));
    const manualResult = await p3;
    check('[6] 手填地址后确定原样返回',
        !!manualResult && manualResult.path === 'https://cdn.example.com/avatar.png',
        JSON.stringify(manualResult));

    // 搜索
    const p4 = B.w.MeetCore.imagePicker({ apiUrl: '/console/m/swa_meeting/user' });
    await B.tick(120);
    B.q('[data-role=kw]').value = 'banner';
    B.click(B.q('[data-act=search]'));
    await B.tick(120);
    const kwReq = B.requests.filter((r) => r.params.get('opt') === 'attachment_list').pop();
    check('[7] 搜索传 keyword', !!kwReq && kwReq.params.get('keyword') === 'banner',
        kwReq ? kwReq.params.toString() : '无请求');

    // 翻页
    const nextBtn = B.qa('[data-page]').filter((el) => Number(el.getAttribute('data-page')) === 2)[0];
    check('[8a] 有下一页按钮', !!nextBtn);
    if (nextBtn) {
        B.click(nextBtn);
        await B.tick(120);
        const pageReq = B.requests.filter((r) => r.params.get('opt') === 'attachment_list').pop();
        check('[8b] 翻页传 page=2', !!pageReq && pageReq.params.get('page') === '2',
            pageReq ? pageReq.params.toString() : '无请求');
    }

    // 上传面板
    B.click(B.qa('[data-tab]').filter((el) => el.getAttribute('data-tab') === 'upload')[0]);
    await B.tick(40);
    const uploadPane = B.q('[data-pane=upload]');
    check('[9] 切换到上传面板（附件库面板隐藏）',
        !!uploadPane && !/hidden/.test(uploadPane.className) &&
        /hidden/.test(B.q('[data-pane=list]').className));
    check('[9b] 上传面板有 5MB 提示', B.w.document.body.textContent.indexOf('不超过 5MB') >= 0);

    B.click(B.q('[data-act=cancel]'));

    console.log('\n[10] 上传封装（multipart）');
    const C = makeDom({ apiUrl: '/console/m/swa_meeting/user' });
    let captured = null;
    C.w.fetch = function (url, init) {
        captured = { url: String(url), init: init };
        return Promise.resolve({
            status: 200,
            text: () => Promise.resolve(JSON.stringify({ code: 0, data: { path: '2026/11/up.jpg', url: 'http://localhost/storage/2026/11/up.jpg' } }))
        });
    };
    const fd = new C.w.FormData();
    fd.append('opt', 'attachment_upload');
    fd.append('file', new C.w.Blob(['x'], { type: 'image/png' }), 'a.png');
    const up = await C.w.MeetCore.upload('/console/m/swa_meeting/user', fd);
    check('[10a] upload 用 POST 提交 FormData',
        !!captured && String(captured.init.method).toUpperCase() === 'POST' && captured.init.body instanceof C.w.FormData);
    check('[10b] 不手写 Content-Type（交给浏览器补 boundary）',
        !!captured && !Object.keys(captured.init.headers || {}).some((h) => /content-type/i.test(h)),
        captured ? JSON.stringify(captured.init.headers) : '');
    check('[10c] 返回解析后的 data', !!up && up.path === '2026/11/up.jpg', JSON.stringify(up));

    console.log('\n' + '─'.repeat(70));
    console.log('结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit(fail ? 1 : 0);
})().catch((e) => {
    console.error('测试异常：', e);
    process.exit(1);
});
