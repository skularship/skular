"""Shared builder for the Tes Bakat Skolastik tier packages (Easy, Pro; Set 1 = Medium stays in build_tbs.py).

A spec holds the same structure as Set 1 (Verbal 30, Kuantitatif 30, Penalaran 30) so the packages feel like one
family and the score (TbsScoringStrategy, 0-100 per subtes) stays comparable; only the difficulty of the items differs.
"""
import os
from common import q, unit, save, balance
import figures

E = 'tbs'
PERBANDINGAN = ['P lebih besar dari Q', 'P lebih kecil dari Q', 'P sama dengan Q', 'Hubungan P dan Q tidak dapat ditentukan']
K_DIR = '# Petunjuk Kuantitatif\n\nPilih satu jawaban yang paling tepat. Boleh memakai kertas coretan; kalkulator tidak tersedia di seleksi asli.'
PK_DIR = K_DIR + '\n\nBandingkan P dan Q, lalu pilih:\n\n- **A** P lebih besar dari Q\n- **B** P lebih kecil dari Q\n- **C** P sama dengan Q\n- **D** hubungan P dan Q tidak dapat ditentukan'
P_DIR = '# Petunjuk Penalaran\n\nPilih satu jawaban yang paling tepat. Pada soal logika, kerjakan hanya berdasarkan pernyataan yang diberikan, bukan pengetahuan umummu.'
DRAWERS = {
    'arrow': figures.arrow, 'dots': figures.dots, 'polygon': figures.polygon, 'quadrant': figures.quadrant,
    'circle': figures.circle, 'arrow_dots': figures.arrow_dots, 'poly_fill': figures.poly_fill, 'grid': figures.grid_cells,
    'ell': lambda d, x, y, o: figures.ell(d, x, y, o[0], o[1]),
}


def build(spec):
    p = spec['prefix']            # e.g. TBE (question/unit code prefix)
    fig = spec['figure_prefix']   # e.g. tbse (media file prefix)
    units, qs, media = [], [], {'units': {}, 'questions': {}}
    salt = spec.get('salt', 0)

    def add(items, skill, unit_code, source, start, shuffle=True):
        for i, (prompt, opts, key, why) in enumerate(items):
            n = start + i
            if shuffle:
                opts, key, why = balance(n + salt, opts, key, why)
            qs.append(q(f'{p}-{skill[0].upper()}{n:02d}', skill, n, 'pilihan_tunggal', prompt, key, opts, unit=unit_code, source=source, why=why, exam=E))
        return start + len(items)

    # Verbal
    units += [unit(f'{p}-V1', 'verbal', 'Sinonim', E), unit(f'{p}-V2', 'verbal', 'Antonim', E), unit(f'{p}-V3', 'verbal', 'Analogi', E)]
    n = 1
    n = add([(f'Sinonim kata {w} adalah ...', o, k, y) for w, o, k, y in spec['sinonim']], 'verbal', f'{p}-V1', 'Sinonim', n)
    n = add([(f'Lawan kata (antonim) {w} adalah ...', o, k, y) for w, o, k, y in spec['antonim']], 'verbal', f'{p}-V2', 'Antonim', n)
    n = add([(f'Pilih pasangan kata yang hubungannya sama:\n{w}', o, k, y) for w, o, k, y in spec['analogi']], 'verbal', f'{p}-V3', 'Analogi', n)
    verbal_units = [f'{p}-V1', f'{p}-V2', f'{p}-V3']
    for i, (title, passage, items) in enumerate(spec['bacaan'], start=4):
        code = f'{p}-V{i}'
        units.append(unit(code, 'verbal', f'Bacaan {i - 3} · {title}', E, passage=passage))
        verbal_units.append(code)
        n = add(items, 'verbal', code, 'Pemahaman bacaan', n)

    # Kuantitatif
    units += [unit(f'{p}-K1', 'quantitative', 'Deret angka · Petunjuk', E, passage=K_DIR), unit(f'{p}-K2', 'quantitative', 'Aritmetika dan aljabar · Petunjuk', E, passage=K_DIR),
              unit(f'{p}-K3', 'quantitative', 'Soal cerita · Petunjuk', E, passage=K_DIR), unit(f'{p}-K4', 'quantitative', 'Perbandingan kuantitatif · Petunjuk', E, passage=PK_DIR)]
    n = 1
    n = add([(f'Bilangan berikutnya dari deret: {s}', o, k, y) for s, o, k, y in spec['deret']], 'quantitative', f'{p}-K1', 'Deret angka', n)
    n = add(spec['aritmetika'], 'quantitative', f'{p}-K2', 'Aritmetika dan aljabar', n)
    n = add(spec['cerita'], 'quantitative', f'{p}-K3', 'Soal cerita', n)
    n = add([(s, PERBANDINGAN, k, y) for s, k, y in spec['pk']], 'quantitative', f'{p}-K4', 'Perbandingan kuantitatif', n, shuffle=False)

    # Penalaran
    reasoning_units = [f'{p}-P1']
    units.append(unit(f'{p}-P1', 'reasoning', 'Penalaran logis · Petunjuk', E, passage=P_DIR))
    n = 1
    n = add(spec['logika'], 'reasoning', f'{p}-P1', 'Penalaran logis', n)
    for i, (title, passage, items) in enumerate(spec['analitis'], start=2):
        code = f'{p}-P{i}'
        units.append(unit(code, 'reasoning', f'Penalaran analitis · {title}', E, passage=passage))
        reasoning_units.append(code)
        n = add(items, 'reasoning', code, 'Penalaran analitis', n, shuffle=False)
    for i, (drawer, series, options, key, why, prompt) in enumerate(spec['figural'], start=1):
        code, name = f'{p}-F{i}', f'{fig}-fig-{i}.png'
        figures.figure(name, DRAWERS[drawer], series or [], options, odd_one_out=series is None)
        units.append(unit(code, 'reasoning', f'Penalaran figural {i}', E))
        reasoning_units.append(code)
        media['units'][code] = {'image': name}
        qs.append(q(f'{p}-R{n:02d}', 'reasoning', n, 'pilihan_tunggal', prompt, key, ['Gambar A', 'Gambar B', 'Gambar C', 'Gambar D'], unit=code, source='Penalaran figural', why=why, exam=E))
        n += 1
    code = f'{p}-P{len(spec["analitis"]) + 2}'
    units.append(unit(code, 'reasoning', 'Penalaran kritis · Petunjuk', E, passage=P_DIR))
    reasoning_units.append(code)
    n = add(spec['kritis'], 'reasoning', code, 'Penalaran kritis', n)

    for skill in ('verbal', 'quantitative', 'reasoning'):
        got = len([x for x in qs if x['subtes'] == skill])
        assert got == 30, (spec['code'], skill, got)
    for x in qs:
        assert x['kunci'] in 'ABCDE'[:len(x['pilihan'])], x['id']

    save(spec['file'], {
        'tryout': {'code': spec['code'], 'exam_type': E, 'difficulty': spec['difficulty'], 'title': spec['title'], 'slug': spec['slug'],
                   'description': spec['description'], 'requires_pro': spec.get('requires_pro', False),
                   'instructions': 'Format mengikuti pola umum seleksi beasiswa pemerintah. Format dan ambang lolos asli ditetapkan penyelenggara tiap tahun, jadi cek panduan seleksi terbaru.',
                   'ordering': spec['ordering']},
        'sections': [
            {'skill': 'verbal', 'duration_seconds': 25 * 60, 'question_count': 30, 'questions_per_unit': 8, 'units': verbal_units,
             'instructions': 'Sinonim, antonim, analogi, dan pemahaman bacaan.'},
            {'skill': 'quantitative', 'duration_seconds': 35 * 60, 'question_count': 30, 'questions_per_unit': 10, 'units': [f'{p}-K1', f'{p}-K2', f'{p}-K3', f'{p}-K4'],
             'instructions': 'Deret angka, aritmetika, soal cerita, dan perbandingan kuantitatif. Siapkan kertas coretan.'},
            {'skill': 'reasoning', 'duration_seconds': 30 * 60, 'question_count': 30, 'questions_per_unit': 10, 'units': reasoning_units,
             'instructions': 'Logika, penalaran analitis, figural (gambar), dan penalaran kritis.'},
        ],
        'units': units, 'questions': qs, 'media': media,
    })
