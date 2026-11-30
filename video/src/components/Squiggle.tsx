import { C } from '../brand';

/** The hand-drawn underline from the website, drawn in as `p` goes 0 -> 1. */
export const Squiggle: React.FC<{ p: number; style?: React.CSSProperties }> = ({ p, style }) => (
  <svg viewBox="0 0 200 12" preserveAspectRatio="none" style={{ position: 'absolute', overflow: 'visible', ...style }}>
    <path
      d="M2 8 C 30 2, 60 11, 100 6 S 170 2, 198 7"
      fill="none"
      stroke={C.accent}
      strokeWidth={2.5}
      strokeLinecap="round"
      vectorEffect="non-scaling-stroke"
      pathLength={1}
      strokeDasharray={1}
      strokeDashoffset={1 - p}
      style={{ strokeWidth: 7 }}
    />
  </svg>
);
