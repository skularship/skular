"""Shared builder for the TOEFL iBT (format 2026) tier packages (Easy, Pro; Set 1 = Medium stays in build_toefl.py).

Same structure as Set 1 so the 1-6 band stays comparable (ToeflScoringStrategy): Reading 26 (Complete the Words 10,
2 Daily Life texts x 3, Academic Passage 5, Build a Sentence 5), Listening 16 (Choose a Response 5, Conversation 4,
Announcement 3, Academic Talk 4), Writing 2, Speaking 2. Listening audio is never synthesized here: see
common.planned_audio() and docs/listening-audio-brief.md.
"""
from common import q, unit, save, balance, planned_audio

E = 'toefl'


def build(spec):
    p, f = spec['prefix'], spec['media_prefix']
    salt = spec.get('salt', 0)
    units, qs, media = [], [], {'units': {}, 'questions': {}}
    counter = {'mc': 0}

    def mc(code, skill, number, prompt, opts, key, why, unit_code, source):
        counter['mc'] += 1
        opts, key, why = balance(counter['mc'] + salt, opts, key, why)
        qs.append(q(code, skill, number, 'pilihan_tunggal', prompt, key, opts, unit=unit_code, exam=E, source=source, why=why))

    # ---- Reading
    units += [
        unit(f'{p}-R1', 'reading', 'Complete the Words', E, passage=spec['cw_passage'], context='Lengkapi huruf yang hilang. Tulis kata lengkapnya.'),
        unit(f'{p}-R2', 'reading', spec['dl1_title'], E, passage=spec['dl1']),
        unit(f'{p}-R3', 'reading', spec['dl2_title'], E, passage=spec['dl2']),
        unit(f'{p}-R4', 'reading', 'Read an Academic Passage', E, passage=spec['ap']),
        unit(f'{p}-R5', 'reading', 'Build a Sentence', E, passage='# Build a Sentence\n\nPilih urutan kata yang membentuk kalimat bahasa Inggris yang benar dan menjawab percakapan.'),
    ]
    words = spec['cw_words']
    assert len(words) == 10
    for n, (frag, key, why) in enumerate(words, start=1):
        assert key.startswith(frag.rstrip('_')) and len(key) == len(frag), (frag, key)
        qs.append(q(f'{p}-R{n:02d}', 'reading', n, 'teks_isian', f'Complete the word ({n}): {frag}', key, unit=f'{p}-R1', word_limit=1, exam=E,
                    source='Complete the Words', why=why + ' Tip: jumlah garis bawah = jumlah huruf yang hilang.'))
        assert f'({n})' in spec['cw_passage'], n
    reading_mc = [(f'{p}-R2', 'Daily Life', item) for item in spec['dl1_q']] + [(f'{p}-R3', 'Daily Life', item) for item in spec['dl2_q']] \
        + [(f'{p}-R4', 'Academic Passage', item) for item in spec['ap_q']]
    assert len(reading_mc) == 11
    for n, (u, source, (prompt, opts, key, why)) in enumerate(reading_mc, start=11):
        mc(f'{p}-R{n:02d}', 'reading', n, prompt, opts, key, why, u, source)
    assert len(spec['build']) == 5
    for n, (ctx, opts, key, why) in enumerate(spec['build'], start=22):
        mc(f'{p}-R{n:02d}', 'reading', n, ctx, opts, key, why, f'{p}-R5', 'Build a Sentence')

    # ---- Listening
    titles = ['Listen and Choose a Response', 'Listen to a Conversation', 'Listen to an Announcement', 'Listen to an Academic Talk']
    for i, (tr, title) in enumerate(zip(spec['transcripts'], titles), start=1):
        code = f'{p}-L{i}'
        units.append(unit(code, 'listening', title, E, transcript=tr))
        media['units'][code] = planned_audio(f'{f}-listening-{i}.mp3')
    groups = [('Choose a Response', spec['lc_q']), ('Conversation', spec['conv_q']), ('Announcement', spec['ann_q']), ('Academic Talk', spec['talk_q'])]
    assert [len(g[1]) for g in groups] == [5, 4, 3, 4]
    n = 0
    for gi, (source, items) in enumerate(groups, start=1):
        for prompt, opts, key, why in items:
            n += 1
            mc(f'{p}-L{n:02d}', 'listening', n, prompt or f'Number {n}: Choose the best response.', opts, key, why, f'{p}-L{gi}', source)

    # ---- Writing + Speaking
    units.append(unit(f'{p}-W', 'writing', 'Writing', E))
    (email, email_frame, email_why), (disc, disc_frame, disc_why) = spec['writing']
    qs += [
        q(f'{p}-W1', 'writing', 1, 'teks_panjang', email, unit=f'{p}-W', part=1, exam=E, minimal_kata=spec.get('email_min', 80), rubrik='writing_v1', kerangka=email_frame, why=email_why),
        q(f'{p}-W2', 'writing', 2, 'teks_panjang', disc, unit=f'{p}-W', part=2, exam=E, minimal_kata=100, rubrik='writing_v1', kerangka=disc_frame, why=disc_why),
    ]
    units.append(unit(f'{p}-S', 'speaking', 'Speaking', E))
    repeat, interview = spec['speaking']
    qs += [
        q(f'{p}-S1', 'speaking', 1, 'rekam_audio', 'Listen and Repeat · Ucapkan ulang setiap kalimat dengan jelas, satu per satu.', unit=f'{p}-S', part=1, exam=E, rubrik='speaking_v1',
          daftar_pertanyaan=repeat, waktu_bicara=90, why='Bagian ini menilai pelafalan dan ketepatan. Ucapkan setiap kata, jangan menambah atau menghilangkan kata, dan jaga intonasi alami.'),
        q(f'{p}-S2', 'speaking', 2, 'rekam_audio', 'Take an Interview · Jawab setiap pertanyaan sekitar 45 detik.', unit=f'{p}-S', part=2, exam=E, rubrik='speaking_v1',
          daftar_pertanyaan=interview, waktu_bicara=200, why=spec['interview_why']),
    ]
    assert len([x for x in qs if x['subtes'] == 'reading']) == 26 and len([x for x in qs if x['subtes'] == 'listening']) == 16

    save(spec['file'], {
        'tryout': {'code': spec['code'], 'exam_type': E, 'difficulty': spec['difficulty'], 'title': spec['title'], 'slug': spec['slug'],
                   'description': spec['description'], 'requires_pro': spec.get('requires_pro', False),
                   'instructions': 'Format mengikuti TOEFL iBT sejak Januari 2026. Siapkan headset dan mikrofon.', 'ordering': spec['ordering']},
        'sections': [
            {'skill': 'reading', 'duration_seconds': 30 * 60, 'question_count': 26, 'questions_per_unit': 10, 'units': [f'{p}-R{i}' for i in range(1, 6)],
             'instructions': 'Complete the Words, Read in Daily Life, Read an Academic Passage, lalu Build a Sentence.'},
            {'skill': 'listening', 'duration_seconds': 25 * 60, 'question_count': 16, 'questions_per_unit': 7, 'units': [f'{p}-L{i}' for i in range(1, 5)],
             'instructions': 'Choose a Response, Conversation, Announcement, Academic Talk.'},
            {'skill': 'writing', 'duration_seconds': 23 * 60, 'question_count': 2, 'units': [f'{p}-W'], 'instructions': 'Write an Email (7 menit) dan Academic Discussion (10 menit, min. 100 kata).'},
            {'skill': 'speaking', 'duration_seconds': 8 * 60, 'question_count': 2, 'units': [f'{p}-S'], 'instructions': 'Listen and Repeat, lalu Take an Interview.'},
        ],
        'units': units, 'questions': qs, 'media': media,
    })
