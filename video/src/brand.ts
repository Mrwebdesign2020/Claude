import { Easing } from 'remotion';
import brandJson from '../../brand/brand.json';

export const brand = brandJson;
export const C = brandJson.colors;
export const V = brandJson.videoTypeScale_1080x1920;

// Brand easing from the website: cubic-bezier(.2, .7, .2, 1)
export const ease = Easing.bezier(0.2, 0.7, 0.2, 1);

export const FONT = {
  display: `"Neue Montreal", "Manrope", "Helvetica Neue", Arial, sans-serif`,
  body: `"Manrope", "Helvetica Neue", Arial, sans-serif`,
  serif: `"Libre Baskerville", Georgia, "Times New Roman", serif`,
};
