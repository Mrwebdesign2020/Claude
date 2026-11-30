import { C, FONT } from '../brand';

/** Orange pill button, the only place orange is used (plus star ratings). */
export const CtaButton: React.FC<{ children: React.ReactNode; style?: React.CSSProperties }> = ({ children, style }) => (
  <div
    style={{
      display: 'inline-block',
      background: C.highlight,
      color: C.white,
      fontFamily: FONT.body,
      fontWeight: 700,
      fontSize: 52,
      padding: '34px 64px',
      borderRadius: 999,
      boxShadow: '0 20px 60px rgba(201,74,40,.35)',
      ...style,
    }}
  >
    {children}
  </div>
);
