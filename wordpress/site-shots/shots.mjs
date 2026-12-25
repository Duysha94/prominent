/**
 * Photographs the websites in the studio's portfolio: the first screen on a
 * computer and on a phone, plus two inner pages of each site, and films the
 * home page being scrolled from top to bottom. A picture is replaced only when
 * the site has really changed, the film together with its first screen.
 *
 *   node shots.mjs <folder> [domain …]
 *
 * <folder> holds manifest.json and the pictures from the last run; it is
 * updated in place. WordPress (AK Brand Core → Work → Website screenshots)
 * reads that manifest once a day and puts the new pictures on the site.
 *
 * The list of sites comes from the studio's own website, so a project added
 * there is photographed by itself. sites.json next to this file is the list to
 * use when that website does not answer.
 */
import { chromium } from 'playwright';
import { createHash } from 'node:crypto';
import { mkdir, readFile, writeFile, rm, readdir, mkdtemp } from 'node:fs/promises';
import { execFile } from 'node:child_process';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const [out, ...only] = process.argv.slice(2);
if (!out) {
	console.error('Usage: node shots.mjs <folder> [domain …]');
	process.exit(1);
}
const HERE = dirname(fileURLToPath(import.meta.url));
const LIST = process.env.SITES_URL || 'https://akbrand.studio/wp-json/ak-brand/v1/sites';
const VIEWS = {
	desktop: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1.5 },
	phone: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true },
};
const GRID = [36, 24]; // The picture is compared as a grid of this many cells.
const CHANGED = 0.05; // The share of cells that must differ for a site to count as changed.
const FILM = { width: 960, height: 600, fps: 25, speed: 680, reach: 5400, days: 30 }; // Pixels of the page a second; how far down; filmed again after this many days.
const now = new Date().toISOString();

const json = async (file, fallback) => {
	try { return JSON.parse(await readFile(file, 'utf8')); } catch { return fallback; }
};

/** The websites to photograph: [{ domain, pages: ['/path/', …] }]. Asked for in the browser, as some hosts check their visitors first. */
async function sites(browser) {
	const page = await (await browser.newContext()).newPage();
	try {
		await page.goto(LIST, { timeout: 30000 });
		await admitted(page);
		const list = JSON.parse(await page.evaluate(() => document.body.innerText));
		if (Array.isArray(list) && list.length) return list;
		console.log(`There is no list at ${LIST} yet; using sites.json.`);
	} catch (e) {
		console.log(`The list at ${LIST} did not load (${String(e.message).split('\n')[0]}); using sites.json.`);
	} finally {
		await page.context().close();
	}
	return json(join(HERE, 'sites.json'), []);
}

const CHECKING = /one moment, please|just a moment|request is being verified|checking your browser|verify(ing)? you are human|attention required/i;

/** Some hosts show "One moment, please…" to every new visitor and then let the browser through. Wait for that. */
async function admitted(page) {
	for (let i = 0; i < 8; i++) {
		const text = await page.evaluate(() => `${document.title}\n${document.body?.innerText.slice(0, 400) || ''}`).catch(() => 'just a moment');
		if (!CHECKING.test(text)) return true;
		await page.waitForTimeout(3000);
	}
	return false;
}

const NO = /^(reject|decline|deny|refuse|only (necessary|essential)|(necessary|essential)( cookies)? only|use necessary|відхилити|тільки необхідні|отклонить|только необходимые)/i;
const YES = /^(accept|allow|agree|got it|i agree|ok(ay)?|прийняти|погоджуюсь|зрозуміло|принять|согласен|понятно)/i;
const ENTER = /^(enter( the)?( site)?|skip( intro)?|continue to( the)? site|увійти на сайт|пропустити|войти на сайт|пропустить)\b/i;

/** Close cookie notices and intro screens the way a visitor would, then hide what still floats over the page. */
async function clear(page) {
	for (const wanted of [ENTER.source, NO.source, YES.source]) {
		const hit = await page.evaluate((source) => {
			const re = new RegExp(source, 'i');
			const seen = (el) => {
				const r = el.getBoundingClientRect();
				const s = getComputedStyle(el);
				return r.width > 20 && r.height > 14 && r.top < innerHeight && r.bottom > 0 && s.visibility !== 'hidden' && +s.opacity > 0.1;
			};
			const floats = (el) => {
				for (let p = el; p && p !== document.body; p = p.parentElement) if (['fixed', 'sticky'].includes(getComputedStyle(p).position) || p.tagName === 'DIALOG') return true;
				return false;
			};
			const el = [...document.querySelectorAll('button, a, [role="button"], input[type="button"]')].find((x) => re.test((x.innerText || x.value || '').trim()) && seen(x) && floats(x));
			if (!el) return false;
			const away = el.tagName === 'A' && el.href && new URL(el.href).pathname !== location.pathname;
			if (away) return false;
			el.click();
			return true;
		}, wanted).catch(() => false);
		if (hit) await page.waitForTimeout(1500);
	}
	// Pop-ups: whatever floats over the middle of the screen and has a way to close it.
	for (let i = 0; i < 3; i++) {
		const closed = await page.evaluate(() => {
			const points = [[0.5, 0.5], [0.35, 0.5], [0.65, 0.5], [0.5, 0.75], [0.5, 0.92], [0.85, 0.75], [0.15, 0.75]];
			for (const [x, y] of points) {
				let box = null;
				for (let el = document.elementFromPoint(innerWidth * x, innerHeight * y); el && el !== document.body; el = el.parentElement) {
					if (getComputedStyle(el).position === 'fixed' || el.matches('dialog[open], [role="dialog"], [aria-modal="true"]')) box = el;
				}
				if (!box || box.matches('header, nav')) continue;
				const close = [...box.querySelectorAll('button, a, [role="button"], span, div, i')].find((el) => {
					const r = el.getBoundingClientRect();
					if (!r.width || r.width > 160 || r.height > 90) return false;
					const name = `${el.getAttribute('aria-label') || ''} ${el.title || ''} ${el.id} ${typeof el.className === 'string' ? el.className : ''}`;
					return /(^|[\s_-])(close|dismiss|закрити|закрыть)([\s_-]|$)/i.test(name) || /^([×✕✖╳]|close|no,? thanks|not now|maybe later|закрити|ні, дякую|закрыть|нет, спасибо)$/i.test((el.innerText || '').trim());
				});
				if (close) { close.click(); return true; }
				if (box.matches('dialog[open], [role="dialog"], [aria-modal="true"]') || box.querySelector('[role="dialog"], [aria-modal="true"]')) { box.style.setProperty('display', 'none', 'important'); return true; }
			}
			return false;
		}).catch(() => false);
		if (!closed) break;
		await page.waitForTimeout(1200);
	}
	await page.evaluate(() => {
		const word = /cookie|consent|newsletter|subscribe|install the app|home screen|over 18|18 or older|your age|розсилк|підписат|рассылк|подписат/i;
		document.querySelectorAll('body *').forEach((el) => {
			const s = getComputedStyle(el);
			if (s.position !== 'fixed' || s.display === 'none') return;
			const r = el.getBoundingClientRect();
			const header = r.top <= 5 && r.height < 220;
			if (!header && word.test(el.innerText || '')) el.style.setProperty('display', 'none', 'important');
		});
	}).catch(() => {});
}

/** Back to the very top. Headers that stick or unfold can push the page down again, so ask until it stays. */
async function toTop(page) {
	for (let k = 0; k < 6; k++) {
		await page.evaluate(() => scrollTo({ top: 0, behavior: 'instant' })).catch(() => {});
		await page.waitForTimeout(250);
		if (!(await page.evaluate(() => scrollY).catch(() => 0))) return;
	}
}

/** Scroll down and back once, so pictures and sections that wait for it are there. */
async function settle(page) {
	await page.waitForLoadState('networkidle', { timeout: 8000 }).catch(() => {});
	await page.addStyleTag({ content: 'html,body{scroll-behavior:auto!important;overflow-anchor:none!important}' }).catch(() => {});
	await page.evaluate(async () => {
		const step = innerHeight * 0.8;
		for (let y = 0; y < Math.min(document.body.scrollHeight, 6000); y += step) {
			scrollTo(0, y);
			await new Promise((r) => setTimeout(r, 120));
		}
		await Promise.race([document.fonts.ready, new Promise((r) => setTimeout(r, 3000))]);
	}).catch(() => {});
	await toTop(page);
	// A film on the first screen: wait until it is really running.
	await page.waitForFunction(() => [...document.querySelectorAll('video')].every((v) => {
		const r = v.getBoundingClientRect();
		const seen = r.width > 200 && r.height > 200 && r.top < innerHeight && r.bottom > 0 && r.left < innerWidth && r.right > 0;
		return !seen || v.error || v.currentTime > 1.5 || (!v.autoplay && v.paused && v.readyState === 0 && !v.preload);
	}), null, { timeout: 20000 }).catch(() => {});
	await page.waitForTimeout(1800);
}

/** Films on the first screen that play without a picture: their format (mostly H.265) is one this browser cannot decode. */
const darkFilms = (page) => page.evaluate(() => [...document.querySelectorAll('video')].filter((v) => {
	const r = v.getBoundingClientRect();
	return r.width > 200 && r.height > 200 && r.top < innerHeight && r.bottom > 0 && v.readyState >= 2 && !v.videoWidth && /^https:/.test(v.currentSrc);
}).map((v) => v.currentSrc)).catch(() => []);

/** The first seconds of such a film in a format every browser plays, made with ffmpeg; null when that is not possible. */
const translated = new Map();
const translate = (url) => {
	if (!translated.has(url)) translated.set(url, (async () => {
		const file = join(await mkdtemp(join(tmpdir(), 'film-')), 'film.webm');
		const done = await new Promise((resolve) => {
			execFile('ffmpeg', ['-v', 'error', '-protocol_whitelist', 'https,tls,tcp,crypto,httpproxy', '-ss', '2', '-t', '14', '-i', url, '-an', '-vf', 'scale=-2:720', '-c:v', 'libvpx', '-b:v', '4M', '-deadline', 'realtime', '-cpu-used', '8', file], { timeout: 90000 }, (e) => resolve(!e));
		});
		return done ? readFile(file) : null;
	})());
	return translated.get(url);
};

/** The picture as a string of brightness levels, one hexadecimal digit per cell. */
const sign = (tool, buffer) => tool.evaluate(async ([src, w, h]) => {
	const img = new Image();
	img.src = src;
	await img.decode();
	const c = Object.assign(document.createElement('canvas'), { width: w, height: h }).getContext('2d', { willReadFrequently: true });
	c.imageSmoothingQuality = 'high';
	c.drawImage(img, 0, 0, w, h);
	const d = c.getImageData(0, 0, w, h).data;
	let s = '';
	for (let i = 0; i < d.length; i += 4) s += Math.round((0.3 * d[i] + 0.59 * d[i + 1] + 0.11 * d[i + 2]) / 17).toString(16);
	return s;
}, [`data:image/jpeg;base64,${buffer.toString('base64')}`, ...GRID]);

/** The share of cells that differ, leaving out those that move by themselves (sliders, films). */
function difference(a, b) {
	if (!a || !b || a.length !== b.length) return 1;
	let still = 0;
	let other = 0;
	for (let i = 0; i < a.length; i++) {
		if (a[i] === '.' || b[i] === '.') continue;
		still++;
		if (Math.abs(parseInt(a[i], 16) - parseInt(b[i], 16)) > 1) other++;
	}
	return still < a.length * 0.15 ? 0 : other / still; // Almost everything moves: nothing reliable to compare.
}

/**
 * A film or a slider looks different at every moment, so its part of the
 * picture says nothing about the site. It is left out, and the page is known
 * by the files of the film or the slides, their words, the main heading and
 * the menu.
 */
const filmed = (page, [columns, rows]) => page.evaluate(([columns, rows]) => {
	const sliders = '.swiper, .swiper-container, .slick-slider, .owl-carousel, .flickity-enabled, .splide, .glide, sr7-module, rs-module, .rev_slider, .nivoSlider, .flexslider';
	const seen = [...document.querySelectorAll(`video, ${sliders}`)].map((v) => [v, v.getBoundingClientRect()]).filter(([, r]) => r.width > 200 && r.height > 150 && r.top < innerHeight && r.bottom > 0 && r.left < innerWidth && r.right > 0);
	if (!seen.length) return { cells: null, words: '' };
	const w = innerWidth / columns;
	const h = innerHeight / rows;
	const cells = [];
	for (let y = 0; y < rows; y++) for (let x = 0; x < columns; x++) cells.push(seen.some(([, r]) => r.left < (x + 1) * w && r.right > x * w && r.top < (y + 1) * h && r.bottom > y * h));
	const text = [...document.querySelectorAll('h1, header nav a'), ...seen.flatMap(([v]) => [...v.querySelectorAll('h2, h3, h4, p, a')])].map((e) => e.textContent.trim().replace(/\s+/g, ' '));
	const files = [...document.querySelectorAll('video, video source'), ...seen.flatMap(([v]) => [...v.querySelectorAll('img')])]
		.map((e) => e.dataset.src || e.dataset.lazySrc || e.getAttribute('src') || '')
		.filter((f) => !f.startsWith('data:'))
		.map((f) => f.split(/[?#]/)[0].split('/').pop().replace(/-\d+x\d+(?=\.\w+$)/, ''));
	const films = [...new Set(files)].filter(Boolean).sort();
	return { cells, words: [...films, ...[...new Set(text)].filter(Boolean).sort()].join('|') };
}, [columns, rows]).catch(() => ({ cells: null, words: '' }));

/**
 * A clock the page can be slowed down with: a picture of one moment takes
 * longer than the moment lasts, so while the camera runs everything that moves
 * by itself has to wait for it.
 */
const slowable = () => {
	const real = { now: performance.now.bind(performance), raf: window.requestAnimationFrame.bind(window), timeout: window.setTimeout.bind(window), interval: window.setInterval.bind(window) };
	const zero = Date.now() - real.now();
	let rate = 1;
	let since = real.now();
	let from = since;
	const clock = (t = real.now()) => from + (t - since) * rate;
	window.__slow = (r) => { from = clock(); since = real.now(); rate = r; };
	performance.now = () => clock();
	Date.now = () => Math.round(zero + clock());
	window.requestAnimationFrame = (f) => real.raf((t) => f(clock(Math.max(t, since))));
	window.setTimeout = (f, ms, ...rest) => real.timeout(f, (ms || 0) / rate, ...rest);
	window.setInterval = (f, ms, ...rest) => real.interval(f, (ms || 0) / rate, ...rest);
};

/**
 * The home page scrolled from top to bottom, the way a visitor sees it: one
 * tall picture would show holes where a site holds a screen still or moves its
 * parts while scrolling. Returns an MP4, or null for a site of a single screen.
 */
async function film(page) {
	const far = await page.evaluate((reach) => {
		const tall = (el) => el.scrollHeight - el.clientHeight;
		const root = document.scrollingElement;
		const boxes = tall(root) > 300 ? [root] : [...document.querySelectorAll('body *')].filter((el) => tall(el) > 300 && el.clientHeight > innerHeight * 0.6 && el.clientWidth > innerWidth * 0.3 && /auto|scroll/.test(getComputedStyle(el).overflowY));
		window.__box = boxes.sort((a, b) => b.clientWidth * b.clientHeight - a.clientWidth * a.clientHeight)[0];
		return window.__box ? Math.min(reach, tall(window.__box)) : 0;
	}, FILM.reach);
	if (far < 300) return null;

	const folder = await mkdtemp(join(tmpdir(), 'scroll-'));
	const file = join(folder, 'film.mp4');
	const { width, height, fps, speed } = FILM;
	const quick = 1.2; // Seconds to get going, and to stop.
	const run = far / speed + quick;
	const at = (t) => { // Even speed with a soft start and a soft stop.
		const x = Math.min(Math.max(t, 0), run);
		if (x < quick) return (speed * x * x) / (2 * quick);
		if (x > run - quick) return far - (speed * (run - x) ** 2) / (2 * quick);
		return speed * (x - quick / 2);
	};
	const frames = Math.round((0.5 + run + 0.8) * fps);
	const rate = 0.2;
	const camera = await page.context().newCDPSession(page);
	await camera.send('Animation.enable');
	await camera.send('Animation.setPlaybackRate', { playbackRate: rate });
	await page.evaluate((r) => {
		// A letter to subscribe to likes to slide in halfway down the page: not in the film.
		const late = [...document.querySelectorAll('[role="dialog"], [aria-modal="true"], dialog')];
		for (const input of document.querySelectorAll('input[type="email"]')) {
			let el = input;
			while (el && getComputedStyle(el).position !== 'fixed') el = el.parentElement;
			if (el && !el.matches('header, nav')) late.push(el);
		}
		for (const el of late) if (!el.contains(window.__box)) el.style.setProperty('display', 'none', 'important');
		document.querySelectorAll('video').forEach((v) => { if (v.ended) v.play().catch(() => {}); }); // From the beginning again.
		window.__slow?.(r);
		window.__from = performance.now();
	}, rate);
	for (let i = 0; i < frames; i++) {
		await page.evaluate(async ([y, ms, r]) => {
			document.querySelectorAll('video').forEach((v) => { if (v.playbackRate !== r) v.playbackRate = r; });
			window.__box.scrollTo({ top: y, behavior: 'instant' });
			do await new Promise(requestAnimationFrame); while (performance.now() - window.__from < ms);
		}, [Math.round(at(i / fps - 0.5)), (i * 1000) / fps, rate]);
		const { data } = await camera.send('Page.captureScreenshot', { format: 'jpeg', quality: 92, optimizeForSpeed: true });
		await writeFile(join(folder, `${String(i).padStart(4, '0')}.jpg`), Buffer.from(data, 'base64'));
	}
	let made = null;
	for (const crf of [26, 30, 34]) { // Lighter, if it came out heavy.
		const done = await new Promise((resolve) => {
			execFile('ffmpeg', ['-v', 'error', '-y', '-framerate', String(fps), '-i', join(folder, '%04d.jpg'), '-an', '-vf', `scale=${width}:${height}:flags=lanczos,format=yuv420p`, '-c:v', 'libx264', '-preset', 'slow', '-crf', String(crf), '-g', String(fps * 4), '-movflags', '+faststart', file], { timeout: 180000 }, (e) => resolve(!e));
		});
		made = done ? await readFile(file) : null;
		if (!made || made.length < 1.6e6) break;
	}
	await rm(folder, { recursive: true, force: true });
	if (!made) throw new Error('ffmpeg did not make it');
	return made;
}

/** Why a page must not go into the portfolio, or '' when it is fine. */
async function trouble(page, response, signature) {
	if (!response) return 'The site did not answer.';
	if (response.status() >= 400) return `The site answered with error ${response.status()}.`;
	const text = await page.evaluate(() => `${document.title}\n${document.body.innerText.slice(0, 1500)}`).catch(() => '');
	if (CHECKING.test(text) || /access denied/i.test(text)) return 'The site showed a robot check instead of its page.';
	if (/account (has been )?suspended|domain (is )?(parked|for sale)|error establishing a database|there has been a critical error/i.test(text)) return 'The site is not working.';
	if (new Set(signature.replaceAll('.', '')).size < 3) return 'The page came out empty.';
	return '';
}

/** Up to two inner pages worth showing, taken from the site's own menu. */
const inner = (page) => page.evaluate(() => {
	const skip = /cart|basket|compare|account|login|register|checkout|privacy|terms|cookie|contact|wishlist|search|language|\/(uk|ua|ru|en)\/?$|\.\w{2,4}$/i;
	const paths = [...document.querySelectorAll('header a[href], nav a[href]')]
		.filter((a) => a.origin === location.origin && !a.hash && !a.search && a.pathname !== location.pathname && a.pathname !== '/' && !skip.test(a.pathname))
		.map((a) => a.pathname);
	const sections = new Map(paths.map((p) => [p.split('/').slice(1, p.startsWith('/en/') ? 3 : 2).join('/'), p]).reverse()); // One page from each section.
	return [...new Set(paths)].filter((p) => [...sections.values()].includes(p)).slice(0, 2);
}).catch(() => []);

/** A visitor's window. */
async function visitor(browser, options) {
	const context = await browser.newContext({ ...options, locale: 'en-GB', timezoneId: 'Europe/London', colorScheme: 'light' });
	await context.route(/google-analytics|googletagmanager|doubleclick|facebook\.(net|com)\/tr|hotjar|clarity\.ms/, (r) => r.abort()); // A check is not a visit.
	return context;
}

/** Open a page and get it ready for its picture. */
async function open(page, url, first) {
	const response = await page.goto(url, { waitUntil: 'load', timeout: 45000 }).catch(() => null);
	const admittedIn = await admitted(page);
	await clear(page);
	await settle(page);
	const dark = first ? await darkFilms(page) : [];
	if (dark.length) {
		const films = await Promise.all([...new Set(dark)].slice(0, 2).map(async (src) => [src, await translate(src)]));
		for (const [src, body] of films) if (body) await page.context().route(src, (r) => r.fulfill({ body, contentType: 'video/webm' }));
		if (films.some(([, body]) => body)) {
			await page.reload({ waitUntil: 'load', timeout: 45000 }).catch(() => {});
			await clear(page);
			await settle(page);
		}
	}
	await page.waitForTimeout(3500); // Pop-ups like to wait.
	await clear(page);
	await page.waitForTimeout(800);
	return { response, admittedIn, dark: dark.length > 0 };
}

async function photograph(browser, tool, site, before) {
	const domain = site.domain;
	const folder = join(out, domain);
	await mkdir(folder, { recursive: true });
	const result = { domain, checked: now, changed: before?.changed || null, ok: true, note: '', hint: '', shots: {} };
	let paths = null;

	for (const [view, options] of Object.entries(VIEWS)) {
		const context = await visitor(browser, options);
		const page = await context.newPage();
		page.setDefaultTimeout(15000);
		try {
			if (view === 'phone' && !paths) paths = [];
			const list = ['/', ...(paths || [])];
			for (let i = 0; i < list.length && i < 3; i++) {
				const name = view + (i ? `-${i + 1}` : '');
				const { response, admittedIn, dark } = await open(page, `https://${domain}${list[i]}`, !i);
				if (dark) result.hint = 'The film on the first screen is saved as H.265 (HEVC). Many browsers cannot show it and stay black: save it as H.264.';
				if (!paths) {
					paths = Array.isArray(site.pages) && site.pages.length ? site.pages : await inner(page);
					list.push(...paths);
				}
				await toTop(page);
				// Three pictures, a little apart: the liveliest one is kept, and what moves between them is left out of the comparison.
				const takes = [];
				const flat = (cells) => Math.max(...[...new Set(cells)].map((c) => cells.split(c).length - 1)) > cells.length * 0.6;
				for (let k = 0; k < 3 || (k < 7 && takes.every((t) => flat(t.cells))); k++) { // A film may start or fade to black: wait for a better moment.
					if (k) await page.waitForTimeout(2500);
					const picture = await page.screenshot({ type: 'jpeg', quality: 82 });
					takes.push({ picture, cells: await sign(tool, picture) });
				}
				const range = (cells) => { const n = [...cells].map((c) => parseInt(c, 16)); const m = n.reduce((x, y) => x + y) / n.length; return n.reduce((x, y) => x + (y - m) ** 2, 0); };
				const { picture, cells: first } = takes.reduce((x, y) => (range(y.cells) > range(x.cells) * 1.15 ? y : x));
				const signature = [...first].map((c, k) => (takes.some((t) => Math.abs(parseInt(c, 16) - parseInt(t.cells[k], 16)) > 1) ? '.' : c)).join('');
				const film = await filmed(page, GRID);
				const compare = film.cells ? [...signature].map((c, k) => (film.cells[k] ? '.' : c)).join('') : signature;
				const words = film.words ? createHash('sha256').update(film.words).digest('hex').slice(0, 16) : '';

				const note = admittedIn ? await trouble(page, response, first) : 'The host kept checking the visitor and did not show the site.';
				const old = before?.shots?.[name];
				if (note) {
					if (!i) { // Only a broken home page is worth reporting.
						result.ok = false;
						result.note = note;
						result.shots = before?.shots || {};
						return result;
					}
					if (old) result.shots[name] = old;
					continue;
				}
				if (old && old.path === list[i] && (old.words || '') === words && difference(old.signature, compare) < CHANGED) {
					result.shots[name] = old;
					continue;
				}
				if (old && film.cells && flat(first)) { // The film stayed black this time: the last good picture is better. Tomorrow is another day.
					result.shots[name] = old;
					continue;
				}
				const sha = createHash('sha256').update(picture).digest('hex');
				const file = `${domain}/${name}-${sha.slice(0, 8)}.jpg`;
				await writeFile(join(out, file), picture);
				const { viewport: v, deviceScaleFactor: s } = options;
				result.shots[name] = { file, path: list[i], sha256: sha, width: v.width * s, height: v.height * s, signature: compare, words, taken: now };
				result.changed = now;
			}
		} finally {
			await context.close();
		}
	}

	// The film goes with the first screen: a new one needs a new film. So does a website asked for by name.
	const same = before?.shots?.desktop && before.shots.desktop.file === result.shots.desktop?.file;
	result.filmed = before?.filmed;
	result.shots.film = before?.shots?.film;
	if (only.length || !same || !result.filmed || Date.parse(now) - Date.parse(result.filmed) > FILM.days * 864e5) {
		const context = await visitor(browser, { ...VIEWS.desktop, deviceScaleFactor: 1 });
		try {
			await context.addInitScript(slowable);
			const page = await context.newPage();
			page.setDefaultTimeout(15000);
			const { response, admittedIn, dark } = await open(page, `https://${domain}/`, true);
			if (!admittedIn || !response?.ok()) throw new Error(response ? `answer ${response.status()}` : 'the page did not load in time');
			await toTop(page);
			if (dark && (await darkFilms(page)).length) throw new Error('the first screen stays black');
			const body = await film(page);
			result.filmed = now;
			result.shots.film = undefined;
			if (body) {
				const sha = createHash('sha256').update(body).digest('hex');
				const file = `${domain}/film-${sha.slice(0, 8)}.mp4`;
				await writeFile(join(out, file), body);
				result.shots.film = { file, path: '/', sha256: sha, width: FILM.width, height: FILM.height, taken: now };
				result.changed = now;
			}
		} catch (e) {
			result.filmed = null; // The pictures are what matters; the film is tried again tomorrow.
			console.log(`${domain}: no film this time (${String(e.message).split('\n')[0]})`);
		} finally {
			await context.close();
		}
	}
	if (!result.shots.film) delete result.shots.film;
	const used = new Set(Object.values(result.shots).map((x) => x.file.split('/')[1]));
	for (const f of await readdir(folder)) if (!used.has(f)) await rm(join(folder, f));
	return result;
}

/** All the websites on one slanted wall: the picture behind the heading of the Work page. Its left side is dark, for the text. */
async function collage(browser, all) {
	const files = [2, 0, 1].flatMap((n) => all.map((s) => s.shots[n ? `desktop-${n + 1}` : 'desktop']?.file)).filter(Boolean); // The home pages go to the middle.
	if (files.length < 6) return undefined;
	const page = await browser.newPage({ viewport: { width: 2400, height: 1350 } });
	const tiles = await Promise.all(files.map(async (f) => `<i><img src="data:image/jpeg;base64,${(await readFile(join(out, f))).toString('base64')}"></i>`));
	const rows = 5;
	const columns = 5;
	const grid = Array.from({ length: columns }, (_, c) => `<div style="margin-top:${c % 2 ? -190 : 0}px">${Array.from({ length: rows }, (_, r) => tiles[(r * columns + c + (r > 1 && r < 4 ? 0 : 3)) % tiles.length]).join('')}</div>`).join('');
	await page.setContent(`<style>*{margin:0}body{width:2400px;height:1350px;overflow:hidden;background:#0d0c0b}
		main{position:absolute;left:-180px;top:-560px;display:flex;gap:46px;rotate:-15deg}
		div{display:grid;gap:46px;align-content:start}
		i{display:block;width:620px;padding-top:24px;border-radius:14px;overflow:hidden;background:#1f1c19 radial-gradient(circle at 20px 12px,#ff5f57 4px,transparent 5px) no-repeat;box-shadow:0 30px 70px -20px #000,0 0 0 1px #f1ece21a}
		img{display:block;width:100%;aspect-ratio:16/10;object-fit:cover;object-position:top}
		body::after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,#0d0c0b 22%,#0d0c0b80 46%,#0d0c0b1a 72%),linear-gradient(0deg,#0d0c0bcc,#0d0c0b00 30%),radial-gradient(circle at 100% 100%,#f3702155,#f3702100 45%)}</style><main>${grid}</main>`);
	await page.evaluate(() => Promise.all([...document.images].map((i) => i.decode())));
	const picture = await page.screenshot({ type: 'jpeg', quality: 84 });
	await page.close();
	const sha = createHash('sha256').update(picture).digest('hex');
	const file = `wall/wall-${sha.slice(0, 8)}.jpg`;
	await rm(join(out, 'wall'), { recursive: true, force: true });
	await mkdir(join(out, 'wall'), { recursive: true });
	await writeFile(join(out, file), picture);
	return { file, sha256: sha, width: 2400, height: 1350 };
}

const manifestFile = join(out, 'manifest.json');
const previous = await json(manifestFile, { sites: [] });
// Real Chrome where there is one: it plays every kind of film.
// In its own sandbox where the machine allows it: these are other people's pages.
const how = process.env.SHOTS_CHANNEL ? { channel: process.env.SHOTS_CHANNEL } : {};
const browser = await chromium.launch({ ...how, chromiumSandbox: true }).then((b) => { console.log('The browser runs in its sandbox.'); return b; }, () => chromium.launch(how));
const list = (await sites(browser)).filter((s) => /^[a-z0-9.-]+\.[a-z]{2,}$/i.test(s?.domain || '')).filter((s) => !only.length || only.includes(s.domain));
await mkdir(out, { recursive: true });
const results = new Map(previous.sites.map((s) => [s.domain, s]));
if (!only.length) for (const d of results.keys()) if (!list.some((s) => s.domain === d)) results.delete(d);

const queue = [...list];
await Promise.all([1, 2, 3].map(async () => {
	const tool = await (await browser.newContext()).newPage();
	for (let site = queue.shift(); site; site = queue.shift()) {
		const before = previous.sites.find((s) => s.domain === site.domain);
		let r;
		for (let attempt = 1; attempt < 3; attempt++) { // The browser sometimes stumbles once.
			try {
				r = await photograph(browser, tool, site, before);
				break;
			} catch (e) {
				r = { ...(before || { shots: {}, changed: null }), domain: site.domain, checked: now, ok: false, note: `The check stopped: ${String(e.message).split('\n')[0]}` };
			}
		}
		results.set(site.domain, r);
		console.log(`${r.ok ? (r.changed === now ? 'NEW    ' : 'same   ') : 'PROBLEM'} ${site.domain} ${Object.keys(r.shots).length} pictures ${r.note}`);
	}
}));
const all = [...results.values()].sort((a, b) => a.domain.localeCompare(b.domain));
const wall = previous.wall && !all.some((s) => s.changed === now) ? previous.wall : await collage(browser, all).catch(() => previous.wall);
await browser.close();
await writeFile(manifestFile, `${JSON.stringify({ version: 1, checked: now, wall, sites: all }, null, '\t')}\n`);
