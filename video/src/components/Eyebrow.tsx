import { C, FONT } from '../brand';

/** Small uppercase lime label, like "HET PROBLEEM" on the website. */
export const Eyebrow: React.FC<{ children: React.ReactNode; style?: React.CSSProperties }> = ({ children, style }) => (
  <div style={{ fontFamily: FONT.body, fontWeight: 700, fontSize: 34, letterSpacing: '0.12em', textTransform: 'uppercase', color: C.accent, ...style }}>
    {children}
  </div>
);
