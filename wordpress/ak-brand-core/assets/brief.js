/**
 * Brief form: sends in place when JavaScript is available; without it the
 * form posts normally and the page reloads with a confirmation. Its texts
 * come from the form block (data-texts).
 */
(() => {
	/* The spam check is fetched when the visitor comes near the form, or starts to fill it in. */
	const later = document.querySelectorAll('script[data-ak-later]');
	if (later.length) {
		let asked = false;
		const fetchCheck = () => {
			if (asked) return;
			asked = true;
			later.forEach((old) => { const s = document.createElement('script'); s.src = old.dataset.akLater; s.async = true; document.head.append(s); });
		};
		const boxes = document.querySelectorAll('.cf-turnstile');
		if ('IntersectionObserver' in window && boxes.length) {
			const io = new IntersectionObserver((seen) => { if (seen.some((e) => e.isIntersecting)) { io.disconnect(); fetchCheck(); } }, { rootMargin: '900px 0px' });
			boxes.forEach((box) => io.observe(box));
		} else {
			fetchCheck();
		}
		document.addEventListener('focusin', (e) => { if (e.target.closest('form')) fetchCheck(); });
	}

	document.querySelectorAll('form[data-brief]').forEach((form) => {
		let t = {};
		try { t = JSON.parse(form.dataset.texts || '{}'); } catch (e) { /* the server's messages still work */ }
		const body = form.querySelector('[data-brief-body]');
		const done = form.querySelector('[data-brief-done]');
		const error = form.querySelector('[data-brief-error]');
		const button = form.querySelector('button[type="submit"]');
		const label = form.querySelector('[data-brief-label]');
		const idle = label ? label.textContent : '';

		const clear = () => {
			form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
			form.querySelectorAll('.field__error').forEach((el) => el.remove());
			if (error) { error.hidden = true; error.textContent = ''; }
		};
		const mark = (name, message) => {
			const input = form.querySelector(`[name="${name}"]`);
			if (!input) return null;
			input.setAttribute('aria-invalid', 'true');
			const holder = input.closest('.field') || input.parentElement;
			const note = document.createElement('span');
			note.className = 'field__error';
			note.id = `${input.id || name}-error`;
			note.textContent = message;
			holder.appendChild(note);
			input.setAttribute('aria-describedby', note.id);
			return input;
		};
		const showError = (message) => {
			if (!error) return;
			error.textContent = message;
			error.hidden = false;
		};

		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			clear();

			// Client-side pass first: the same rules the server applies.
			const problems = {};
			const val = (n) => (form.elements[n] ? String(form.elements[n].value || '').trim() : '');
			if (!val('ak_name')) problems.ak_name = t.errorName;
			if (form.elements.ak_email && !form.elements.ak_email.checkValidity()) problems.ak_email = t.errorEmail;
			if (val('ak_message').length < 10) problems.ak_message = t.errorMessage;
			if (form.elements.ak_consent && !form.elements.ak_consent.checked) problems.ak_consent = t.errorConsent;
			const keys = Object.keys(problems);
			if (keys.length) {
				let first = null;
				keys.forEach((k) => { const el = mark(k, problems[k]); first = first || el; });
				showError(t.errorFields);
				if (first) first.focus();
				return;
			}

			button.disabled = true;
			form.setAttribute('aria-busy', 'true');
			if (label) label.textContent = t.sending;
			try {
				const send = async () => {
					const data = new FormData(form);
					data.append('ak_ajax', '1');
					// form.action would return the hidden input named "action"; read the attribute.
					const res = await fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } });
					return res.json().catch(() => ({ ok: false }));
				};
				let json = await send();
				// The page came from a cache and its form has expired: the answer brings a new token, valid after three seconds.
				if (json.token && form.elements.ak_t) {
					form.elements.ak_t.value = json.token;
					await new Promise((go) => { setTimeout(go, 3500); });
					json = await send();
				}
				if (json.ok) {
					body.hidden = true;
					done.hidden = false;
					done.focus();
					form.dispatchEvent(new CustomEvent('ak:brief-sent', { bubbles: true }));
					return;
				}
				// A Turnstile token works once: get a fresh one for the next try.
				if (window.turnstile) form.querySelectorAll('.cf-turnstile').forEach((w) => { try { window.turnstile.reset(w); } catch (x) {} });
				let first = null;
				Object.entries(json.fields || {}).forEach(([k, m]) => { const el = mark(k, m); first = first || el; });
				showError(json.message || t.errorFailed);
				(first || error).focus && (first || error).focus();
			} catch (err) {
				showError(t.errorFailed);
			} finally {
				button.disabled = false;
				form.removeAttribute('aria-busy');
				if (label) label.textContent = idle;
			}
		});
	});
})();
