import { AbsoluteFill, useCurrentFrame } from 'remotion';
import { C } from '../brand';

/** Deep green background with a soft, slowly drifting light glow (like the website hero). */
export const Background: React.FC = () => {
  const f = useCurrentFrame();
  const x = 70 + Math.sin(f / 90) * 6;
  const y = 12 + Math.cos(f / 110) * 4;
  return (
    <AbsoluteFill
      style={{
        background: `radial-gradient(ellipse 70% 45% at ${x}% ${y}%, rgba(231,239,177,0.16) 0%, rgba(13,59,59,0) 70%),
                     linear-gradient(180deg, ${C.base} 0%, ${C.base3} 100%)`,
      }}
    />
  );
};
