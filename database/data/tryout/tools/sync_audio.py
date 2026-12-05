"""Sync Listening recordings into the Try Out set files (run after dropping new audio into database/data/tryout/media).

    python3 database/data/tryout/tools/sync_audio.py

- A `.wav` (Gemini TTS output) next to an expected `.mp3` name is converted to mp3 (mono, 64 kbps) and removed.
- Every audio listed in a set's media.units gets its duration (seconds) refreshed from the file.
Needs ffmpeg + ffprobe. The website copies changed files on `php artisan db:seed --class=TryoutSetSeeder`.
"""
import glob, json, os, subprocess, sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
MEDIA = os.path.join(ROOT, 'media')


def duration(path):
    out = subprocess.run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', path],
                         capture_output=True, text=True, check=True).stdout.strip()
    return int(round(float(out)))


def main():
    problems = 0
    for set_path in sorted(glob.glob(os.path.join(ROOT, '*.json'))):
        with open(set_path) as f:
            data = json.load(f)
        changed = False
        for code, files in data.get('media', {}).get('units', {}).items():
            name = files.get('audio')
            if not name:
                continue
            mp3 = os.path.join(MEDIA, name)
            wav = os.path.splitext(mp3)[0] + '.wav'
            if os.path.isfile(wav):
                subprocess.run(['ffmpeg', '-y', '-loglevel', 'error', '-i', wav, '-ac', '1', '-ar', '24000', '-b:a', '64k', mp3], check=True)
                os.remove(wav)
                print(f'converted {os.path.basename(wav)} -> {name}')
            if not os.path.isfile(mp3):
                print(f'MISSING {name} ({code})')
                problems += 1
                continue
            seconds = duration(mp3)
            if files.get('duration') != seconds:
                print(f'{name}: {files.get("duration")}s -> {seconds}s')
                files['duration'] = seconds
                changed = True
        if changed:
            with open(set_path, 'w') as f:
                json.dump(data, f, ensure_ascii=False, indent=1)
            print('updated', os.path.basename(set_path))
    sys.exit(1 if problems else 0)


if __name__ == '__main__':
    main()
