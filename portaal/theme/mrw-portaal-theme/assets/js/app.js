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
		if (methode !== 'GET') window.mrwEigenWijziging = Date.now(); // het bord ververst niet voor je eigen wijziging
		if (!antwoord) {
			throw { code: 'netwerk', bericht: 'Geen verbinding. Controleer je internet en probeer het opnieuw.', velden: {} };
		}
		const json = antwoord.status === 204 ? {} : await antwoord.json().catch(() => ({}));
		if (!antwoord.ok) {
			throw { code: json.code || 'fout', bericht: json.bericht || 'Er ging iets mis. Probeer het opnieuw.', velden: json.velden || {}, timer: json.timer || null };
		}
		return json;
	}
	window.mrwApi = api;

	/*
	 * Micro-animaties (0.21.0). Confetti alleen bij echt werk dat af is: een ticket opgelost, een project
	 * opgeleverd of afgerond, een lead gewonnen, een checklist helemaal af. Kort, in de huiskleuren, vanaf
	 * de plek waar het gebeurde. Wie minder beweging wil (prefers-reduced-motion) krijgt geen confetti.
	 */
	const rustig = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	const FEEST_KOLOMMEN = ['opgelost', 'afgerond', 'opgeleverd', 'gewonnen'];
	const FEEST_KLEUREN = ['#C94A28', '#E7EFB1', '#2F7D74', '#F5F3EB', '#0D3B3B'];
	function feest(el, { aantal = 36, kracht = 1 } = {}) {
		if (!el || rustig()) return;
		const r = el.getBoundingClientRect();
		const x0 = r.left + r.width / 2, y0 = r.top + r.height / 2;
		const doek = document.createElement('canvas');
		const dpr = Math.min(window.devicePixelRatio || 1, 2);
		doek.className = 'confetti'; doek.setAttribute('aria-hidden', 'true');
		doek.width = innerWidth * dpr; doek.height = innerHeight * dpr;
		document.body.appendChild(doek);
		const c = doek.getContext('2d'); c.scale(dpr, dpr);
		const deeltjes = Array.from({ length: aantal }, (_, i) => {
			const hoek = -Math.PI / 2 + (Math.random() - 0.5) * Math.PI * 1.1;
			const v = (4 + Math.random() * 5) * kracht;
			return {
				x: x0, y: y0, vx: Math.cos(hoek) * v, vy: Math.sin(hoek) * v,
				w: 4 + Math.random() * 4, h: 6 + Math.random() * 6, rot: Math.random() * Math.PI, vr: (Math.random() - 0.5) * 0.3,
				kleur: FEEST_KLEUREN[i % FEEST_KLEUREN.length], rond: Math.random() < 0.3,
			};
		});
		const start = performance.now(), duur = 1100;
		const stap = (nu) => {
			const t = (nu - start) / duur;
			c.clearRect(0, 0, innerWidth, innerHeight);
			if (t >= 1) { doek.remove(); return; }
			c.globalAlpha = t < 0.7 ? 1 : 1 - (t - 0.7) / 0.3;
			for (const d of deeltjes) {
				d.vy += 0.22; d.vx *= 0.985; d.vy *= 0.985;
				d.x += d.vx; d.y += d.vy; d.rot += d.vr;
				c.save(); c.translate(d.x, d.y); c.rotate(d.rot); c.fillStyle = d.kleur;
				if (d.rond) { c.beginPath(); c.arc(0, 0, d.w / 2, 0, Math.PI * 2); c.fill(); }
				else c.fillRect(-d.w / 2, -d.h / 2, d.w, d.h * 0.6);
				c.restore();
			}
			requestAnimationFrame(stap);
		};
		requestAnimationFrame(stap);
	}
	/** Korte "pop" via een CSS-klasse; opnieuw af te spelen. */
	function pop(el, klasse = 'is-pop') {
		if (!el) return;
		el.classList.remove(klasse); void el.offsetWidth; el.classList.add(klasse);
		el.addEventListener('animationend', () => el.classList.remove(klasse), { once: true });
	}
	/* Na een herlaadactie: het feest dat net voor het herladen werd aangekondigd. */
	const FEEST_SLEUTEL = 'mrw-feest';
	const kondigFeestAan = (selector) => { try { sessionStorage.setItem(FEEST_SLEUTEL, selector); } catch (e) { /* niets */ } };
	const vierAangekondigd = () => {
		let sel = null;
		try { sel = sessionStorage.getItem(FEEST_SLEUTEL); sessionStorage.removeItem(FEEST_SLEUTEL); } catch (e) { /* niets */ }
		const el = sel && document.querySelector(sel);
		if (el) setTimeout(() => { pop(el); feest(el); }, 250);
	};
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', vierAangekondigd); else vierAangekondigd();
	window.mrwFeest = feest;

	/** Bijlagen: slepen, plakken, kiezen; direct uploaden als concept met voortgang (K4, K5). */
	const bijlagenDeel = (cfg) => ({
		bestanden: [], slepen: false, bijlageFout: '',
		get uploadsBezig() { return this.bestanden.some((b) => b.bezig); },

		voegToe(lijst) {
			this.bijlageFout = '';
			for (const bestand of [...lijst]) {
				if (this.bestanden.length >= 20) { this.bijlageFout = 'Je kunt maximaal 20 bestanden toevoegen.'; break; }
				let naam = bestand.name || 'bestand';
				if (/^image\.(png|jpe?g|gif|webp)$/i.test(naam)) {
					const nu = new Date();
					naam = 'screenshot-' + [nu.getHours(), nu.getMinutes(), nu.getSeconds()].map((n) => String(n).padStart(2, '0')).join('') + '.' + naam.split('.').pop();
				}
				const ext = (naam.split('.').pop() || '').toLowerCase();
				if (!cfg.extensies.includes(ext) || naam.indexOf('.') === -1) {
					this.bijlageFout = naam + ': dit soort bestand kunnen we niet aannemen. Gebruik png, jpg, pdf, docx, xlsx, txt of een video.'; continue;
				}
				if (bestand.size > cfg.maxBytes) {
					this.bijlageFout = naam + ' is groter dan 25 MB. Maak het kleiner of stuur een link.'; continue;
				}
				const b = window.Alpine.reactive({
					sleutel: Math.random().toString(36).slice(2), naam, id: null, bezig: true, voortgang: 0, fout: '',
					voorbeeld: /^image\/(png|jpeg|gif|webp)$/.test(bestand.type) ? URL.createObjectURL(bestand) : '',
				});
				this.bestanden.push(b);
				this.upload(b, bestand, naam);
			}
			if (this.bewaar) this.bewaar();
		},

		upload(b, bestand, naam) {
			const data = new FormData();
			data.append('bestand', bestand, naam);
			const xhr = new XMLHttpRequest();
			xhr.open('POST', window.MRW.api + 'bijlagen');
			xhr.setRequestHeader('X-WP-Nonce', window.MRW.nonce);
			xhr.upload.onprogress = (e) => { if (e.lengthComputable) b.voortgang = Math.round((e.loaded / e.total) * 100); };
			xhr.onload = () => {
				b.bezig = false;
				let json = {};
				try { json = JSON.parse(xhr.responseText); } catch (e) { /* geen json */ }
				if (xhr.status === 201) { b.id = json.id; } else { b.fout = json.bericht || 'Uploaden lukte niet.'; }
			};
			xhr.onerror = () => { b.bezig = false; b.fout = 'Geen verbinding. Probeer het opnieuw.'; };
			xhr.send(data);
		},

		async verwijder(b) {
			this.bestanden = this.bestanden.filter((x) => x !== b);
			if (b.voorbeeld) URL.revokeObjectURL(b.voorbeeld);
			if (b.id) await api('bijlagen/' + b.id, { methode: 'DELETE' }).catch(() => {});
		},

		async wachtOpUploads() {
			while (this.uploadsBezig) { await new Promise((r) => setTimeout(r, 200)); }
		},
	});

	/** Voegt objecten samen met behoud van getters (spread zou ze uitrekenen). */
	const samen = (...delen) => delen.reduce((doel, deel) => Object.defineProperties(doel, Object.getOwnPropertyDescriptors(deel)), {});

	const metTerug = (url, terug) => (terug ? url + (url.includes('?') ? '&' : '?') + 'terug=' + encodeURIComponent(terug) : url);

	document.addEventListener('alpine:init', () => {
		/* K1 */
		window.Alpine.data('mrwInloggen', ({ terug = '', email = '' } = {}) => ({
			modus: 'link', email, wachtwoord: '', authcode: '', tweestaps: false,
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

		/* K4/K6 — nieuw ticket */
		window.Alpine.data('mrwNieuwTicket', (cfg) => samen(bijlagenDeel(cfg), {
			type: cfg.start || '',
			website: cfg.website || 0,
			titel: '',
			velden: { storing: {}, wijziging: {}, verzoek: {}, vraag: {} },
			fouten: {}, fout: '', bezig: false, klaar: null, gewijzigd: false,
			// Slimme intake (regels op de server): voorstellen voor lege velden en vervolgvragen.
			intake: { voorstellen: {}, type: null, vragen: [] }, ingevuld: {}, afgewezen: {}, antwoorden: {},
			typeNee: {}, intakeGezien: false, intakeTimer: null, intakeNr: 0,

			init() {
				// Concept bewaren in deze browsersessie: herladen of per ongeluk wegklikken kost niets.
				try {
					const opgeslagen = JSON.parse(sessionStorage.getItem(cfg.opslag) || 'null');
					if (opgeslagen) {
						Object.assign(this.velden, opgeslagen.velden || {});
						this.titel = opgeslagen.titel || '';
						if (!cfg.start && opgeslagen.type) this.type = opgeslagen.type;
						if (opgeslagen.website) this.website = opgeslagen.website;
						if (opgeslagen.antwoorden) this.antwoorden = opgeslagen.antwoorden;
					}
				} catch (e) { /* niets */ }
				this.$watch('velden', () => { this.bewaar(); this.planIntake(); }, { deep: true });
				this.$watch('titel', () => { this.bewaar(); this.planIntake(); });
				this.$watch('type', () => { this.bewaar(); this.intake = { voorstellen: {}, type: null, vragen: [] }; this.ingevuld = Object.fromEntries(Object.entries(this.ingevuld).filter(([n]) => n === 'titel' || n === 'website')); this.intakeGezien = false; this.planIntake(); });
				this.$watch('antwoorden', () => this.bewaar(), { deep: true });
				this.$watch('bestanden', () => this.planIntake());
				this.$watch('website', () => this.planIntake());
				this.planIntake();
				window.addEventListener('paste', (e) => {
					const files = [...(e.clipboardData?.files || [])];
					if (files.length && this.type && !this.klaar) { e.preventDefault(); this.voegToe(files); }
				});
				window.addEventListener('beforeunload', (e) => {
					if (this.gewijzigd && !this.klaar) { e.preventDefault(); e.returnValue = ''; }
				});
			},

			bewaar() {
				this.gewijzigd = !!(this.titel || Object.values(this.velden[this.type] || {}).some(Boolean) || this.bestanden.length);
				try { sessionStorage.setItem(cfg.opslag, JSON.stringify({ type: this.type, titel: this.titel, velden: this.velden, website: this.website, antwoorden: this.antwoorden })); } catch (e) { /* vol */ }
			},

			/* ---- Slimme intake ---- */
			planIntake() {
				clearTimeout(this.intakeTimer);
				if (!this.type || this.klaar) return;
				this.intakeTimer = setTimeout(() => this.analyseer(), 600);
			},

			waarde(naam) {
				if (naam === 'titel') return this.titel;
				if (naam === 'website') return this.website;
				return (this.velden[this.type] || {})[naam] || '';
			},

			zet(naam, w) {
				if (naam === 'titel') this.titel = w;
				else if (naam === 'website') this.website = Number(w);
				else this.velden[this.type][naam] = w;
			},

			/** Staat dit veld nog op wat de intake invulde? Zodra de klant het aanpast, verdwijnt de hint. */
			auto(naam) {
				const i = this.ingevuld[naam];
				return i && String(this.waarde(naam)) === String(i.waarde) ? i.waarom : '';
			},

			wisAuto(naam) {
				this.afgewezen[this.type + '.' + naam] = true;
				this.zet(naam, naam === 'website' ? 0 : '');
				delete this.ingevuld[naam];
			},

			async analyseer() {
				clearTimeout(this.intakeTimer); this.intakeTimer = null;
				if (!this.type) return;
				const nr = ++this.intakeNr, type = this.type;
				let res;
				try {
					res = await api('tickets/intake', {
						methode: 'POST',
						data: { type, website_id: this.website, titel: this.titel, velden: this.velden[type], bijlagen: this.bestanden.filter((b) => !b.fout).length },
					});
				} catch (e) { return; } // de intake is een hulp: mislukt hij, dan werkt het formulier gewoon
				if (nr !== this.intakeNr || type !== this.type) return;
				for (const [naam, v] of Object.entries(res.voorstellen || {})) {
					const leeg = !this.waarde(naam) || this.auto(naam);
					if (leeg && !this.afgewezen[type + '.' + naam]) {
						this.zet(naam, v.waarde);
						this.ingevuld[naam] = { waarde: v.waarde, waarom: v.waarom };
						this.$nextTick(() => pop(document.getElementById('veld-' + type + '-' + naam)?.closest('.veld, fieldset'), 'is-ingevuld'));
					}
				}
				// Vragen die al een antwoord hebben blijven staan, ook als ze niet meer van toepassing lijken.
				const nieuw = res.vragen || [];
				const bewaard = this.intake.vragen.filter((q) => (this.antwoorden[q.sleutel] || '').trim() && !nieuw.some((n) => n.sleutel === q.sleutel));
				this.intake = { voorstellen: res.voorstellen || {}, type: res.type || null, vragen: [...nieuw, ...bewaard] };
			},

			get openVragen() {
				return this.intake.vragen.filter((q) => (q.antwoord ? !(this.antwoorden[q.sleutel] || '').trim() : true));
			},

			naarVeld(q) {
				const el = q.veld === 'bijlagen'
					? this.$refs.formulier.querySelector('.sleepvak')
					: document.getElementById('veld-' + this.type + '-' + q.veld);
				if (!el) return;
				el.scrollIntoView({ block: 'center', behavior: 'smooth' });
				(el.matches('label') ? el.querySelector('input') : el).focus({ preventScroll: true });
			},

			/** Ander type op voorstel van de intake: de beschrijving en de pagina gaan mee. */
			wissel(naar) {
				const hoofd = { storing: 'wat_gebeurt', wijziging: 'wat_veranderen', verzoek: 'doel', vraag: 'vraag' };
				const van = this.velden[this.type] || {};
				const doel = this.velden[naar];
				if (!doel[hoofd[naar]] && van[hoofd[this.type]]) doel[hoofd[naar]] = van[hoofd[this.type]];
				if ('pagina' in van && van.pagina && !doel.pagina && (naar === 'storing' || naar === 'wijziging')) doel.pagina = van.pagina;
				this.kies(naar);
			},

			kies(type) {
				this.type = type; this.fouten = {}; this.fout = '';
				const url = new URL(window.location.href); url.searchParams.set('type', type);
				history.replaceState(null, '', url);
				// Niet via $refs: kies() kan komen van een knop die met het oude type verdwijnt.
				this.$nextTick(() => document.querySelector('.nieuw .formvak')?.querySelector('input:not([type=hidden]):not(.sr-only), select, textarea')?.focus({ preventScroll: window.innerWidth > 760 }));
			},

			controleer() {
				const f = {};
				if (cfg.websites > 1 && !this.website) f.website = 'Kies om welke website het gaat.';
				// Op mobiel (K6) vragen we geen titel; de server maakt er een uit de omschrijving.
				if (!this.titel.trim() && !window.matchMedia('(max-width: 760px)').matches) f.titel = 'Geef je ticket een korte titel.';
				for (const naam of cfg.verplicht[this.type] || []) {
					if (!String(this.velden[this.type][naam] || '').trim()) f[naam] = naam === 'last' ? 'Maak een keuze.' : 'Vul dit in.';
				}
				return f;
			},

			async verstuur() {
				if (this.bezig || !this.type) return;
				this.fout = '';
				this.fouten = this.controleer();
				if (Object.keys(this.fouten).length) { this.toonEersteFout(); return; }
				if (this.intakeTimer) await this.analyseer();
				// Eén keer laten zien wat ons nog zou helpen; nogmaals versturen gaat gewoon door.
				if (this.openVragen.length && !this.intakeGezien) {
					this.intakeGezien = true;
					this.$nextTick(() => { const el = this.$refs.intake; if (el) { el.scrollIntoView({ block: 'center', behavior: 'smooth' }); el.focus({ preventScroll: true }); } });
					return;
				}
				this.bezig = true;
				await this.wachtOpUploads();
				try {
					const res = await api('tickets', {
						methode: 'POST',
						data: {
							type: this.type, website_id: this.website, titel: this.titel, velden: this.velden[this.type],
							bijlagen: this.bestanden.filter((b) => b.id).map((b) => b.id),
							aanvullingen: this.intake.vragen.filter((q) => q.antwoord && (this.antwoorden[q.sleutel] || '').trim()).map((q) => ({ vraag: q.tekst, antwoord: this.antwoorden[q.sleutel].trim() })),
							context: {
								browser: navigator.userAgent, scherm: screen.width + 'x' + screen.height,
								venster: window.innerWidth + 'x' + window.innerHeight, verwijzer: document.referrer, taal: navigator.language,
							},
						},
					});
					this.klaar = res;
					try { sessionStorage.removeItem(cfg.opslag); } catch (e) { /* niets */ }
					window.scrollTo({ top: 0 });
				} catch (e) {
					this.fout = e.bericht;
					const v = e.velden || {};
					this.fouten = Object.fromEntries(Object.entries(v).map(([k, m]) => [k === 'website_id' ? 'website' : k, m]));
					this.toonEersteFout();
				} finally {
					this.bezig = false;
				}
			},

			toonEersteFout() {
				this.$nextTick(() => {
					const el = this.$refs.formulier.querySelector('[aria-invalid="true"]');
					if (el) { el.scrollIntoView({ block: 'center', behavior: 'smooth' }); (el.matches('fieldset') ? el.querySelector('input') : el).focus({ preventScroll: true }); }
				});
			},
		}));

		/* K5/K9 — ticket bekijken en reageren */
		window.Alpine.data('mrwTicket', (cfg) => samen(bijlagenDeel(cfg), {
			tekst: '', fout: '', bezig: false, smal: window.matchMedia('(max-width: 760px)').matches,

			init() {
				try { this.tekst = sessionStorage.getItem(cfg.opslag) || ''; } catch (e) { /* niets */ }
				this.$watch('tekst', (t) => { try { sessionStorage.setItem(cfg.opslag, t); } catch (e) { /* vol */ } });
				window.addEventListener('paste', (e) => {
					const files = [...(e.clipboardData?.files || [])];
					if (files.length) { e.preventDefault(); this.voegToe(files); }
				});
				if (window.location.hash === '#reageren') this.$nextTick(() => this.$refs.tekst.focus());
				const laatste = window.location.hash.startsWith('#bericht-') && document.querySelector(window.location.hash);
				if (laatste) laatste.scrollIntoView({ block: 'center' });
			},

			groei(el) { el.style.height = 'auto'; el.style.height = Math.min(el.scrollHeight, 320) + 'px'; },

			async verstuur() {
				if (this.bezig) return;
				this.fout = '';
				const bijlagen = this.bestanden.filter((b) => b.id || b.bezig);
				if (!this.tekst.trim() && !bijlagen.length) { this.fout = 'Schrijf een reactie of voeg een bestand toe.'; this.$refs.tekst.focus(); return; }
				this.bezig = true;
				await this.wachtOpUploads();
				try {
					const res = await api('tickets/' + cfg.nummer + '/berichten', {
						methode: 'POST', data: { tekst: this.tekst, bijlagen: this.bestanden.filter((b) => b.id).map((b) => b.id) },
					});
					try { sessionStorage.removeItem(cfg.opslag); } catch (e) { /* niets */ }
					window.location.replace(window.location.pathname + '#bericht-b' + res.id);
					window.location.reload();
				} catch (e) {
					this.fout = e.bericht; this.bezig = false;
				}
			},

			async sluit() {
				if (this.bezig) return;
				if (!window.confirm('Is alles opgelost? Dan sluiten we het ticket. Je kunt het later weer openen door te reageren.')) return;
				this.bezig = true;
				try {
					await api('tickets/' + cfg.nummer + '/sluiten', { methode: 'POST' });
					kondigFeestAan('.band--klaar .icoon');
					window.location.reload();
				} catch (e) { this.fout = e.bericht; this.bezig = false; }
			},
		}));

		/* 1D — timer: één per persoon, de starttijd staat op de server; hier loopt alleen de klok */
		const duur = (min) => Math.floor(min / 60) + ':' + String(min % 60).padStart(2, '0');
		const leesDuur = (tekst) => {
			const t = String(tekst || '').trim().replace(',', '.');
			let m = t.match(/^(\d{1,2}):([0-5]\d)$/);
			if (m) return Number(m[1]) * 60 + Number(m[2]);
			if (/^\d+(\.\d+)?$/.test(t)) return t.includes('.') ? Math.round(Number(t) * 60) : Number(t);
			return null;
		};
		window.Alpine.store('timer', {
			actief: null, startMs: 0, nu: Date.now(), volgende: null,
			init() {
				this.zet(window.MRW.timer || null);
				setInterval(() => { this.nu = Date.now(); }, 1000);
				// Terug naar dit tabblad: de timer kan op een ander apparaat gestopt of gestart zijn.
				document.addEventListener('visibilitychange', () => {
					if (document.visibilityState === 'visible' && window.MRW.timer !== undefined) {
						api('timer').then((r) => this.zet(r.timer)).catch(() => {});
					}
				});
			},
			zet(t) { this.actief = t; this.startMs = t ? Date.now() - t.seconden * 1000 : 0; this.nu = Date.now(); },
			get seconden() { return this.actief ? Math.max(0, Math.floor((this.nu - this.startMs) / 1000)) : 0; },
			get klok() {
				const s = this.seconden;
				return Math.floor(s / 3600) + ':' + String(Math.floor(s / 60) % 60).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
			},
			isOp(nummer) { return !!this.actief && this.actief.nummer === nummer; },
			wissel(nummer) { return this.isOp(nummer) ? this.vraagStop() : this.start(nummer); },
			async start(nummer) {
				try {
					const r = await api('timer/start', { methode: 'POST', data: { kaart: nummer } });
					this.zet(r.timer);
				} catch (e) {
					if (e.code === 'mrw_timer_loopt' && e.timer) {
						// Eerst de lopende tijd wegschrijven (T10), daarna start deze kaart.
						this.zet(e.timer); this.volgende = nummer; this.vraagStop();
					} else {
						window.alert(e.bericht);
					}
				}
			},
			vraagStop() { window.dispatchEvent(new CustomEvent('mrw-timer-stop')); },
		});

		/* T10 — timer stoppen */
		window.Alpine.data('mrwTimerStop', () => ({
			timer: null, tijd: '', omschrijving: '', factureerbaar: true, kolom: '', kolommen: window.MRW.kolommen || [],
			velden: {}, fout: '', bezig: false,
			open() {
				const store = window.Alpine.store('timer');
				if (!store.actief) return;
				this.timer = store.actief;
				this.tijd = duur(Math.max(1, Math.floor(store.seconden / 60)));
				this.factureerbaar = !!this.timer.voorstel.factureerbaar;
				this.kolom = this.timer.status;
				this.omschrijving = ''; this.velden = {}; this.fout = ''; this.bezig = false;
				// Pas openen als de inhoud zichtbaar is, anders krijgt de dialog zelf de focus en niet het tekstvak.
				this.$nextTick(() => { if (!this.$refs.dialog.open) this.$refs.dialog.showModal(); this.$refs.omschrijving.focus(); });
			},
			get bereik() {
				if (!this.timer) return '';
				const min = leesDuur(this.tijd);
				const [u, m] = this.timer.start_uur.split(':').map(Number);
				if (min === null) return this.timer.start_uur + ' – ?';
				const eind = (u * 60 + m + min) % 1440;
				return this.timer.start_uur + ' – ' + String(Math.floor(eind / 60)).padStart(2, '0') + ':' + String(eind % 60).padStart(2, '0');
			},
			sluit() { this.$refs.dialog.close(); window.Alpine.store('timer').volgende = null; },
			async opslaan() {
				if (this.bezig) return;
				this.velden = {}; this.fout = '';
				const minuten = leesDuur(this.tijd);
				if (minuten === null || minuten < 1) { this.velden = { minuten: 'Schrijf de tijd als uren:minuten, bijvoorbeeld 0:42.' }; return; }
				if (!this.omschrijving.trim()) { this.velden = { omschrijving: 'Schrijf kort op wat je hebt gedaan.' }; this.$refs.omschrijving.focus(); return; }
				this.bezig = true;
				const store = window.Alpine.store('timer');
				try {
					await api('timer/stop', { methode: 'POST', data: { minuten, omschrijving: this.omschrijving, factureerbaar: this.factureerbaar, kolom: this.kolom } });
					const volgende = store.volgende;
					store.zet(null); store.volgende = null;
					if (volgende) await store.start(volgende);
					window.location.reload();
				} catch (e) {
					this.fout = e.bericht; this.velden = e.velden || {}; this.bezig = false;
				}
			},
		}));

		/* T7 — uren: regels toevoegen, aanpassen, verwijderen, factureerbaar wisselen */
		window.Alpine.data('mrwUren', (cfg) => ({
			bewerk: null, form: {}, fouten: {}, fout: '', bezig: false,
			init() { if (cfg.nieuw || cfg.toevoegen) this.open('nieuw'); },
			open(id) {
				this.fouten = {}; this.fout = '';
				this.form = id === 'nieuw'
					? { kaart: cfg.nieuw || '', datum: cfg.dag, van: cfg.van, tot: '', duur: '', omschrijving: '', factureerbaar: true, factGeraakt: false }
					: { ...cfg.regels[id], factGeraakt: true };
				this.bewerk = id;
			},
			dicht() { this.bewerk = null; },
			async opslaan() {
				if (this.bezig) return;
				this.fouten = {}; this.fout = '';
				const f = this.form;
				const data = { kaart: f.kaart.trim().toUpperCase(), datum: f.datum, van: f.van, omschrijving: f.omschrijving, factureerbaar: f.factGeraakt ? f.factureerbaar : null };
				if (f.tot) data.tot = f.tot; else data.duur = f.duur;
				this.bezig = true;
				try {
					await api(this.bewerk === 'nieuw' ? 'tijdregels' : 'tijdregels/' + this.bewerk, { methode: this.bewerk === 'nieuw' ? 'POST' : 'PATCH', data });
					const url = new URL(window.location.href);
					url.searchParams.delete('nieuw'); url.searchParams.set('week', f.datum); url.searchParams.set('dag', f.datum);
					window.location.assign(url);
				} catch (e) {
					this.fout = Object.keys(e.velden || {}).length ? '' : e.bericht; this.fouten = e.velden || {}; this.bezig = false;
				}
			},
			async verwijder() {
				if (this.bezig || !window.confirm('Deze tijdregel verwijderen?')) return;
				this.bezig = true;
				try { await api('tijdregels/' + this.bewerk, { methode: 'DELETE' }); window.location.reload(); } catch (e) { this.fout = e.bericht; this.bezig = false; }
			},
			async wissel(id, aan) {
				this.fout = '';
				try { await api('tijdregels/' + id, { methode: 'PATCH', data: { factureerbaar: aan } }); window.location.reload(); } catch (e) { this.fout = e.bericht; }
			},
		}));

		/* T3 — labels op een kaart (alleen team) */
		window.Alpine.data('mrwKaartLabels', (cfg) => ({
			alle: cfg.alle, gekozen: cfg.gekozen, opgeslagen: cfg.gekozen, fout: '', volgnr: 0,
			get gekozenLabels() { return this.alle.filter((l) => this.gekozen.includes(l.id)); },
			async wissel(id) {
				// Niet uitschakelen tijdens het opslaan (dan raakt de focus kwijt); alleen het laatste antwoord telt.
				this.gekozen = this.gekozen.includes(id) ? this.gekozen.filter((x) => x !== id) : [...this.gekozen, id];
				const nr = ++this.volgnr;
				this.fout = '';
				try {
					const res = await api('kaarten/' + cfg.nummer + '/labels', { methode: 'PUT', data: { labels: this.gekozen } });
					if (nr === this.volgnr) { this.gekozen = res.labels.map((l) => l.id); this.opgeslagen = this.gekozen; }
				} catch (e) { if (nr === this.volgnr) { this.gekozen = this.opgeslagen; this.fout = e.bericht; } }
			},
		}));

		/* T15 — labels beheren per bord */
		window.Alpine.data('mrwLabels', (cfg) => ({
			labels: cfg.labels, kleuren: cfg.kleuren, nieuw: { naam: '', kleur: 'teal' }, bezig: false, fout: '',
			async voegToe() {
				this.fout = '';
				if (!this.nieuw.naam.trim()) { this.fout = 'Geef het label een naam.'; return; }
				this.bezig = true;
				try {
					const l = await api('labels', { methode: 'POST', data: { bord: cfg.bord, naam: this.nieuw.naam, kleur: this.nieuw.kleur } });
					this.labels = [...this.labels, l].sort((a, b) => a.naam.localeCompare(b.naam, 'nl'));
					this.nieuw.naam = '';
				} catch (e) { this.fout = (e.velden && (e.velden.naam || e.velden.kleur)) || e.bericht; }
				this.bezig = false;
			},
			async wijzig(l, data, el) {
				this.fout = '';
				try {
					const res = await api('labels/' + l.id, { methode: 'PATCH', data });
					Object.assign(l, res);
				} catch (e) {
					this.fout = (e.velden && (e.velden.naam || e.velden.kleur)) || e.bericht;
					if (el) el.value = data.naam !== undefined ? l.naam : l.kleur;
				}
			},
			async verwijder(l) {
				const vraag = l.aantal ? 'Label “' + l.naam + '” verwijderen? Het verdwijnt van ' + (l.aantal === 1 ? '1 kaart' : l.aantal + ' kaarten') + '.' : 'Label “' + l.naam + '” verwijderen?';
				if (!window.confirm(vraag)) return;
				this.fout = '';
				try { await api('labels/' + l.id, { methode: 'DELETE' }); this.labels = this.labels.filter((x) => x.id !== l.id); } catch (e) { this.fout = e.bericht; }
			},
		}));

		/* T8 — factureerbare uren van een klant in deze periode markeren als gefactureerd (alleen beheer) */
		window.Alpine.data('mrwFactureer', (cfg) => ({
			bezig: false, fout: '',
			async zet(aan) {
				if (!aan && !window.confirm('Deze uren weer als niet gefactureerd markeren?')) return;
				this.bezig = true; this.fout = '';
				try {
					await api('rapportage/gefactureerd', { methode: aan ? 'POST' : 'DELETE', data: { klant: cfg.klant, periode: cfg.periode } });
					window.location.reload();
				} catch (e) { this.fout = e.bericht; this.bezig = false; }
			},
		}));

		/* T2 — supportbord: kaarten slepen tussen en binnen kolommen */
		window.Alpine.data('mrwBord', (soort = 'bord') => ({
			fout: '', tip: false, tipSleutel: soort === 'lijst' ? 'mrw-lijsttip' : 'mrw-bordtip',

			init() {
				try { this.tip = !localStorage.getItem(this.tipSleutel); } catch (e) { this.tip = true; }
				this.volg();
				if (!window.Sortable) return;
				this.$root.querySelectorAll('[data-kolom]').forEach((lijst) => {
					window.Sortable.create(lijst, {
						group: 'bord', animation: 150, draggable: '.bordkaart',
						ghostClass: 'bordkaart--schim', dragClass: 'bordkaart--sleept',
						delay: 150, delayOnTouchOnly: true,
						filter: 'button', preventOnFilter: false, // de afspeelknop start geen sleepbeweging
						onStart: () => { this.slepen = true; },
						onEnd: (e) => { this.slepen = false; this.verplaats(e); },
					});
				});
			},

			/* Elke 30 s: is er op het bord iets veranderd (door een collega)? Dan verversen als je niets aan het doen bent. */
			veranderd: false, slepen: false,
			volg() {
				const stempel = this.$root.dataset.stempel, bord = this.$root.dataset.bord;
				if (!stempel || !bord || this.$root.hasAttribute('inert')) return;
				let bekend = stempel, gevraagd = Date.now();
				const kijk = async () => {
					if (document.visibilityState !== 'visible') return;
					let nu;
					try { nu = (await api('borden/' + bord + '/stempel')).stempel; } catch (e) { return; }
					const eigen = (window.mrwEigenWijziging || 0) > gevraagd;
					gevraagd = Date.now();
					if (nu === bekend) return;
					bekend = nu;
					if (eigen) return;
					if (this.bezigMet()) { this.veranderd = true; return; }
					window.location.reload();
				};
				setInterval(kijk, 30000);
				document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && Date.now() - gevraagd > 30000) kijk(); });
			},
			bezigMet() {
				const a = document.activeElement;
				return this.slepen || !!document.querySelector('dialog[open]') || this.$root.querySelector('.meerfilters__paneel:not([style*="none"])') !== null
					|| (a && a.matches('input, textarea, select, [contenteditable]'));
			},
			ververs() { window.location.reload(); },

			verbergTip() {
				this.tip = false;
				try { localStorage.setItem(this.tipSleutel, '1'); } catch (e) { /* niets */ }
			},

			tel() {
				this.$root.querySelectorAll('.kolom').forEach((kolom) => {
					const lijst = kolom.querySelector('[data-kolom]');
					const teller = kolom.querySelector('[data-aantal]');
					if (!lijst || !teller) return;
					if (lijst.hasAttribute('data-eind')) {
						// Opgelost toont alleen een teller: de kaart verdwijnt uit beeld.
						const nieuw = lijst.querySelectorAll('.bordkaart').length;
						if (nieuw) { teller.textContent = Number(teller.textContent) + nieuw; lijst.replaceChildren(); }
						return;
					}
					teller.textContent = lijst.querySelectorAll('.bordkaart').length;
				});
			},

			async verplaats(e) {
				if (e.from === e.to && e.oldIndex === e.newIndex) return;
				const kaart = e.item;
				const data = {
					kolom: e.to.dataset.kolom,
					voor: kaart.previousElementSibling?.dataset.nummer || null,
					na: kaart.nextElementSibling?.dataset.nummer || null,
				};
				this.fout = '';
				const eind = e.to.closest('.kolom--eind');
				this.tel();
				if (eind) {
					// De kaart verdwijnt in de teller: die tikt op, en bij opgelost/afgerond/gewonnen een beetje confetti.
					const teller = eind.querySelector('[data-aantal]');
					pop(teller);
					if (FEEST_KOLOMMEN.includes(data.kolom)) feest(teller);
				} else {
					pop(kaart, 'is-geland');
				}
				try {
					await api('kaarten/' + kaart.dataset.nummer + '/verplaats', { methode: 'POST', data });
					if (this.tip) this.verbergTip();
					// T14: een lead naar Gewonnen slepen opent meteen het omzetten naar een project.
					if (data.kolom === 'gewonnen' && kaart.dataset.nummer.startsWith('L-')) {
						const naar = (window.MRW.thuis || '/') + 'team/leads/' + kaart.dataset.nummer + '/?omzetten=1';
						setTimeout(() => { window.location.href = naar; }, rustig() ? 0 : 700); // eerst het feestje zien
					}
				} catch (err) {
					// Terugzetten kan alleen betrouwbaar door opnieuw te laden.
					this.fout = err.bericht + ' Het bord wordt opnieuw geladen.';
					setTimeout(() => window.location.reload(), 1800);
				}
			},
		}));

		/* T11 — snelmenu Nieuw: knop of toets N, daarna één letter */
		window.Alpine.store('nieuw', {
			menu: false,
			letters: { t: 'ticket', p: 'project', l: 'lead', u: 'tijd', k: 'klant' },
			wisselMenu() { this.menu = !this.menu; },
			sluitMenu() { this.menu = false; },
			kies(keuze) {
				const knop = document.querySelector('.snelmenu__optie[data-keuze="' + keuze + '"]');
				if (knop && knop.getAttribute('aria-disabled') === 'true') return; // komt in een latere fase
				this.menu = false;
				if (keuze === 'ticket') this.ticket();
				if (keuze === 'project') this.project();
				if (keuze === 'lead') this.lead();
				if (keuze === 'tijd') window.location.href = (window.MRW.thuis || '/') + 'team/uren/?toevoegen=1';
				if (keuze === 'klant') this.klant();
			},
			klant() {
				this.menu = false;
				window.dispatchEvent(new CustomEvent('mrw-nieuwe-klant'));
			},
			ticket(voorkeur = {}) {
				this.menu = false;
				window.dispatchEvent(new CustomEvent('mrw-nieuw-ticket', { detail: voorkeur }));
			},
			project(voorkeur = {}) {
				this.menu = false;
				window.dispatchEvent(new CustomEvent('mrw-nieuw-project', { detail: voorkeur }));
			},
			lead(voorkeur = {}) {
				this.menu = false;
				window.dispatchEvent(new CustomEvent('mrw-nieuwe-lead', { detail: voorkeur }));
			},
		});
		if (document.querySelector('.snelmenu')) {
			document.addEventListener('keydown', (e) => {
				if (e.metaKey || e.ctrlKey || e.altKey || e.isComposing) return;
				const doel = e.target;
				if (doel.closest('input, textarea, select, [contenteditable]') || document.querySelector('dialog[open]')) return;
				const store = window.Alpine.store('nieuw');
				const toets = e.key.toLowerCase();
				if (!store.menu && toets === 'n') { e.preventDefault(); store.menu = true; return; }
				if (store.menu && store.letters[toets]) { e.preventDefault(); store.kies(store.letters[toets]); }
			});
		}

		window.Alpine.data('mrwTeamTicket', () => ({
			form: {}, velden: {}, fout: '', bezig: false,
			klanten: (window.MRW && window.MRW.klanten) || [],
			kolommen: ((window.MRW && window.MRW.kolommen) || []).filter((c) => !c.eind),

			get websites() {
				const k = this.klanten.find((x) => x.id === this.form.klant_id);
				return k ? k.websites : [];
			},

			open(voorkeur = {}) {
				this.form = { klant_id: 0, website_id: 0, titel: '', omschrijving: '', prioriteit: '', deadline: '', kolom: 'nieuw', aan_mij: true, ...voorkeur };
				this.velden = {}; this.fout = ''; this.bezig = false;
				this.$nextTick(() => { if (!this.$refs.dialog.open) this.$refs.dialog.showModal(); this.$refs.klant.focus(); });
			},

			sluit() { this.$refs.dialog.close(); },

			async opslaan() {
				if (this.bezig) return;
				this.velden = {}; this.fout = '';
				if (!this.form.titel.trim()) { this.velden = { titel: 'Geef het ticket een titel.' }; this.$refs.titel.focus(); return; }
				this.bezig = true;
				try {
					const res = await api('kaarten', { methode: 'POST', data: this.form });
					window.location.href = res.url;
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
					this.bezig = false;
				}
			},
		}));

		/* T11 "Project": klant, budget, deadline en een checklist uit een sjabloon */
		window.Alpine.data('mrwNieuwProject', (cfg = {}) => ({
			form: {}, velden: {}, fout: '', bezig: false,
			klanten: (window.MRW && window.MRW.klanten) || [],
			kolommen: cfg.kolommen || [],
			sjablonen: cfg.sjablonen || [],
			get websites() {
				const k = this.klanten.find((x) => x.id === this.form.klant_id);
				return k ? k.websites : [];
			},
			open(voorkeur = {}) {
				this.form = { klant_id: 0, website_id: 0, titel: '', omschrijving: '', uren_begroot: '', deadline: '', kolom: (this.kolommen[0] || {}).sleutel || 'intake', sjabloon: 0, aan_mij: true, zichtbaar_voor_klant: true, ...voorkeur };
				this.velden = {}; this.fout = ''; this.bezig = false;
				this.$nextTick(() => { if (!this.$refs.dialog.open) this.$refs.dialog.showModal(); this.$refs.klant.focus(); });
			},
			sluit() { this.$refs.dialog.close(); },
			async opslaan() {
				if (this.bezig) return;
				const v = {};
				if (!this.form.klant_id) v.klant_id = 'Kies voor welke klant het project is.';
				if (!this.form.titel.trim()) v.titel = 'Geef het project een naam.';
				this.velden = v; this.fout = '';
				if (Object.keys(v).length) { this.$nextTick(() => this.$el.querySelector('[aria-invalid="true"]')?.focus()); return; }
				this.bezig = true;
				try {
					const res = await api('projecten', { methode: 'POST', data: this.form });
					window.location.href = res.url;
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
					this.bezig = false;
				}
			},
		}));

		/* T15 — Scanformulier: geheim (één keer zichtbaar), koppeling, inzendingen */
		window.Alpine.data('mrwScanformulier', (d) => ({
			d, geheim: '', koppeling: { ...d.koppeling }, velden: {}, fout: '', ok: '', bezig: false,
			melding(tekst) { this.ok = tekst; setTimeout(() => { if (this.ok === tekst) this.ok = ''; }, 3000); },
			async kopieer(tekst, ok) {
				try { await navigator.clipboard.writeText(tekst); this.melding(ok); } catch (e) { this.fout = 'Kopiëren lukte niet. Selecteer de tekst en kopieer hem zelf.'; }
			},
			async nieuwGeheim() {
				if (this.d.heeft_geheim && !window.confirm('Een nieuw geheim maakt het oude meteen ongeldig. De hoofdsite kan pas weer leads sturen als je het nieuwe daar instelt. Doorgaan?')) return;
				this.bezig = true; this.fout = '';
				try {
					const res = await api('instellingen/scanformulier/geheim', { methode: 'POST' });
					this.geheim = res.geheim;
					this.d = { ...this.d, heeft_geheim: true, geheim_eind: res.geheim_eind, sinds: 'zojuist' };
				} catch (e) { this.fout = e.bericht; }
				this.bezig = false;
			},
			async bewaarKoppeling() {
				this.bezig = true; this.fout = ''; this.velden = {};
				try {
					this.d = await api('instellingen/scanformulier/koppeling', { methode: 'PUT', data: { koppeling: this.koppeling } });
					this.koppeling = { ...this.d.koppeling };
					this.melding('Koppeling opgeslagen.');
				} catch (e) { this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht; }
				this.bezig = false;
			},
		}));

		/* T11 — nieuwe lead (handmatig: telefoon, mail, doorverwijzing) */
		window.Alpine.data('mrwNieuweLead', (cfg = {}) => ({
			form: {}, velden: {}, fout: '', bezig: false,
			kolommen: cfg.kolommen || [],
			open(voorkeur = {}) {
				this.form = { bedrijf: '', naam: '', email: '', telefoon: '', website: '', bron: 'telefoon', waarde: '', notitie: '', kolom: (this.kolommen[0] || {}).sleutel || 'nieuw_binnen', aan_mij: true, ...voorkeur };
				this.velden = {}; this.fout = ''; this.bezig = false;
				this.$nextTick(() => { if (!this.$refs.dialog.open) this.$refs.dialog.showModal(); this.$refs.eerste.focus(); });
			},
			sluit() { this.$refs.dialog.close(); },
			async opslaan() {
				if (this.bezig) return;
				const v = {};
				if (!this.form.bedrijf.trim() && !this.form.naam.trim()) v.bedrijf = 'Vul een bedrijf of een naam in.';
				this.velden = v; this.fout = '';
				if (Object.keys(v).length) { this.$nextTick(() => this.$el.querySelector('[aria-invalid="true"]')?.focus()); return; }
				this.bezig = true;
				try {
					const res = await api('leads', { methode: 'POST', data: this.form });
					window.location.href = res.url;
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
					this.bezig = false;
				}
			},
		}));

		/* T3 leads — gegevens bijwerken (opslaan bij verlaten van een veld) */
		window.Alpine.data('mrwLead', (cfg) => ({
			nummer: cfg.nummer, fouten: {}, bewaard: '',
			async zet(veld, waarde) {
				delete this.fouten[veld];
				try {
					await api('kaarten/' + this.nummer + '/lead', { methode: 'PATCH', data: { [veld]: waarde } });
					this.bewaard = veld;
					setTimeout(() => { if (this.bewaard === veld) this.bewaard = ''; }, 1500);
				} catch (e) {
					this.fouten = { ...this.fouten, ...(e.velden || { [veld]: e.bericht }) };
				}
			},
		}));

		/* T14 — lead omzetten naar klant + project, in één keer */
		window.Alpine.data('mrwOmzetten', (cfg) => ({
			cfg, form: {}, velden: {}, fout: '', bezig: false,
			init() { if (cfg.auto) this.open(); },
			open() {
				this.form = {
					klant: 'nieuw', klant_id: 0, klantnaam: cfg.klantnaam || '', email: cfg.email || '',
					titel: cfg.titel || '', sjabloon: (cfg.sjablonen[0] || {}).id || 0, uren_begroot: '', deadline: '', leider: cfg.ik || 0,
					checklist: true, meenemen: true, uitnodigen: !!cfg.email, winnen: true,
				};
				this.velden = {}; this.fout = ''; this.bezig = false;
				this.$nextTick(() => { this.$refs.dialog.showModal(); this.$refs.titel.focus(); });
			},
			sluit() { this.$refs.dialog.close(); },
			async opslaan() {
				if (this.bezig) return;
				const v = {};
				if (!this.form.titel.trim()) v.titel = 'Geef het project een naam.';
				if (this.form.klant === 'nieuw' && !this.form.klantnaam.trim()) v.klantnaam = 'Geef de klant een naam.';
				if (this.form.klant === 'bestaand' && !this.form.klant_id) v.klant_id = 'Kies een klant uit de lijst.';
				if (this.form.klant === 'nieuw' && this.form.uitnodigen && !this.form.email.trim()) v.email = 'Vul een e-mailadres in om een inloglink te sturen.';
				this.velden = v; this.fout = '';
				if (Object.keys(v).length) { this.$nextTick(() => this.$el.querySelector('[aria-invalid="true"]')?.focus()); return; }
				this.bezig = true;
				try {
					const res = await api('kaarten/' + cfg.nummer + '/omzetten', { methode: 'POST', data: this.form });
					window.location.href = res.url;
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
					this.bezig = false;
				}
			},
		}));

		/* T3 projecten — checklist: afvinken, tekst wijzigen, verwijderen, slepen, sjabloon toevoegen */
		window.Alpine.data('mrwChecklist', (cfg) => ({
			nummer: cfg.nummer, items: cfg.items || [], sjablonen: cfg.sjablonen || [],
			nieuw: '', bezig: false, fout: '',
			get klaar() { return this.items.filter((c) => c.gedaan).length; },
			init() {
				if (!window.Sortable) return;
				window.Sortable.create(this.$refs.lijst, {
					handle: '.checklist__greep', animation: 150,
					onEnd: () => this.volgorde(),
				});
			},
			pad(rest = '') { return 'kaarten/' + this.nummer + '/checklist' + rest; },
			async doe(fn) {
				this.fout = '';
				try { return await fn(); } catch (e) { this.fout = e.bericht || 'Dat lukte niet. Probeer het opnieuw.'; return null; }
			},
			async voegToe() {
				const tekst = this.nieuw.trim();
				if (!tekst || this.bezig) return;
				this.bezig = true;
				const res = await this.doe(() => api(this.pad(), { methode: 'POST', data: { tekst } }));
				this.bezig = false;
				if (res) { this.items = res.checklist; this.nieuw = ''; }
			},
			async zet(c, data, el) {
				const was = this.klaar;
				const res = await this.doe(() => api(this.pad('/' + c.id), { methode: 'PATCH', data }));
				if (!res) return;
				this.items = res.checklist;
				if (data.gedaan && el) pop(el);
				// Alles afgevinkt (en er was nog iets open): klein feestje bij de teller.
				if (data.gedaan && this.items.length > 1 && this.klaar === this.items.length && was < this.items.length) {
					this.$nextTick(() => { const v = this.$root.querySelector('.checklist__voortgang'); pop(v); feest(v, { aantal: 24, kracht: 0.8 }); });
				}
			},
			async weg(c) {
				const res = await this.doe(() => api(this.pad('/' + c.id), { methode: 'DELETE' }));
				if (res) this.items = res.checklist;
			},
			async volgorde() {
				const ids = [...this.$refs.lijst.querySelectorAll('[data-id]')].map((li) => Number(li.dataset.id));
				const res = await this.doe(() => api(this.pad('/volgorde'), { methode: 'PUT', data: { ids } }));
				if (res) { this.items = []; this.$nextTick(() => { this.items = res.checklist; }); }
			},
			async sjabloon(select) {
				const id = Number(select.value);
				if (!id) return;
				const res = await this.doe(() => api(this.pad('/sjabloon'), { methode: 'POST', data: { sjabloon: id } }));
				select.value = '';
				if (res) this.items = res.checklist;
			},
		}));

		/* T11 "Klant" en T16 "Klant toevoegen": klant, website, contract en hoofdcontact in één keer */
		const legeKlant = () => ({ naam: '', contact: '', email: '', domein: '', contract: '', uren: '', uitnodigen: true });
		window.Alpine.data('mrwNieuweKlant', () => ({
			form: legeKlant(), velden: {}, fout: '', bezig: false,
			open() {
				this.form = legeKlant();
				this.velden = {}; this.fout = ''; this.bezig = false;
				this.$nextTick(() => { if (!this.$refs.dialog.open) this.$refs.dialog.showModal(); this.$refs.naam.focus(); });
			},
			sluit() { this.$refs.dialog.close(); },
			async opslaan() {
				if (this.bezig) return;
				const v = {};
				if (!this.form.naam.trim()) v.naam = 'Vul de naam van de klant in.';
				if (!this.form.contact.trim()) v.contact = 'Vul de naam van de contactpersoon in.';
				if (!/^\S+@\S+\.\S+$/.test(this.form.email)) v.email = 'Vul een geldig e-mailadres in.';
				this.velden = v; this.fout = '';
				if (Object.keys(v).length) { this.$el.querySelector('[aria-invalid="true"]')?.focus(); return; }
				this.bezig = true;
				try {
					const res = await api('klanten', { methode: 'POST', data: this.form });
					window.location.href = res.url;
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
					this.bezig = false;
				}
			},
		}));

		/* T9 — klantdossier: interne notities bewerken en een contactpersoon uitnodigen */
		window.Alpine.data('mrwDossier', ({ id, notities = '' }) => ({
			notities, concept: '', bewerken: false, bezig: false, fout: '', velden: {}, uit: { contact: '', email: '', hoofdcontact: false },
			bewerk() {
				this.concept = this.notities; this.fout = ''; this.bewerken = true;
				this.$nextTick(() => this.$refs.notities.focus());
			},
			async bewaar() {
				if (this.bezig) return;
				this.bezig = true; this.fout = '';
				try {
					const res = await api('klanten/' + id, { methode: 'PATCH', data: { notities: this.concept } });
					this.notities = res.notities; this.bewerken = false;
				} catch (e) {
					this.fout = (e.velden && e.velden.notities) || e.bericht;
				}
				this.bezig = false;
			},
			uitnodigen() {
				this.uit = { contact: '', email: '', hoofdcontact: false }; this.velden = {}; this.fout = ''; this.bezig = false;
				this.$refs.uitnodiging.showModal();
				this.$nextTick(() => this.$refs.uitNaam.focus());
			},
			async stuurUitnodiging() {
				if (this.bezig) return;
				this.bezig = true; this.velden = {}; this.fout = '';
				try {
					await api('klanten/' + id + '/contacten', { methode: 'POST', data: this.uit });
					window.location.reload();
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
					this.bezig = false;
				}
			},
		}));

		/* K8 — Gegevens: eigen naam en factuurgegevens, meldingen, collega's, overal uitloggen */
		window.Alpine.data('mrwGegevens', (start) => ({
			d: start, form: {}, velden: {}, fout: '', bezig: false, collega: '', collegaFout: '', melding: '',
			openWijzig() {
				this.form = { voornaam: this.d.ik.voornaam, achternaam: this.d.ik.achternaam };
				if (this.d.hoofd) Object.assign(this.form, { factuur_email: this.d.bedrijf.factuur_email, kvk: this.d.bedrijf.kvk, btw: this.d.bedrijf.btw });
				this.velden = {}; this.fout = ''; this.bezig = false;
				this.$refs.wijzig.showModal();
				this.$nextTick(() => this.$refs.voornaam.focus());
			},
			async bewaar() {
				if (this.bezig) return;
				this.bezig = true; this.velden = {}; this.fout = '';
				try {
					this.d = await api('portaal/gegevens', { methode: 'PATCH', data: this.form });
					this.$refs.wijzig.close();
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
				}
				this.bezig = false;
			},
			async zet(m, aan) {
				try {
					this.d = await api('portaal/meldingen', { methode: 'PATCH', data: { [m.sleutel]: aan } });
				} catch (e) {
					m.aan = !aan; window.alert(e.bericht);
				}
			},
			async nodigUit(email = null) {
				if (this.bezig) return;
				const adres = email || this.collega;
				this.collegaFout = ''; this.melding = '';
				if (!/^\S+@\S+\.\S+$/.test(adres)) { this.collegaFout = 'Vul een geldig e-mailadres in.'; this.$refs.collega.focus(); return; }
				this.bezig = true;
				try {
					this.d = await api('portaal/collegas', { methode: 'POST', data: { email: adres } });
					this.melding = 'Uitnodiging gestuurd naar ' + adres + '.';
					if (!email) this.collega = '';
				} catch (e) {
					this.collegaFout = (e.velden && (e.velden.email || e.velden.contact)) || e.bericht;
				}
				this.bezig = false;
			},
			opnieuw(p, e) { e.target.closest('details').open = false; this.nodigUit(p.email); },
			async weg(p, e) {
				e.target.closest('details').open = false;
				if (!window.confirm((p.naam || p.email) + ' kan daarna niet meer inloggen. Tickets en berichten blijven bewaard. Doorgaan?')) return;
				try {
					this.d = await api('portaal/collegas/' + p.id, { methode: 'DELETE' });
					this.melding = (p.naam || p.email) + ' heeft geen toegang meer.';
				} catch (err) { this.collegaFout = err.bericht; }
			},
			async overalUit() {
				if (!window.confirm('Je wordt op al je apparaten uitgelogd, ook hier. Doorgaan?')) return;
				try {
					const res = await api('portaal/uitloggen-overal', { methode: 'POST' });
					window.location.assign(res.doorsturen);
				} catch (e) { window.alert(e.bericht); }
			},
		}));

		/* T13 — lijstweergave: sorteren op een kolomkop (zonder herladen), rij openen met een klik */
		window.Alpine.data('mrwLijst', () => ({
			sleutel: 'prio', op: true,

			sorteer(sleutel) {
				this.op = this.sleutel === sleutel ? !this.op : true;
				this.sleutel = sleutel;
				const tekst = ['titel', 'wie', 'deadline'].includes(sleutel);
				const rijen = [...this.$refs.rijen.children];
				const waarde = (r) => r.dataset[sleutel] ?? '';
				rijen.sort((a, b) => {
					const x = waarde(a); const y = waarde(b);
					if (x === '' || y === '') return (x === '') - (y === ''); // leeg altijd onderaan
					const v = tekst ? x.localeCompare(y, 'nl') : Number(x) - Number(y);
					return (this.op ? v : -v) || Number(a.dataset.nr) - Number(b.dataset.nr);
				});
				rijen.forEach((r) => this.$refs.rijen.appendChild(r));
			},

			open(e, url) {
				if (e.target.closest('a, button')) return;
				window.location.href = url;
			},
		}));

		/* T3 — kaart geopend: status, prioriteit, deadline, wie, notitie of reactie */
		window.Alpine.data('mrwKaart', (cfg) => samen(bijlagenDeel(cfg), {
			cfg, tab: 'gesprek', modus: 'intern', tekst: '', fout: '', bezig: false, ookGefactureerd: false, wie: [...cfg.toegewezen],

			init() {
				try { this.tekst = sessionStorage.getItem(cfg.opslag) || ''; } catch (e) { /* niets */ }
				this.$watch('tekst', (t) => { try { sessionStorage.setItem(cfg.opslag, t); } catch (e) { /* vol */ } });
				window.addEventListener('paste', (e) => {
					const files = [...(e.clipboardData?.files || [])];
					if (files.length) { e.preventDefault(); this.voegToe(files); }
				});
				const anker = window.location.hash.startsWith('#bericht-') && document.querySelector(window.location.hash);
				if (anker) anker.scrollIntoView({ block: 'center' });
				else this.$root.focus({ preventScroll: true });
			},

			sluit(e) {
				// Escape in een veld met tekst: eerst het veld verlaten, niet meteen sluiten.
				if (e && e.target.matches('textarea, input') && e.target.value) { e.target.blur(); return; }
				if (e && e.target.closest('details[open]')) { e.target.closest('details').open = false; return; }
				// Een open venster (zoals Verwijderen) sluit zelf met Escape; de kaart blijft open.
				if (document.querySelector('dialog[open]')) return;
				window.location.assign(cfg.sluiten);
			},

			async neemAdviesOver() {
				if (await this.opslaan('kaarten/' + cfg.nummer + '/prioriteit-overnemen', 'POST')) window.location.reload();
			},

			vraagWeg() {
				this.fout = '';
				this.ookGefactureerd = false;
				this.$refs.weg.showModal();
			},

			async verwijderKaart() {
				const pad = 'kaarten/' + cfg.nummer + (this.ookGefactureerd ? (window.MRW.api.includes('?') ? '&' : '?') + 'ook_gefactureerd=1' : '');
				if (await this.opslaan(pad, 'DELETE')) window.location.assign(cfg.sluiten);
			},

			async opslaan(pad, methode, data) {
				if (this.bezig) return false;
				this.bezig = true; this.fout = '';
				try {
					await api(pad, { methode, data });
					return true;
				} catch (e) {
					this.fout = Object.values(e.velden || {})[0] || e.bericht;
					this.bezig = false;
					return false;
				}
			},

			async wijzig(data) {
				if (await this.opslaan('kaarten/' + cfg.nummer, 'PATCH', data)) window.location.reload();
			},

			async status(kolom) {
				if (await this.opslaan('kaarten/' + cfg.nummer + '/verplaats', 'POST', { kolom })) {
					if (FEEST_KOLOMMEN.includes(kolom)) kondigFeestAan('.paneel__kop .pilkeuze');
					window.location.reload();
				}
			},

			wissel(id) {
				this.wie = this.wie.includes(id) ? this.wie.filter((x) => x !== id) : [...this.wie, id];
				this.wijzig({ toegewezen: this.wie });
			},

			async verstuur() {
				if (this.bezig) return;
				this.fout = '';
				const bijlagen = this.bestanden.filter((b) => b.id || b.bezig);
				if (!this.tekst.trim() && !bijlagen.length) { this.fout = 'Schrijf eerst iets.'; this.$refs.tekst.focus(); return; }
				if (this.modus === 'klant' && !window.confirm('Dit bericht gaat naar de klant, ook per mail. Versturen?')) return;
				this.bezig = true;
				await this.wachtOpUploads();
				try {
					const res = await api('kaarten/' + cfg.nummer + '/berichten', {
						methode: 'POST',
						data: { tekst: this.tekst, zichtbaarheid: this.modus, bijlagen: this.bestanden.filter((b) => b.id).map((b) => b.id) },
					});
					try { sessionStorage.removeItem(cfg.opslag); } catch (e) { /* niets */ }
					window.location.replace(window.location.pathname + window.location.search + '#bericht-b' + res.id);
					window.location.reload();
				} catch (e) {
					this.fout = e.bericht; this.bezig = false;
				}
			},
		}));
		/* T15 — Instellingen: het team (rechts en tab Gebruikers & rollen) en de uitnodiging */
		window.Alpine.data('mrwInstellingen', ({ team }) => ({
			team, uit: { naam: '', email: '', rol: 'mrw_medewerker' }, velden: {}, fout: '', teamFout: '', bezig: false,
			uitnodigen() {
				this.uit = { naam: '', email: '', rol: 'mrw_medewerker' }; this.velden = {}; this.fout = ''; this.bezig = false;
				this.$refs.uitnodiging.showModal();
				this.$nextTick(() => this.$refs.uitNaam.focus());
			},
			async stuurUitnodiging() {
				if (this.bezig) return;
				this.bezig = true; this.velden = {}; this.fout = '';
				try {
					this.team = (await api('instellingen/team', { methode: 'POST', data: this.uit })).team;
					this.$refs.uitnodiging.close();
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
				}
				this.bezig = false;
			},
			async zetRol(u, select) {
				this.teamFout = '';
				const oud = u.rol;
				try {
					this.team = (await api('instellingen/team/' + u.id, { methode: 'PATCH', data: { rol: select.value } })).team;
				} catch (e) {
					select.value = oud; this.teamFout = e.bericht; window.alert(e.bericht);
				}
			},
			async trekIn(u) {
				if (!window.confirm(u.naam + ' kan dan niet meer inloggen en wordt overal uitgelogd. Doorgaan?')) return;
				this.teamFout = '';
				try {
					this.team = (await api('instellingen/team/' + u.id, { methode: 'DELETE' })).team;
				} catch (e) {
					this.teamFout = e.bericht;
				}
			},
		}));

		/* T1 — Ochtendbriefing: volgorde slepen, prioriteit overnemen */
		window.Alpine.data('mrwBriefing', (cfg) => ({
			prio: { ...cfg.prio }, bezig: false, fout: '',
			init() {
				if (!window.Sortable || !this.$refs.plan) return;
				window.Sortable.create(this.$refs.plan, {
					animation: 150, draggable: '.plankaart', handle: '.plankaart__nr', ghostClass: 'plankaart--schim',
					onEnd: () => {
						const kaarten = [...this.$refs.plan.querySelectorAll('.plankaart')];
						kaarten.forEach((k, i) => { k.querySelector('.plankaart__nr').textContent = i + 1; });
						api('briefing/volgorde', { methode: 'PUT', data: { nummers: kaarten.map((k) => k.dataset.nummer) } })
							.catch((e) => { this.fout = e.bericht; });
					},
				});
			},
			label(p) { return p ? p + ' · ' + ({ P1: 'Nu', P2: 'Vandaag', P3: 'Week', P4: 'Later' })[p] : 'Geen prioriteit'; },
			async neemOver(nummer, voorstel) {
				if (this.bezig) return;
				this.bezig = true; this.fout = '';
				try {
					const r = await api('kaarten/' + nummer + '/prioriteit-overnemen', { methode: 'POST' });
					this.prio[nummer] = r.prioriteit || voorstel;
				} catch (e) {
					this.fout = e.bericht;
				}
				this.bezig = false;
			},
		}));

		/* T15 — Borden & kolommen: hernoemen, klantlabel, klantmail, slepen, eigen kolommen */
		window.Alpine.data('mrwKolommen', (start) => ({
			bord: start.bord, mail: start.mail, kolommen: start.kolommen, nieuw: null, fout: '', bezig: false,
			get labels() { return [...new Set(this.kolommen.map((k) => k.klant_label).filter(Boolean))]; },
			init() {
				if (!window.Sortable) return;
				window.Sortable.create(this.$refs.rijen, {
					animation: 150, draggable: '.kolomrij', handle: '.kolomrij__greep', filter: '.kolomrij--eind', ghostClass: 'kolomrij--schim',
					onMove: (e) => !e.related.classList.contains('kolomrij--eind'),
					onEnd: () => {
						const ids = [...this.$refs.rijen.querySelectorAll('.kolomrij')].map((r) => Number(r.dataset.id));
						this.bewaarVolgorde(ids);
					},
				});
			},
			kleur(k) {
				if (k.eind) return 'eind';
				if (k.sleutel === 'wacht_op_klant' || k.sleutel === 'feedback_klant') return 'wacht';
				if (k.sleutel === 'bezig' || k.sleutel.startsWith('eigen_')) return 'bezig';
				return 'open';
			},
			async ververs(belofte) {
				this.fout = '';
				try {
					const res = await belofte;
					this.kolommen = [];
					await this.$nextTick();
					this.kolommen = res.kolommen;
					return true;
				} catch (e) {
					this.fout = (e.velden && Object.values(e.velden)[0]) || e.bericht;
					const k = this.kolommen; this.kolommen = []; await this.$nextTick(); this.kolommen = k;
					return false;
				}
			},
			wijzig(k, data) {
				return this.ververs(api('instellingen/kolommen/' + k.id, { methode: 'PATCH', data }));
			},
			bewaarVolgorde(ids) {
				return this.ververs(api('instellingen/borden/' + this.bord + '/volgorde', { methode: 'PUT', data: { ids } }));
			},
			schuif(i, richting) {
				const ids = this.kolommen.map((k) => k.id);
				const j = i + richting;
				if (j < 0 || j >= ids.length) return;
				[ids[i], ids[j]] = [ids[j], ids[i]];
				this.bewaarVolgorde(ids);
			},
			async voegToe() {
				if (this.bezig) return;
				if (!this.nieuw.trim()) { this.fout = 'Geef de kolom een naam.'; this.$refs.nieuw.focus(); return; }
				this.bezig = true;
				if (await this.ververs(api('instellingen/borden/' + this.bord + '/kolommen', { methode: 'POST', data: { naam: this.nieuw } }))) this.nieuw = null;
				this.bezig = false;
			},
			verwijder(k) {
				if (!window.confirm('Kolom “' + k.naam + '” verwijderen?')) return;
				this.ververs(api('instellingen/kolommen/' + k.id, { methode: 'DELETE' }));
			},
		}));

		/* T15 — Contracten & uren */
		window.Alpine.data('mrwContracten', (start) => ({
			d: start, klant: null, form: {}, velden: {}, fout: '', bezig: false,
			datum(iso) { const [j, m, dag] = iso.split('-'); return Number(dag) + '-' + Number(m) + '-' + j; },
			open(k) {
				this.klant = k;
				const c = k.contract;
				this.form = c ? { naam: c.naam, uren: c.uren, reactietijd: c.reactietijd, start: c.start, eind: c.eind } : { naam: '', uren: '', reactietijd: '', start: new Date().toISOString().slice(0, 10), eind: '' };
				this.velden = {}; this.fout = ''; this.bezig = false;
				this.$refs.dialoog.showModal();
				this.$nextTick(() => this.$refs.naam.focus());
			},
			async opslaan(belofte) {
				if (this.bezig) return;
				this.bezig = true; this.velden = {}; this.fout = '';
				try {
					this.d = await belofte();
					this.$refs.dialoog.close();
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
				}
				this.bezig = false;
			},
			bewaar() { return this.opslaan(() => api('instellingen/contracten/' + this.klant.id, { methode: 'PUT', data: this.form })); },
			beeindig() {
				if (!window.confirm('Het contract van ' + this.klant.naam + ' stopt dan per vandaag. Doorgaan?')) return;
				return this.opslaan(() => api('instellingen/contracten/' + this.klant.id, { methode: 'DELETE' }));
			},
			async zichtbaar(k, vak) {
				try {
					this.d = await api('instellingen/contracten/' + k.id + '/zichtbaar', { methode: 'PUT', data: { aan: vak.checked } });
				} catch (e) {
					vak.checked = !vak.checked; window.alert(e.bericht);
				}
			},
		}));

		/* T15 — E-mails & meldingen */
		window.Alpine.data('mrwMailInstellingen', (start) => ({
			d: start, form: { ...start.waarden }, velden: {}, fout: '', ok: '', bezig: false,
			async bewaar() {
				if (this.bezig) return;
				this.bezig = true; this.velden = {}; this.fout = ''; this.ok = '';
				try {
					this.d = await api('instellingen/email', { methode: 'PATCH', data: this.form });
					this.form = { ...this.d.waarden }; this.ok = 'Opgeslagen.';
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
				}
				this.bezig = false;
			},
		}));

		/* T15 — Checklist-sjablonen: naam en punten (één per regel) */
		window.Alpine.data('mrwSjablonen', (start) => ({
			d: start, open: null, form: { naam: '', punten: '' }, velden: {}, fout: '', ok: '', bezig: false,
			get lijst() { return this.open === 0 ? [...this.d.sjablonen, { id: 0, naam: '', punten: [] }] : this.d.sjablonen; },
			get telling() { return this.form.punten.split('\n').filter((p) => p.trim()).length; },
			bewerk(s) { this.open = s.id; this.form = { naam: s.naam, punten: s.punten.join('\n') }; this.velden = {}; this.fout = ''; this.ok = ''; },
			nieuw() { this.bewerk({ id: 0, naam: '', punten: [] }); },
			annuleer() { this.open = null; this.velden = {}; },
			async bewaar() {
				if (this.bezig) return;
				this.bezig = true; this.velden = {}; this.fout = ''; this.ok = '';
				const data = { naam: this.form.naam, punten: this.form.punten.split('\n') };
				try {
					this.d = this.open ? await api('instellingen/checklists/' + this.open, { methode: 'PUT', data }) : await api('instellingen/checklists', { methode: 'POST', data });
					this.open = null; this.ok = 'Opgeslagen.';
				} catch (e) {
					this.velden = e.velden || {}; this.fout = Object.keys(this.velden).length ? '' : e.bericht;
				}
				this.bezig = false;
			},
			async verwijder(s) {
				if (!window.confirm('Sjabloon "' + s.naam + '" verwijderen? Projecten houden hun checklist.')) return;
				this.fout = ''; this.ok = '';
				try {
					this.d = await api('instellingen/checklists/' + s.id, { methode: 'DELETE' });
					this.open = null; this.ok = 'Verwijderd.';
				} catch (e) { this.fout = e.bericht; }
			},
		}));

		/* T15 — Koppelingen → Ochtendbriefing: account, sleutels, ontvangers */
		window.Alpine.data('mrwBriefingKoppeling', (start) => ({
			d: start, nieuw: null, gekopieerd: false, fout: '', ok: '', bezig: false,
			get host() { try { return new URL(this.d.site).host; } catch (e) { return ''; } },
			async doe(pad, methode, data, melding) {
				if (this.bezig) return null;
				this.bezig = true; this.fout = ''; this.ok = '';
				try {
					const r = await api(pad, { methode, data });
					this.d = r; if (melding) this.ok = melding;
					return r;
				} catch (e) {
					this.fout = Object.values(e.velden || {})[0] || e.bericht;
					return null;
				} finally {
					this.bezig = false;
				}
			},
			maakAccount() { return this.doe('instellingen/briefing/account', 'POST', undefined, 'Het account is aangemaakt.'); },
			async nieuweSleutel() {
				const r = await this.doe('instellingen/briefing/sleutels', 'POST');
				if (r && r.nieuw) { this.nieuw = r.nieuw; this.gekopieerd = false; }
			},
			trekIn(s) {
				if (!window.confirm('Sleutel "' + s.naam + '" intrekken? De geplande taak met deze sleutel werkt daarna niet meer.')) return;
				this.nieuw = null;
				return this.doe('instellingen/briefing/sleutels/' + s.uuid, 'DELETE', undefined, 'De sleutel is ingetrokken.');
			},
			async kopieer() {
				try { await navigator.clipboard.writeText(this.nieuw.wachtwoord); this.gekopieerd = true; } catch (e) {
					const r = document.createRange(); r.selectNodeContents(this.$refs.sleutel);
					const sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(r);
				}
			},
			wisselOntvanger(id, aan) {
				let ids = this.d.standaard ? [] : [...this.d.ontvangers];
				ids = aan ? [...new Set([...ids, id])] : ids.filter((x) => x !== id);
				return this.doe('instellingen/briefing/ontvangers', 'PUT', { ids }, 'Opgeslagen.');
			},
		}));

		/* 0.23.0 — Concept voor de klant (klaargezet via Claude Code): nalezen, versturen of weggooien */
		window.Alpine.data('mrwConcept', (cfg) => ({
			tekst: cfg.tekst || '', kolom: cfg.kolom || '', bezig: false, fout: '',
			async verstuur() {
				if (this.bezig) return;
				this.bezig = true; this.fout = '';
				try {
					await api('kaarten/' + cfg.nummer + '/concepten/' + cfg.id + '/versturen', { methode: 'POST', data: { tekst: this.tekst, kolom: this.kolom } });
					window.location.reload();
				} catch (e) { this.fout = Object.values(e.velden || {})[0] || e.bericht; this.bezig = false; }
			},
			async weg() {
				if (this.bezig || !window.confirm('Dit concept weggooien? De klant krijgt niets.')) return;
				this.bezig = true; this.fout = '';
				try {
					await api('kaarten/' + cfg.nummer + '/concepten/' + cfg.id, { methode: 'DELETE' });
					window.location.reload();
				} catch (e) { this.fout = e.bericht; this.bezig = false; }
			},
		}));

		/* T15 — Koppelingen → Claude Code: persoonlijke sleutels voor de MCP-koppeling (0.22.0) */
		window.Alpine.data('mrwClaudeKoppeling', (start) => ({
			d: start, naam: '', schrijven: false, nieuw: null, gekopieerd: false, fout: '', ok: '', bezig: false,
			get opdracht() {
				return this.nieuw ? 'claude mcp add --transport http --scope user portaal ' + this.d.url + ' --header "Authorization: Bearer ' + this.nieuw.sleutel + '"' : '';
			},
			async nieuweSleutel() {
				if (this.bezig) return;
				this.bezig = true; this.fout = ''; this.ok = '';
				try {
					const r = await api('instellingen/claude/sleutels', { methode: 'POST', data: { naam: this.naam, schrijven: this.schrijven } });
					this.nieuw = r.nieuw; delete r.nieuw; this.d = r; this.naam = ''; this.schrijven = false; this.gekopieerd = false;
				} catch (e) { this.fout = Object.values(e.velden || {})[0] || e.bericht; }
				finally { this.bezig = false; }
			},
			async trekIn(s) {
				if (this.bezig || !window.confirm('Sleutel "' + s.naam + '" intrekken? Claude Code op die computer kan het portaal daarna niet meer lezen.')) return;
				this.bezig = true; this.fout = ''; this.ok = '';
				try {
					this.d = await api('instellingen/claude/sleutels/' + s.id, { methode: 'DELETE' });
					if (this.nieuw && this.nieuw.id === s.id) this.nieuw = null;
					this.ok = 'De sleutel is ingetrokken.';
				} catch (e) { this.fout = e.bericht; }
				finally { this.bezig = false; }
			},
			async kopieer() {
				try { await navigator.clipboard.writeText(this.opdracht); this.gekopieerd = true; } catch (e) {
					const r = document.createRange(); r.selectNodeContents(this.$refs.opdracht);
					const sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(r);
				}
			},
		}));

		/* T15 — Beveiliging: 2FA verplicht, sessies per teamlid */
		window.Alpine.data('mrwBeveiliging', (start) => ({
			d: start, fout: '', ok: '',
			async zet2fa(vak) {
				this.fout = ''; this.ok = '';
				try {
					this.d = await api('instellingen/beveiliging', { methode: 'PATCH', data: { verplicht: vak.checked } });
				} catch (e) {
					vak.checked = !vak.checked; this.fout = e.bericht;
				}
			},
			async logUit(u) {
				this.fout = ''; this.ok = '';
				try {
					this.d = await api('instellingen/team/' + u.id + '/uitloggen', { methode: 'POST' });
					this.ok = u.ik ? 'Je andere apparaten zijn uitgelogd.' : u.naam + ' is overal uitgelogd.';
				} catch (e) {
					this.fout = e.bericht;
				}
			},
		}));
	});

	window.mrwMetTerug = metTerug;
})();
