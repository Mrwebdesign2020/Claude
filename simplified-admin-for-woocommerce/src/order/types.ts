export type Tone = 'success' | 'info' | 'warning' | 'error' | 'neutral';

export type Item = {
	id: number;
	name: string;
	url: string;
	image: string;
	details: string;
	sku: string;
	/** Formatted prices (HTML from wc_price). */
	price: string;
	total: string;
	qty: number;
	refunded: number;
};

export type Note = {
	id: number;
	type: 'customer' | 'private' | 'system';
	/** HTML, filtered on the server. */
	content: string;
	date: string;
	meta: string;
};

export type Row = { label: string; value: string };

export type BootData = {
	id: number;
	number: string;
	status: string;
	statusLabel: string;
	statusTone: Tone;
	statuses: { value: string; label: string }[];
	payment: { label: string; tone: Tone };
	subtitle: string;
	created: { date: string; time: string } | null;
	shipping: { method: string; toShip: boolean };
	editable: boolean;
	items: Item[];
	totals: ( Row & { key: string } )[];
	paidBy: { method: string; amount: string } | null;
	transaction: string;
	customer: {
		name: string;
		url: string;
		meta: string;
		email: string;
		phone: string;
	};
	addresses: { shipping: string[]; billing: string[]; same: boolean };
	note: string;
	notes: Note[];
	attribution: Row[];
	/** Documents of the Print menu: one shows as a single button, none hides it. */
	printLinks: { type: string; label: string; url: string }[];
	listUrl: string;
	classicUrl: string;
	canRefund: boolean;
	noteNonce: string;
	/** The current moment, formatted like the note dates. */
	now: string;
	ajaxUrl: string;
};
