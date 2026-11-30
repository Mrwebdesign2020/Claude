import { useCurrentFrame, useVideoConfig } from 'remotion';
import { C, FONT } from '../brand';
import { Segment, Word } from '../types';

const MAX_WORDS = 4;
const MAX_CHARS = 20;

/** Split a segment's words into short on-screen chunks, breaking after punctuation. */
const chunk = (words: Word[]) => {
  const out: Word[][] = [];
  let cur: Word[] = [];
  for (const w of words) {
    cur.push(w);
    const len = cur.map((x) => x.text).join(' ').length;
    if (cur.length >= MAX_WORDS || len >= MAX_CHARS || /[.,?!:;]$/.test(w.text)) {
      out.push(cur);
      cur = [];
    }
  }
  if (cur.length) out.push(cur);
  return out;
};

/** Word-by-word subtitles: the spoken word lights up lime. */
export const Subtitles: React.FC<{ segments: Segment[]; top: number }> = ({ segments, top }) => {
  const f = useCurrentFrame();
  const { fps } = useVideoConfig();
  const t = f / fps;

  const chunks = segments.flatMap((s) => chunk(s.words));
  const idx = chunks.findIndex((c, i) => {
    const next = chunks[i + 1];
    const end = next && next[0].start - c[c.length - 1].end < 0.6 ? next[0].start : c[c.length - 1].end + 0.35;
    return t >= c[0].start - 0.05 && t < end;
  });
  if (idx < 0) return null;
  const c = chunks[idx];

  return (
    <div style={{ position: 'absolute', left: 80, right: 80, top }}>
      <div style={{ fontFamily: FONT.body, fontWeight: 800, fontSize: 66, lineHeight: 1.15, textAlign: 'center', color: C.contrast, textShadow: '0 4px 24px rgba(8,37,37,.6)' }}>
        {c.map((w, i) => {
          const active = t >= w.start - 0.03;
          const current = active && (i === c.length - 1 || t < c[i + 1].start - 0.03);
          return (
            <span key={i} style={{ color: current ? C.accent : C.contrast, opacity: active ? 1 : 0.45, marginRight: i < c.length - 1 ? '0.28em' : 0 }}>
              {w.text}
            </span>
          );
        })}
      </div>
    </div>
  );
};
