"""TOEFL iBT Set 1, format since January 2026 (original content by the Skular team).

Engine adjustments (see docs/analisa-tes-beasiswa.md): Build a Sentence is a multiple choice word-order item at the end
of Reading, Listen and Repeat shows written sentences to say aloud.
"""
import sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import q, unit, audio, save

E = 'toefl'
units, qs, media = [], [], {'units': {}, 'questions': {}}


def Q(*a, **k):
    k.setdefault('exam', E)
    return q(*a, **k)


# ---------------------------------------------------------------- READING
CW = """# Complete the Words

Honeybees pla(1)__ an important role in farming. Around one third of the food we eat dep(2)____ on pollination by insects, and bees are the most effe(3)_____ pollinators. When a bee vis(4)___ a flower to collect nectar, pollen sticks to its body and is carr(5)___ to the next flower. In rec(6)___ years, however, bee numbers have fallen in many countries. Scientists bel(7)____ that several factors are responsible, including disease, the loss of wild flowers, and the use of certain pest(8)______. Some farmers now plant strips of flowers between their fields to give bees more fo(9)__. Early results sugg(10)___ that this simple step can help bee populations recover."""
DL1 = """# Read in Daily Life · Email

**From:** Campus Housing Office
**To:** All residents of Maple Hall
**Subject:** Water shut-off on Thursday

Dear residents,

Please note that the water supply in Maple Hall will be turned off on **Thursday from 9 a.m. to 1 p.m.** while engineers replace an old pipe on the ground floor.

During this time, showers and kitchens in Maple Hall will not be available. You are welcome to use the showers in the Sports Centre, which will open one hour earlier than usual, at 6 a.m., on Thursday.

If the work finishes early, we will send a text message. Residents with medical needs who require water during these hours should contact the office **by Tuesday** so that we can make special arrangements.

Thank you for your patience,
Campus Housing Office"""
DL2 = """# Read in Daily Life · Notice

**CITY LIBRARY · SUMMER READING CHALLENGE**

Read 6 books between **1 July and 31 August** and receive a free tote bag and a certificate.

- Open to all ages. Children under 12 need a parent to sign them up.
- Audiobooks count. Comics and magazines do not.
- Record each book in your reading card or in the library app.
- Bring your completed card to the front desk by **5 September**.

Finish 12 books and your name will be entered in a prize draw for a tablet."""
AP = """# Read an Academic Passage · Urban heat islands

Cities are often several degrees warmer than the surrounding countryside, a pattern known as the urban heat island effect. The main cause is the materials that cities are built from. Asphalt, concrete and brick absorb heat during the day and release it slowly at night, so city temperatures remain high long after sunset. In addition, cities have fewer trees and less soil, which means less water evaporates to cool the air. Heat from cars, air conditioners and factories adds further warmth.

The effect is not only uncomfortable. During heat waves, higher night-time temperatures prevent the body from recovering, which increases the risk of illness, especially for older people. Warmer cities also use more electricity for cooling, which can raise both costs and emissions.

Several solutions have been tested. Painting roofs white reflects sunlight and can lower roof temperatures dramatically. Planting trees provides shade and cools the air through evaporation, although trees take years to grow. Some cities have also replaced dark car parks with lighter, permeable surfaces that allow rainwater to soak into the ground. Researchers argue that the most effective plans combine several of these measures rather than relying on just one."""

units += [
    unit('TF1-R1', 'reading', 'Complete the Words', E, passage=CW, context='Lengkapi huruf yang hilang. Tulis kata lengkapnya.'),
    unit('TF1-R2', 'reading', 'Read in Daily Life · Email', E, passage=DL1),
    unit('TF1-R3', 'reading', 'Read in Daily Life · Notice', E, passage=DL2),
    unit('TF1-R4', 'reading', 'Read an Academic Passage', E, passage=AP),
    unit('TF1-R5', 'reading', 'Build a Sentence', E, passage='# Build a Sentence\n\nPilih urutan kata yang membentuk kalimat bahasa Inggris yang benar dan menjawab percakapan.'),
]
R = 'reading'
for n, (frag, key, alt, why) in enumerate([
    ('pla__', 'play', [], '"play an important role" adalah kolokasi tetap: memainkan peran penting.'),
    ('dep____', 'depends', [], 'Subjek "one third of the food" tunggal, jadi kata kerja memakai -s: depends on.'),
    ('effe_____', 'effective', [], 'Setelah "the most" butuh kata sifat: the most effective (paling efektif).'),
    ('vis___', 'visits', [], 'Subjek "a bee" tunggal, present tense: visits.'),
    ('carr___', 'carried', [], 'Pola pasif "is + V3": is carried (dibawa).'),
    ('rec___', 'recent', [], '"In recent years" = beberapa tahun terakhir.'),
    ('bel____', 'believe', [], 'Subjek jamak "Scientists": believe (tanpa -s).'),
    ('pest______', 'pesticides', [], 'Daftar penyebab: disease, loss of flowers, use of certain pesticides (jamak karena "certain").'),
    ('fo__', 'food', [], '"give bees more food": makanan untuk lebah. Hitung huruf yang hilang: 2 huruf.'),
    ('sugg___', 'suggest', [], 'Subjek jamak "Early results": suggest.'),
], start=1):
    qs.append(Q(f'TF1-R{n:02d}', R, n, 'teks_isian', f'Complete the word ({n}): {frag}', key, alt=alt, unit='TF1-R1', word_limit=1, source='Complete the Words', why=why + ' Tip: jumlah garis bawah = jumlah huruf yang hilang.'))
qs += [
    Q('TF1-R11', R, 11, 'pilihan_tunggal', 'What is the main purpose of the email?', 'B', ['To announce new showers in the Sports Centre', 'To inform residents about a temporary water shut-off', 'To ask residents to report broken pipes', 'To change the opening hours of the housing office'], unit='TF1-R2', source='Daily Life',
      why='Subjek email "Water shut-off on Thursday" dan isinya menjelaskan air dimatikan sementara. Shower Sports Centre hanya solusi pendukung.'),
    Q('TF1-R12', R, 12, 'pilihan_tunggal', 'What time will the Sports Centre open on Thursday?', 'A', ['6 a.m.', '7 a.m.', '9 a.m.', '1 p.m.'], unit='TF1-R2', source='Daily Life',
      why='"will open one hour earlier than usual, at 6 a.m." 9-1 adalah jam air mati.'),
    Q('TF1-R13', R, 13, 'pilihan_tunggal', 'What should residents with medical needs do?', 'D', ['Move to another building', 'Wait for a text message', 'Use the Sports Centre', 'Contact the office by Tuesday'], unit='TF1-R2', source='Daily Life',
      why='"should contact the office by Tuesday so that we can make special arrangements."'),
    Q('TF1-R14', R, 14, 'pilihan_tunggal', 'Which of the following counts toward the challenge?', 'C', ['A comic book', 'A magazine', 'An audiobook', 'A newspaper'], unit='TF1-R3', source='Daily Life',
      why='"Audiobooks count. Comics and magazines do not." Koran tidak disebut.'),
    Q('TF1-R15', R, 15, 'pilihan_tunggal', 'What do participants receive for reading 12 books?', 'B', ['A free tablet', 'An entry into a prize draw', 'Two tote bags', 'A second certificate'], unit='TF1-R3', source='Daily Life',
      why='12 buku = "entered in a prize draw for a tablet". Tablet tidak dijamin, hanya ikut undian.'),
    Q('TF1-R16', R, 16, 'pilihan_tunggal', 'What is the deadline to return a completed card?', 'D', ['1 July', '31 August', '1 September', '5 September'], unit='TF1-R3', source='Daily Life',
      why='"Bring your completed card ... by 5 September." 31 Agustus adalah batas membaca, bukan batas mengumpulkan.'),
    Q('TF1-R17', R, 17, 'pilihan_tunggal', 'According to the passage, what is the main cause of the urban heat island effect?', 'A', ['The materials used to build cities', 'Heat from cars', 'A lack of rain in cities', 'Air pollution from factories'], unit='TF1-R4', source='Academic Passage',
      why='Kalimat ke-2 paragraf 1: "The main cause is the materials that cities are built from." Mobil dan pabrik hanya "adds further warmth".'),
    Q('TF1-R18', R, 18, 'pilihan_tunggal', 'Why do city temperatures stay high at night?', 'C', ['Air conditioners are switched off', 'There are more clouds over cities', 'Buildings and roads release heat slowly', 'Trees release warm air'], unit='TF1-R4', source='Academic Passage',
      why='"absorb heat during the day and release it slowly at night".'),
    Q('TF1-R19', R, 19, 'pilihan_tunggal', 'The word "dramatically" in paragraph 3 is closest in meaning to', 'B', ['slowly', 'greatly', 'slightly', 'safely'], unit='TF1-R4', source='Vocabulary',
      why='"lower roof temperatures dramatically" = menurunkan suhu sangat besar. Sinonim terdekat: greatly.'),
    Q('TF1-R20', R, 20, 'pilihan_tunggal', 'What disadvantage of planting trees is mentioned?', 'D', ['They need too much water', 'They block sunlight from solar panels', 'They increase electricity use', 'They take years to grow'], unit='TF1-R4', source='Academic Passage',
      why='"although trees take years to grow". Kata "although" menandai kelemahan.'),
    Q('TF1-R21', R, 21, 'pilihan_tunggal', 'What do researchers recommend?', 'A', ['Combining several measures', 'Painting all roofs white', 'Removing all car parks', 'Planting trees only'], unit='TF1-R4', source='Academic Passage',
      why='"the most effective plans combine several of these measures rather than relying on just one."'),
]
for n, (ctx, opts, key, why) in enumerate([
    ('A: Did you finish the report?\nB: ________ (yes / I / it / last / finished / night)', ['Yes, I finished it last night.', 'Yes, I it finished last night.', 'Yes, last night I it finished.', 'Yes, finished I it last night.'], 'A',
     'Urutan dasar bahasa Inggris: Subjek (I) + Kata kerja (finished) + Objek (it) + Keterangan waktu (last night).'),
    ('A: Where is the meeting?\nB: ________ (do / know / you / where / it / is)?', ['Do you know where is it?', 'Do you know where it is?', 'Where do you know it is?', 'Do you where know it is?'], 'B',
     'Pertanyaan tidak langsung (embedded question) memakai urutan pernyataan: where it is, bukan where is it.'),
    ('A: Why were you late?\nB: ________ (the bus / because / had / I / missed)', ['Because I had missed the bus.', 'Because had I missed the bus.', 'Because I missed had the bus.', 'Because the bus I had missed.'], 'A',
     'Past perfect: had + V3 (had missed), subjek di depan kata kerja bantu.'),
    ('A: What did the professor say?\nB: ________ (she / us / to / asked / submit / early)', ['She asked us submit to early.', 'She asked to us submit early.', 'She asked us to submit early.', 'She us asked to submit early.'], 'C',
     'Pola ask + objek + to + kata kerja: asked us to submit.'),
    ('A: Is the library open?\nB: ________ (been / it / since / has / closed / Monday)', ['It has been closed since Monday.', 'It has closed been since Monday.', 'It been has closed since Monday.', 'Since Monday it closed has been.'], 'A',
     'Present perfect pasif: has been + V3. "Since Monday" di akhir sebagai keterangan waktu.'),
], start=22):
    qs.append(Q(f'TF1-R{n:02d}', R, n, 'pilihan_tunggal', ctx, key, opts, unit='TF1-R5', source='Build a Sentence', why=why))

# ---------------------------------------------------------------- LISTENING
LC = """NARRATOR: Listen and Choose a Response. You will hear a short question or statement. Choose the best response. Number 1.
WOMAN: Excuse me, do you know when the next train to the airport leaves?
NARRATOR: Number 2.
MAN: I can't believe the exam was moved to Friday.
NARRATOR: Number 3.
WOMAN: Would you mind if I borrowed your notes from Tuesday?
NARRATOR: Number 4.
MAN: The printer on this floor is out of paper again.
NARRATOR: Number 5.
WOMAN: How long have you been working at the lab?"""
CONV = """NARRATOR: Listen to a conversation between a student and a university advisor.
MAN: Hi, I wanted to ask about changing my major. I'm in biology, but I've been really enjoying my statistics class.
WOMAN: That's not unusual. Have you thought about keeping biology and adding a minor in statistics instead?
MAN: I didn't know that was possible.
WOMAN: It is. A minor needs six courses, and the statistics class you're taking now already counts as one of them.
MAN: That sounds better than starting a new major. I'd still graduate on time?
WOMAN: Most likely, yes. If you changed majors completely, you'd probably need an extra semester.
MAN: Then the minor makes more sense. What do I need to do?
WOMAN: Fill out the minor declaration form online, and ask your statistics professor to sign it. The deadline is the end of this month.
MAN: Great, I'll talk to her after class tomorrow."""
ANN = """NARRATOR: Listen to an announcement on a university campus.
WOMAN: Good morning, students. This is a reminder that the main library will be closed this Saturday for electrical repairs. The science library will stay open with extended hours, from eight in the morning until midnight. Books that are due on Saturday can be returned on Monday without a late fee. Also, the online catalogue will be unavailable for about two hours on Saturday morning. We apologise for the inconvenience."""
TALK = """NARRATOR: Listen to part of a talk in an animal behaviour class.
MAN: Today I want to talk about how some birds remember where they hide food. Take the Clark's nutcracker, a bird that lives in the mountains of North America. In autumn, a single nutcracker can hide more than thirty thousand pine seeds in thousands of different places.
MAN: Months later, in winter, it finds a large proportion of them, even under snow. So how does it do it? Researchers found that the birds don't rely on the smell of the seeds. Instead, they remember landmarks, such as rocks and trees, around each hiding place.
MAN: In one experiment, scientists moved the landmarks slightly. The birds then searched in the wrong place, but they missed by the same distance that the landmarks had been moved. This showed that they were using the landmarks as a kind of map.
MAN: Interestingly, the part of the brain linked to spatial memory, the hippocampus, is larger in nutcrackers than in related birds that do not store food. So their environment may have shaped their brains."""
for i, (tr, title) in enumerate([(LC, 'Listen and Choose a Response'), (CONV, 'Listen to a Conversation'), (ANN, 'Listen to an Announcement'), (TALK, 'Listen to an Academic Talk')], start=1):
    code = f'TF1-L{i}'
    units.append(unit(code, 'listening', title, E, transcript=tr))
    media['units'][code] = {'audio': f'toefl1-listening-{i}.mp3', 'duration': audio(tr, f'toefl1-listening-{i}.mp3')}
L = 'listening'
for n, (opts, key, why) in enumerate([
    (['At gate four.', 'In about ten minutes.', 'Yes, I took it yesterday.', 'It costs twelve dollars.'], 'B', 'Pertanyaan "when ... leaves" menanyakan waktu. Jawaban yang cocok: "In about ten minutes."'),
    (['Yes, it was on Friday.', 'I can\'t find it either.', 'At least we have more time to study.', 'He believes it too.'], 'C', 'Ini pernyataan kaget. Respons wajar: melihat sisi positifnya, "At least we have more time to study."'),
    (['Sure, here you go.', 'No, I borrowed them.', 'Tuesday is fine for me.', 'I don\'t mind the noise.'], 'A', '"Would you mind if I borrowed..." adalah permintaan izin. "Sure, here you go" = mengizinkan.'),
    (['I\'ll print it tomorrow.', 'I\'ll get some from the office.', 'It\'s on the second floor.', 'No, I don\'t need paper.'], 'B', 'Keluhan kertas habis; respons membantu: "I\'ll get some from the office."'),
    (['Since last March.', 'About two hours a day.', 'Yes, I like it a lot.', 'In the science building.'], 'A', '"How long have you been ..." menanyakan durasi sejak kapan: "Since last March." B adalah durasi per hari, bukan lamanya bekerja.'),
], start=1):
    qs.append(Q(f'TF1-L{n:02d}', L, n, 'pilihan_tunggal', f'Number {n}: Choose the best response.', key, opts, unit='TF1-L1', source='Choose a Response', why=why))
qs += [
    Q('TF1-L06', L, 6, 'pilihan_tunggal', 'Why does the student visit the advisor?', 'C', ['To complain about his statistics class', 'To ask about graduating early', 'To ask about changing his major', 'To get a form signed'], unit='TF1-L2', source='Conversation', why='Kalimat pembuka mahasiswa: "I wanted to ask about changing my major."'),
    Q('TF1-L07', L, 7, 'pilihan_tunggal', 'What does the advisor suggest?', 'A', ['Adding a minor in statistics', 'Taking an extra semester', 'Dropping biology', 'Talking to another advisor'], unit='TF1-L2', source='Conversation', why='"Have you thought about keeping biology and adding a minor in statistics instead?"'),
    Q('TF1-L08', L, 8, 'pilihan_tunggal', 'How many more courses does the student need for the minor after his current class?', 'B', ['Four', 'Five', 'Six', 'Seven'], unit='TF1-L2', source='Conversation', why='Minor butuh 6 mata kuliah dan kelas statistik sekarang sudah dihitung 1, jadi sisa 5. Soal hitung sederhana seperti ini sering muncul.'),
    Q('TF1-L09', L, 9, 'pilihan_tunggal', 'What will the student probably do next?', 'D', ['Change his major online', 'Meet the advisor again', 'Wait until next month', 'Speak to his statistics professor'], unit='TF1-L2', source='Conversation', why='"I\'ll talk to her after class tomorrow" (her = profesor statistik yang harus tanda tangan).'),
    Q('TF1-L10', L, 10, 'pilihan_tunggal', 'Why will the main library be closed?', 'B', ['For a holiday', 'For electrical repairs', 'For a staff meeting', 'Because of a power cut'], unit='TF1-L3', source='Announcement', why='"closed this Saturday for electrical repairs".'),
    Q('TF1-L11', L, 11, 'pilihan_tunggal', 'What is said about books due on Saturday?', 'A', ['They can be returned on Monday with no fee.', 'They must be returned on Friday.', 'They can be renewed online.', 'They should go to the science library.'], unit='TF1-L3', source='Announcement', why='"can be returned on Monday without a late fee." Katalog online justru mati sebentar, jadi C salah.'),
    Q('TF1-L12', L, 12, 'pilihan_tunggal', 'Until what time will the science library be open?', 'D', ['6 p.m.', '8 p.m.', '10 p.m.', 'Midnight'], unit='TF1-L3', source='Announcement', why='"from eight in the morning until midnight". 8 adalah jam buka, pengecoh.'),
    Q('TF1-L13', L, 13, 'pilihan_tunggal', 'What is the talk mainly about?', 'C', ['How birds find mates', 'Why nutcrackers live in mountains', 'How a bird remembers where it hides food', 'How seeds survive under snow'], unit='TF1-L4', source='Academic Talk', why='"Today I want to talk about how some birds remember where they hide food."'),
    Q('TF1-L14', L, 14, 'pilihan_tunggal', 'How do nutcrackers find their hidden seeds?', 'A', ['By remembering nearby landmarks', 'By the smell of the seeds', 'By following other birds', 'By hiding seeds in one place'], unit='TF1-L4', source='Academic Talk', why='"the birds don\'t rely on the smell ... they remember landmarks, such as rocks and trees".'),
    Q('TF1-L15', L, 15, 'pilihan_tunggal', 'What did the experiment with moved landmarks show?', 'B', ['The birds forgot all their hiding places.', 'The birds used landmarks like a map.', 'The birds preferred rocks to trees.', 'The birds searched using smell.'], unit='TF1-L4', source='Academic Talk', why='Burung salah tempat persis sejauh landmark dipindah: "they were using the landmarks as a kind of map."'),
    Q('TF1-L16', L, 16, 'pilihan_tunggal', 'What does the professor imply about the hippocampus?', 'D', ['It is smaller in food-storing birds.', 'It controls the sense of smell.', 'It is the same size in all birds.', 'It may have grown larger because of the birds\' lifestyle.'], unit='TF1-L4', source='Academic Talk (inference)', why='"their environment may have shaped their brains": hippocampus lebih besar pada burung penyimpan makanan, kemungkinan karena gaya hidupnya.'),
]

# ---------------------------------------------------------------- WRITING
units.append(unit('TF1-W', 'writing', 'Writing', E))
qs += [
    Q('TF1-W1', 'writing', 1, 'teks_panjang',
      'Write an Email (about 7 minutes)\n\nYou are taking an online course. The instructor, Dr. Lee, has announced that the final project deadline is the same day as two of your other exams.\n\nWrite an email to Dr. Lee. In your email:\n- explain your situation\n- ask for a possible change\n- suggest a solution that would work for you',
      unit='TF1-W', part=1, minimal_kata=80, rubrik='writing_v1',
      kerangka=['Salam sopan: "Dear Dr. Lee,"', 'Kalimat 1-2: siapa kamu dan masalahnya (deadline bentrok dengan dua ujian).', 'Permintaan sopan: "Would it be possible to ...?"', 'Usulan solusi konkret: misalnya mengumpulkan 3 hari lebih lambat atau mengumpulkan draf lebih awal.', 'Penutup + terima kasih + nama.'],
      why='Penilai melihat apakah ketiga poin terjawab, nada sopan (formal-ramah), dan kalimat jelas. Tidak perlu panjang: sekitar 100-150 kata cukup.'),
    Q('TF1-W2', 'writing', 2, 'teks_panjang',
      'Write for an Academic Discussion (about 10 minutes)\n\nProfessor: This week we are discussing technology in education. Some universities now record every lecture and put it online. Do you think recording lectures helps students learn, or does it make them less likely to attend class? Why?\n\nSarah: I think recordings are great. Students can replay difficult parts and learn at their own speed, especially if English is not their first language.\n\nDaniel: I disagree. When lectures are online, many students stop coming to class and then miss the chance to ask questions and discuss ideas with classmates.\n\nWrite a response that contributes to the discussion. Write at least 100 words.',
      unit='TF1-W', part=2, minimal_kata=100, rubrik='writing_v1',
      kerangka=['Posisi jelas di kalimat pertama (setuju dengan Sarah, Daniel, atau jalan tengah).', 'Alasan utama + contoh nyata (pengalaman sendiri atau contoh umum).', 'Tanggapi pendapat teman: "Although Daniel makes a good point about ..., I believe ..."', 'Ide baru yang belum disebut Sarah/Daniel (misalnya rekaman hanya dibuka setelah kuliah).', 'Kalimat penutup singkat.'],
      why='Nilai tinggi didapat bila kamu menambah ide baru, bukan mengulang Sarah atau Daniel, dan memakai contoh spesifik.'),
]

# ---------------------------------------------------------------- SPEAKING
units.append(unit('TF1-S', 'speaking', 'Speaking', E))
qs += [
    Q('TF1-S1', 'speaking', 1, 'rekam_audio', 'Listen and Repeat · Ucapkan ulang setiap kalimat dengan jelas, satu per satu.', unit='TF1-S', part=1, rubrik='speaking_v1',
      daftar_pertanyaan=['Welcome to the campus tour.', 'The library is on your left.', 'Students can borrow up to ten books at a time.', 'Please remember to bring your student card to every exam.', 'The science building was renovated last year and now has three new laboratories.', 'If you have any questions about your schedule, the information desk on the ground floor can help you.'], waktu_bicara=90,
      why='Bagian ini menilai pelafalan dan ketepatan. Ucapkan setiap kata, jangan menambah atau menghilangkan kata, dan jaga intonasi alami.'),
    Q('TF1-S2', 'speaking', 2, 'rekam_audio', 'Take an Interview · Jawab setiap pertanyaan sekitar 45 detik.', unit='TF1-S', part=2, rubrik='speaking_v1',
      daftar_pertanyaan=['Tell me about a place in your town where people like to spend time.', 'Do you prefer studying alone or with other people? Why?', 'Some people say students should have part-time jobs. What do you think?', 'If you could improve one thing about your school or university, what would it be and why?'], waktu_bicara=200,
      why='Pola aman: jawaban langsung, 1-2 alasan, contoh pribadi, kalimat penutup. Bicara lancar lebih penting daripada kosakata sulit.'),
]

save('toefl-set1.json', {
    'tryout': {'code': 'TOEFL-SET1', 'exam_type': E, 'title': 'TOEFL iBT (format 2026) · Set 1', 'slug': 'toefl-ibt-set-1',
               'description': 'Simulasi TOEFL iBT format baru 2026: Reading, Listening, Writing, Speaking. Skor estimasi skala 1-6 dengan pembahasan bahasa Indonesia.',
               'instructions': 'Format mengikuti TOEFL iBT sejak Januari 2026. Siapkan headset dan mikrofon.', 'ordering': 2},
    'sections': [
        {'skill': 'reading', 'duration_seconds': 30 * 60, 'question_count': 26, 'questions_per_unit': 10, 'units': ['TF1-R1', 'TF1-R2', 'TF1-R3', 'TF1-R4', 'TF1-R5'],
         'instructions': 'Complete the Words, Read in Daily Life, Read an Academic Passage, lalu Build a Sentence.'},
        {'skill': 'listening', 'duration_seconds': 25 * 60, 'question_count': 16, 'questions_per_unit': 7, 'units': ['TF1-L1', 'TF1-L2', 'TF1-L3', 'TF1-L4'],
         'instructions': 'Choose a Response, Conversation, Announcement, Academic Talk.'},
        {'skill': 'writing', 'duration_seconds': 23 * 60, 'question_count': 2, 'units': ['TF1-W'], 'instructions': 'Write an Email (7 menit) dan Academic Discussion (10 menit, min. 100 kata).'},
        {'skill': 'speaking', 'duration_seconds': 8 * 60, 'question_count': 2, 'units': ['TF1-S'], 'instructions': 'Listen and Repeat, lalu Take an Interview.'},
    ],
    'units': units, 'questions': qs, 'media': media,
})
