/* On a phone only a quarter of a wide film fits, so every shot is reframed on its subject: [second, centre of interest across the frame]. */
const track = {
	'ofd-s31-campaign': [[0, 0.36], [0.5, 0.46], [1, 0.55], [1.5, 0.6], [2, 0.7], [2.6, 0.71], [3, 0.6], [3.5, 0.52], [4.5, 0.6], [5, 0.36], [5.45, 0.36], [5.46, 0.42], [6.57, 0.42], [6.58, 0.35], [7.53, 0.35], [7.54, 0.2], [8.24, 0.16], [8.25, 0.76], [8.82, 0.74], [8.83, 0.42], [9.61, 0.42], [9.62, 0.6], [10, 0.6]],
	'lfd-s7-campaign': [[0, 0.55], [0.91, 0.55], [0.92, 0.5], [1.87, 0.52], [1.88, 0.64], [2.83, 0.64], [2.84, 0.5], [3.47, 0.5], [3.48, 0.47], [4.47, 0.53], [4.48, 0.5], [5, 0.55], [5.51, 0.6], [5.52, 0.5], [6, 0.52], [6.71, 0.55], [8.23, 0.6], [8.24, 0.45], [9, 0.55], [9.5, 0.65], [10, 0.65]],
};
export function centre(t, still = 0.5) { const k = t.live && track[t.name]; if (!k) return still; const s = t.clock(), i = Math.max(0, k.findLastIndex((p) => p[0] <= s)), a = k[i], b = k[i + 1] ?? a; return a[1] + (b[1] - a[1]) * (b[0] > a[0] ? Math.min(1, (s - a[0]) / (b[0] - a[0])) : 0); }
