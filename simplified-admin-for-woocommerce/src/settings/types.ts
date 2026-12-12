import type { Media } from '../lib/media';
import type { Tokens } from '../lib/palette';

export type Branding = {
	enabled: boolean;
	preset: 'brand' | 'wordpress' | 'modern' | 'midnight' | 'ocean' | 'coffee';
	primary: string;
	sidebar: string;
	scope: 'everyone' | 'choice';
	login: boolean;
	emails: boolean;
	menu_logo: number;
};

export type MenuSettings = {
	enabled: boolean;
	roles: string[];
};

export type SwatchSettings = {
	enabled: boolean;
	dropdown_after: number;
	mobile_bar: boolean;
};

export type MediaSet = {
	menuLogo: Media | null;
	siteLogo: Media | null;
	siteIcon: Media | null;
};

export type BootData = {
	branding: Branding;
	menu: MenuSettings;
	swatches: SwatchSettings;
	/** Another active swatch plugin that makes ours step aside, or ''. */
	swatchesOtherPlugin: string;
	roles: { value: string; label: string }[];
	siteName: string;
	wcActive: boolean;
	media: MediaSet;
	loginUrl: string;
	emailsUrl: string;
	tokens: Tokens;
};

declare global {
	interface Window {
		sawcSettings?: BootData;
	}
}
