"""Shared builder for the IELTS Academic tier packages (Easy, Pro; Set 1 = Medium stays in build_ielts.py).

Same structure as Set 1 so the band table stays comparable: Listening 4 parts x 10, Reading 3 passages (13 + 13 + 14),
Writing 2 tasks, Speaking 3 parts. Listening audio is never synthesized here (common.planned_audio(),
docs/listening-audio-brief.md); the Part 2 plan and the Task 1 chart are drawn with Pillow.

Question tuples (first item = kind):
    ('gap', prompt, key, alt, word_limit, why)       teks_isian
    ('mc', prompt, options, key, why)                 pilihan_tunggal (options list)
    ('tf' | 'yn', statement, key, why)                TRUE/FALSE/NOT GIVEN or YES/NO/NOT GIVEN
    ('map', place, key, why)                          peta_klik on the unit's plan (letters A-H)
    ('match', prompt, key, choices_dict, why)         dropdown_pasangan
    ('heading', paragraph, key, why)                  dropdown_judul with the unit's headings
"""
import os
from common import q, unit, save, balance, planned_audio, MEDIA
from PIL import Image, ImageDraw, ImageFont

E = 'ielts'
TF = ['TRUE', 'FALSE', 'NOT GIVEN']
YN = ['YES', 'NO', 'NOT GIVEN']
FONT = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'
BOLD = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'
COLORS = [(37, 99, 160), (230, 140, 40), (60, 150, 90), (170, 70, 120)]


def _fonts(size_regular, size_bold):
    try:
        return ImageFont.truetype(FONT, size_regular), ImageFont.truetype(BOLD, size_bold)
    except OSError:
        f = ImageFont.load_default()
        return f, f


def draw_plan(path, title, landmarks, boxes):
    """Plan for map labelling: landmarks = [(text, (x0, y0, x1, y1), kind)], boxes = {letter: (x, y)}."""
    W, H = 900, 640
    im = Image.new('RGB', (W, H), (246, 241, 230))
    d = ImageDraw.Draw(im)
    s, b = _fonts(20, 26)
    d.rectangle([20, 20, W - 20, H - 20], outline=(90, 110, 90), width=4)
    d.text((40, 30), title, font=s, fill=(60, 60, 60))
    for text, (x0, y0, x1, y1), kind in landmarks:
        if kind == 'water':
            d.ellipse([x0, y0, x1, y1], fill=(170, 210, 235), outline=(70, 120, 160), width=3)
        elif kind == 'path':
            d.rectangle([x0, y0, x1, y1], fill=(225, 210, 180))
        elif kind == 'door':
            d.rectangle([x0, y0, x1, y1], fill=(120, 90, 60))
        else:
            d.rectangle([x0, y0, x1, y1], fill=(215, 225, 205), outline=(90, 110, 90), width=2)
        if text:
            tw = d.textlength(text, font=s)
            if kind == 'water':
                d.text((x0 + 40, (y0 + y1) / 2 - 11), text, font=s, fill=(40, 60, 80))
                continue
            ty = y0 - 26 if kind == 'door' else (y0 + 8 if kind == 'room' else (y0 + y1) / 2 - 11)
            d.text(((x0 + x1) / 2 - tw / 2, ty), text, font=s, fill=(40, 60, 80))
    for letter, (x, y) in boxes.items():
        d.rounded_rectangle([x, y, x + 80, y + 54], radius=10, fill=(255, 255, 255), outline=(40, 40, 40), width=3)
        d.text((x + 29, y + 12), letter, font=b, fill=(30, 30, 30))
    d.text((W - 90, H - 60), 'N ↑', font=b, fill=(30, 30, 30))
    im.save(path)


def draw_chart(path, title, labels, series, kind='bar', unit_max=100, step=20):
    """Bar or line chart for Writing Task 1: series = {name: [values per label]}."""
    W, H = 960, 600
    im = Image.new('RGB', (W, H), (255, 255, 255))
    d = ImageDraw.Draw(im)
    f, b = _fonts(18, 20)
    d.text((80, 20), title, font=b, fill=(20, 20, 20))
    x0, y0, x1, y1 = 90, 80, 900, 520
    for v in range(0, unit_max + 1, step):
        y = y1 - (y1 - y0) * v / unit_max
        d.line([x0, y, x1, y], fill=(225, 225, 225))
        d.text((40, y - 10), str(v), font=f, fill=(80, 80, 80))
    d.line([x0, y0, x0, y1], fill=(0, 0, 0), width=2)
    d.line([x0, y1, x1, y1], fill=(0, 0, 0), width=2)
    gw = (x1 - x0) / len(labels)
    names = list(series)
    for gi, label in enumerate(labels):
        d.text((x0 + gi * gw + gw / 2 - d.textlength(label, font=f) / 2, y1 + 10), label, font=f, fill=(20, 20, 20))
    if kind == 'bar':
        bw = min(42, (gw - 30) / len(names))
        for gi in range(len(labels)):
            for si, name in enumerate(names):
                v = series[name][gi]
                bx = x0 + gi * gw + (gw - bw * len(names)) / 2 + si * bw
                by = y1 - (y1 - y0) * v / unit_max
                d.rectangle([bx, by, bx + bw - 6, y1], fill=COLORS[si])
                d.text((bx, by - 22), str(v), font=f, fill=(40, 40, 40))
    else:
        for si, name in enumerate(names):
            pts = [(x0 + gi * gw + gw / 2, y1 - (y1 - y0) * v / unit_max) for gi, v in enumerate(series[name])]
            d.line(pts, fill=COLORS[si], width=4)
            for (px, py), v in zip(pts, series[name]):
                d.ellipse([px - 6, py - 6, px + 6, py + 6], fill=COLORS[si])
                d.text((px + 8, py - 24), str(v), font=f, fill=(40, 40, 40))
    for si, name in enumerate(names):
        d.rectangle([120 + si * 230, 560, 140 + si * 230, 580], fill=COLORS[si])
        d.text((150 + si * 230, 558), name, font=f, fill=(20, 20, 20))
    im.save(path)


def build(spec):
    p, mp = spec['prefix'], spec['media_prefix']
    salt = spec.get('salt', 0)
    units, qs, media = [], [], {'units': {}, 'questions': {}}
    os.makedirs(MEDIA, exist_ok=True)
    counter = {'mc': 0}

    def add(code, skill, number, item, unit_code, headings=None):
        kind = item[0]
        if kind == 'gap':
            _, prompt, key, alt, limit, why = item
            qs.append(q(code, skill, number, 'teks_isian', prompt, key, alt=alt, unit=unit_code, word_limit=limit, source='Completion', why=why))
        elif kind == 'mc':
            _, prompt, opts, key, why = item
            counter['mc'] += 1
            opts, key, why = balance(counter['mc'] + salt, opts, key, why)
            qs.append(q(code, skill, number, 'pilihan_tunggal', prompt, key, opts, unit=unit_code, source='Multiple choice', why=why))
        elif kind in ('tf', 'yn'):
            _, stmt, key, why = item
            labels = TF if kind == 'tf' else YN
            qs.append(q(code, skill, number, 'pilihan_tunggal', stmt, 'ABC'[labels.index(key)], labels, unit=unit_code,
                        source='True / False / Not Given' if kind == 'tf' else 'Yes / No / Not Given (pendapat penulis)', why=why))
        elif kind == 'map':
            _, place, key, why = item
            qs.append(q(code, skill, number, 'peta_klik', f'Label the plan: {place}', key, {k: f'Area {k}' for k in 'ABCDEFGH'}, unit=unit_code, source='Map labelling', why=why))
        elif kind == 'match':
            _, prompt, key, choices, why = item
            assert key in choices, (code, key)
            qs.append(q(code, skill, number, 'dropdown_pasangan', prompt, key, choices, unit=unit_code, source='Matching', why=why))
        elif kind == 'heading':
            _, para, key, why = item
            qs.append(q(code, skill, number, 'dropdown_judul', f'Choose the correct heading for paragraph {para}.', key, headings, unit=unit_code, source='Matching headings', why=why))
        else:
            raise ValueError(kind)

    # ---- Listening
    n = 0
    for i, part in enumerate(spec['listening'], start=1):
        code = f'{p}-L{i}'
        units.append(unit(code, 'listening', part['title'], E, transcript=part['transcript'], context=part['context']))
        media['units'][code] = planned_audio(f'{mp}-listening-{i}.mp3')
        if part.get('plan'):
            image = f'{mp}-map.png'
            draw_plan(os.path.join(MEDIA, image), *part['plan'])
            media['units'][code]['image'] = image
        assert len(part['questions']) == 10, (code, len(part['questions']))
        for item in part['questions']:
            n += 1
            add(f'{p}-L{n:02d}', 'listening', n, item, code)

    # ---- Reading
    n = 0
    for i, (passage, count) in enumerate(zip(spec['reading'], (13, 13, 14)), start=1):
        code = f'{p}-R{i}'
        units.append(unit(code, 'reading', passage['title'], E, passage=passage['text']))
        assert len(passage['questions']) == count, (code, len(passage['questions']))
        for item in passage['questions']:
            n += 1
            add(f'{p}-R{n:02d}', 'reading', n, item, code, passage.get('headings'))

    # ---- Writing
    w1, w2 = spec['writing']
    chart = f'{mp}-task1-chart.png'
    draw_chart(os.path.join(MEDIA, chart), *w1['chart'])
    units.append(unit(f'{p}-W', 'writing', 'Writing', E))
    qs += [
        q(f'{p}-W1', 'writing', 1, 'teks_panjang', w1['prompt'], unit=f'{p}-W', part=1, minimal_kata=150, rubrik='writing_v1', prompt_table=w1['table'], kerangka=w1['frame'], why=w1['why']),
        q(f'{p}-W2', 'writing', 2, 'teks_panjang', w2['prompt'], unit=f'{p}-W', part=2, minimal_kata=250, rubrik='writing_v1', kerangka=w2['frame'], why=w2['why']),
    ]
    media['questions'][f'{p}-W1'] = {'image': chart}

    # ---- Speaking
    s1, s2, s3 = spec['speaking']
    units.append(unit(f'{p}-S', 'speaking', 'Speaking', E))
    qs += [
        q(f'{p}-S1', 'speaking', 1, 'rekam_audio', s1['prompt'], unit=f'{p}-S', part=1, rubrik='speaking_v1', daftar_pertanyaan=s1['questions'], waktu_bicara=240, why=s1['why']),
        q(f'{p}-S2', 'speaking', 2, 'rekam_audio', s2['prompt'], unit=f'{p}-S', part=2, rubrik='speaking_v1', daftar_pertanyaan=s2['questions'], waktu_persiapan=60, waktu_bicara=120, why=s2['why']),
        q(f'{p}-S3', 'speaking', 3, 'rekam_audio', s3['prompt'], unit=f'{p}-S', part=3, rubrik='speaking_v1', daftar_pertanyaan=s3['questions'], waktu_bicara=300, why=s3['why']),
    ]

    save(spec['file'], {
        'tryout': {'code': spec['code'], 'exam_type': E, 'difficulty': spec['difficulty'], 'title': spec['title'], 'slug': spec['slug'],
                   'description': spec['description'], 'requires_pro': spec.get('requires_pro', False),
                   'instructions': 'Kerjakan seperti ujian asli: siapkan headset, cari tempat tenang, dan jangan buka kamus.', 'ordering': spec['ordering']},
        'sections': [
            {'skill': 'listening', 'duration_seconds': 30 * 60, 'transfer_seconds': 0, 'question_count': 40, 'questions_per_unit': 10, 'units': [f'{p}-L{i}' for i in range(1, 5)],
             'instructions': '4 part, masing-masing 10 soal. Baca soal sebelum audio diputar. Perhatikan batas kata.'},
            {'skill': 'reading', 'duration_seconds': 60 * 60, 'question_count': 40, 'questions_per_unit': 14, 'units': [f'{p}-R{i}' for i in range(1, 4)],
             'instructions': '3 teks, 40 soal. Alokasikan sekitar 20 menit per teks.'},
            {'skill': 'writing', 'duration_seconds': 60 * 60, 'question_count': 2, 'units': [f'{p}-W'], 'instructions': 'Task 1 minimal 150 kata (20 menit), Task 2 minimal 250 kata (40 menit).'},
            {'skill': 'speaking', 'duration_seconds': 14 * 60, 'question_count': 3, 'units': [f'{p}-S'], 'instructions': 'Part 1 tanya jawab, Part 2 kartu topik, Part 3 diskusi.'},
        ],
        'units': units, 'questions': qs, 'media': media,
    })
