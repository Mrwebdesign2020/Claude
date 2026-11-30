import { AbsoluteFill, Audio, Img, interpolate, staticFile, useCurrentFrame, useVideoConfig } from 'remotion';
import { C, FONT, ease } from '../brand';
import { Arrow } from '../components/Arrow';
import { Background } from '../components/Background';
import { CtaButton } from '../components/CtaButton';
import { Eyebrow } from '../components/Eyebrow';
import { Headline } from '../components/Headline';
import { Phone, PHONE, SCREEN_W } from '../components/Phone';
import { Subtitles } from '../components/Subtitles';
import { enterExit, progress } from '../components/anim';
import { RoastData } from '../types';

export type RoastProps = { propsFile: string; data?: RoastData };

// Layout (1080 x 1920). Text stays inside the platform safe area (top 220, bottom 380).
const L = {
  phoneTopHook: 1010,
  phoneTopMistake: 640,
  phoneTopVerdict: 1500,
  fadeFrom: 1230, // the phone fades into the background from here...
  fadeTo: 1400, // ...to here, so subtitles sit on a calm background
  subtitles: 1420,
};

const pad2 = (n: number) => String(n).padStart(2, '0');

export const WebsiteRoast: React.FC<RoastProps> = ({ data }) => {
  const f = useCurrentFrame();
  const { fps } = useVideoConfig();
  if (!data) return null;

  const { script, capture, timeline } = data;
  const seg = Object.fromEntries(timeline.segments.map((s) => [s.id, s]));
  const at = (sec: number) => Math.round(sec * fps);
  const mistakeIds = script.mistakes.map((_, i) => `m${i + 1}`);

  // Scene boundaries in frames
  const hookStart = 0;
  const m1Start = at(seg.m1.start - 0.2);
  const mStart = (i: number) => at(seg[mistakeIds[i]].start - 0.2);
  const verdictStart = at(seg.verdict.start - 0.2);
  const ctaStart = at(seg.cta.start - 0.2);
  const T = Math.round(0.7 * fps); // transition length

  // ---- Phone position: peeks in the hook, rises for the mistakes, drops for the verdict
  const phoneTop = interpolate(
    f,
    [hookStart, hookStart + T, m1Start, m1Start + T, verdictStart, verdictStart + T],
    [1920, L.phoneTopHook, L.phoneTopHook, L.phoneTopMistake, L.phoneTopMistake, L.phoneTopVerdict],
    { extrapolateLeft: 'clamp', extrapolateRight: 'clamp', easing: ease },
  );
  const phoneOpacity = 1 - progress(f, verdictStart, T) * 0.65 - progress(f, ctaStart - 0.3 * fps, 0.3 * fps) * 0.35;

  // ---- Scroll: each mistake scrolls its box near the top of the visible screen
  const scale = SCREEN_W / capture.width;
  const visibleCss = (L.fadeFrom - (L.phoneTopMistake + PHONE.bezel)) / scale;
  const maxScroll = Math.max(0, capture.height - visibleCss);
  const targetScroll = (i: number) => {
    const b = capture.boxes[mistakeIds[i]];
    return b ? Math.min(Math.max(b.y - 40, 0), maxScroll) : 0;
  };
  const scrollKeys: number[] = [hookStart];
  const scrollVals: number[] = [0];
  script.mistakes.forEach((_, i) => {
    const s = Math.max(mStart(i), scrollKeys[scrollKeys.length - 1] + 1);
    scrollKeys.push(s, s + Math.round(0.9 * fps));
    scrollVals.push(scrollVals[scrollVals.length - 1], targetScroll(i));
  });
  const scroll = interpolate(f, scrollKeys, scrollVals, { extrapolateLeft: 'clamp', extrapolateRight: 'clamp', easing: ease });

  // ---- Spotlight on the current mistake
  const current = script.mistakes.findIndex((_, i) => f >= mStart(i) && f < (i + 1 < script.mistakes.length ? mStart(i + 1) : verdictStart));
  let spot = null;
  if (current >= 0) {
    const box = capture.boxes[mistakeIds[current]];
    const end = current + 1 < script.mistakes.length ? mStart(current + 1) : verdictStart;
    const p = progress(f, mStart(current) + Math.round(0.8 * fps), 0.4 * fps) * (1 - progress(f, end - 0.25 * fps, 0.25 * fps));
    if (box) spot = { box, p, label: pad2(current + 1) };
  }

  return (
    <AbsoluteFill style={{ fontFamily: FONT.body }}>
      <Background />
      {timeline.audio && <Audio src={staticFile(`${script.id}/${timeline.audio}`)} />}

      {/* Phone with the site */}
      {f < ctaStart && (
        <div style={{ position: 'absolute', left: (1080 - PHONE.width) / 2, top: phoneTop, opacity: phoneOpacity }}>
          <Phone image={`${script.id}/${capture.image}`} pageWidth={capture.width} scroll={scroll} height={1920 - L.phoneTopMistake + 200} blur={script.site.blur} spot={spot} />
        </div>
      )}
      {/* Fade the bottom of the phone into the background */}
      <div style={{ position: 'absolute', left: 0, right: 0, top: L.fadeFrom, bottom: 0, background: `linear-gradient(180deg, rgba(8,37,37,0) 0%, ${C.base3} ${((L.fadeTo - L.fadeFrom) / (1920 - L.fadeFrom)) * 100}%)` }} />

      {/* Top bar: logo + label (all scenes except the CTA) */}
      {f < ctaStart && (
        <div style={{ position: 'absolute', top: 120, left: 80, right: 80, display: 'flex', justifyContent: 'space-between', alignItems: 'center', ...enterExit(f, 0, ctaStart, fps) }}>
          <Img src={staticFile('brand/assets/logo.svg')} style={{ height: 54 }} />
          <div style={{ fontSize: 28, fontWeight: 600, color: C.muted, border: `2px solid ${C.line}`, borderRadius: 999, padding: '10px 24px' }}>{script.site.label}</div>
        </div>
      )}

      {/* 1. HOOK */}
      {f < m1Start && (
        <div style={{ position: 'absolute', top: 300, left: 70, right: 70 }}>
          <Eyebrow style={{ textAlign: 'center', marginBottom: 36, ...enterExit(f, 2, m1Start, fps) }}>{script.hook.eyebrow ?? 'Website roast'}</Eyebrow>
          <Headline text={script.hook.headline} size={124} inAt={6} outAt={m1Start} />
        </div>
      )}

      {/* 2. MISTAKES */}
      {script.mistakes.map((m, i) => {
        const s = mStart(i);
        const e = i + 1 < script.mistakes.length ? mStart(i + 1) : verdictStart;
        if (f < s || f >= e) return null;
        return (
          <div key={i} style={{ position: 'absolute', top: 236, left: 80, right: 80 }}>
            <div style={{ display: 'flex', alignItems: 'baseline', gap: 28, ...enterExit(f, s, e, fps) }}>
              <span style={{ fontFamily: FONT.serif, fontStyle: 'italic', fontSize: 120, color: C.accent, lineHeight: 1 }}>{pad2(i + 1)}</span>
              <span style={{ fontSize: 30, fontWeight: 700, letterSpacing: '0.12em', color: C.muted, textTransform: 'uppercase' }}>
                Fout {i + 1} van {script.mistakes.length}
              </span>
            </div>
            <div style={{ fontFamily: FONT.display, fontWeight: 700, fontSize: 70, lineHeight: 1, letterSpacing: '-0.03em', textTransform: 'uppercase', color: C.contrast, marginTop: 18, ...enterExit(f, s + 4, e, fps) }}>
              {m.title}
            </div>
            {m.detail && (
              <div style={{ fontSize: 34, lineHeight: 1.35, color: C.muted, marginTop: 16, maxWidth: 900, ...enterExit(f, s + 8, e, fps) }}>{m.detail}</div>
            )}
          </div>
        );
      })}

      {/* 3. VERDICT */}
      {f >= verdictStart && f < ctaStart && (
        <div style={{ position: 'absolute', top: 560, left: 70, right: 70 }}>
          <Eyebrow style={{ textAlign: 'center', marginBottom: 40, ...enterExit(f, verdictStart + 6, ctaStart, fps) }}>{script.verdict.eyebrow ?? 'De conclusie'}</Eyebrow>
          <Headline text={script.verdict.headline} size={132} inAt={verdictStart + 10} outAt={ctaStart} />
        </div>
      )}

      {/* 4. CTA */}
      {f >= ctaStart && (
        <AbsoluteFill>
          <div style={{ position: 'absolute', top: 300, left: 0, right: 0, display: 'flex', justifyContent: 'center', ...enterExit(f, ctaStart, Infinity, fps) }}>
            <Img src={staticFile('brand/assets/logo.svg')} style={{ height: 96 }} />
          </div>
          <div style={{ position: 'absolute', top: 520, left: 70, right: 70 }}>
            <Headline text={script.cta.headline} size={104} inAt={ctaStart + 6} />
          </div>
          <div style={{ position: 'absolute', top: 1010, left: 0, right: 0, textAlign: 'center', ...enterExit(f, ctaStart + Math.round(0.9 * fps), Infinity, fps) }}>
            <CtaButton style={{ transform: `scale(${1 + 0.025 * Math.sin(Math.max(0, f - ctaStart - 1.5 * fps) / 6)})` }}>{script.cta.button}</CtaButton>
            {script.cta.sub && <div style={{ marginTop: 34, fontSize: 38, fontWeight: 600, color: C.muted }}>{script.cta.sub}</div>}
          </div>
          <Arrow p={progress(f, ctaStart + Math.round(1.2 * fps), 0.8 * fps)} style={{ left: 60, top: 870, width: 190, transform: 'rotate(18deg)' }} />
        </AbsoluteFill>
      )}

      {/* Word-by-word subtitles */}
      <Subtitles segments={timeline.segments} top={L.subtitles} />
    </AbsoluteFill>
  );
};
