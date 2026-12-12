export type Display = 'dropdown' | 'buttons' | 'color';

export type Value = {
	/** Term slug for global attributes, otherwise the label. New values use their label. */
	key: string;
	label: string;
	color: string | null;
	/** Photo swatch (a fabric or pattern), shown instead of the colour. */
	image_id?: number;
	image_url?: string;
	/** Product photos shown in the gallery when this value is chosen. */
	gallery?: Photo[];
};

export type Photo = { id: number; url: string };

export type Attribute = {
	/** Stable inside the editor; the server returns the storage key after saving. */
	uid: string;
	name: string;
	/** "pa_color" for global attributes, "" for attributes of this product only. */
	taxonomy: string;
	display: Display;
	values: Value[];
	/** Set when values were moved by hand; saves the order for global attributes. */
	reordered?: boolean;
};

export type Variation = {
	id: number;
	/** Attribute uid => value key. */
	attributes: Record< string, string >;
	/** False when the variation is switched off (not for sale). */
	enabled: boolean;
	regular_price: string;
	sale_price: string;
	sku: string;
	/** Null when stock is not tracked. */
	stock: number | null;
	stock_status?: string;
	image_id: number;
	image_url: string;
	/** Weight and dimensions; "" means the same as the product. */
	weight: string;
	length: string;
	width: string;
	height: string;
	/** Shipping class term ID; 0 means the same as the product. */
	shipping_class: number;
	description: string;
};

export type VariantsData = {
	attributes: Attribute[];
	variations: Variation[];
};

export type GlobalAttribute = {
	taxonomy: string;
	label: string;
	values: Value[];
};

export type Currency = {
	symbol: string;
	position: 'left' | 'right' | 'left_space' | 'right_space' | string;
	decimal: string;
	thousand: string;
	decimals: number;
};

export type BootData = {
	productId: number;
	data: VariantsData;
	globals: GlobalAttribute[];
	currency: Currency;
	lowStock: number;
	maxVariations: number;
	classicUrl: string;
	shipping: Shipping;
	/** True when the variations editor sits in a card of the simplified product editor. */
	embedded?: boolean;
};

export type Shipping = {
	classes: { id: number; name: string }[];
	weightUnit: string;
	dimensionUnit: string;
};
