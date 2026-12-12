import type { Currency } from '../variations/types';

export type Tone = 'success' | 'info' | 'warning' | 'error' | 'neutral';

export type Kpi = {
	key: string;
	label: string;
	value: number;
	money: boolean;
	change: number | null;
	series: number[];
};

export type ChartData = {
	dates: { short: string; long: string; prev: string }[];
	sales: number[];
	previous: number[];
	total: number;
	prevTotal: number;
};

export type BootData = {
	greeting: string;
	store: string;
	storeUrl: string;
	period: string;
	todo: {
		key: string;
		title: string;
		text: string;
		url: string;
		tone: Tone;
	}[];
	available: boolean;
	recent: {
		id: number;
		number: string;
		customer: string;
		when: string;
		status: string;
		tone: Tone;
		/** Formatted (HTML from wc_price). */
		total: string;
		muted: boolean;
		url: string;
	}[];
	stock: {
		id: number;
		name: string;
		image: string;
		text: string;
		tone: Tone;
		url: string;
	}[];
	ordersUrl: string;
	stockUrl: string;
	currency: Currency;
	// Only with WooCommerce Analytics.
	kpis?: Kpi[];
	chart?: ChartData;
	origins?: {
		rows: { label: string; orders: number }[];
		attributed: number;
		orders: number;
	};
	top?: {
		id: number;
		name: string;
		image: string;
		sold: number;
		sales: number;
		url: string;
	}[];
	reportUrl?: string;
};
