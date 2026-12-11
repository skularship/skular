"""Write docs/listening-audio-brief.md from the Try Out set files (run after adding or changing a set).

    python3 database/data/tryout/tools/export_audio_brief.py

The brief is the hand-off for the audio agent (Antigravity + Gemini TTS): context and task list, the master prompt,
the voice casting, the status of every file (exists / still missing), and every Listening script exactly as stored in
the set, with the answers that must be heard clearly. Regenerate it instead of editing the script part.
"""
import glob, json, os, re

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
REPO = os.path.dirname(os.path.dirname(os.path.dirname(ROOT)))
OUT = os.path.join(REPO, 'docs', 'listening-audio-brief.md')

CASTING = {
    'ielts': {
        'accent': 'British English (mix in one Australian voice where a second speaker of the same gender is needed). Clear, natural, exam-like.',
        'NARRATOR': 'Calm, neutral British male, slow and formal (like an exam announcer).',
        'MAN': 'Adult British male, friendly, natural conversational pace.',
        'WOMAN': 'Adult British female, warm and clear (receptionist / coordinator / student).',
        'MAN2': 'Second male voice, Australian accent.',
    },
    'toefl': {
        'accent': 'North American English, natural campus tone.',
        'NARRATOR': 'Neutral American male, clear instruction voice.',
        'MAN': 'American male: student in conversations, professor in academic talks (calm lecturing tone).',
        'WOMAN': 'American female: advisor / announcer / student, friendly and clear.',
        'MAN2': 'Second American male voice.',
    },
    'toefl_itp': {
        'accent': 'North American English, classic TOEFL ITP style: clear, slightly slower than natural, neutral tone.',
        'NARRATOR': 'Neutral American male announcer; also reads every spoken question ("What does the woman mean?").',
        'MAN': 'American male: student in dialogues, professor in Part C lectures.',
        'WOMAN': 'American female: student, professor, or tutor; friendly and clear.',
        'MAN2': 'Second American male voice.',
    },
}
LEVELS = {'easy': 'Easy', 'medium': 'Medium', 'pro': 'Pro', 'max': 'Max'}
TEMPO = {'Easy': 'sekitar 130 kata/menit, sangat jelas', 'Medium': 'sekitar 150 kata/menit, natural', 'Pro': 'sekitar 165 kata/menit, seperti ujian asli', 'Max': 'seperti ujian asli'}
DEFAULT_CASTING = {'accent': 'Neutral international English.', 'NARRATOR': 'Neutral announcer.', 'MAN': 'Adult male.', 'WOMAN': 'Adult female.', 'MAN2': 'Second male voice.'}

HEAD = r'''# Brief audio Listening Try Out (untuk Antigravity + Gemini TTS)

> File ini dibuat otomatis oleh `database/data/tryout/tools/export_audio_brief.py`. Jangan edit bagian naskah
> secara manual; ubah naskah di skrip builder (`build_*.py`), jalankan builder, lalu jalankan skrip ini lagi.

## 0. Konteks untuk agent audio

- **Proyek:** Skular (Laravel), fitur Try Out. Set soal ada di `database/data/tryout/*.json`, dibangun skrip
  `database/data/tryout/tools/build_*.py`. Audio Listening disimpan di `database/data/tryout/media/`.
- **Tingkat paket (keputusan 2026-12-11):** tiap ujian punya Easy, Medium (Set 1 lama), Pro, dan Max (dikunci,
  "Segera hadir"). Paket Easy/Pro baru **sengaja tidak memakai suara sintetis**: audionya dibuat di sini dengan
  Gemini TTS.
- **Selama ada file berstatus BELUM ADA, paket itu tetap draf** (tidak tampil ke mentee). Begitu semua file paketnya
  ada dan `php artisan tryout:sync-sets` jalan di server, paket otomatis terbit. Jadi file yang hilang tidak merusak
  apa pun, hanya menunda paketnya.
- **Jangan mengubah** naskah, kunci jawaban, atau file JSON selain angka `duration` lewat `sync_audio.py`.
- **Tugasmu:** buat semua file berstatus **BELUM ADA** di tabel no. 4 (urutkan per paket supaya satu paket cepat
  lengkap), cek kualitas (no. 5), jalankan `sync_audio.py`, lalu commit ke branch `staging` (bukan `main`).
- **Tempo per tingkat:** Easy lebih pelan dan jelas (sekitar 130 kata/menit, jeda antar giliran 0,8 detik), Medium
  natural (sekitar 150), Pro natural cepat seperti ujian asli (sekitar 165, jeda pendek, koreksi diri terdengar
  spontan). Tingkat tiap file tertulis di tabel no. 4 dan di atas setiap naskah.
- **Prioritas 2 (opsional):** file Medium berstatus Ada masih suara sintetis (espeak). Setelah semua BELUM ADA
  selesai, file itu boleh ditimpa rekaman Gemini dengan nama yang sama.

## 1. Alur singkat (5 langkah)

1. Buka bagian **Master prompt** (no. 2) dan tempel ke Gemini, lalu tempel satu blok **naskah file** (no. 6).
2. Gemini membuat audio **persis** sesuai naskah, dengan suara dari tabel casting (no. 3).
3. Simpan hasilnya dengan **nama file yang sama persis** di `database/data/tryout/media/` (mp3, atau wav; wav otomatis
   diubah ke mp3 di langkah 4).
4. Jalankan `python3 database/data/tryout/tools/sync_audio.py` (butuh ffmpeg) untuk konversi wav dan memperbarui durasi
   di file set. Bila Gemini tidak bisa menjalankan ffmpeg: unggah mp3 saja dan ubah angka `duration` (detik) di
   `database/data/tryout/{set}.json` bagian `media.units.{KODE}`.
5. Commit + push ke `staging` (pesan: `feat(tryout): rekaman Listening {set} part {n}`; jangan push ke `main`),
   lalu di server jalankan `php artisan tryout:sync-sets`. File yang berubah otomatis disalin ulang, paket draf yang
   audionya sudah lengkap otomatis terbit, dan jawaban mentee aman.

## 2. Master prompt (tempel ke Gemini, bahasa Inggris)

```text
You are the audio producer for an English listening exam simulation used by Indonesian students preparing for
scholarships. Produce ONE audio file from the script I give you.

STRICT RULES
1. Read the script word for word. Do not add, remove, reorder or paraphrase any word. The questions and answer keys
   depend on the exact words, numbers and spellings.
2. Each line starts with a speaker tag (NARRATOR:, MAN:, WOMAN:, MAN2:). Never read the tag aloud. Use the voice
   assigned to that tag in the casting table for the whole file; one tag = one consistent voice.
3. Spelling: when letters are spelled ("H, O, double L, O, W, A, Y"), say each letter separately with a short pause;
   say "double L" as words.
4. Numbers: phone numbers and codes are read digit by digit exactly as written ("0 7 9 4 6" = "oh seven nine four
   six"). Prices, times and dates are read naturally ("ninety-five pounds", "half past eight").
5. Self-corrections and distractors ("the twelfth... Oh, sorry... the ninth") must sound natural and clearly audible:
   they are part of the test.
6. Pace: follow the LEVEL given with the script. Easy: slow and very clear (about 130 words per minute). Medium:
   natural conversational speed (about 150). Pro: natural, slightly fast like the real exam (about 165). The
   NARRATOR is always a little slower. Natural intonation, light hesitation is fine, no exaggerated acting.
7. Pauses: about 0.5 s between turns of different speakers, 1.5 s after each NARRATOR line, 2 s after
   "Number N." in choose-a-response items. Do NOT insert long reading-time silences: the website shows the questions
   before the audio starts.
8. Clean studio sound: no music, no sound effects, no background noise, no intro or outro, no watermark speech.
9. Output: one file, mono, 24 kHz or higher, MP3 (64 kbps or higher) or WAV, normalised to about -16 LUFS.
   File name exactly as given in the brief (for example: ielts1-listening-1.mp3).
10. If your tool supports at most two speakers per request: generate the NARRATOR lines as separate clips with the
    same narrator voice, then join all clips in script order with the pauses above into one file.

CASTING
(paste the casting table for this exam from the brief)

SCRIPT
(paste the script block for this file from the brief)
```

## 3. Casting suara

Gemini TTS punya banyak suara bawaan (misalnya Kore, Puck, Charon, Aoede, Leda, Orus). Pilih sekali per ujian, catat
pilihannya di bawah, lalu **pakai suara yang sama untuk semua file** ujian itu agar terasa satu paket.

'''

QA = r'''
## 5. Cek kualitas sebelum push (wajib)

- [ ] Putar penuh sambil membaca naskah: tidak ada kata hilang/tambahan, terutama angka, nama, dan ejaan.
- [ ] Setiap jawaban di daftar "harus terdengar jelas" bisa ditulis benar oleh orang yang mendengar sekali.
- [ ] Pengecoh (koreksi, "not the Main Hall", "last year's dates") terdengar jelas, tidak terpotong.
- [ ] Suara tiap peran konsisten dari awal sampai akhir; tidak ada label speaker yang ikut dibaca.
- [ ] Tidak ada musik/efek/noise; volume rata antar file.
- [ ] Nama file sama persis; durasi di file set sudah diperbarui (sync_audio.py atau manual).
- [ ] Kerjakan soal Part itu dari audio baru (mode latihan) dan pastikan skor 100%.

## 6. Naskah per file

'''

TAIL = r'''
## 7. Untuk set baru

- Nama file: `{kode-set}-listening-{n}.mp3` (contoh `ielts-easy1-listening-1.mp3`), didaftarkan di `media.units`
  pada file set oleh skrip builder. Paket tingkat Easy/Pro memakai `common.planned_audio()`: builder tidak pernah
  membuat suara sintetis untuknya.
- Setelah builder set baru dijalankan, jalankan lagi `export_audio_brief.py`; brief ini otomatis memuat naskah barunya.
- Builder tidak menimpa rekaman yang sudah ada. Untuk sengaja kembali ke suara sintetis: `SKULAR_TTS=force` lalu
  jalankan builder.
'''


def answers_for(unit_code, questions):
    rows = []
    for q in questions:
        if q.get('unit') != unit_code:
            continue
        key = str(q.get('kunci', ''))
        if q.get('tipe_ui') == 'teks_isian':
            alt = q.get('jawaban_alternatif') or []
            rows.append(f'- Soal {q["nomor"]}: **{key}**' + (f' (juga diterima: {", ".join(alt)})' if alt else ''))
        elif isinstance(q.get('pilihan'), (dict, list)):
            opts = q['pilihan']
            text = opts.get(key) if isinstance(opts, dict) else opts[ord(key) - 65] if len(key) == 1 and 0 <= ord(key) - 65 < len(opts) else key
            prompt = re.sub(r'\s+', ' ', str(q.get('pertanyaan', ''))).strip()
            prompt = prompt if len(prompt) <= 70 else prompt[:67] + '...'
            rows.append(f'- Soal {q["nomor"]} ({prompt}): {text}')
    return rows


def main():
    sets = []
    for path in sorted(glob.glob(os.path.join(ROOT, '*.json'))):
        with open(path) as f:
            sets.append((os.path.basename(path), json.load(f)))

    parts = [HEAD]
    exams = []
    for _, data in sets:
        exam = data['tryout']['exam_type']
        if data.get('media', {}).get('units') and exam not in exams and any(v.get('audio') for v in data['media']['units'].values()):
            exams.append(exam)
    for exam in exams:
        c = CASTING.get(exam, DEFAULT_CASTING)
        parts.append(f'### {exam.upper()}\n\nAksen: {c["accent"]}\n\n| Tag | Karakter | Suara Gemini dipilih |\n|---|---|---|\n')
        for tag in ['NARRATOR', 'MAN', 'WOMAN', 'MAN2']:
            parts.append(f'| {tag} | {c[tag]} | _isi_ |\n')
        parts.append('\n')

    parts.append('## 4. Daftar file\n\n| Status | File | Set | Tingkat | Bagian | Durasi |\n|---|---|---|---|---|---|\n')
    blocks = []
    missing = 0
    for name, data in sets:
        units = {u['code']: u for u in data['units']}
        for code, files in data.get('media', {}).get('units', {}).items():
            if not files.get('audio'):
                continue
            u = units.get(code, {})
            exists = os.path.isfile(os.path.join(ROOT, 'media', files['audio']))
            level = LEVELS.get(data['tryout'].get('difficulty', 'medium'), 'Medium')
            status = 'Ada' if exists else '**BELUM ADA**'
            missing += 0 if exists else 1
            parts.append(f'| {status} | `{files["audio"]}` | {data["tryout"]["title"]} | {level} | {u.get("title", code)} | '
                         + (f'{files.get("duration", "?")} detik' if exists else '-') + ' |\n')
            speakers = sorted(set(re.findall(r'^([A-Z0-9]+):', u.get('transcript', ''), re.M)))
            answers = answers_for(code, data['questions'])
            blocks.append(
                f'### `{files["audio"]}`\n\n'
                f'- Set: {data["tryout"]["title"]} (`{name}`), unit `{code}`: {u.get("title", "")}\n'
                f'- Speaker: {", ".join(speakers)} (casting {data["tryout"]["exam_type"].upper()})\n'
                f'- Tingkat: **{level}** ({TEMPO[level]})' + ('' if exists else ' · status: **BELUM ADA**') + '\n\n'
                f'```text\n{u.get("transcript", "").strip()}\n```\n\n'
                + ('**Jawaban yang harus terdengar jelas:**\n\n' + '\n'.join(answers) + '\n\n' if answers else '')
            )
    parts.append(QA)
    parts.extend(blocks)
    parts.append(TAIL)
    with open(OUT, 'w') as f:
        f.write(''.join(parts))
    print('wrote', os.path.relpath(OUT, REPO), len(blocks), 'files,', missing, 'still missing')


if __name__ == '__main__':
    main()
