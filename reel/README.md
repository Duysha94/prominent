# Studio reel (draft)

65 seconds, 1920 × 1080, 25 frames a second, cut to 125 beats a minute: one beat is 12 frames, one bar is 48. Only the code is kept here; footage, frames and the finished film are not in the repository.

| File | What it does |
| --- | --- |
| `edl.json` | The cut: first frame, length, source film, second in the source |
| `comp.html` | Titles, the websites, the four own projects, the end card. `seek(frame)` draws any frame |
| `music.py` | The soundtrack, written in code for this reel (no licence needed) |
| `cap.mjs` | Films a website while it scrolls: `node cap.mjs keka https://keka.design/` → `web/keka/` |
| `extract.py`, `jumps.py` | Takes the frames of every shot into `foot/`; finds shots that run into the next cut |
| `render.js` | Renders frames: `node render.js 0 1632 fr` |

To build it again:

1. Put the three show films from londonfashionday.co.uk into `src/`: `1214.mp4`, `1214gor.mp4`, `Video-2_Land.mov`. The campaign films are taken from `wordpress/ak-launch-content/seed/media`.
2. Link the theme's fonts to `fonts/`, and put the logo, the runway photographs and the website pictures named in `comp.html` into `still/`.
3. Run `cap.mjs` for keka, lenieboya, frontier, wolax and ofd, then `extract.py` and `music.py music.wav` (Python with numpy, scipy and pillow).
4. Serve this folder on port 8096 (`python3 -m http.server 8096`), run `render.js`, and join `fr/%05d.jpg` with the sound in ffmpeg.

The vertical films for Instagram are in [`instagram/`](instagram/README.md).
