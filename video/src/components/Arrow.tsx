import { C } from '../brand';

/** Hand-drawn lime loop arrow (as next to the CTA on the website), drawn in as p goes 0 -> 1. */
export const Arrow: React.FC<{ p: number; style?: React.CSSProperties }> = ({ p, style }) => (
  <svg viewBox="0 0 220 110" style={{ position: 'absolute', overflow: 'visible', ...style }}>
    <path
      d="M6 10 C 30 70, 70 100, 110 78 C 140 62, 128 22, 104 34 C 82 46, 100 92, 150 88 C 175 86, 195 76, 210 64"
      fill="none" stroke={C.accent} strokeWidth={4} strokeLinecap="round" pathLength={1} strokeDasharray={1} strokeDashoffset={1 - p}
    />
    <path
      d="M190 56 L 212 63 L 200 84"
      fill="none" stroke={C.accent} strokeWidth={4} strokeLinecap="round" strokeLinejoin="round"
      opacity={p > 0.92 ? 1 : 0}
    />
  </svg>
);
