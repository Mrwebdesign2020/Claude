import type { Currency, Shipping } from '../variations/types';

export type { Currency, Shipping };

export type Photo = { id: number; url: string };

export type LinkedProduct = {
	id: number;
	name: string;
	price: string;
	image: string;
	kind: 'upsell' | 'crosssell';
};

export type BootData = {
	productId: number;
	isNew: boolean;
	status: string;
	canPublish: boolean;
	listUrl: string;
	viewUrl: string;
	classicUrl: string;
	variationsClassicUrl: string;
	priceText: string;
	duplicateUrl: string;
	trashUrl: string;
	images: Photo[];
	linked: LinkedProduct[];
	currency: Currency;
	taxes: { enabled: boolean; classes: { slug: string; label: string }[] };
	shipping: Shipping;
	lowStock: number;
	site: { name: string; url: string; base: string };
	analytics: boolean;
};
