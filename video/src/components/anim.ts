import { interpolate } from 'remotion';
import { ease } from '../brand';

/** 0 -> 1 over `dur` frames starting at `start`, with the brand easing. */
export const progress = (frame: number, start: number, dur: number) =>
  interpolate(frame, [start, start + dur], [0, 1], { extrapolateLeft: 'clamp', extrapolateRight: 'clamp', easing: ease });

/** Fade + 24px slide-up in at `inAt`, fade out before `outAt` (both in frames). */
export const enterExit = (frame: number, inAt: number, outAt: number, fps: number) => {
  const i = progress(frame, inAt, 0.5 * fps);
  const o = outAt === Infinity ? 0 : progress(frame, outAt - 0.3 * fps, 0.3 * fps);
  return { opacity: i * (1 - o), transform: `translateY(${(1 - i) * 24 - o * 12}px)` };
};
