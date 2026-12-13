import type { Media } from '../lib/media';

export type Audience = 'client' | 'own';
export type PresetName = 'shop' | 'content' | 'minimal' | 'custom';

export type CatalogEntry = { id: string; label: string };
export type CatalogItem = CatalogEntry & {
	group: 'always' | 'shop' | 'content' | 'site' | 'plugins';
};

export type RoleOption = { value: string; label: string; users: number };

export type BrandingAnswers = {
	logo: Media | null;
	accent: string;
	login: boolean;
	admin: boolean;
	howdy: boolean;
};

export type Summary = {
	before: number;
	after: number;
	hidden: number;
	roles: number;
	/** Preview of the first simplified client role, if any. */
	preview?: { url: string; label: string } | null;
};

export type BootData = {
	state: {
		state: 'new' | 'skipped' | 'done';
		audience: '' | Audience;
		completed_at: number;
	};
	catalog: { top: CatalogEntry[]; items: CatalogItem[] };
	/** Core item ids in menu order. */
	order: string[];
	presets: Record< string, string[] >;
	roles: RoleOption[];
	/** Administrators other than the current user. */
	admins: number;
	userRoles: string[];
	wcActive: boolean;
	siteName: string;
	branding: {
		accent: string;
		login: boolean;
		admin: boolean;
		howdy: boolean;
		logo: Media | null;
	};
	/** Whether this WordPress still greets with "Howdy,". */
	howdy: boolean;
	feedback: { url: string; text: string } | null;
	urls: { dashboard: string; settings: string };
};

declare global {
	interface Window {
		sawcSetup?: BootData;
	}
}
