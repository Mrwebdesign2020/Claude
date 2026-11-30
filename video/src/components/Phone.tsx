import { Img, staticFile } from 'remotion';
import { C } from '../brand';
import { Box } from '../types';

export const PHONE = { width: 700, bezel: 16, radius: 76 };
export const SCREEN_W = PHONE.width - PHONE.bezel * 2;

/**
 * A phone showing a full-page screenshot, scrolled to `scroll` (CSS px of the page).
 * `spot` draws a lime spotlight box around a region of the page (page CSS px).
 */
export const Phone: React.FC<{
  image: string;
  pageWidth: number;
  scroll: number;
  height: number;
  blur?: Box[];
  spot?: { box: Box; p: number; label: string } | null;
}> = ({ image, pageWidth, scroll, height, blur = [], spot }) => {
  const scale = SCREEN_W / pageWidth;
  const pad = 10;
  return (
    <div
      style={{
        width: PHONE.width,
        height,
        borderRadius: PHONE.radius,
        padding: PHONE.bezel,
        boxSizing: 'border-box',
        background: '#061c1c',
        border: `2px solid ${C.lineStrong}`,
        boxShadow: '0 40px 120px rgba(0,0,0,.45)',
      }}
    >
      <div style={{ position: 'relative', width: '100%', height: '100%', borderRadius: PHONE.radius - PHONE.bezel, overflow: 'hidden', background: '#fff' }}>
        <div style={{ position: 'absolute', left: 0, top: 0, width: SCREEN_W, transform: `translateY(${-scroll * scale}px)` }}>
          <Img src={staticFile(image)} style={{ width: SCREEN_W, display: 'block' }} />
          {blur.map((b, i) => (
            <div key={i} style={{ position: 'absolute', left: b.x * scale, top: b.y * scale, width: b.w * scale, height: b.h * scale, backdropFilter: 'blur(14px)', background: 'rgba(255,255,255,.2)' }} />
          ))}
          {spot && spot.p > 0 && (
            <div
              style={{
                position: 'absolute',
                left: spot.box.x * scale + pad,
                top: spot.box.y * scale - pad,
                width: spot.box.w * scale - pad * 2,
                height: spot.box.h * scale + pad * 2,
                border: `6px solid ${C.accent}`,
                borderRadius: 22,
                opacity: spot.p,
                transform: `scale(${1.06 - 0.06 * spot.p})`,
                boxShadow: `0 0 0 4000px rgba(8,37,37,${0.6 * spot.p})`,
              }}
            >
              <div style={{ position: 'absolute', top: 14, right: 14, background: C.accent, color: C.base3, fontFamily: 'Manrope', fontWeight: 800, fontSize: 34, padding: '8px 20px', borderRadius: 999 }}>
                {spot.label}
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};
