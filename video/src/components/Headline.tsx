import { useCurrentFrame, useVideoConfig } from 'remotion';
import { C, FONT } from '../brand';
import { progress } from './anim';
import { Squiggle } from './Squiggle';

/**
 * Brand headline: UPPERCASE display font, with exactly one *emphasis* word in
 * lowercase Libre Baskerville italic, lime, with the squiggle underline.
 * Words animate in one by one from `inAt` (frame) and fade out before `outAt`.
 */
export const Headline: React.FC<{
  text: string;
  size: number;
  inAt: number;
  outAt?: number;
  align?: 'left' | 'center';
  style?: React.CSSProperties;
}> = ({ text, size, inAt, outAt = Infinity, align = 'center', style }) => {
  const f = useCurrentFrame();
  const { fps } = useVideoConfig();
  const tokens = text.match(/\*[^*]+\*|\S+/g) ?? [];
  const out = outAt === Infinity ? 0 : progress(f, outAt - 0.3 * fps, 0.3 * fps);
  const stagger = Math.round(0.08 * fps);

  return (
    <div
      style={{
        fontFamily: FONT.display,
        fontWeight: 700,
        fontSize: size,
        lineHeight: 1.06,
        letterSpacing: '-0.035em',
        textTransform: 'uppercase',
        color: C.contrast,
        textAlign: align,
        opacity: 1 - out,
        ...style,
      }}
    >
      {tokens.map((tok, i) => {
        const p = progress(f, inAt + i * stagger, 0.5 * fps);
        const em = tok.startsWith('*');
        const word = em ? tok.slice(1, -1) : tok;
        return (
          <span key={i} style={{ display: 'inline-block', opacity: p, transform: `translateY(${(1 - p) * 30}px)`, marginRight: '0.22em', position: 'relative' }}>
            {em ? (
              <>
                <span style={{ fontFamily: FONT.serif, fontStyle: 'italic', fontWeight: 400, textTransform: 'none', letterSpacing: '-0.01em', color: C.accent, fontSize: '1.02em' }}>
                  {word}
                </span>
                <Squiggle p={progress(f, inAt + i * stagger + 0.35 * fps, 0.6 * fps)} style={{ left: '-2%', width: '104%', height: '0.16em', bottom: '-0.12em' }} />
              </>
            ) : (
              word
            )}
          </span>
        );
      })}
    </div>
  );
};
