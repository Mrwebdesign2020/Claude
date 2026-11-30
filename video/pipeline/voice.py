"""Voice-over + word timings for one video script.

Usage: python voice.py <script.json> <out_dir> [--estimate]

For every voice segment (hook, each mistake, verdict, cta):
  1. Piper turns the text into speech (local, open source).
  2. faster-whisper listens back and gives a timestamp per heard word.
  3. The *script's* words are aligned to those timestamps, so subtitles always
     show the exact script text (Whisper mishears words like "scan").

Writes <out_dir>/voice.wav and <out_dir>/timeline.json.
With --estimate no audio is made and timings are estimated from word count
(fast layout previews).
"""
import difflib
import json
import re
import subprocess
import sys
import tempfile
import wave
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
VOICES = ROOT / ".voices"
SR = 22050
LEAD = 0.30   # silence before the first segment
GAP = 0.45    # silence between segments
TAIL = 0.80   # silence after the last segment
EST_WPS = 2.6  # words per second for --estimate


def segments_of(script):
    segs = [("hook", script["hook"]["voice"])]
    for i, m in enumerate(script["mistakes"], 1):
        segs.append((f"m{i}", m["voice"]))
    segs.append(("verdict", script["verdict"]["voice"]))
    segs.append(("cta", script["cta"]["voice"]))
    return segs


def norm(s):
    return re.sub(r"[^0-9a-zà-ÿ]", "", s.lower())


def align(script_words, heard, duration):
    """Map each script word to (start, end) using heard words [(text, start, end)]."""
    # character -> time for the heard transcript
    h_chars, h_times = [], []
    for text, s, e in heard:
        t = norm(text)
        for k, c in enumerate(t):
            h_chars.append(c)
            h_times.append(s + (e - s) * (k + 0.5) / len(t))
    s_chars, s_owner = [], []
    for wi, w in enumerate(script_words):
        for c in norm(w):
            s_chars.append(c)
            s_owner.append(wi)

    times = [[] for _ in script_words]
    sm = difflib.SequenceMatcher(None, "".join(s_chars), "".join(h_chars), autojunk=False)
    for a, b, n in sm.get_matching_blocks():
        for k in range(n):
            times[s_owner[a + k]].append(h_times[b + k])

    out = [[min(t), max(t)] if t else None for t in times]
    # fill words Whisper missed by interpolating between known neighbours
    known = [i for i, v in enumerate(out) if v]
    if not known:
        return estimate(script_words, 0.0, duration)
    for i, v in enumerate(out):
        if v:
            continue
        prev = max((k for k in known if k < i), default=None)
        nxt = min((k for k in known if k > i), default=None)
        lo = out[prev][1] if prev is not None else 0.0
        hi = out[nxt][0] if nxt is not None else duration
        span = [k for k in range(i, nxt if nxt is not None else len(out)) if not out[k]]
        step = (hi - lo) / len(span)
        for j, k in enumerate(span):
            out[k] = [lo + step * j, lo + step * (j + 1)]
    # make words contiguous-ish and at least 0.12s long
    for i, v in enumerate(out):
        v[1] = max(v[1], v[0] + 0.12)
    return out


def estimate(words, start, duration=None):
    per = 1.0 / EST_WPS if duration is None else duration / max(len(words), 1)
    return [[start + i * per, start + (i + 1) * per] for i in range(len(words))]


def read_wav(path):
    with wave.open(str(path)) as w:
        assert w.getframerate() == SR and w.getnchannels() == 1 and w.getsampwidth() == 2, \
            f"unexpected wav format in {path}"
        return w.readframes(w.getnframes())


def silence(sec):
    return b"\x00\x00" * int(SR * sec)


def main():
    script_path, out_dir = Path(sys.argv[1]), Path(sys.argv[2])
    est = "--estimate" in sys.argv
    script = json.loads(script_path.read_text())
    out_dir.mkdir(parents=True, exist_ok=True)

    segs = segments_of(script)
    timeline = {"audio": None, "segments": []}
    t = LEAD

    if est:
        for sid, text in segs:
            words = text.split()
            wt = estimate(words, t)
            end = wt[-1][1]
            timeline["segments"].append({"id": sid, "start": t, "end": end,
                "words": [{"text": w, "start": a, "end": b} for w, (a, b) in zip(words, wt)]})
            t = end + GAP
        timeline["total"] = t - GAP + TAIL
        (out_dir / "timeline.json").write_text(json.dumps(timeline, indent=1, ensure_ascii=False))
        print(f"estimated timeline: {timeline['total']:.1f}s")
        return

    import numpy as np
    from faster_whisper import WhisperModel

    voice = script.get("voice", "nl_NL-ronnie-medium")
    model_path = VOICES / f"{voice}.onnx"
    if not model_path.exists():
        sys.exit(f"Voice {voice} not found in {VOICES}. Run pipeline/setup.sh")
    length_scale = str(script.get("voiceLengthScale", 1.0))
    whisper = WhisperModel(script.get("whisperModel", "small"), device="cpu", compute_type="int8")

    pcm = [silence(LEAD)]
    with tempfile.TemporaryDirectory() as tmp:
        for sid, text in segs:
            wav = Path(tmp) / f"{sid}.wav"
            subprocess.run([str(ROOT / ".venv/bin/piper"), "-m", str(model_path), "-f", str(wav),
                            "--length-scale", length_scale],
                           input=text.encode(), check=True, capture_output=True)
            data = read_wav(wav)
            dur = len(data) / 2 / SR
            audio = np.frombuffer(data, np.int16).astype(np.float32) / 32768.0
            # Whisper expects 16 kHz
            audio16 = np.interp(np.arange(0, len(audio), SR / 16000), np.arange(len(audio)), audio).astype(np.float32)
            res, _ = whisper.transcribe(audio16, language="nl", word_timestamps=True,
                                        initial_prompt=text)
            heard = [(w.word, w.start, w.end) for s in res for w in s.words]
            words = text.split()
            wt = align(words, heard, dur)
            timeline["segments"].append({"id": sid, "start": t, "end": t + dur,
                "words": [{"text": w, "start": t + a, "end": t + min(b, dur)} for w, (a, b) in zip(words, wt)]})
            print(f"  {sid}: {dur:.1f}s, heard {len(heard)} words")
            pcm.append(data)
            pcm.append(silence(GAP))
            t += dur + GAP

    pcm[-1] = silence(TAIL)
    total = t - GAP + TAIL
    with wave.open(str(out_dir / "voice.wav"), "wb") as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(SR)
        w.writeframes(b"".join(pcm))
    timeline["audio"] = "voice.wav"
    timeline["total"] = total
    (out_dir / "timeline.json").write_text(json.dumps(timeline, indent=1, ensure_ascii=False))
    print(f"voice-over: {total:.1f}s")


if __name__ == "__main__":
    main()
