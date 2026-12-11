"""Shared builder for the digital SAT tier packages (Easy, Pro; Set 1 = Medium stays in build_sat.py).

Same structure as Set 1 so scores stay comparable (SatScoringStrategy, 200-800 per section): Reading and Writing
54 items (2 modules x 27, one short text per item = one unit), Math 44 items (2 modules x 22, reference sheet in the
unit passage, ~25% student-produced responses). Linear version (module 2 does not adapt).
"""
from common import q, unit, save, balance

E = 'sat'
WIC = 'Which choice completes the text with the most logical and precise word or phrase?'
SEC = 'Which choice completes the text so that it conforms to the conventions of Standard English?'
TRANS = 'Which choice completes the text with the most logical transition?'
MAIN = 'Which choice best states the main idea of the text?'
LOGIC = 'Which choice most logically completes the text?'
SYNTH = 'Which choice most effectively uses relevant information from the notes to accomplish this goal?'

REFERENCE = """# Reference sheet

- Circle: A = πr², C = 2πr
- Rectangle: A = lw
- Triangle: A = ½bh
- Pythagorean theorem: c² = a² + b²
- Special right triangles: 30°-60°-90° sides x, x√3, 2x; 45°-45°-90° sides s, s, s√2
- Rectangular box: V = lwh
- Cylinder: V = πr²h
- Sphere: V = (4/3)πr³
- Cone: V = (1/3)πr²h
- Pyramid: V = (1/3)lwh

The number of degrees of arc in a circle is 360. The number of radians of arc in a circle is 2π. The sum of the measures in degrees of the angles of a triangle is 180.

Kalkulator boleh dipakai untuk semua soal Math (di ujian asli tersedia Desmos)."""


def notes(goal, *lines):
    """Rhetorical-synthesis text: bullet notes plus the student's goal."""
    return 'While researching a topic, a student has taken the following notes:\n\n' + '\n'.join(f'- {line}' for line in lines) + f'\n\nThe student wants to {goal}'


def build(spec):
    p = spec['prefix']
    salt = spec.get('salt', 0)
    rw, math = spec['rw'], spec['math']
    assert len(rw) == 54, (spec['code'], len(rw))
    assert len(math) == 44, (spec['code'], len(math))
    units, qs = [], []

    for i, (text, question, opts, key, why) in enumerate(rw, start=1):
        assert len(opts) == 4 and key in 'ABCD', (i, key)
        opts, key, why = balance(i + salt, opts, key, why)
        code = f'{p}-RW{i:02d}'
        module = 1 if i <= 27 else 2
        units.append(unit(code, 'reading', f'Reading and Writing · Module {module} · {i if module == 1 else i - 27}', E, passage=text))
        qs.append(q(code, 'reading', i, 'pilihan_tunggal', question, key, opts, unit=code, exam=E, source='SAT Reading and Writing', why=why))

    units += [unit(f'{p}-M1', 'math', 'Math · Module 1', E, passage=REFERENCE), unit(f'{p}-M2', 'math', 'Math · Module 2', E, passage=REFERENCE)]
    for i, (prompt, opts, key, alt, why) in enumerate(math, start=1):
        code = f'{p}-M{i:02d}'
        u = f'{p}-M1' if i <= 22 else f'{p}-M2'
        if opts is None:
            qs.append(q(code, 'math', i, 'teks_isian', prompt + '\n(Isian: tulis jawabanmu sebagai angka.)', key, alt=alt, unit=u, word_limit=1, exam=E, source='SAT Math · student-produced response', why=why))
        else:
            assert len(opts) == 4 and key in 'ABCD', (i, key)
            opts, key, why = balance(i + salt, opts, key, why)
            qs.append(q(code, 'math', i, 'pilihan_tunggal', prompt, key, opts, unit=u, exam=E, source='SAT Math', why=why))

    save(spec['file'], {
        'tryout': {'code': spec['code'], 'exam_type': E, 'difficulty': spec['difficulty'], 'title': spec['title'], 'slug': spec['slug'],
                   'description': spec['description'], 'requires_pro': spec.get('requires_pro', False),
                   'instructions': 'Versi linear (modul 2 tidak menyesuaikan tingkat). Siapkan kalkulator dan kertas coretan.', 'ordering': spec['ordering']},
        'sections': [
            {'skill': 'reading', 'duration_seconds': 64 * 60, 'question_count': 54, 'questions_per_unit': 1, 'units': [f'{p}-RW{i:02d}' for i in range(1, 55)],
             'instructions': '2 modul x 27 soal. Setiap soal punya teks pendeknya sendiri.'},
            {'skill': 'math', 'duration_seconds': 70 * 60, 'question_count': 44, 'questions_per_unit': 22, 'units': [f'{p}-M1', f'{p}-M2'],
             'instructions': '2 modul x 22 soal. Rumus ada di Reference sheet. Soal isian: tulis angka saja.'},
        ],
        'units': units, 'questions': qs, 'media': {'units': {}, 'questions': {}},
    })
