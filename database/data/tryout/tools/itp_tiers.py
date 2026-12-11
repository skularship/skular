"""Shared builder for the TOEFL ITP Level 1 tier packages (Easy, Pro; Set 1 = Medium stays in build_itp.py).

Same structure as Set 1 so the 310-677 conversion table stays valid (ToeflItpScoringStrategy counts correct answers):
Listening 50 (Part A 30 short dialogues, Part B 2 conversations x 4, Part C 3 talks x 4; questions are spoken, only the
options are printed), Structure 15 + Written Expression 25, Reading 5 passages x 10.
Listening audio is never synthesized here (common.planned_audio(), docs/listening-audio-brief.md).

Spec keys:
    part_a   [(first 'W'|'M', line 1, line 2, spoken question, options, key, why)] x 30
    long     [(title, transcript, [(spoken question, options, key, why)] x 4)] x 5 (2 conversations, then 3 talks)
    structure [(prompt, options, key, why)] x 15
    written  [(sentence with {A:..}{B:..}{C:..}{D:..}, key, why)] x 25
    reading  [(title, text, [(prompt, options, key, why)] x 10)] x 5
"""
import os, re
from common import q, unit, save, balance, planned_audio

E = 'toefl_itp'
SPOKEN = '(Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)'
PART_A_INTRO = ('NARRATOR: Part A. Directions: In Part A you will hear short conversations between two people. After each conversation, '
                'you will hear a question about the conversation. The conversations and questions will not be repeated. After you hear a '
                'question, read the four possible answers and choose the best answer.')


def Q(*a, **k):
    k.setdefault('exam', E)
    return q(*a, **k)


def build(spec):
    p, mp, salt = spec['prefix'], spec['media_prefix'], spec.get('salt', 0)
    units, qs, media = [], [], {'units': {}, 'questions': {}}

    # ---- Listening Part A
    assert len(spec['part_a']) == 30, len(spec['part_a'])
    lines = [PART_A_INTRO]
    for n, (first, l1, l2, question, opts, key, why) in enumerate(spec['part_a'], start=1):
        a, b = ('WOMAN', 'MAN') if first == 'W' else ('MAN', 'WOMAN')
        lines += [f'NARRATOR: Number {n}.', f'{a}: {l1}', f'{b}: {l2}', f'NARRATOR: {question}']
        opts, key, why = balance(n + salt, opts, key, why)
        qs.append(Q(f'{p}-L{n:02d}', 'listening', n, 'pilihan_tunggal', f'Question {n}\n{SPOKEN}', key, opts, unit=f'{p}-LA',
                    source='Part A · Short conversation', why=f'Pertanyaan di audio: "{question}" {why}'))
    scripts = [(f'{p}-LA', 'Part A · Short conversations (1-30)', '\n'.join(lines + ['NARRATOR: This is the end of Part A.']))]

    # ---- Listening Part B + C
    assert len(spec['long']) == 5
    n = 31
    for i, (title, transcript, items) in enumerate(spec['long']):
        part = 'Part B' if i < 2 else 'Part C'
        code = f'{p}-LB{i + 1}' if i < 2 else f'{p}-LC{i - 1}'
        label = f'{part} · {"Conversation" if i < 2 else "Talk"} {i + 1 if i < 2 else i - 1} ({n}-{n + 3})'
        assert len(items) == 4, (code, len(items))
        spoken = [f'NARRATOR: Question {n + j}. {question}' for j, (question, *_rest) in enumerate(items)]
        end = 'NARRATOR: This is the end of the Listening Comprehension section.' if i == 4 else ''
        scripts.append((code, f'{label} · {title}', '\n'.join([transcript.strip()] + spoken + ([end] if end else []))))
        for question, opts, key, why in items:
            opts, key, why = balance(n + salt, opts, key, why)
            qs.append(Q(f'{p}-L{n:02d}', 'listening', n, 'pilihan_tunggal', f'Question {n}\n{SPOKEN}', key, opts, unit=code,
                        source=f'{part} · Longer listening', why=f'Pertanyaan di audio: "{question}" {why}'))
            n += 1
    for i, (code, title, transcript) in enumerate(scripts, start=1):
        units.append(unit(code, 'listening', title, E, transcript=transcript))
        media['units'][code] = planned_audio(f'{mp}-listening-{i}.mp3')

    # ---- Structure and Written Expression
    units.append(unit(f'{p}-S1', 'structure', 'Structure · Petunjuk', E,
                      passage='# Structure (soal 1-15)\n\nPilih kata atau frasa yang **melengkapi kalimat** dengan benar.'))
    units.append(unit(f'{p}-S2', 'structure', 'Written Expression · Petunjuk', E,
                      passage='# Written Expression (soal 16-40)\n\nSetiap kalimat punya empat bagian bertanda **[A] [B] [C] [D]**. Pilih bagian yang **SALAH** dan harus diperbaiki agar kalimat benar.'))
    assert len(spec['structure']) == 15 and len(spec['written']) == 25
    for n, (prompt, opts, key, why) in enumerate(spec['structure'], start=1):
        assert '_____' in prompt, prompt
        opts, key, why = balance(n + salt, opts, key, why)
        qs.append(Q(f'{p}-S{n:02d}', 'structure', n, 'pilihan_tunggal', prompt, key, opts, unit=f'{p}-S1', source='Structure', why=why))
    for n, (sentence, key, why) in enumerate(spec['written'], start=16):
        parts = dict(re.findall(r'\{([A-D]):([^}]*)\}', sentence))
        assert sorted(parts) == list('ABCD'), sentence
        shown = re.sub(r'\{([A-D]):([^}]*)\}', lambda m: f'[{m.group(1)}: {m.group(2)}]', sentence)
        qs.append(Q(f'{p}-S{n:02d}', 'structure', n, 'pilihan_tunggal', shown + '\n\nBagian mana yang SALAH?', key, {k: parts[k] for k in 'ABCD'},
                    unit=f'{p}-S2', source='Written Expression', why=why))

    # ---- Reading
    assert len(spec['reading']) == 5
    n = 1
    for i, (title, text, items) in enumerate(spec['reading'], start=1):
        code = f'{p}-R{i}'
        units.append(unit(code, 'reading', f'Passage {i}', E, passage=f'# Passage {i} · {title}\n\n{text.strip()}'))
        assert len(items) == 10, (code, len(items))
        for prompt, opts, key, why in items:
            opts, key, why = balance(n + 3 + salt, opts, key, why)
            qs.append(Q(f'{p}-R{n:02d}', 'reading', n, 'pilihan_tunggal', prompt, key, opts, unit=code, source='Reading Comprehension', why=why))
            n += 1

    for skill, count in (('listening', 50), ('structure', 40), ('reading', 50)):
        assert len([x for x in qs if x['subtes'] == skill]) == count, skill

    save(spec['file'], {
        'tryout': {'code': spec['code'], 'exam_type': E, 'difficulty': spec['difficulty'], 'title': spec['title'], 'slug': spec['slug'],
                   'description': spec['description'], 'requires_pro': spec.get('requires_pro', False),
                   'instructions': 'Seperti ujian asli: di Listening pertanyaan dibacakan di audio dan audio tidak diulang. Siapkan headset.',
                   'ordering': spec['ordering']},
        'sections': [
            {'skill': 'listening', 'duration_seconds': 35 * 60, 'question_count': 50, 'questions_per_unit': 30,
             'units': [f'{p}-LA', f'{p}-LB1', f'{p}-LB2', f'{p}-LC1', f'{p}-LC2', f'{p}-LC3'],
             'instructions': 'Part A 30 percakapan pendek, Part B 2 percakapan panjang, Part C 3 talk. Pertanyaan hanya dibacakan sekali.'},
            {'skill': 'structure', 'duration_seconds': 25 * 60, 'question_count': 40, 'questions_per_unit': 25, 'units': [f'{p}-S1', f'{p}-S2'],
             'instructions': 'Soal 1-15 lengkapi kalimat, soal 16-40 temukan bagian yang salah.'},
            {'skill': 'reading', 'duration_seconds': 55 * 60, 'question_count': 50, 'questions_per_unit': 10,
             'units': [f'{p}-R{i}' for i in range(1, 6)], 'instructions': '5 teks, masing-masing 10 soal.'},
        ],
        'units': units, 'questions': qs, 'media': media,
    })
