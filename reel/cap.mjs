// cap.mjs NAME URL [startY]: a website scrolled for the reel, 1440x900, 25 frames a second, saved as frames
import { createRequire } from 'node:module'; import { mkdir, writeFile } from 'node:fs/promises';
const require = createRequire('/usr/local/lib/node_modules/'); let pw; try { pw = require('playwright'); } catch { pw = createRequire('/opt/node22/lib/node_modules/')('playwright'); }
const [name, url, secs = '6'] = process.argv.slice(2); const dir = `${import.meta.dirname}/web/${name}`; await mkdir(dir, { recursive: true });
const b = await pw.chromium.launch(); const c = await b.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1, locale: 'en-GB', timezoneId: 'Europe/London', colorScheme: 'light' });
await c.route(/google-analytics|googletagmanager|doubleclick|facebook\.(net|com)\/tr|hotjar|clarity\.ms/, (r) => r.abort());
const p = await c.newPage(); await p.goto(url, { waitUntil: 'load', timeout: 40000 }).catch(() => {}); await p.waitForTimeout(2500);
for (const t of [/^(accept|accept all|allow all|agree|got it|ok|прийняти)( cookies)?$/i]) { const x = p.getByRole('button', { name: t }).first(); if (await x.isVisible().catch(() => false)) await x.click().catch(() => {}); }
const far = await p.evaluate(async () => { const h = document.scrollingElement.scrollHeight - innerHeight; for (let y = 0; y < Math.min(h, 5200); y += 600) { scrollTo({ top: y, behavior: 'instant' }); await new Promise((r) => setTimeout(r, 160)); } scrollTo({ top: 0, behavior: 'instant' }); return h; });
await p.waitForTimeout(900);
await p.evaluate(() => { for (const input of document.querySelectorAll('input[type="email"]')) { let el = input; while (el && getComputedStyle(el).position !== 'fixed') el = el.parentElement; if (el && !el.matches('header, nav')) el.style.setProperty('display', 'none', 'important'); } document.querySelectorAll('[role="dialog"],[aria-modal="true"],dialog').forEach((e) => e.style.setProperty('display', 'none', 'important')); });
const n = Math.round(secs * 25), rate = 0.25, cam = await c.newCDPSession(p); await cam.send('Animation.enable'); await cam.send('Animation.setPlaybackRate', { playbackRate: rate });
await p.evaluate((r) => { window.__f = performance.now(); document.querySelectorAll('video').forEach((v) => { v.playbackRate = r; }); }, rate);
const reach = Math.min(far, 620 * secs), ease = (x) => x * x * (3 - 2 * x);
for (let i = 0; i < n; i++) { const y = Math.round(reach * ease(i / (n - 1)) * 0.5 + reach * (i / (n - 1)) * 0.5);
  await p.evaluate(async ([y, ms, r]) => { scrollTo({ top: y, behavior: 'instant' }); do await new Promise(requestAnimationFrame); while (performance.now() - window.__f < ms); }, [y, (i * 40) / rate / 1.6, rate]);
  const { data } = await cam.send('Page.captureScreenshot', { format: 'jpeg', quality: 93, optimizeForSpeed: true }); await writeFile(`${dir}/${String(i).padStart(4, '0')}.jpg`, Buffer.from(data, 'base64')); }
console.log(name, 'frames', n, 'page', far, 'reach', reach); await b.close();
