// Full-page screenshot and video poster through Edge (Chrome DevTools Protocol).
// usage: node cdp-shot.mjs page <url> <out.png> [width]   |   node cdp-shot.mjs poster <videoUrl> <out.jpg> [second]
import { spawn } from 'node:child_process';
import { writeFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [mode, url, out, extra] = process.argv.slice(2);
const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 9333;
const profile = mkdtempSync(join(tmpdir(), 'edge-cdp-'));
const edge = spawn(EDGE, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--mute-audio', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

let target;
for (let i = 0; i < 50 && !target; i++) {
  await sleep(200);
  try { target = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find((t) => t.type === 'page'); } catch {}
}
if (!target) { console.error('no edge'); edge.kill(); process.exit(1); }

const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener('open', r));
let id = 0; const waiting = new Map(); const events = [];
ws.addEventListener('message', (m) => { const d = JSON.parse(m.data); if (d.id && waiting.has(d.id)) { waiting.get(d.id)(d); waiting.delete(d.id); } else events.push(d); });
const send = (method, params = {}) => new Promise((r) => { const n = ++id; waiting.set(n, r); ws.send(JSON.stringify({ id: n, method, params })); });
const evalJs = async (expression) => (await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true })).result?.result?.value;

try {
  if (mode === 'page') {
    const width = Number(extra) || 1440;
    await send('Page.enable');
    await send('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: false });
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    await send('Page.navigate', { url });
    await sleep(5000);
    // scroll through so lazy images load, then back to the top
    await evalJs(`(async () => { for (let y = 0; y < document.documentElement.scrollHeight; y += 700) { scrollTo(0, y); await new Promise(r => setTimeout(r, 150)); } scrollTo(0, 0); await new Promise(r => setTimeout(r, 1500)); })()`);
    const h = await evalJs('document.documentElement.scrollHeight');
    const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width, height: Math.min(h, 8000), scale: 1 } });
    writeFileSync(out, Buffer.from(shot.result.data, 'base64'));
    console.log('page', width, 'x', Math.min(h, 8000), 'of', h);
  } else {
    const at = Number(extra) || 1;
    await send('Page.navigate', { url: new URL(url).origin + '/robots.txt' });
    await sleep(1500);
    const data = await evalJs(`new Promise((ok, fail) => {
      const v = document.createElement('video'); v.muted = true; v.preload = 'auto'; v.src = ${JSON.stringify(url)};
      v.addEventListener('error', () => fail('video error ' + (v.error && v.error.code) + ' ' + (v.error && v.error.message)));
      v.addEventListener('loadedmetadata', () => { v.currentTime = Math.min(${at}, v.duration / 2); });
      v.addEventListener('seeked', () => { const c = document.createElement('canvas'); c.width = v.videoWidth; c.height = v.videoHeight;
        c.getContext('2d').drawImage(v, 0, 0); ok(JSON.stringify({ w: v.videoWidth, h: v.videoHeight, d: v.duration, img: c.toDataURL('image/jpeg', 0.86) })); });
    })`);
    const j = JSON.parse(data);
    writeFileSync(out, Buffer.from(j.img.split(',')[1], 'base64'));
    console.log('poster', j.w, 'x', j.h, 'duration', j.d);
  }
} finally { ws.close(); edge.kill(); }
