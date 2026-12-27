# Instagram films

Fifteen vertical films that advertise the studio: 1080 × 1920, 25 frames a second, 13 to 19 seconds, no sound. They are cut to 125 beats a minute like the main reel, so one track fits them all. Everything is set in Archivo and Instrument Serif, white and orange on near-black or black on orange, like the site; the only white screen is the website in film 03. Only the code and the captions are kept here.

| File | What it does |
| --- | --- |
| `films.js` | The films: scenes, shots, texts and the frame used for the cover. Change a text here |
| `ig.html` | Draws any frame of a film: `load(id)`, then `seek(frame)` |
| `captions/ID.txt` | The text for each post, ready to paste: caption, credits, hashtags |
| `profile.txt` | The name, bio and link for the account itself |
| `extract.cjs`, `jumps.py` | Takes the frames of every shot into `igf/`; finds shots that run into the next cut |
| `look.cjs` | One frame from every text of every film, to check them quickly |
| `render.cjs`, `films.sh` | Renders frames; `films.sh ID…` renders whole films and saves the MP4 and the cover in `igout/` |

Texts stay inside the part of the screen that Instagram leaves free: 72 to 952 px across, 260 to 1490 px down.

To build them again, copy this folder into the working folder of the main reel as `ig/`, with `src/`, `fonts/` and `still/` in place as described there. Put the show films into `src/` as `port7.mov`, `12141.mp4` and `8th-lfd-c.mp4`, the photographs and phone screenshots named in `films.js` into `ig/still/`, the websites filmed on a phone (100 frames each) into `webm/NAME/`, serve the working folder on port 8096, then run `extract.cjs` and `films.sh`.
