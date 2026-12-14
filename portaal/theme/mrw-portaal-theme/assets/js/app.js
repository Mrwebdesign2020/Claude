/* Mr. Webdesign Portaal — gedeelde helpers en Alpine-componenten. Geen build-stap. */
(() => {
	'use strict';

	/** Aanroep naar /api/mrw/v1 met nonce. Gooit {code, bericht, velden} bij een fout. */
	async function api(pad, { methode = 'GET', data } = {}) {
		const antwoord = await fetch(window.MRW.api + pad, {
			method: methode,
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.MRW.nonce },
			body: data ? JSON.stringify(data) : undefined,
		}).catch(() => null);
		if (!antwoord) {
			throw { code: 'netwerk', bericht: 'Geen verbinding. Controleer je internet en probeer het opnieuw.', velden: {} };
		}
		const json = await antwoord.json().catch(() => ({}));
		if (!antwoord.ok) {
			throw { code: json.code || 'fout', bericht: json.bericht || 'Er ging iets mis. Probeer het opnieuw.', velden: json.velden || {} };
		}
		return json;
	}
	window.mrwApi = api;

	const metTerug = (url, terug) => (terug ? url + (url.includes('?') ? '&' : '?') + 'terug=' + encodeURIComponent(terug) : url);

	document.addEventListener('alpine:init', () => {
		/* K1 */
		window.Alpine.data('mrwInloggen', ({ terug = '' } = {}) => ({
			modus: 'link', email: '', wachtwoord: '', authcode: '', tweestaps: false,
			bezig: false, fout: '', veldfout: {},
			wissel() { this.modus = this.modus === 'link' ? 'wachtwoord' : 'link'; this.fout = ''; this.veldfout = {}; },
			async verstuur() {
				if (this.bezig) return;
				this.fout = ''; this.veldfout = {};
				if (!/^\S+@\S+\.\S+$/.test(this.email)) { this.veldfout = { email: 'Vul een geldig e-mailadres in.' }; this.$refs.email.focus(); return; }
				this.bezig = true;
				try {
					const res = this.modus === 'link'
						? await api('auth/link', { methode: 'POST', data: { email: this.email } })
						: await api('auth/wachtwoord', { methode: 'POST', data: { email: this.email, wachtwoord: this.wachtwoord, authcode: this.authcode, terug } });
					window.location.assign(res.doorsturen);
				} catch (e) {
					if (e.code === 'mrw_2fa_nodig') { this.tweestaps = true; }
					this.fout = e.bericht; this.veldfout = e.velden || {};
					this.bezig = false;
				}
			},
		}));

		/* K2 */
		window.Alpine.data('mrwVerstuurd', ({ email = '' } = {}) => ({
			email, code: '', bezig: false, fout: '', wacht: 60, opnieuwVerstuurd: false, _klok: null,
			get tijd() { return Math.floor(this.wacht / 60) + ':' + String(this.wacht % 60).padStart(2, '0'); },
			init() { this.start(); },
			start() {
				clearInterval(this._klok); this.wacht = 60;
				this._klok = setInterval(() => { this.wacht = Math.max(0, this.wacht - 1); if (!this.wacht) clearInterval(this._klok); }, 1000);
			},
			async opnieuw() {
				await api('auth/link', { methode: 'POST', data: { email: this.email } }).catch(() => {});
				this.opnieuwVerstuurd = true; this.start();
			},
			async controleer() {
				if (this.bezig) return;
				this.fout = '';
				if (!/^\d{3}\s?\d{3}$/.test(this.code)) { this.fout = 'De code bestaat uit 6 cijfers.'; return; }
				this.bezig = true;
				try {
					const res = await api('auth/code', { methode: 'POST', data: { email: this.email, code: this.code } });
					window.location.assign(res.doorsturen);
				} catch (e) { this.fout = e.bericht; this.bezig = false; }
			},
		}));
	});

	window.mrwMetTerug = metTerug;
})();
