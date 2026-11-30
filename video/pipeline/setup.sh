#!/usr/bin/env bash
# One-time setup: Node packages, a Python venv with Piper (TTS) + faster-whisper
# (word timings), and the Dutch Piper voices. Safe to run again.
set -euo pipefail
cd "$(dirname "$0")/.."

npm install

if [ ! -x .venv/bin/python ]; then
  python3 -m venv .venv
fi
.venv/bin/pip install -q --upgrade piper-tts faster-whisper numpy

mkdir -p .voices
for v in nl_NL-ronnie-medium nl_NL-mls-medium nl_BE-nathalie-medium; do
  loc=${v%%-*}; lang=${loc%_*}; rest=${v#*-}; spk=${rest%-*}; q=${rest##*-}
  for ext in onnx onnx.json; do
    [ -s ".voices/$v.$ext" ] && continue
    echo "Downloading voice $v.$ext"
    curl -sfL -o ".voices/$v.$ext" \
      "https://huggingface.co/rhasspy/piper-voices/resolve/main/$lang/$loc/$spk/$q/$v.$ext"
  done
done

echo "Setup done."
