/**
 * AK Studio — motion layer. Everything moves with the browser's own means:
 * Web Animations for what plays by itself, a few lines of arithmetic for what
 * follows the scroll or the pointer. The one library, Lenis (smooth wheel), is
 * fetched only where there is a mouse. Every effect has a still fallback:
 * without script, with reduced motion, or on a data-saver connection the
 * pages read the same, just without the movement.
 */
(async () => {
	const d = document;
	const root = d.documentElement;
	const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
	const small = () => matchMedia('(max-width: 900px)').matches;
	const saveData = Boolean(navigator.connection && navigator.connection.saveData);

	const i18n = window.akStudio || {}; // Words from Settings → AK Studio → Small words.

	/* On a slow connection the first screen has been read by now: leave it still. */
	const late = performance.now() > 2500;

	/* The work of starting is done in small portions, so a tap or a scroll never waits for all of it. */
	const breathe = () => (window.scheduler && scheduler.yield ? scheduler.yield() : new Promise((done) => setTimeout(done, 0)));

	/* The page column is measured from the viewport minus the scrollbar. */
	let sbw = 0;
	const setSbw = () => {
		const now = Math.max(0, innerWidth - root.clientWidth);
		if (now === sbw) return; // Setting it makes the browser style the whole page again.
		sbw = now;
		root.style.setProperty('--sbw', `${now}px`);
	};
	setSbw();
	addEventListener('resize', setSbw);

	/* ── Dark and light ────────────────────────────────────────────── */
	/* The head has already set the look (inc/assets.php); here it changes, in every open tab at once. */
	const themeBtn = d.querySelector('[data-theme-btn]');
	if (themeBtn) {
		const bar = d.querySelector('meta[name="theme-color"]');
		const wear = (theme) => {
			root.dataset.theme = theme;
			if (bar) bar.content = theme === 'light' ? '#ffffff' : '#0d0c0b';
			themeBtn.title = theme === 'light' ? themeBtn.dataset.dark : themeBtn.dataset.light;
			themeBtn.setAttribute('aria-label', themeBtn.title);
			d.querySelectorAll('.cf-turnstile').forEach((box) => { box.dataset.theme = theme; });
		};
		const kept = () => { try { return localStorage.getItem('ak-theme'); } catch (e) { return null; } };
		wear(root.dataset.theme);
		themeBtn.addEventListener('click', () => {
			const theme = root.dataset.theme === 'light' ? 'dark' : 'light';
			try { localStorage.setItem('ak-theme', theme); } catch (e) { /* private window: for this page only */ }
			if (!d.startViewTransition || reduced) { wear(theme); return; }
			root.classList.add('is-changing');
			d.startViewTransition(() => wear(theme)).finished.finally(() => root.classList.remove('is-changing'));
		});
		addEventListener('storage', (e) => { if (e.key === 'ak-theme' && e.newValue) wear(e.newValue); });
		addEventListener('pageshow', (e) => { if (e.persisted && kept()) wear(kept()); }); // The Back button brings a page as it was left.
	}

	if (!('animate' in d.body) || !('IntersectionObserver' in window)) {
		root.classList.remove('js'); // nothing would bring the hidden parts in
		return;
	}

	/* ── Tools ─────────────────────────────────────────────────────── */
	const OUT = 'cubic-bezier(0.16, 1, 0.3, 1)'; // Quick at first, then a long, soft landing.
	const clamp = (v, a, z) => Math.min(z, Math.max(a, v));
	/** Bring elements in from a pose, one after the other; the pose is held until each one's turn. */
	const enterFrom = (els, pose, duration, step = 0, delay = 0) => [...els].map((el, i) => el.animate([{ ...pose, offset: 0 }], { duration, delay: delay + i * step, easing: OUT, fill: 'backwards' }));

	/** What follows the scroll: places are measured once, then only numbers change. */
	const followers = [];
	let placed = false;
	const topOf = (el) => { // Where an element stands on the page, whatever moves it at this moment.
		let y = 0;
		for (let e = el; e; e = e.offsetParent) y += e.offsetTop;
		return y;
	};
	const follow = (now) => {
		if (!placed) {
			placed = true;
			followers.forEach((f) => f.place());
		}
		const y = scrollY;
		let more = false;
		followers.forEach((f) => { if (f.draw(y, now)) more = true; });
		following = more ? requestAnimationFrame(follow) : 0;
	};
	let following = 0;
	const askFollow = () => { if (!following && followers.length) following = requestAnimationFrame(follow); };
	const replace = () => { placed = false; askFollow(); }; // Something changed size: measure again.

	/** What follows the pointer: a value is pulled to its goal by a spring. */
	const springs = new Set();
	let springAt = 0;
	const pull = (now) => {
		const dt = Math.min(0.032, (now - springAt) / 1000) / 4;
		springAt = now;
		springs.forEach((s) => {
			let moving = false;
			Object.keys(s.goal).forEach((k) => {
				for (let i = 0; i < 4; i++) {
					s.speed[k] += (s.force * (s.goal[k] - s.at[k]) - s.drag * s.speed[k]) * dt;
					s.at[k] += s.speed[k] * dt;
				}
				if (Math.abs(s.goal[k] - s.at[k]) > 0.05 || Math.abs(s.speed[k]) > 1) moving = true; else { s.at[k] = s.goal[k]; s.speed[k] = 0; }
			});
			s.draw(s.at);
			if (!moving) springs.delete(s);
		});
		if (springs.size) requestAnimationFrame(pull);
	};
	const spring = (force, drag, draw) => {
		const s = { goal: {}, at: {}, speed: {}, force, drag, draw };
		return (goal, bounce) => {
			Object.keys(goal).forEach((k) => { if (!(k in s.at)) { s.at[k] = goal[k]; s.speed[k] = 0; } });
			Object.assign(s.goal, goal);
			s.drag = bounce || drag;
			if (!springs.size) { springAt = performance.now(); requestAnimationFrame(pull); }
			springs.add(s);
		};
	};

	/* ── Smooth scroll ─────────────────────────────────────────────── */
	let lenis = null;
	let velocity = 0;
	if (!reduced && fine && i18n.lenis) { // A finger scrolls smoothly by itself: phones skip the file.
		const s = d.createElement('script');
		s.src = i18n.lenis;
		s.onload = () => {
			lenis = new window.Lenis({ lerp: 0.1, smoothWheel: true, autoRaf: true });
			lenis.on('scroll', (l) => { velocity = l.velocity; });
			if (root.style.overflow === 'hidden' || d.querySelector('dialog[open]')) lenis.stop();
		};
		d.head.append(s);
	}
	const headOffset = () => -((d.querySelector('[data-head]') || {}).offsetHeight || 70) - 10;
	d.addEventListener('click', (e) => {
		const a = e.target.closest('a[href*="#"]');
		if (!a || e.defaultPrevented) return;
		const url = new URL(a.href, location.href);
		if (url.pathname !== location.pathname || url.hash.length < 2) return;
		if (a.hasAttribute('data-consent-open')) return;
		const target = d.getElementById(decodeURIComponent(url.hash.slice(1)));
		if (!target) return;
		e.preventDefault();
		if (lenis) lenis.scrollTo(target, { offset: headOffset(), duration: 1.4 });
		else target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth' });
		history.replaceState(null, '', url.hash);
		// The keyboard and a screen reader go where the page went.
		if (!target.matches('a[href], button, input, select, textarea, [tabindex]')) target.tabIndex = -1;
		target.focus({ preventScroll: true });
	});

	/* ── Header: solid once the page moves, away while reading down ─── */
	const head = d.querySelector('[data-head]');
	const menuBtn = d.querySelector('.menu-btn');
	let lastY = scrollY;
	const onScroll = () => {
		const y = scrollY;
		if (head) {
			head.classList.toggle('is-scrolled', y > 24);
			head.classList.toggle('is-hidden', y > lastY && y > innerHeight * 0.8 && !head.classList.contains('is-open'));
		}
		if (!lenis) velocity = y - lastY;
		lastY = y;
		askFollow();
	};
	/* In the light look the header is white on the film at the top and dark on the white page below it. */
	const onFilm = head && d.querySelector('main > :is(.hero, .page-head--media):first-child');
	if (onFilm) {
		const below = onFilm.querySelector('.hero__intro, .page-head__foot');
		let edge = 0;
		followers.push({
			place: () => { edge = (below ? topOf(below) : topOf(onFilm) + onFilm.offsetHeight) - head.offsetHeight / 2; },
			draw: (y) => { head.classList.toggle('is-past', y > edge); },
		});
	}
	addEventListener('scroll', onScroll, { passive: true });
	onScroll();
	if (menuBtn && head) {
		const rest = [...d.body.children].filter((el) => el !== head && !/^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(el.tagName) && !el.matches('.grain, #wpadminbar'));
		const isOpen = () => head.classList.contains('is-open');
		const setMenu = (open, refocus = true) => {
			if (open === isOpen()) return;
			head.classList.toggle('is-open', open);
			menuBtn.setAttribute('aria-expanded', String(open));
			menuBtn.textContent = open ? menuBtn.dataset.close : menuBtn.dataset.open;
			rest.forEach((el) => { el.inert = open; });
			if (lenis) open ? lenis.stop() : lenis.start();
			root.style.overflow = open ? 'hidden' : '';
			if (open) {
				const first = head.querySelector('.nav a');
				if (first) first.focus({ preventScroll: true });
			} else if (refocus) {
				menuBtn.focus({ preventScroll: true });
			}
		};
		menuBtn.dataset.open = menuBtn.textContent.trim();
		menuBtn.addEventListener('click', () => setMenu(!isOpen()));
		d.querySelectorAll('.nav a').forEach((a) => a.addEventListener('click', () => setMenu(false, false)));
		addEventListener('keydown', (e) => {
			if (!isOpen()) return;
			if (e.key === 'Escape') { setMenu(false); return; }
			if (e.key !== 'Tab') return;
			// Round the menu: button → links → button.
			const stops = [...head.querySelectorAll('.nav a'), menuBtn];
			const at = stops.indexOf(d.activeElement);
			e.preventDefault();
			stops[(at + (e.shiftKey ? -1 : 1) + stops.length) % stops.length].focus();
		});
		matchMedia('(min-width: 901px)').addEventListener('change', (m) => { if (m.matches) setMenu(false, false); });
	}

	const still = () => root.classList.contains('is-still'); // The visitor has stopped the motion.

	/* ── Kinetic headline: rows drift forever, faster when the page moves ──
	   The browser itself moves them (Web Animations), so they stay smooth and
	   cost the page nothing while it is standing still. */
	const kinetic = d.querySelector('.kinetic');
	const rows = [...d.querySelectorAll('.kinetic__row')].map((row) => ({
		track: row.querySelector('.kinetic__track'),
		back: (Number(row.dataset.dir) || -1) > 0,
		speed: (Number(row.dataset.speed) || 0.5) * 100, // px a second
		w: 0, run: null,
	}));
	let rowsSeen = true;
	const rowsGo = () => rows.forEach((r) => { if (r.run) { if (rowsSeen && !still()) r.run.play(); else r.run.pause(); } });
	const measure = () => {
		const widths = rows.map((r) => r.track.scrollWidth / 2 || 1);
		rows.forEach((r, i) => {
			if (r.w === widths[i]) return;
			r.w = widths[i];
			const frames = [{ transform: 'translateX(0)' }, { transform: `translateX(${-r.w}px)` }];
			if (reduced) { r.track.style.transform = `translateX(${-r.w * (r.back ? 0.6 : 0.15)}px)`; return; }
			const length = (r.w / r.speed) * 1000;
			const at = r.run ? r.run.effect.getComputedTiming().progress : (r.back ? 0.4 : 0.15); // A new width goes on from the same place.
			if (r.run) r.run.cancel();
			r.run = r.track.animate(r.back ? frames.reverse() : frames, { duration: length, iterations: Infinity });
			r.run.currentTime = at * length;
		});
		rowsGo();
	};
	if (rows.length) {
		measure();
		addEventListener('resize', measure);
		if (d.fonts) d.fonts.ready.then(measure);
		if (!reduced && 'IntersectionObserver' in window) new IntersectionObserver(([e]) => { rowsSeen = e.isIntersecting; rowsGo(); }).observe(kinetic);
	}
	if (!reduced && rows.length) {
		let pace = 1;
		let busy = false;
		const settle = () => {
			const boost = 1 + Math.min(Math.abs(velocity) * 0.08, 7);
			const next = boost < 1.04 ? 1 : boost;
			if (next === 1 ? pace !== 1 : Math.abs(next - pace) > 0.06) {
				pace = next;
				rows.forEach((r) => { if (r.run) r.run.updatePlaybackRate(pace); });
			}
			velocity *= 0.9;
			busy = pace !== 1;
			if (busy) requestAnimationFrame(settle);
		};
		addEventListener('scroll', () => { if (!busy && rowsSeen && !still()) { busy = true; requestAnimationFrame(settle); } }, { passive: true });
	}

	/* ── Split headings into words that rise from a mask ───────────── */
	const split = (el) => {
		if (el.dataset.splitDone) return [];
		const walk = (node) => {
			[...node.childNodes].forEach((n) => {
				if (n.nodeType === 3) {
					const frag = d.createDocumentFragment();
					n.textContent.split(/(\s+)/).forEach((part) => {
						if (!part) return;
						if (/^\s+$/.test(part)) { frag.appendChild(d.createTextNode(part)); return; }
						const w = d.createElement('span');
						w.className = 'w';
						const inner = d.createElement('span');
						inner.className = 'w__in';
						inner.textContent = part;
						w.appendChild(inner);
						frag.appendChild(w);
					});
					n.replaceWith(frag);
				} else if (n.nodeType === 1 && n.tagName !== 'BR') {
					walk(n);
				}
			});
		};
		walk(el);
		el.dataset.splitDone = '1';
		return el.querySelectorAll('.w__in');
	};

	/* ── Arrival (front page hero) ─────────────────────────────────── */
	const hero = d.querySelector('[data-hero]');
	const heroRise = hero ? [...hero.querySelectorAll('[data-rise]')] : [];
	const LOW = { opacity: 0, translate: '0 26px' };
	if (hero && !reduced && !late) {
		enterFrom(rows.map((r) => r.track), { translate: '0 118%' }, 1400, 120, 150);
		enterFrom(heroRise, LOW, 1100, 80, 700);
		enterFrom(hero.querySelectorAll('.hero__media'), { scale: 1.12, opacity: 0 }, 2200, 0, 150);
		const counts = [...hero.querySelectorAll('[data-count]')].map((el) => [el, Number(el.dataset.count)]);
		if (counts.length) {
			const from = performance.now() + 950;
			counts.forEach(([el]) => { el.textContent = '0'; });
			const count = (now) => {
				const p = clamp((now - from) / 1600, 0, 1);
				counts.forEach(([el, end]) => { const v = String(Math.round(end * (1 - (1 - p) ** 4))); if (el.textContent !== v) el.textContent = v; });
				if (p < 1) requestAnimationFrame(count);
			};
			requestAnimationFrame(count);
		}
	}

	await breathe();

	/* ── Entrances everywhere else ─────────────────────────────────── */
	// Blocks typed in the editor join in, but only those not yet on screen (no flash).
	// Positions are read first and styles written after, so the page is laid out once, not once per element.
	const fold = innerHeight * 0.9;
	const below = (el) => el.getBoundingClientRect().top > fold;
	const waiting = (selector) => [...d.querySelectorAll(selector)].filter(below);
	if (!reduced) {
		const heads = waiting('.entry :is(.is-style-display, .is-style-display-xl), .site-foot__body .is-style-display-xl');
		const texts = waiting('.entry :is(.is-style-eyebrow, .is-style-lead, .wp-block-buttons, .wp-block-details, .ak-faq > .wp-block-group__inner-container > h2, ol.is-style-steps-row > li, ul.is-style-cards > li, ul.is-style-timeline > li, .wp-block-quote, .is-style-founder, .facts)');
		const pictures = waiting('.entry :is(.wp-block-gallery.is-style-masonry figure.wp-block-image, .wp-block-video.is-style-film, .wp-block-image:not(.wp-block-gallery .wp-block-image))');
		heads.forEach((el) => { if (!el.closest('[data-split]')) el.setAttribute('data-split', ''); });
		const rising = texts.filter((el) => !el.closest('[data-rise]') && !el.querySelector('[data-rise]'));
		rising.forEach((el) => el.setAttribute('data-rise', ''));
		pictures.forEach((el) => { if (!el.closest('[data-reveal]')) el.setAttribute('data-reveal', ''); });
	}
	const headRise = [...d.querySelectorAll('.page-head [data-rise]')];
	if (!reduced && !late) enterFrom(headRise, LOW, 1050, 80);
	const rise = [...d.querySelectorAll('[data-rise]')].filter((el) => !heroRise.includes(el) && !headRise.includes(el));
	const reveals = [...d.querySelectorAll('[data-reveal]')];
	const splits = [...d.querySelectorAll('[data-split]')];
	if (reduced) {
		rise.forEach((el) => el.classList.add('is-in'));
		reveals.forEach((el) => el.classList.add('is-in'));
	} else {
		// Everything that comes into view together enters together, once.
		const enter = (els, margin, fn) => {
			if (!els.length) return;
			const io = new IntersectionObserver((entries) => {
				const batch = entries.filter((e) => e.isIntersecting || e.boundingClientRect.bottom < 0).map((e) => e.target);
				batch.forEach((el) => io.unobserve(el));
				if (batch.length) fn(batch);
			}, { rootMargin: `0px 0px -${margin}% 0px` });
			els.forEach((el) => io.observe(el));
		};
		enter(rise, 8, (batch) => {
			batch.forEach((el) => el.classList.add('is-in'));
			enterFrom(batch, LOW, 1050, 80);
		});
		// Pictures wait behind a curtain (clip-path), which an observer takes for being out of sight: they go by their place on the page.
		let curtains = reveals.map((el) => ({ el, top: 0 }));
		if (curtains.length) followers.push({
			place: () => curtains.forEach((c) => { c.top = topOf(c.el); }),
			draw: (y) => {
				const line = y + innerHeight * 0.94;
				const now = curtains.filter((c) => c.top < line);
				if (!now.length) return false;
				curtains = curtains.filter((c) => c.top >= line);
				now.forEach((c, i) => setTimeout(() => c.el.classList.add('is-in'), Math.min(i, 6) * 90));
				return false;
			},
		});
		const words = new Map();
		splits.filter((el) => !late || below(el)).forEach((el) => words.set(el, split(el)));
		words.forEach((_w, el) => el.classList.add('is-waiting'));
		enter([...words.keys()], 10, (batch) => batch.forEach((el) => {
			el.classList.remove('is-waiting');
			enterFrom(words.get(el), { translate: '0 112%' }, 1150, 35);
		}));
	}

	await breathe();

	/* ── Depth: hero and image parallax ────────────────────────────── */
	if (!reduced) {
		if (hero) {
			const media = hero.querySelector('.hero__media');
			const inner = hero.querySelector('.hero__inner');
			const [, second, , fourth] = hero.querySelectorAll('.kinetic > *');
			let height = 1;
			let last = -1;
			followers.push({
				place: () => { height = hero.offsetHeight || 1; last = -1; },
				draw: (y) => {
					const p = clamp(y / height, 0, 1);
					if (p === last) return false;
					last = p;
					if (media) media.style.translate = `0 ${(p * 16).toFixed(3)}%`;
					if (second) second.style.translate = `${(p * -6).toFixed(3)}% 0`;
					if (fourth) fourth.style.translate = `${(p * 6).toFixed(3)}% 0`;
					const gone = clamp((p - 0.55) / 0.45, 0, 1);
					if (inner) { inner.style.translate = `0 ${(gone * -60).toFixed(1)}px`; inner.style.opacity = gone ? (1 - gone * 0.75).toFixed(3) : ''; }
					return false;
				},
			});
		}
		d.querySelectorAll('[data-parallax]').forEach((el) => {
			const amount = Number(el.dataset.parallax) || 10;
			const box = el.parentElement;
			let top = 0;
			let height = 1;
			let last = null;
			followers.push({
				place: () => { top = topOf(box); height = box.offsetHeight || 1; last = null; },
				draw: (y) => {
					const p = top < innerHeight * 0.5 ? clamp((y - top) / height, 0, 1) : clamp((y + innerHeight - top) / (innerHeight + height), 0, 1) - 0.5;
					if (p === last) return false;
					last = p;
					el.style.translate = `0 ${(p * amount).toFixed(3)}%`;
					return false;
				},
			});
		});
	}

	await breathe();

	/* ── Video: load what is needed, play only what is seen ────────── */
	const pickSrc = (v) => (small() && v.dataset.srcSm ? v.dataset.srcSm : v.dataset.src);
	const load = (v) => {
		if (!v || v.getAttribute('src') || !v.dataset.src) return;
		if (v.dataset.poster) v.poster = v.dataset.poster;
		v.src = pickSrc(v);
		v.load();
	};
	const play = (v) => { if (saveData || still()) return; load(v); const p = v.play(); if (p) p.catch(() => {}); };

	/* The pause and play button of anything that moves by itself. */
	const motionButton = () => {
		const b = d.createElement('button');
		b.type = 'button';
		b.className = 'motion-btn';
		b.innerHTML = '<svg viewBox="0 0 16 16" aria-hidden="true"><path class="motion-btn__pause" d="M4.5 3h2.2v10H4.5zM9.3 3h2.2v10H9.3z"/><path class="motion-btn__play" d="M5 2.8v10.4L13 8z"/></svg>';
		return b;
	};
	const nameButton = (b, stopped) => {
		b.setAttribute('aria-label', stopped ? i18n.go : i18n.stop);
		b.title = stopped ? i18n.go : i18n.stop;
	};

	/* A silent film inside a page: plays while it is on the screen, with its own button to stop it.
	   Where films must not start by themselves it keeps the browser's controls. */
	d.querySelectorAll('.wp-block-video.is-style-silent video').forEach((v) => {
		v.muted = true;
		const picture = () => { if (v.dataset.poster) v.poster = v.dataset.poster; };
		if (d.readyState === 'complete') picture(); else addEventListener('load', picture, { once: true });
		if (reduced || saveData || !('IntersectionObserver' in window)) return;
		v.controls = false;
		v.loop = true;
		v.playsInline = true;
		const b = motionButton();
		let stopped = still();
		let seen = false;
		const run = () => {
			b.classList.toggle('is-stopped', stopped);
			nameButton(b, stopped);
			if (stopped || !seen || d.hidden) { v.pause(); return; }
			const p = v.play();
			if (p) p.catch(() => {});
		};
		b.addEventListener('click', () => { stopped = !stopped; run(); });
		v.insertAdjacentElement('afterend', b);
		new IntersectionObserver(([e]) => { seen = e.isIntersecting; run(); }, { threshold: 0.35 }).observe(v);
		d.addEventListener('visibilitychange', run);
		run();
	});

	const autos = [...d.querySelectorAll('video[data-autoplay]')];
	const onScreen = new Set();
	if (autos.length && !reduced && !saveData && 'IntersectionObserver' in window) {
		const io = new IntersectionObserver((entries) => entries.forEach(({ target, isIntersecting }) => {
			if (isIntersecting) { onScreen.add(target); play(target); } else { onScreen.delete(target); target.pause(); }
		}), { rootMargin: '160px 0px' });
		autos.forEach((v) => io.observe(v));
	}

	/* ── Hero reel: one platform at a time ─────────────────────────── */
	const clips = [...d.querySelectorAll('.hero__clip')];
	const num = d.querySelector('[data-reel-num]');
	const label = d.querySelector('[data-reel-label]');
	const kind = d.querySelector('[data-reel-kind]');
	const bar = d.querySelector('[data-reel-bar]');
	const HOLD = 6.5;
	let cur = 0;
	let timer = null;
	let barRun = null;
	const runBar = () => { if (barRun) barRun.cancel(); if (bar) barRun = bar.animate([{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], { duration: HOLD * 1000, fill: 'forwards' }); };
	const swapText = (el, text) => {
		if (!el) return;
		el.animate([{}, { translate: '0 -60%', opacity: 0, filter: 'blur(6px)' }], { duration: 350, easing: 'cubic-bezier(0.55, 0.085, 0.68, 0.53)' }).onfinish = () => {
			el.textContent = text;
			el.animate([{ translate: '0 60%', opacity: 0, filter: 'blur(6px)' }, {}], { duration: 600, easing: OUT });
		};
	};
	const next = () => {
		if (clips.length < 2) return;
		const prev = clips[cur];
		cur = (cur + 1) % clips.length;
		const v = clips[cur];
		v.currentTime = 0;
		play(v);
		v.classList.add('is-on');
		prev.classList.remove('is-on');
		setTimeout(() => prev.pause(), 1700);
		load(clips[(cur + 1) % clips.length]);
		swapText(num, String(cur + 1).padStart(2, '0'));
		swapText(label, v.dataset.label || '');
		swapText(kind, v.dataset.kind || '');
		runBar();
	};
	// The films wait until the page itself has arrived: text and the first still come first.
	let reelStart = null;
	let reelStop = null;
	const reel = () => {
		let seen = true;
		const start = () => {
			if (!seen || d.hidden || still()) return;
			play(clips[cur]);
			if (clips.length > 1 && !timer) { runBar(); timer = setInterval(next, HOLD * 1000); }
		};
		const stop = () => { clearInterval(timer); timer = null; clips.forEach((c) => c.pause()); if (barRun) barRun.pause(); };
		reelStart = start;
		reelStop = stop;
		start();
		if (clips.length > 1) setTimeout(() => seen && load(clips[1]), 2500);
		if (hero && 'IntersectionObserver' in window) {
			new IntersectionObserver(([e]) => { seen = e.isIntersecting; if (seen) start(); else stop(); }).observe(hero);
		}
		d.addEventListener('visibilitychange', () => (d.hidden ? stop() : start()));
	};
	if (clips.length && !reduced && !saveData) {
		if (d.readyState === 'complete') reel(); else addEventListener('load', () => setTimeout(reel, 0));
	}

	await breathe();

	/* ── One button stops everything that moves by itself ──────────── */
	const film = d.querySelector('.page-head__media video');
	const stage = d.querySelector('[data-hero] .hero__meta') || (film && film.closest('.page-head'));
	if (stage && !reduced) {
		const b = motionButton();
		const set = (stop) => {
			root.classList.toggle('is-still', stop);
			nameButton(b, stop);
			if (stop) {
				rowsGo();
				if (reelStop) reelStop();
				onScreen.forEach((v) => v.pause());
			} else {
				rowsGo();
				if (reelStart) reelStart();
				onScreen.forEach(play);
			}
		};
		let kept = false;
		try { kept = sessionStorage.getItem('ak-still') === '1'; } catch (e) { /* private window */ }
		set(kept);
		b.addEventListener('click', () => {
			const stop = !still();
			set(stop);
			try { sessionStorage.setItem('ak-still', stop ? '1' : '0'); } catch (e) { /* private window */ }
		});
		stage.append(b);
	}

	await breathe();

	/* ── Selected work: pinned horizontal rail on wide screens ─────── */
	/* The section is as tall as the row is long; its window stays in the middle of the
	   screen (position: sticky, main.css) while the row moves sideways inside it. */
	const rail = d.querySelector('[data-rail]');
	if (rail && !reduced) {
		const view = rail.querySelector('.work__viewport');
		const track = rail.querySelector('[data-rail-track]');
		const wide = matchMedia('(min-width: 901px)');
		let from = 0;
		let far = 0;
		let x = 0;
		let then = 0;
		const place = () => {
			far = wide.matches ? Math.max(0, track.scrollWidth - view.clientWidth) : 0;
			if (far < 40) far = 0;
			rail.classList.toggle('is-pinned', far > 0);
			const tall = view.offsetHeight;
			const rest = Math.round((innerHeight - tall) / 2);
			rail.style.height = far ? `${tall + far}px` : '';
			view.style.top = far ? `${rest}px` : '';
			from = topOf(rail) - rest;
			if (!far) { x = 0; track.style.translate = ''; }
		};
		followers.unshift({
			place,
			draw: (y, now) => {
				if (!far) return false;
				const goal = clamp(y - from, 0, far);
				const dt = Math.min(64, now - then);
				then = now;
				x = Math.abs(goal - x) < 0.3 || y < from - innerHeight || y > from + far + innerHeight ? goal : x + (goal - x) * (1 - Math.exp(-dt / 130));
				track.style.translate = `${-x.toFixed(2)}px 0`;
				return x !== goal;
			},
		});
		wide.addEventListener('change', replace);
		// The keyboard brings the page to the card it stands on.
		track.addEventListener('focusin', (e) => {
			const card = e.target.closest('.work__track > *');
			view.scrollLeft = 0;
			if (!far || !card || !e.target.matches(':focus-visible')) return;
			const goal = from + clamp(card.offsetLeft - (view.clientWidth - card.offsetWidth) / 2, 0, far);
			if (lenis) lenis.scrollTo(goal, { duration: 0.6 }); else scrollTo({ top: goal, behavior: 'smooth' });
		});
	}

	await breathe();

	/* ── Services: a photograph follows the pointer ────────────────── */
	const svc = d.querySelector('[data-svc]');
	const float = d.querySelector('[data-svc-float]');
	if (svc && float && fine && !reduced) {
		const img = float.querySelector('img');
		const place = spring(110, 21, (v) => { float.style.transform = `translate(${v.x.toFixed(1)}px, ${v.y.toFixed(1)}px) translate(-50%, -50%) rotate(${v.turn.toFixed(2)}deg)`; });
		let lastX = 0;
		let lastPointer = 0;
		svc.addEventListener('pointermove', (e) => { place({ x: e.clientX + 40, y: e.clientY, turn: lastX ? clamp((e.clientX - lastX) * 0.4, -8, 8) : 0 }); lastX = e.clientX; lastPointer = e.clientY; });
		addEventListener('scroll', () => { // The list has been scrolled away from under a resting pointer.
			if (!float.classList.contains('is-on')) return;
			const box = svc.getBoundingClientRect();
			if (lastPointer < box.top || lastPointer > box.bottom) float.classList.remove('is-on');
		}, { passive: true });
		const sources = [];
		svc.querySelectorAll('[data-svc-img]').forEach((a) => {
			if (a.dataset.svcImg) sources.push(a.dataset.svcImg);
			a.addEventListener('pointerenter', (e) => {
				const s = a.dataset.svcImg;
				if (!s) return;
				lastPointer = e.clientY;
				place({ x: e.clientX + 40, y: e.clientY, turn: 0 });
				if (img.getAttribute('src') !== s) img.src = s;
				float.classList.add('is-on');
			});
			a.addEventListener('pointerleave', () => float.classList.remove('is-on'));
		});
		const warm = () => sources.forEach((s) => { const i = new Image(); i.src = s; });
		('requestIdleCallback' in window) ? requestIdleCallback(warm, { timeout: 4000 }) : setTimeout(warm, 3000);
	}

	/* ── Work filters ──────────────────────────────────────────────── */
	const filters = d.querySelector('[data-filters]');
	const grid = d.querySelector('[data-filter-grid]');
	if (filters && grid) {
		const cards = [...grid.children];
		const empty = d.querySelector('[data-filter-empty]');
		filters.addEventListener('click', (e) => {
			const b = e.target.closest('[data-filter]');
			if (!b) return;
			filters.querySelectorAll('[data-filter]').forEach((x) => {
				x.classList.toggle('is-on', x === b);
				x.setAttribute('aria-pressed', String(x === b));
			});
			const f = b.dataset.filter;
			cards.forEach((c) => {
				const ok = f === '*' || (` ${c.dataset.types || ''} `).includes(` ${f} `);
				c.hidden = !ok;
				if (ok) c.querySelectorAll('[data-reveal]').forEach((r) => r.classList.add('is-in'));
			});
			const shown = cards.filter((c) => !c.hidden);
			// Every row is filled (the same sum as ak_bk_card_widths in the plugin).
			const site = (c) => (c.dataset.types || '').split(' ').includes('website');
			const tall = shown.filter((c) => !site(c));
			const wide = [0, 4, 2][tall.length % 3];
			tall.forEach((c, i) => c.classList.toggle('is-wide', i >= tall.length - wide));
			[tall, shown.filter(site)].forEach((set) => set.forEach((c, i) => c.classList.toggle('is-alone', set.length % 2 === 1 && i === set.length - 1)));
			if (empty) empty.hidden = shown.length > 0;
			const url = new URL(location.href);
			if (f === '*') url.searchParams.delete('type'); else url.searchParams.set('type', f);
			history.replaceState(null, '', url);
			replace();
		});
	}

	/* ── A website on a card is scrolled while the pointer rests on it ─ */
	if (fine && !reduced && !saveData) {
		d.querySelectorAll('.screens__view[data-film]').forEach((view) => {
			const link = view.closest('a');
			if (!link) return;
			let film = null;
			let on = false;
			let wait = 0;
			const stop = () => {
				on = false;
				clearTimeout(wait);
				view.classList.remove('is-rolling');
				wait = setTimeout(() => { if (film) { film.pause(); film.currentTime = 0; } }, 400); // Once it has faded out.
			};
			const start = () => {
				clearTimeout(wait);
				if (still()) return;
				on = true;
				wait = setTimeout(() => { // Not for a pointer that is only passing by.
					if (!film) {
						film = d.createElement('video');
						Object.assign(film, { className: 'screens__film', muted: true, playsInline: true, disablePictureInPicture: true, tabIndex: -1, src: view.dataset.film });
						film.setAttribute('aria-hidden', 'true');
						film.addEventListener('playing', () => { if (on) view.classList.add('is-rolling'); });
						film.addEventListener('ended', stop);
						view.append(film);
					}
					film.play().catch(() => {});
				}, film ? 0 : 140);
			};
			link.addEventListener('pointerenter', start);
			link.addEventListener('pointerleave', stop);
			link.addEventListener('focus', () => { if (link.matches(':focus-visible')) start(); });
			link.addEventListener('blur', stop);
		});
	}

	await breathe();

	/* ── From a card to its project: the same picture travels (see main.css) ── */
	const cardTo = (url) => {
		if (!url) return null;
		const path = new URL(url, location.href).pathname;
		const hits = [...d.querySelectorAll('.card__link')].filter((a) => a.pathname === path);
		const pics = hits.map((a) => a.querySelector('.card__media')).filter((m) => {
			const r = m && m.getBoundingClientRect();
			return r && r.width && r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth;
		});
		return pics[0] || null;
	};
	const travel = (e, pic) => {
		if (!e.viewTransition || !pic) return;
		d.querySelectorAll('.entry [style*="view-transition-name"]').forEach((x) => { x.style.viewTransitionName = ''; });
		pic.style.viewTransitionName = 'project';
		e.viewTransition.finished.finally(() => { pic.style.viewTransitionName = ''; });
	};
	addEventListener('pageswap', (e) => travel(e, cardTo(e.activation && e.activation.entry && e.activation.entry.url)));

	await breathe();

	/* ── Gallery lightbox: photographs open large, one gallery at a time ── */
	const galleries = [...d.querySelectorAll('.wp-block-gallery.is-style-masonry, .screens')];
	if (galleries.length && typeof HTMLDialogElement === 'function') {
		const dlg = d.createElement('dialog');
		dlg.className = 'lightbox';
		dlg.setAttribute('aria-label', d.title);
		dlg.innerHTML = '<img alt=""><p class="lightbox__cap"></p><button type="button" class="lightbox__close"></button><button type="button" class="lightbox__nav lightbox__nav--prev">←</button><button type="button" class="lightbox__nav lightbox__nav--next">→</button>';
		d.body.appendChild(dlg);
		const im = dlg.querySelector('img');
		const cap = dlg.querySelector('.lightbox__cap');
		dlg.querySelector('.lightbox__close').textContent = i18n.close;
		dlg.querySelector('.lightbox__nav--prev').setAttribute('aria-label', i18n.prev);
		dlg.querySelector('.lightbox__nav--next').setAttribute('aria-label', i18n.next);
		let links = [];
		let idx = 0;
		const show = (i) => {
			idx = (i + links.length) % links.length;
			const a = links[idx];
			const thumb = a.querySelector('img');
			im.src = a.href;
			im.alt = (thumb && thumb.alt) || (a.getAttribute('aria-label') || '').replace(/^[^:]*:\s*/, '');
			const fc = a.closest('figure') ? a.closest('figure').querySelector('figcaption') : null;
			cap.textContent = fc ? fc.textContent : '';
		};
		galleries.forEach((g) => {
			const own = [...g.querySelectorAll('figure.wp-block-image > a[href], .screens__zoom')].filter((a) => /\.(jpe?g|png|webp|gif|avif)(\?.*)?$/i.test(a.getAttribute('href')));
			own.forEach((a, i) => a.addEventListener('click', (e) => {
				e.preventDefault();
				links = own;
				dlg.classList.toggle('is-single', own.length < 2);
				show(i);
				dlg.showModal();
				if (lenis) lenis.stop();
			}));
		});
		dlg.querySelector('.lightbox__close').addEventListener('click', () => dlg.close());
		dlg.querySelector('.lightbox__nav--prev').addEventListener('click', () => show(idx - 1));
		dlg.querySelector('.lightbox__nav--next').addEventListener('click', () => show(idx + 1));
		dlg.addEventListener('close', () => { if (lenis) lenis.start(); });
		dlg.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowLeft') show(idx - 1);
			if (e.key === 'ArrowRight') show(idx + 1);
		});
		dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
	}

	/* ── Films: a play button over the frame, then sound and controls ── */
	d.querySelectorAll('.wp-block-video.is-style-film').forEach((frame) => {
		const v = frame.querySelector('video');
		if (!v) return;
		v.controls = false;
		const b = d.createElement('button');
		b.type = 'button';
		b.className = 'film__play';
		b.innerHTML = '<span class="film__icon" aria-hidden="true"></span><span class="film__label"></span>';
		b.querySelector('.film__label').textContent = i18n.play;
		frame.appendChild(b);
		b.addEventListener('click', () => {
			frame.classList.add('is-playing');
			v.controls = true;
			const p = v.play();
			if (p) p.catch(() => {});
			v.focus();
		});
		v.addEventListener('ended', () => { frame.classList.remove('is-playing'); v.controls = false; });
	});

	await breathe();

	/* ── Lists styled as Marquee: names drift across the page ───────── */
	if (!reduced) {
		d.querySelectorAll('ul.wp-block-list.is-style-marquee').forEach((ul, n) => {
			const items = [...ul.children];
			if (!items.length) return;
			const run = () => {
				ul.classList.remove('is-moving');
				ul.querySelectorAll('[data-clone]').forEach((c) => c.remove());
				const w = items.reduce((sum, li) => sum + li.getBoundingClientRect().width, 0);
				if (!w) return;
				let total = w;
				while (total < ul.clientWidth + w) {
					items.forEach((li) => { const c = li.cloneNode(true); c.setAttribute('aria-hidden', 'true'); c.setAttribute('data-clone', ''); ul.appendChild(c); });
					total += w;
				}
				ul.style.setProperty('--marquee-w', `${w}px`);
				ul.style.setProperty('--marquee-t', `${Math.max(20, w / 55)}s`);
				ul.querySelectorAll('li').forEach((li) => { li.style.animationDirection = n % 2 ? 'reverse' : ''; });
				ul.classList.add('is-moving');
			};
			if (d.fonts) d.fonts.ready.then(run); else run();
			let t;
			addEventListener('resize', () => { clearTimeout(t); t = setTimeout(run, 250); });
		});
	}

	await breathe();

	/* ── Magnetic buttons ──────────────────────────────────────────── */
	if (fine && !reduced) {
		d.querySelectorAll('[data-magnetic]').forEach((el) => {
			const go = spring(220, 28, (v) => { el.style.translate = v.x || v.y ? `${v.x.toFixed(2)}px ${v.y.toFixed(2)}px` : ''; });
			go({ x: 0, y: 0 });
			let box = null;
			el.addEventListener('pointerenter', () => { box = el.getBoundingClientRect(); });
			el.addEventListener('pointermove', (e) => { if (box) go({ x: (e.clientX - box.left - box.width / 2) * 0.22, y: (e.clientY - box.top - box.height / 2) * 0.35 }); });
			el.addEventListener('pointerleave', () => { box = null; go({ x: 0, y: 0 }, 14); }); // Let go: it swings back.
		});
	}

	/* The page is measured again whenever its height changes: pictures, fonts, filters, a turned phone. */
	replace();
	addEventListener('resize', replace);
	if ('ResizeObserver' in window) new ResizeObserver(replace).observe(d.body);
	if (d.fonts) d.fonts.ready.then(replace);
})().catch((e) => {
	document.documentElement.classList.remove('js'); // Whatever went wrong, nothing stays hidden.
	setTimeout(() => { throw e; });
});
