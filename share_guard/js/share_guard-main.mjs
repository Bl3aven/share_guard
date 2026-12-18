/* Share Guard — checkbox + max attempts in the files sharing sidebar */
const TAG = 'oca_share_guard_entry';
const api = (token) => OC.generateUrl('/apps/share_guard/api/v1/' + encodeURIComponent(token));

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
		if (!this._share || !this._share.token) { this.innerHTML = ''; return; }
		if (this._loading && !this._state) {
			this.innerHTML = '<div class="share-guard share-guard--muted">Share guard…</div>';
			return;
		}
		if (!this._state) {
			this.innerHTML = '<div class="share-guard share-guard--muted">Share guard indisponible</div>';
			return;
		}
		const on = !!this._state.enabled;
		const max = this._state.max || 10;
		const att = this._state.attempts || 0;
		const note = att > 0
			? '<div class="share-guard__note">' + att + ' essai(s) de mot de passe erroné(s) enregistré(s)</div>'
			: '';
		this.innerHTML = '<div class="share-guard">'
			+ '<label class="share-guard__label">'
			+ '<input type="checkbox" class="share-guard__check"' + (on ? ' checked' : '') + ' />'
			+ '<span>Supprimer le partage si le mot de passe est forcé</span>'
			+ '</label>'
			+ '<label class="share-guard__max">'
			+ '<span>Essais max avant suppression</span>'
			+ '<input type="number" min="1" max="1000" step="1" class="share-guard__maxinput" value="' + max + '" />'
			+ '</label>'
			+ note
			+ '</div>';
		const cb = this.querySelector('.share-guard__check');
		if (cb) {
			cb.addEventListener('change', async () => {
				this._state.enabled = cb.checked;
				await this._persist();
			});
		}
		const mx = this.querySelector('.share-guard__maxinput');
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
			return !!share && share.type === 3 && !!share.token;
		},
	});
}
