export type Box = { x: number; y: number; w: number; h: number };
export type Word = { text: string; start: number; end: number };
export type Segment = { id: string; start: number; end: number; words: Word[] };

export type RoastScript = {
  id: string;
  template: 'website-roast';
  voice?: string;
  site: { url: string; label: string; blur?: Box[] };
  hook: { eyebrow?: string; headline: string; voice: string };
  mistakes: { title: string; detail?: string; selector?: string; box?: Box; voice: string }[];
  verdict: { eyebrow?: string; headline: string; voice: string };
  cta: { headline: string; button: string; sub?: string; voice: string };
  caption: string;
};

export type Capture = {
  image: string;
  width: number;
  height: number;
  viewportHeight: number;
  boxes: Record<string, Box | null>;
};

export type Timeline = { audio: string | null; total: number; segments: Segment[] };

export type RoastData = { script: RoastScript; capture: Capture; timeline: Timeline };
