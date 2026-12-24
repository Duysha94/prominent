"""The reel's own soundtrack, written in code: 125 beats a minute, F minor, 34 bars. One beat is 12 frames of film."""
import numpy as np, sys
from scipy.signal import fftconvolve, butter, sosfilt
from scipy.io import wavfile
SR = 48000; BEAT = 60 / 125; BAR = 4 * BEAT; S16 = BEAT / 4; BARS = 34
N = int(SR * (BARS * BAR + 0.0)); rng = np.random.default_rng(7)
hz = lambda m: 440 * 2 ** ((m - 69) / 12)
bus = lambda: np.zeros((N + SR * 4, 2))
def put(b, t, x, g=1.0, pan=0.0):
    i = int(round(t * SR)); x = x if x.ndim == 2 else np.stack([x * np.cos((pan + 1) * np.pi / 4), x * np.sin((pan + 1) * np.pi / 4)], 1) * 1.414 / 1.414
    e = min(len(b), i + len(x)); b[i:e] += g * x[: e - i]
f_ = lambda kind, fc, x, o=2: sosfilt(butter(o, fc, kind, fs=SR, output='sos'), x, axis=0)
# chords: Fm9 | Dbmaj9 | Abmaj9 | Cm7/Eb, two bars each
CH = [(29, [53, 56, 60, 63, 67]), (25, [53, 56, 60, 61, 63]), (32, [51, 56, 58, 60, 63]), (27, [51, 55, 58, 62, 65])]
chord = lambda bar: CH[(bar // 2) % 4]
def tone(freq, dur, bright, harm=14, detune=0.0, phase=0.0):
    """Harmonics that fade with 'bright': a saw behind an open or a closed filter."""
    t = np.arange(int(dur * SR)) / SR; f = freq * (1 + detune); b = np.interp(t, np.linspace(0, dur, len(bright)), bright) if np.ndim(bright) else np.full_like(t, bright); x = np.zeros_like(t)
    for k in range(1, harm + 1):
        if f * k > 14000: break
        x += np.sin(2 * np.pi * f * k * t + phase * k) / k * np.exp(-(k - 1) / b)
    return x
env = lambda n, a, r: np.minimum(1, np.minimum(np.arange(n) / max(1, a * SR), (n - np.arange(n)) / max(1, r * SR)))
kick, clap, hat, ride, bass, pad, arp, stab, fx = [bus() for _ in range(9)]
# --- one-shots
t = np.arange(int(.34 * SR)) / SR; K = np.sin(2 * np.pi * (46 * t + 82 * .034 * (1 - np.exp(-t / .034)))) * np.exp(-t / .15) * np.minimum(1, t / .0008) + .35 * f_('high', 2500, rng.standard_normal(len(t))) * np.exp(-t / .0035); K = np.tanh(1.6 * K)
t = np.arange(int(.26 * SR)) / SR; C = f_('band', [900, 4200], rng.standard_normal((len(t), 2))); C *= (sum(np.where(t >= d, np.exp(-(t - d) / .008), 0) for d in (0, .011, .021)) * .7 + np.where(t >= .03, np.exp(-(t - .03) / .07), 0))[:, None]
def noise_hit(d, lo): t = np.arange(int(d * 5 * SR)) / SR; return f_('high', lo, rng.standard_normal((len(t), 2)), 4) * np.exp(-t / d)[:, None]
HC = [noise_hit(.018, 8200) for _ in range(6)]; HO = noise_hit(.075, 7200); RD = f_('band', [5200, 11000], noise_hit(.16, 4000))
def full(b): return 4 <= b < 20 or 26 <= b < 30
for b in range(BARS):
    T = b * BAR; root, notes = chord(b)
    beats = range(4) if full(b) or 23 <= b < 25 else ((0, 2) if b == 22 else ((0, 1, 2, 3) if b == 30 else ()))
    if b in (11, 19): beats = (0, 1, 2)
    for q in beats: put(kick, T + q * BEAT, K, .95)
    if full(b):
        for q in (1, 3): put(clap, T + q * BEAT, C, .5)
        for q in range(4): put(hat, T + (q + .5) * BEAT, HO, .20)
        for s in range(16): put(hat, T + (s + (.12 if s % 2 else 0)) * S16, HC[s % 6], [.10, .05, .075, .05][s % 4] * (1.25 if b >= 12 else 1))
        if b >= 12:
            for q in range(4): put(ride, T + q * BEAT, RD, .10)
    if 22 <= b < 25:
        for s in range(0, 16, 2): put(hat, T + s * S16, HC[s % 6], .07)
    # bass
    if full(b) or 23 <= b < 25:
        for s, o, l, g in ((2, 0, 1.5, 1), (3, 0, .8, .6), (6, 0, 1.6, 1), (9, 12, .8, .55), (10, 0, 1.5, 1), (13, 7, .8, .55), (14, 0, 1.6, .95)):
            n = root + 12 + o; d = l * S16 + .05; x = tone(hz(n), d, 2.2 if b >= 12 else 1.6, 10) * env(int(d * SR), .004, .05); put(bass, T + s * S16, np.tanh(1.5 * x) * .5, g * .62)
            if o == 0: d2 = l * S16 + .06; tt = np.arange(int(d2 * SR)) / SR; put(bass, T + s * S16, np.sin(2 * np.pi * hz(root + 12) * tt) * env(len(tt), .004, .05), g * .30)
    # pad, two bars at a time
    if b % 2 == 0 and b < 31:
        d = 2 * BAR + .5 if b < 30 else BAR; k = np.clip([.9 + b * .22 if b < 4 else (1.7 if b < 20 else (1.0 + (b - 20) * .35 if b < 26 else 2.4))][0], .8, 3)
        nxt = k + (.44 if b < 4 else .15 if b < 20 else .7 if b < 26 else 0)
        for i, m in enumerate(notes):
            for s, dt in ((-1, -.0032), (1, .0032), (0, 0)):
                x = tone(hz(m), d, np.linspace(k, nxt, 8), 12, dt, rng.uniform(0, 6)); put(pad, T, x * env(len(x), .35 if b else 1.6, .6), .042 * (.62 if b < 4 else .85 if 20 <= b < 23 else .8), s * .8)
    # plucks
    if b < 4: seq = [(0, 0), (6, 2), (12, 4)] if b % 2 == 0 else [(4, 3), (10, 1)]
    elif 12 <= b < 26 or b in range(26, 30): seq = [(s, [0, 2, 4, 1, 3, 4, 2, 0][i % 8]) for i, s in enumerate((0, 3, 6, 8, 11, 14))]
    else: seq = []
    for i, (s, n) in enumerate(seq):
        x = tone(hz(notes[n] + 12), .5, 2.4 if b < 4 else 1.7 + (b - 20) * .2 * (20 <= b < 26), 10); tt = np.arange(len(x)) / SR; put(arp, T + s * S16, x * np.exp(-tt / (.2 if b < 4 else .11)) * np.minimum(1, tt / .003), .085 if b < 4 else .12 if 20 <= b < 26 else .10, .5 * (-1) ** i)
    # chord stabs
    if 4 <= b < 20 or 26 <= b < 30:
        for s in ((3, 6) if b % 2 == 0 else (3, 11, 14)):
            for i, m in enumerate(notes):
                x = tone(hz(m), .4, 3.2, 14, (i - 2) * .0015); tt = np.arange(len(x)) / SR; put(stab, T + s * S16, x * np.exp(-tt / .085) * np.minimum(1, tt / .002), .085, (i - 2) * .35)
# --- risers, impacts, the last chord
def riser(end, bars, g):
    d = bars * BAR; n = int(d * SR); w = rng.standard_normal((n, 2)); u = np.linspace(0, 1, n); lo = f_('band', [500, 1800], w); mid = f_('band', [1800, 5200], w); hi = f_('high', 5200, w)
    put(fx, end - d, (lo * (1 - u)[:, None] + mid * (np.sin(np.pi * u) * 1.1)[:, None] + hi * (u ** 2)[:, None]) * (u ** 2.2)[:, None], g)
def impact(at, g):
    tt = np.arange(int(1.9 * SR)) / SR; put(fx, at, np.sin(2 * np.pi * (34 * tt + 40 * .09 * (1 - np.exp(-tt / .09)))) * np.exp(-tt / .55), g); put(fx, at, f_('band', [300, 7000], rng.standard_normal((len(tt), 2))) * np.exp(-tt / .28)[:, None], g * .16)
riser(4 * BAR, 2, .34); riser(12 * BAR, 1, .20); riser(26 * BAR, 2, .34); riser(31 * BAR, 1, .24)
for a, g in ((4, .75), (12, .5), (20, .45), (26, .7), (31, .85)): impact(a * BAR, g)
for i in range(16): put(clap, 25 * BAR + (8 + i * .5) * S16, C, .06 + .22 * (i / 15) ** 1.5) # a roll into the last part
root, notes = CH[0]
for i, m in enumerate([41] + notes + [72]):
    for s, dt in ((-1, -.0028), (1, .0028)):
        x = tone(hz(m), 3 * BAR, np.array([4.2, 1.8, 1.1, .8]), 14, dt, rng.uniform(0, 6)); tt = np.arange(len(x)) / SR; put(pad, 31 * BAR, x * np.exp(-tt / 1.7) * np.minimum(1, tt / .006) * env(len(x), .005, .8), .085, s * .7)
for i, (s, n) in enumerate([(4, 4), (10, 2), (16, 3), (22, 0)]):
    x = tone(hz(notes[n] + 12), .7, 2.2, 10); tt = np.arange(len(x)) / SR; put(arp, 31 * BAR + s * S16, x * np.exp(-tt / .22) * np.minimum(1, tt / .003), .12, .5 * (-1) ** i)
# --- space: a dotted-eighth echo and a hall
def echo(b, d=3 * S16, fb=.42, n=5):
    o = np.zeros_like(b); k = int(d * SR); x = b
    for i in range(1, n + 1): x = f_('low', 4200, x[:, ::-1]); s = np.zeros_like(b); s[k * i:] = x[: len(b) - k * i] * fb ** i; o += s
    return o
tt = np.arange(int(2.6 * SR)) / SR; ir = f_('low', 6500, f_('high', 220, rng.standard_normal((len(tt), 2)))) * np.exp(-tt / .62)[:, None]; ir = np.vstack([np.zeros((int(.018 * SR), 2)), ir]); ir /= np.sqrt((ir ** 2).sum(0))
hall = lambda b: np.stack([fftconvolve(b[:, c], ir[:, c])[: len(b)] for c in (0, 1)], 1)
duck = np.ones(len(kick)); d = np.arange(int(.30 * SR)) / (.30 * SR); shape = .22 + .78 * d ** 1.4
for b in range(BARS):
    for q in range(4):
        if full(b) or 23 <= b < 25: i = int((b * BAR + q * BEAT) * SR); duck[i:i + len(d)] = np.minimum(duck[i:i + len(d)], shape)
D = duck[:, None]; arpw = arp + echo(arp); stabw = stab + .8 * echo(stab)
air = lambda b, g: b + g * f_('band', [700, 4200], b, 1) # presence: the synths would sit behind a wall without it
mix = kick * .66 + (air(f_('low', 5000, bass), 1.6) * D) * .62 + air(f_('high', 150, pad), 1.6) * D * 1.35 + air(arpw, 1.2) * (.4 + .6 * D) * 1.5 + air(f_('high', 180, stabw), 1.4) * (.35 + .65 * D) * 1.5 + clap * 1.15 + hat * .62 + ride * .6 + fx * .8
wet = f_('high', 200, pad * .7 * D + arpw * .85 + stabw * .55 + clap * .34 + fx * .12)
mix = mix + hall(wet) * .55
mix = f_('high', 28, mix)[:N]; mix /= np.abs(mix).max(); mix = np.tanh(mix * 1.45) / np.tanh(1.45)
fade = np.ones(N); k = int(1.2 * SR); fade[-k:] = np.linspace(1, 0, k) ** 1.5; mix *= fade[:, None]
wavfile.write(sys.argv[1], SR, (mix * .89 * 32767).astype(np.int16)); print(round(N / SR, 2), 's')
