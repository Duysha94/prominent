/* Photographs and films: fetched when their scene is near, sharp enough for the screen. */
import { gl, texture, fill } from './gl.js';

export const small = () => Math.min(innerWidth, innerHeight) < 700;
const kept = new Map();
export const photo = (url, { wrap, cap = small() ? 1100 : 2048 } = {}) => {
	if (!url) return texture();
	if (kept.has(url)) return kept.get(url);
	const t = texture();
	kept.set(url, t);
	t.done = (async () => {
		const img = Object.assign(new Image(), { crossOrigin: 'anonymous' });
		img.src = url;
		await img.decode();
		let src = img;
		const k = Math.min(1, cap / Math.max(img.naturalWidth, img.naturalHeight));
		if (window.createImageBitmap) src = await createImageBitmap(img, { imageOrientation: 'flipY', resizeWidth: Math.round(img.naturalWidth * k), resizeHeight: Math.round(img.naturalHeight * k), resizeQuality: 'high' }).catch(() => img);
		fill(t, src, { flip: src === img, wrap: wrap ?? gl.CLAMP_TO_EDGE });
		t.ink = tone(img);
		if (src.close) src.close();
	})().catch(() => {});
	return t;
};
const dot = document.createElement('canvas');
dot.width = dot.height = 1;
const tone = (img) => { const x = dot.getContext('2d', { willReadFrequently: true }); x.drawImage(img, 0, 0, 1, 1); return [...x.getImageData(0, 0, 1, 1).data].slice(0, 3).map((v) => v / 255); };

/* The largest useful file an <img> offers. */
export const best = (img) => {
	if (!img) return '';
	const set = (img.getAttribute('srcset') || '').split(',').map((s) => s.trim().split(/\s+/)).filter((s) => s[1]).map(([u, w]) => [u, parseInt(w, 10)]).sort((a, b) => a[1] - b[1]);
	const want = small() ? 760 : 1200;
	const hit = set.find((s) => s[1] >= want) || set[set.length - 1];
	return (hit && hit[0]) || img.currentSrc || img.src;
};

const reels = [];
export const film = (poster, src) => {
	const still = photo(poster), t = texture();
	const f = { still, wanted: false, video: null, get tex() { return t.ready ? t : still; }, get now() { return t.ready ? t : still; } };
	f.want = () => { f.wanted = true; };
	f.step = () => {
		if (f.wanted && !f.video && src) {
			f.video = Object.assign(document.createElement('video'), { crossOrigin: 'anonymous', muted: true, loop: true, playsInline: true, preload: 'auto', src });
			f.video.setAttribute('playsinline', '');
		}
		const v = f.video;
		if (!v) return;
		if (f.wanted && v.paused) v.play().catch(() => {});
		if (!f.wanted && !v.paused) v.pause();
		if (f.wanted && v.readyState >= 2 && v.currentTime !== f.last && v.currentTime > 0) { f.last = v.currentTime; fill(t, v, { mips: false }); }
		f.wanted = false;
	};
	reels.push(f);
	return f;
};
export const reel = () => reels.forEach((f) => f.step());
export const rest = () => reels.forEach((f) => { f.wanted = false; f.video && f.video.pause(); });
