"""Helpers for the Try Out set builders (run: python3 database/data/tryout/tools/build_<set>.py).

Builds the JSON set read by Database\\Seeders\\TryoutSetSeeder and the Listening audio. Audio is synthetic
(espeak-ng + MBROLA voices: apt-get install espeak-ng mbrola mbrola-en1 mbrola-us1 mbrola-us2, plus ffmpeg) so a set
works right away; replace the mp3 files with native-speaker recordings before a big launch.
"""
import json, os, re, subprocess, tempfile, wave

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
MEDIA = os.path.join(ROOT, 'media')

VOICES = {
    'NARRATOR': ('mb-en1', 38, 140),
    'MAN': ('mb-en1', 55, 150),
    'WOMAN': ('mb-us1', 60, 150),
    'MAN2': ('mb-us2', 45, 150),
}


def q(code, skill, number, qtype, prompt, key=None, options=None, alt=None, why='', unit=None, part=None,
      word_limit=None, source=None, exam='ielts', **extra):
    row = {'id': code, 'exam_type': exam, 'subtes': skill, 'nomor': number, 'level': 3, 'tipe_ui': qtype,
           'pertanyaan': prompt, 'pembahasan': why, 'status': 'published'}
    if key is not None:
        row['kunci'] = key
    if options is not None:
        row['pilihan'] = options
    if alt:
        row['jawaban_alternatif'] = alt
    if unit:
        row['unit'] = unit
    if part is not None:
        row['part'] = part
    if word_limit:
        row['batas_kata'] = word_limit
    if source:
        row['tipe'] = source
    row.update(extra)
    return row


def unit(code, skill, title, exam='ielts', passage=None, transcript=None, context=None, attachment=None):
    row = {'code': code, 'exam_type': exam, 'skill': skill, 'title': title, 'status': 'published'}
    if passage is not None:
        row['passage'] = passage
    if transcript is not None:
        row['transcript'] = transcript
    if context is not None:
        row['context'] = context
    if attachment is not None:
        row['attachment'] = attachment
    return row


def speak(text, voice, path):
    name, pitch, speed = VOICES.get(voice, VOICES['MAN'])
    subprocess.run(['espeak-ng', '-v', name, '-p', str(pitch), '-s', str(speed), '-w', path, text], check=True,
                   stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)


def duration_of(path):
    out = subprocess.run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', path],
                         capture_output=True, text=True).stdout.strip()
    return int(round(float(out)))


def audio(transcript, filename, pause=0.45):
    """Render "SPEAKER: text" lines to one mp3 in media/, return its duration in seconds.

    An existing file is kept (it may be a real recording, see docs/listening-audio-brief.md); set
    SKULAR_TTS=force to render the synthetic voice again.
    """
    os.makedirs(MEDIA, exist_ok=True)
    existing = os.path.join(MEDIA, filename)
    if os.path.isfile(existing) and os.environ.get('SKULAR_TTS') != 'force':
        return duration_of(existing)
    tmp = tempfile.mkdtemp()
    parts, rate = [], 16000
    for i, line in enumerate([l for l in transcript.split('\n') if l.strip()]):
        m = re.match(r'^([A-Z0-9]+):\s*(.*)$', line.strip())
        voice, text = (m.group(1), m.group(2)) if m else ('NARRATOR', line.strip())
        text = re.sub(r'\[.*?\]', '', text).strip()
        if not text:
            continue
        p = os.path.join(tmp, f'{i:03d}.wav')
        speak(text, voice, p)
        parts.append(p)
    listfile = os.path.join(tmp, 'list.txt')
    silence = os.path.join(tmp, 'sil.wav')
    subprocess.run(['ffmpeg', '-y', '-f', 'lavfi', '-i', f'anullsrc=r={rate}:cl=mono', '-t', str(pause), silence],
                   check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    norm = []
    for p in parts:
        n = p.replace('.wav', '_n.wav')
        subprocess.run(['ffmpeg', '-y', '-i', p, '-ar', str(rate), '-ac', '1', n], check=True,
                       stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        norm += [n, silence]
    with open(listfile, 'w') as f:
        f.write(''.join(f"file '{p}'\n" for p in norm))
    out = os.path.join(MEDIA, filename)
    subprocess.run(['ffmpeg', '-y', '-f', 'concat', '-safe', '0', '-i', listfile, '-ac', '1', '-b:a', '40k', out],
                   check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    return duration_of(out)


def save(name, data):
    with open(os.path.join(ROOT, name), 'w') as f:
        json.dump(data, f, ensure_ascii=False, indent=1)
    print('saved', name, len(data['questions']), 'questions')


def balance(index, opts, key, why):
    """Move the right answer to a spread-out letter (real tests balance A-D) and fix letters named in the explanation."""
    import re as _re
    letters = 'ABCDEFGH'[:len(opts)]
    target = letters[(index * 7 + 1) % len(opts)]
    order = list(range(len(opts)))
    src, dst = letters.index(key), letters.index(target)
    order[src], order[dst] = order[dst], order[src]
    new_opts = [opts[order[i]] for i in range(len(opts))]
    old_to_new = {letters[order[i]]: letters[i] for i in range(len(opts))}
    # Only letters outside quotes are option letters ("A few weeks" inside a quote is English text).
    pieces = why.split('"')
    why = '"'.join(piece if i % 2 else _re.sub(r'\b([A-E])\b', lambda m: old_to_new.get(m.group(1), m.group(1)), piece) for i, piece in enumerate(pieces))
    return new_opts, target, why


def planned_audio(filename):
    """Listening audio for the tier packages: never synthesized here.

    The mp3 is produced outside the builder (Gemini TTS, see docs/listening-audio-brief.md) and copied to media/.
    Returns the media entry; duration is filled only when the file already exists (sync_audio.py refreshes it).
    The seeder keeps a new set as draft while any of its audio files is missing.
    """
    path = os.path.join(MEDIA, filename)
    entry = {'audio': filename}
    if os.path.isfile(path):
        entry['duration'] = duration_of(path)
    return entry
