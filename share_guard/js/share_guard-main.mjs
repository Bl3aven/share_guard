/* Share Guard — checkbox + max attempts in the files sharing sidebar */
const TAG = 'oca_share-guard-entry';
const api = (token) => OC.generateUrl('/apps/share_guard/api/v1/' + encodeURIComponent(token));

const ICON_OFF = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M19,3H5C3.89,3 3,3.89 3,5V19A2,2 0 0,0 5,21H19A2,2 0 0,0 21,19V5C21,3.89 20.1,3 19,3M19,5V19H5V5H19Z"/></svg>';
const ICON_ON = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10,17L5,12L6.41,10.58L10,14.17L17.59,6.58L19,8M19,3H5C3.89,3 3,3.89 3,5V19A2,2 0 0,0 5,21H19A2,2 0 0,0 21,19V5C21,3.89 20.1,3 19,3Z"/></svg>';

const STRINGS = {
	en: {
		label: 'Delete the share if the password is brute-forced',
		max: 'Max attempts before deletion',
		loading: 'Share Guard…',
		unavailable: 'Share Guard unavailable',
		attempts: (n) => n + (n === 1 ? ' failed password attempt recorded' : ' failed password attempts recorded'),
	},
	fr: {
		label: 'Supprimer le partage si le mot de passe est forcé',
		max: 'Essais max avant suppression',
		loading: 'Share Guard…',
		unavailable: 'Share Guard indisponible',
		attempts: (n) => n + ' essai(s) de mot de passe erroné(s) enregistré(s)',
	},
};
const strings = () => STRINGS[(document.documentElement.lang || 'en').slice(0, 2)] || STRINGS.en;

class ShareGuardEntry extends HTMLElement {
	constructor() {
		super();
		this._share = null;
		this._state = null;
		this._loading = false;
		this._onSave = null;
		this._saveRegistered = false;
	}

	set share(share) {
		const prev = this._share ? this._share.token : null;
		this._share = share;
		this._render();
		if (share && share.token && share.token !== prev) {
			this._load();
		}
		if (share && !share.id && typeof this._onSave === 'function' && !this._saveRegistered) {
			this._saveRegistered = true;
			try { this._onSave(() => this._persist()); } catch (e) { /* ignore */ }
		}
	}
	get share() { return this._share; }
	set node(node) { this._node = node; }
	set onSave(fn) { this._onSave = fn; }

	connectedCallback() { this._render(); }

	async _load() {
		const token = this._share && this._share.token;
		if (!token) return;
		this._loading = true;
		this._render();
		try {
			const r = await fetch(api(token), { headers: { requesttoken: OC.requestToken } });
			if (r.ok) { this._state = await r.json(); }
		} catch (e) { console.error('share_guard: load failed', e); }
		this._loading = false;
		this._render();
	}

	async _persist() {
		const token = this._share && this._share.token;
		if (!token || !this._state) return;
		try {
			const r = await fetch(api(token), {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
				body: JSON.stringify({
					enabled: !!this._state.enabled,
					max: Math.max(1, Math.min(1000, parseInt(this._state.max, 10) || 10)),
				}),
			});
			if (r.ok) { this._state = await r.json(); }
		} catch (e) { console.error('share_guard: save failed', e); }
		this._render();
	}

	_render() {
		const T = strings();
		if (!this._share || !this._share.token) { this.innerHTML = ''; return; }
		if (this._loading && !this._state) {
			this.innerHTML = '<div class="share-guard share-guard--muted">' + T.loading + '</div>';
			return;
		}
		if (!this._state) {
			this.innerHTML = '<div class="share-guard share-guard--muted">' + T.unavailable + '</div>';
			return;
		}
		const on = !!this._state.enabled;
		const max = this._state.max || 10;
		const att = this._state.attempts || 0;
		const id = 'sg-' + String(this._share.token).replace(/[^a-zA-Z0-9_-]/g, '');
		const note = att > 0
			? '<div class="share-guard__note">' + T.attempts(att) + '</div>'
			: '';
		this.innerHTML = '<div class="share-guard">'
			+ '<label class="share-guard__switch" for="' + id + '">'
			+ '<input type="checkbox" class="share-guard__input" id="' + id + '"' + (on ? ' checked' : '') + ' />'
			+ '<span class="share-guard__content">'
			+ '<span class="share-guard__icon" aria-hidden="true">' + (on ? ICON_ON : ICON_OFF) + '</span>'
			+ '<span class="share-guard__text">' + T.label + '</span>'
			+ '</span>'
			+ '</label>'
			+ (on ? '<div class="input-field share-guard__field" data-v-17c3f609="">'
			+ '<div class="input-field__main-wrapper" data-v-17c3f609="">'
			+ '<input class="input-field__input" data-v-17c3f609="" id="' + id + '-max" type="number" inputmode="numeric" min="1" max="1000" step="1" value="' + max + '" />'
			+ '<label class="input-field__label" data-v-17c3f609="" for="' + id + '-max">' + T.max + '</label>'
			+ '</div></div>' : '')
			+ note
			+ '</div>';
		const cb = this.querySelector('.share-guard__input');
		if (cb) {
			cb.addEventListener('change', async () => {
				this._state.enabled = cb.checked;
				await this._persist();
			});
		}
		const mx = this.querySelector('.share-guard__field .input-field__input');
		if (mx) {
			mx.addEventListener('change', async () => {
				let v = parseInt(mx.value, 10);
				if (!v || v < 1) v = 1;
				if (v > 1000) v = 1000;
				this._state.max = v;
				await this._persist();
			});
		}
	}
}

if (!window.customElements.get(TAG)) {
	window.customElements.define(TAG, ShareGuardEntry);
}
if (!window._nc_files_sharing_sidebar_actions) {
	window._nc_files_sharing_sidebar_actions = new Map();
}
if (!window._nc_files_sharing_sidebar_actions.has('share_guard')) {
	window._nc_files_sharing_sidebar_actions.set('share_guard', {
		id: 'share_guard',
		element: TAG,
		order: 30,
		enabled(share) {
			return !!share && String(share.type) === '3' && !!share.token;
		},
	});
}
