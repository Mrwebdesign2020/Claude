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
	/** Logo on the login screen; 0 uses the Site Logo. */
	login_logo: number;
	/** Show only the name in the toolbar instead of "Howdy, name". */
	howdy: boolean;
};

export type MenuProfile = {
	preset: 'classic' | 'shop' | 'content' | 'minimal' | 'custom';
	items: string[];
};

export type MenuSettings = {
	enabled: boolean;
	roles: string[];
	/** One profile per simplified role. */
	profiles: Record< string, MenuProfile >;
	/** Roles that keep the "Full WordPress menu" link. */
	toggle_roles: string[];
	/** Users who keep the full menu whatever their roles. */
	exempt_users: number[];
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

export type UsageData = {
	choice: '' | 'yes' | 'no';
	/** The report as it would be sent now, as pretty JSON. */
	payload: string;
	last: { when: string; ok: boolean } | null;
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
	/** Null when usage data is off in this build. */
	usage: UsageData | null;
	/** The setup screen. */
	setupUrl: string;
	/** Roles with a simplified menu, as saved, with a link to preview each. */
	previews: { role: string; label: string; url: string }[];
};

declare global {
	interface Window {
		sawcSettings?: BootData;
	}
}
