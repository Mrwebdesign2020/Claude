import { loadFont } from '@remotion/fonts';
import { staticFile } from 'remotion';

const load = (family: string, file: string, opts: { weight?: string; style?: string } = {}) =>
  loadFont({ family, url: staticFile(`brand/fonts/${file}`), ...opts }).catch(() => {
    // A missing font (e.g. Neue Montreal, which is not in git) falls back to the next font in the stack.
    console.warn(`Font not loaded: ${family} (${file})`);
  });

export const fontsReady = Promise.all([
  load('Neue Montreal', 'neuemontreal-regular-webfont.woff2'),
  load('Manrope', 'manrope-latin.woff2', { weight: '200 800' }),
  load('Libre Baskerville', 'libre-baskerville-italic.woff2', { style: 'italic' }),
]);
