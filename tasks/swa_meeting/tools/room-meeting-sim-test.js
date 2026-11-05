/**
 * 会议页 JS 行为仿真测试
 * 在不依赖浏览器的前提下，模拟：
 *  1) Vue 2 的 initMethods 语义（methods 里的非函数项 → noop 空函数，truthy）
 *  2) TRTC Stream 的单容器播放语义（换容器必须先 stop；stop 后短时间内 play 会报 duplicated play）
 *  3) 极简 DOM（getElementById / querySelector / appendChild）
 * 用法：node room-meeting-test.js <被测文件路径>
 */
const fs = require('fs');
const path = require('path');

const target = process.argv[2];
if (!target) { console.error('用法: node room-meeting-test.js <js文件>'); process.exit(1); }

// ─── 极简 DOM ───
const containers = new Map();
class VideoEl {
  constructor(uid) { this.uid = uid; this.attrs = { 'data-stream-userid': uid }; this.parentNode = null; }
  setAttribute(k, v) { this.attrs[k] = v; }
  getAttribute(k) { return this.attrs[k]; }
}
class Container {
  constructor(id) { this.id = id; this.videos = []; }
  removeChild(node) {
    const i = this.videos.indexOf(node);
    if (i >= 0) this.videos.splice(i, 1);
    node.parentNode = null;
  }
  querySelector(sel) {
    // 支持 'video' / 'video,canvas' / 'video[data-stream-userid="x"]' 简化解析
    const parts = String(sel).split(',').map(s => s.trim());
    for (const p of parts) {
      if (p === 'video' || p === 'canvas') {
        if (this.videos.length) return this.videos[0];
        continue;
      }
      const m = /^video\[data-stream-userid="(.+)"\]$/.exec(p);
      if (m) {
        const hit = this.videos.find(v => v.attrs['data-stream-userid'] === m[1]);
        if (hit) return hit;
      }
    }
    return null;
  }
  querySelectorAll(sel) {
    const parts = String(sel).split(',').map(s => s.trim());
    if (parts.includes('video')) return this.videos.slice();
    return [];
  }
}
function ensureContainer(id) {
  if (!containers.has(id)) containers.set(id, new Container(id));
  return containers.get(id);
}
class FakeElement {
  constructor(id) { this.children = []; this.videos = []; this._id = id || ''; this.style = { cssText: '' }; }
  querySelector(sel) { return this.videos[0] || null; }
  querySelectorAll(sel) { return (String(sel).includes('video')) ? this.videos.slice() : []; }
  appendChild(node) { node.parentNode = this; this.children.push(node); }
  removeChild(node) {
    const i = this.children.indexOf(node);
    if (i >= 0) this.children.splice(i, 1);
    node.parentNode = null;
  }
  remove() {}
}

let dynamicId = 0;

// ─── DOM 桩：createElement 创建的元素设置 id 后自动可被 getElementById 查到 ───
function makeDynamicElement() {
  const el = new FakeElement('');
  Object.defineProperty(el, 'id', {
    get() { return this._id; },
    set(v) {
      this._id = v;
      // 模拟真实 DOM：元素插入文档后按 id 可寻址（需先 appendChild，这里直接注册）
      containers.set(v, el);
    },
    configurable: true
  });
  return el;
}

global.document = {
  getElementById(id) { return containers.get(id) || null; },
  querySelector() { return null; },
  querySelectorAll() { return []; },
  createElement() { return makeDynamicElement(); },
  addEventListener() {},
  head: { appendChild() {} },
  body: { appendChild() {} }
};
global.window = global;
global.window.addEventListener = function() {};
global.localStorage = { getItem: () => null, setItem: () => {}, removeItem: () => {} };
global.navigator = {};
global.location = { search: '' };
global.fetch = () => Promise.resolve({ json: () => Promise.resolve({}) });

// ─── TRTC Stream 仿真（单容器 + stop 后短时间不可 play）──
const TEARDOWN_MS = 50;
function makeStream(uid) {
  return {
    uid, playingIn: null, stopAt: 0, rejections: [], videoUnmuted: 0, videoMuted: 0,
    getUserId() { return uid; },
    hasVideo() { return true; },
    hasAudio() { return true; },
    muteVideo() { this.videoMuted++; },
    unmuteVideo() { this.videoUnmuted++; },
    stop() {
      this.stopAt = Date.now();
      this.playingIn = null;
      return Promise.resolve();
    },
    close() { return Promise.resolve(); },
    play(containerId) {
      const self = this;
      if (Date.now() - this.stopAt < TEARDOWN_MS) {
        const err = new Error('duplicated play() call');
        this.rejections.push(err.message);
        return Promise.reject(err);
      }
      const el = containers.get(containerId);
      if (!el) return Promise.reject(new Error('container not found: ' + containerId));
      if (this.playingIn && this.playingIn !== containerId) {
        const old = containers.get(this.playingIn);
        if (old) {
          // SDK 换容器：旧容器里的 video 节点被摘除（新节点挂到新容器）
          old.videos.slice().forEach(v => { v.parentNode = null; });
          old.videos.length = 0;
        }
      }
      if (!el.videos.length) {
        const v = new VideoEl(uid);
        v.parentNode = el;   // 模拟真实 DOM：挂载后元素属于容器，可被 _purgeVideos 摘除
        el.videos.push(v);
      }
      this.playingIn = containerId;
      return Promise.resolve();
    }
  };
}

// ─── Vue 桩：捕获 options ───
let captured = null;
global.Vue = function(options) { captured = options; return {}; };

global.__MEETING_CONFIG__ = {
  roomId: 123, userId: 'me', isAudioOnly: false, isAdmin: true,
  roomTitle: 't', adminUserid: 'me', sdkAppId: 1, userSig: 'x'
};
global.TRTC = { createClient() { return { on() {}, join: () => Promise.resolve() }; }, createStream() { return makeStream('me'); } };

// 载入被测文件
const code = fs.readFileSync(target, 'utf8');
new Function('require', code)(require);
if (!captured) { console.error('未捕获到 Vue options'); process.exit(1); }

// ─── 按 Vue 2 语义构建 vm ───
function noop() {}
function buildVm() {
  const vm = {};
  const data = JSON.parse(JSON.stringify(captured.data || {}));
  Object.keys(data).forEach(k => { vm[k] = data[k]; });
  // Vue 2.7 initMethods：非函数项 → vm[key] = noop（truthy）
  Object.keys(captured.methods || {}).forEach(k => {
    const v = captured.methods[k];
    vm[k] = typeof v === 'function' ? v.bind(vm) : noop;
  });
  Object.keys(captured.computed || {}).forEach(k => {
    Object.defineProperty(vm, k, { get: captured.computed[k].bind(vm), configurable: true });
  });
  vm.$nextTick = cb => setTimeout(cb, 0);
  vm.$set = (o, k, v) => { o[k] = v; };
  vm.$delete = (o, k) => { delete o[k]; };
  if (!vm.playTargets) vm.playTargets = {};   // 1.0.3 无此字段，仅为让对照组能跑完
  return vm;
}

const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
function check(name, ok, extra) {
  if (ok) { pass++; console.log('  ✓ ' + name); }
  else { fail++; console.log('  ✗ ' + name + (extra !== undefined ? '  → ' + JSON.stringify(extra) : '')); }
}

(async function() {
  console.log('被测文件: ' + path.basename(target) + '\n');

  // ── 1. layoutTimer 是否被 Vue 污染 ──
  const vm = buildVm();
  check('layoutTimer 初始值为 null（未被 initMethods 换成 noop）', vm.layoutTimer === null,
        { type: typeof vm.layoutTimer, value: String(vm.layoutTimer).slice(0, 40) });

  // ── 2. updateLayout 防抖是否真的会执行 _doUpdateLayout ──
  let layoutCalls = 0;
  const origDo = vm._doUpdateLayout.bind(vm);
  vm._doUpdateLayout = function() { layoutCalls++; return origDo.apply(null, arguments); };
  vm.myUserId = 'me';
  vm.audioUsers = [{ userid: 'me' }, { userid: 'u1' }];
  vm.updateLayout();
  await sleep(300);
  check('updateLayout() 后 _doUpdateLayout 被执行', layoutCalls === 1, { layoutCalls });

  // 连续多次调用只执行一次（尾随防抖）
  vm.updateLayout(); vm.updateLayout(); vm.updateLayout();
  await sleep(350);
  check('连续 3 次调用只合并执行 1 次', layoutCalls === 2, { layoutCalls });

  // ── 3. 宫格行列计算 ──
  async function gridOf(n) {
    const v = buildVm();
    v.myUserId = 'me';
    v.audioUsers = Array.from({ length: n }, (_, i) => ({ userid: i === 0 ? 'me' : 'u' + i }));
    v.remoteStreams = {};
    for (let i = 1; i < n; i++) v.remoteStreams['u' + i] = makeStream('u' + i);
    v.updateLayout();
    await sleep(250);
    return v.gridRows + 'x' + v.gridCols;
  }
  check('1 人 → 2x2（≤4人一律4宫格）', (await gridOf(1)) === '2x2', await gridOf(1));
  check('2 人 → 2x2（竖屏不再细长分屏）', (await gridOf(2)) === '2x2', await gridOf(2));
  check('4 人 → 2x2', (await gridOf(4)) === '2x2', await gridOf(4));
  check('6 人 → 3x3（5-9人九宫格）', (await gridOf(6)) === '3x3', await gridOf(6));
  check('9 人 → 3x3', (await gridOf(9)) === '3x3', await gridOf(9));
  check('12 人 → 4x3', (await gridOf(12)) === '4x3', await gridOf(12));

  // ── 4. 聚焦不被成员变动踢回宫格 ──
  const vf = buildVm();
  vf.myUserId = 'me';
  vf.audioUsers = [{ userid: 'me' }, { userid: 'u1' }];
  vf.remoteStreams = { u1: makeStream('u1') };
  vf.focusUserId = 'u1';
  vf.layoutMode = 'focus';
  vf.showMemberList = true;
  vf.updateLayout();
  await sleep(250);
  check('聚焦中成员变动不退出聚焦', vf.layoutMode === 'focus' && vf.focusUserId === 'u1',
        { mode: vf.layoutMode, focus: vf.focusUserId });
  check('成员面板不会被布局刷新关掉', vf.showMemberList === true);
  vf.audioUsers = [{ userid: 'me' }];
  vf.updateLayout();
  await sleep(250);
  check('被聚焦者离开后自动回宫格', vf.layoutMode === 'grid', { mode: vf.layoutMode });

  // ── 5. 播放管线：宫格 → 聚焦 → 退出聚焦（症状 1 的核心场景）──
  containers.clear();
  ensureContainer('remote_vid_u1');
  ensureContainer('focus_vid_u1');
  const stream1 = makeStream('u1');
  const vp = buildVm();
  vp.myUserId = 'me';
  vp.audioUsers = [{ userid: 'me' }, { userid: 'u1' }];
  vp.remoteStreams = { u1: stream1 };
  vp.isAudioOnly = false;

  vp.playRemoteTo('u1', 'remote_vid_u1');
  await sleep(300);
  check('远端流播放进宫格', vp.playTargets.u1 === 'remote_vid_u1' && !!ensureContainer('remote_vid_u1').videos.length,
        { targets: vp.playTargets });

  vp.focusOn('u1');
  await sleep(400);
  check('点击聚焦后流移到聚焦容器', vp.playTargets.u1 === 'focus_vid_u1' && !!ensureContainer('focus_vid_u1').videos.length,
        { targets: vp.playTargets, focusVideos: ensureContainer('focus_vid_u1').videos.length });

  vp.exitFocus();
  await sleep(500);
  check('退出聚焦后宫格重新出画（旧版此处只剩头像）',
        vp.playTargets.u1 === 'remote_vid_u1' && !!ensureContainer('remote_vid_u1').videos.length,
        { targets: vp.playTargets, gridVideos: ensureContainer('remote_vid_u1').videos.length });
  check('全程无 duplicated play 报错', stream1.rejections.length === 0, stream1.rejections);

  // ── 6. 自己视频：宫格 → 聚焦 → 退出 ──
  containers.clear();
  ensureContainer('remote_vid_me');
  ensureContainer('focus_vid_me');
  const selfStream = makeStream('me');
  const vs = buildVm();
  vs.myUserId = 'me';
  vs.isAudioOnly = false;
  vs.rtcStream = selfStream;
  vs.audioUsers = [{ userid: 'me' }, { userid: 'u1' }];
  vs.playLocalTo('remote_vid_me');
  await sleep(300);
  check('自己视频播放进宫格', vs.playTargets.__self__ === 'remote_vid_me' && !!ensureContainer('remote_vid_me').videos.length);
  vs.layoutMode = 'grid';
  vs.focusOn('me');
  await sleep(400);
  check('聚焦自己后流移到聚焦容器', vs.playTargets.__self__ === 'focus_vid_me');
  vs.exitFocus();
  await sleep(500);
  check('退出聚焦后自己画面恢复', vs.playTargets.__self__ === 'remote_vid_me' && !!ensureContainer('remote_vid_me').videos.length,
        { targets: vs.playTargets, videos: ensureContainer('remote_vid_me').videos.length });
  check('自己视频全程无 duplicated play 报错', selfStream.rejections.length === 0, selfStream.rejections);

  // ── 6b. 关闭视频：头像占位 + 不被健康检查自愈 ──
  containers.clear();
  ensureContainer('remote_vid_me');
  const camStream = makeStream('me');
  const vc = buildVm();
  vc.myUserId = 'me';
  vc.isAudioOnly = false;
  vc.rtcStream = camStream;
  vc.audioUsers = [{ userid: 'me' }];
  vc.playLocalTo('remote_vid_me');
  await sleep(300);
  check('关视频前自己画面在播', vc.playTargets.__self__ === 'remote_vid_me');
  vc._setCam(false);
  await sleep(300);
  check('关视频后画面停止且头像占位（playTargets 清空）', vc.playTargets.__self__ == null && vc.camOn === false,
        { targets: vc.playTargets, camOn: vc.camOn });
  vc.playLocalTo('remote_vid_me');   // 关闭期间不该重播
  await sleep(300);
  check('关视频期间 playLocalTo 不重播', vc.playTargets.__self__ == null && ensureContainer('remote_vid_me').videos.length === 0,
        { targets: vc.playTargets, videos: ensureContainer('remote_vid_me').videos.length });
  vc._healthCheck();   // 健康检查不得把关掉的摄像头自愈回来
  await sleep(100);
  check('健康检查不自愈已关闭的摄像头', vc.camOn === false && (vc.rtcStream.videoUnmuted || 0) === 0,
        { camOn: vc.camOn, unmuted: camStream.videoUnmuted || 0 });
  vc._setCam(true);
  vc.playLocalTo('remote_vid_me');
  await sleep(400);
  check('重新开视频后画面恢复', vc.playTargets.__self__ === 'remote_vid_me' && ensureContainer('remote_vid_me').videos.length > 0);

  // ── 7. 远端流是 $set 进来的（响应式）──
  const vr = buildVm();
  const sets = [];
  vr.$set = (o, k, v) => { sets.push(k); o[k] = v; };
  // 直接验证源码里 stream-subscribed 使用 $set
  const src = fs.readFileSync(target, 'utf8');
  check('remoteStreams 增删走 $set/$delete', src.includes('$set(self.remoteStreams') && src.includes('$delete(this.remoteStreams'), sets);

  // ── 8. 语音会议：远端流播到离屏隐藏容器（SM-009 回归修复）──
  containers.clear();
  const voiceStream = makeStream('u1');
  const va = buildVm();
  va.myUserId = 'me';
  va.isAudioOnly = true;
  va.audioUsers = [{ userid: 'me' }, { userid: 'u1' }];
  va.remoteStreams = { u1: voiceStream };
  va.gridRows = 1; va.gridCols = 1;
  // 模拟 stream-subscribed 的 isAudioOnly 分支
  va._playAudioOnlyStream('u1');
  await sleep(400);
  check('语音会议远端流播到离屏容器 remote_hidden_u1', va.playTargets.u1 === 'remote_hidden_u1', { targets: va.playTargets });
  check('离屏容器里有媒体元素（音频在播）', !!(containers.get('remote_hidden_u1') && containers.get('remote_hidden_u1').videos.length));
  va.updateLayout();   // 语音会议布局应跳过，不出宫格
  await sleep(300);
  check('语音会议布局跳过（不渲染宫格）', va.gridRows === 1 && va.gridCols === 1, { rows: va.gridRows, cols: va.gridCols });
  // 健康检查：音频元素丢失自动重播
  containers.delete('remote_hidden_u1');
  va._healthCheck();
  await sleep(500);
  check('语音健康检查：音频元素丢失自动重播', !!(containers.get('remote_hidden_u1') && containers.get('remote_hidden_u1').videos.length));

  // ── 9. 远端关摄像头（mute-video 信令）：本端摘 video 元素 + 头像占位，不黑屏 ──
  containers.clear();
  ensureContainer('remote_vid_u1');
  ensureContainer('focus_vid_u1');
  const camOffStream = makeStream('u1');
  const vmr = buildVm();
  vmr.myUserId = 'me';
  vmr.isAudioOnly = false;
  vmr.audioUsers = [{ userid: 'me' }, { userid: 'u1' }];
  vmr.remoteStreams = { u1: camOffStream };
  vmr.playRemoteTo('u1', 'remote_vid_u1');
  await sleep(500);   // 等 _selfCheckAfterPlay 确认画面（cellVideoOn=true）
  check('远端摄像头画面在播', vmr.playTargets.u1 === 'remote_vid_u1' && ensureContainer('remote_vid_u1').videos.length > 0);
  vmr.onRemoteCamChange('u1', true);   // 模拟 TRTC mute-video 事件
  await sleep(100);
  check('mute-video 后 video 元素被摘除（黑帧源移除）', ensureContainer('remote_vid_u1').videos.length === 0);
  check('mute-video 后头像层恢复占位（cellVideoOn=false）', !vmr.cellVideoOn['remote_vid_u1'], { cellVideoOn: vmr.cellVideoOn });
  check('成员 camOff 已标记（角标显示）', vmr.audioUsers[1].camOff === true);
  // 宫格重排不得把已关摄像头的远端画面重播回来
  vmr.layoutMode = 'grid';
  vmr.rerenderGrid();
  await sleep(500);
  check('宫格重排不重播已关摄像头的远端画面', ensureContainer('remote_vid_u1').videos.length === 0);
  // 健康检查也不自愈（否则 8 秒后黑帧回来盖住头像）
  vmr._healthCheck();
  await sleep(300);
  check('健康检查不自愈已关摄像头的远端成员', ensureContainer('remote_vid_u1').videos.length === 0);
  // 恢复摄像头
  vmr.onRemoteCamChange('u1', false);   // unmute-video → updateLayout 重播
  await sleep(900);
  check('unmute-video 后画面重播回来', vmr.playTargets.u1 === 'remote_vid_u1' && ensureContainer('remote_vid_u1').videos.length > 0,
        { targets: vmr.playTargets, videos: ensureContainer('remote_vid_u1').videos.length });

  console.log('\n结果: ' + pass + ' 通过 / ' + fail + ' 失败');
  process.exit(fail ? 1 : 0);
})();
