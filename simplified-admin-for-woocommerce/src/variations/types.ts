export type Display = 'dropdown' | 'buttons' | 'color';

export type Value = {
	/** Term slug for global attributes, otherwise the label. New values use their label. */
	key: string;
	label: string;
	color: string | null;
};

export type Attribute = {
	/** Stable inside the editor; the server returns the storage key after saving. */
	uid: string;
	name: string;
	/** "pa_color" for global attributes, "" for attributes of this product only. */
	taxonomy: string;
	display: Display;
	values: Value[];
};

export type Variation = {
	id: number;
	/** Attribute uid => value key. */
	attributes: Record< string, string >;
	regular_price: string;
	sale_price: string;
	sku: string;
	/** Null when stock is not tracked. */
	stock: number | null;
	stock_status?: string;
	image_id: number;
	image_url: string;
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
};
