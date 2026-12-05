"""TOEFL ITP Level 1 Set 1 (original content by the Skular team, format like the paper/online institutional test).

Listening 50 (Part A 30 short dialogues, Part B 2 conversations, Part C 3 talks; questions are spoken, only the options
are printed), Structure and Written Expression 40, Reading 50 (5 passages). Score 310-677 (ToeflItpScoringStrategy).
"""
import sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import q, unit, audio, save, balance

E = 'toefl_itp'
units, qs, media = [], [], {'units': {}, 'questions': {}}
SPOKEN = '(Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)'


def Q(*a, **k):
    k.setdefault('exam', E)
    return q(*a, **k)


# ---------------------------------------------------------------- LISTENING PART A
# (first speaker, line 1, line 2, spoken question, options, key, explanation)
PART_A = [
 ('W', "I can't believe how long the line is at the cafeteria today.", "Why don't we just grab something from the vending machine instead?", 'What does the man suggest?',
  ['Waiting in line a little longer', 'Getting food from a machine', 'Eating at a restaurant downtown', 'Skipping lunch today'], 'B', '"Why don\'t we ...?" adalah pola saran. Ia menyarankan mengambil makanan dari vending machine.'),
 ('M', "Have you finished the reading for Professor Hall's class?", "I've barely started.", 'What does the woman mean?',
  ['She has finished the reading.', 'She has done very little of the reading.', 'She does not like Professor Hall.', 'She started the class late.'], 'B', '"Barely" = hampir tidak. "I\'ve barely started" artinya baru sedikit sekali yang dibaca.'),
 ('W', "Could you lend me your notes from yesterday's lecture?", "I would if I hadn't left them at home.", 'What does the man imply?',
  ['He will lend her the notes now.', 'He does not have the notes with him.', 'He did not attend the lecture.', 'He never takes notes.'], 'B', 'Kalimat pengandaian "I would if I hadn\'t left them at home" berarti kenyataannya catatan tertinggal di rumah, jadi tidak bisa dipinjamkan sekarang.'),
 ('M', 'The bookstore is out of the textbook for chemistry.', 'You might try the library. They usually keep a copy on reserve.', 'What does the woman suggest?',
  ['Buying the book online', 'Checking the library', 'Dropping the chemistry course', 'Borrowing her book'], 'B', '"You might try the library" = saran mencoba ke perpustakaan.'),
 ('W', 'Did you enjoy the concert last night?', 'I wish I had stayed home.', 'What does the man mean?',
  ['He did not go to the concert.', 'He did not enjoy the concert.', 'He stayed home all night.', 'He wants to go again.'], 'B', '"I wish I had stayed home" = menyesal datang. Ia datang, tapi tidak menikmatinya. Pilihan A dan C pengecoh kata "stayed home".'),
 ('M', "I'm thinking of taking five courses next semester.", "Isn't that a bit much, with your part-time job?", 'What does the woman imply?',
  ['Five courses may be too many for him.', 'He should quit his job.', 'She is also taking five courses.', 'The courses are easy.'], 'A', 'Pertanyaan negatif "Isn\'t that a bit much ...?" menyiratkan pendapat: lima mata kuliah terlalu berat bersama kerja paruh waktu.'),
 ('W', 'The heater in my apartment broke again.', 'You should have the landlord take care of it this time.', 'What does the man suggest?',
  ['Fixing it herself', 'Buying a new heater', 'Asking the landlord to repair it', 'Moving to a new apartment'], 'C', 'Pola causative "have someone do something": minta pemilik apartemen memperbaikinya.'),
 ('M', 'Did Susan get the scholarship?', 'Not only did she get it, but she also got a research grant.', 'What do we learn about Susan?',
  ['She did not get the scholarship.', 'She got both a scholarship and a grant.', 'She applied for a grant only.', 'She will apply again next year.'], 'B', '"Not only ... but also" = keduanya. Ia mendapat beasiswa DAN dana riset. Awalan "Not" sering menjebak seolah-olah jawabannya negatif.'),
 ('W', "I'm going to the post office. Do you need anything?", 'Now that you mention it, could you pick up some stamps for me?', 'What does the man want?',
  ['To go to the post office with her', 'Some stamps', 'To mail a package', 'Nothing at all'], 'B', '"Could you pick up some stamps for me?" = minta dibelikan perangko.'),
 ('M', 'This math problem is impossible.', "Why don't you ask Jim? He's a whiz at math.", 'What does the woman say about Jim?',
  ['He is very good at math.', 'He has the same problem.', 'He is very busy.', 'He failed math last year.'], 'A', 'Idiom "a whiz at" = sangat jago di suatu bidang.'),
 ('W', 'Are you coming to the study group tonight?', "I wouldn't miss it for the world.", 'What does the man mean?',
  ['He cannot come.', 'He will definitely come.', 'He is traveling tonight.', 'He has not decided yet.'], 'B', 'Idiom "wouldn\'t miss it for the world" = pasti datang, tidak mau melewatkannya.'),
 ('M', 'The professor postponed the exam until next Friday.', "That's a relief. I need all the time I can get.", 'How does the woman feel?',
  ['Disappointed', 'Relieved', 'Confused', 'Angry'], 'B', '"That\'s a relief" = lega, karena ia butuh waktu belajar lebih banyak.'),
 ('W', 'How was the job interview?', "It couldn't have gone better.", 'What does the man mean?',
  ['The interview went very well.', 'The interview went badly.', 'The interview was canceled.', 'He was late for the interview.'], 'A', '"Couldn\'t have gone better" = tidak mungkin lebih baik lagi, artinya sangat lancar. Bentuk negatif + perbandingan sering dibaca terbalik.'),
 ('M', 'Do you know where the biology lab is?', "It's in the basement of Taylor Hall, next to the elevators.", 'Where is the biology lab?',
  ['On the top floor of Taylor Hall', 'In the basement of Taylor Hall', 'Next to the library', 'Across from the elevators in the library'], 'B', 'Disebut jelas: "in the basement of Taylor Hall". D mencampur kata yang terdengar (elevators) dengan tempat yang salah.'),
 ('W', 'I heard the museum is free on Sundays.', 'It used to be, but they started charging last year.', 'What does the man say about the museum?',
  ['It is still free on Sundays.', 'It is no longer free on Sundays.', 'It is closed on Sundays.', 'It opened last year.'], 'B', '"It used to be" = dulu begitu, sekarang tidak lagi. Sejak tahun lalu berbayar.'),
 ('M', "Would you mind closing the window? It's getting cold.", 'Not at all.', 'What will the woman probably do?',
  ['Leave the room', 'Close the window', 'Open the window wider', 'Turn on the fan'], 'B', 'Jawaban "Not at all" untuk "Would you mind ...?" berarti "tidak keberatan", jadi ia akan menutup jendela.'),
 ('W', "I can't decide whether to major in history or economics.", 'Why not talk to an advisor before you make up your mind?', 'What does the man suggest?',
  ['Choosing history', 'Consulting an advisor', 'Taking both majors', 'Deciding quickly'], 'B', '"Why not ...?" = saran. "Make up your mind" = memutuskan.'),
 ('M', 'The bus is late again.', "It's always late when it rains.", 'What does the woman imply?',
  ['The bus is usually on time in the rain.', 'Rain often delays the bus.', 'She prefers to walk.', 'The bus has been canceled.'], 'B', 'Bus selalu telat saat hujan, berarti hujan menyebabkan keterlambatan.'),
 ('W', 'Did you remember to call the dentist?', 'Oh no, it completely slipped my mind.', 'What does the man mean?',
  ['He forgot to call.', 'He has already called.', 'He hurt his head.', 'The dentist called him.'], 'A', 'Idiom "slip my mind" = lupa.'),
 ('M', "Is Professor Lee's class difficult?", "Only if you don't keep up with the reading.", 'What does the woman mean?',
  ['The class is always hard.', 'The class is manageable if you do the reading regularly.', 'There is no reading in the class.', 'She has never taken the class.'], 'B', '"Keep up with" = mengikuti secara rutin. Kelasnya sulit hanya kalau bacaan tidak diikuti.'),
 ('W', "I'd like to buy this jacket, but it's a little too expensive.", "Wait until next week. Everything will be thirty percent off.", 'What does the man suggest?',
  ['Buying the jacket now', 'Waiting for a sale', 'Looking in another store', 'Buying a cheaper jacket'], 'B', 'Minggu depan diskon 30%, jadi ia menyarankan menunggu obral.'),
 ('M', 'Have you seen my calculator?', "Isn't that it under your notebook?", 'What does the woman imply?',
  ['She borrowed the calculator.', 'The calculator is under his notebook.', 'She has not seen it.', 'He should buy a new one.'], 'B', 'Pertanyaan negatif "Isn\'t that it ...?" sebenarnya memberi tahu: kalkulatornya di bawah buku catatan.'),
 ('W', "The library closes at ten, doesn't it?", 'On weekdays, yes, but on weekends it closes at six.', 'What does the man say?',
  ['The library always closes at ten.', 'The library closes earlier on weekends.', 'The library is closed on weekends.', 'The library opens at six.'], 'B', 'Hari kerja jam 10, akhir pekan jam 6, jadi lebih awal saat akhir pekan.'),
 ('M', "I've been trying to reach Tom all day.", "He's out of town until Thursday.", 'What does the woman say about Tom?',
  ['He is away until Thursday.', 'He moved to another town.', 'He called on Thursday.', 'He is sick.'], 'A', '"Out of town until Thursday" = sedang ke luar kota sampai Kamis.'),
 ('W', "That was the best lecture I've heard all year.", 'You can say that again.', 'What does the man mean?',
  ['He wants her to repeat it.', 'He agrees with her.', 'He did not hear the lecture.', 'He disliked the lecture.'], 'B', 'Idiom "You can say that again" = setuju sekali, bukan minta diulang.'),
 ('M', 'Should I bring anything to the party?', 'Just bring yourself.', 'What does the woman mean?',
  ['He does not need to bring anything.', 'He should bring a friend.', 'The party is canceled.', 'He should bring food.'], 'A', '"Just bring yourself" = cukup datang saja, tidak perlu membawa apa-apa.'),
 ('W', "My car wouldn't start this morning.", "So that's why you were late for class.", 'What does the man imply?',
  ["He did not notice she was late.", 'He now understands why she was late.', 'He drove her to class.', 'His car also broke down.'], 'B', '"So that\'s why ..." = jadi itu alasannya. Ia baru paham penyebab keterlambatannya.'),
 ('M', 'Are you going to apply for the summer internship?', "I would if the deadline weren't tomorrow.", 'What does the woman imply?',
  ['She will apply today.', 'She probably will not apply because there is too little time.', 'She has already applied.', 'The deadline is next month.'], 'B', 'Pengandaian "I would if the deadline weren\'t tomorrow" = kenyataannya tenggatnya besok, jadi ia kemungkinan tidak mendaftar.'),
 ('W', "I'm exhausted. I've been studying since six this morning.", 'Maybe you should take a break and get some fresh air.', 'What does the man suggest?',
  ['Studying longer', 'Going to sleep early', 'Resting outside for a while', 'Starting to study at six'], 'C', '"Take a break and get some fresh air" = istirahat di luar sebentar.'),
 ('M', 'Did you hand in the report?', "I'm still waiting for Mark to send me his section.", "Why hasn't the woman submitted the report?",
  ['She lost it.', 'Mark has not sent his part yet.', 'The deadline changed.', 'She forgot about it.'], 'B', 'Ia masih menunggu bagian Mark, jadi laporan belum lengkap.'),
]
lines = ['NARRATOR: Part A. Directions: In Part A you will hear short conversations between two people. After each conversation, you will hear a question about the conversation. The conversations and questions will not be repeated. After you hear a question, read the four possible answers and choose the best answer.']
for n, (first, l1, l2, question, opts, key, why) in enumerate(PART_A, start=1):
    a, b = ('WOMAN', 'MAN') if first == 'W' else ('MAN', 'WOMAN')
    lines += [f'NARRATOR: Number {n}.', f'{a}: {l1}', f'{b}: {l2}', f'NARRATOR: {question}']
    opts, key, why = balance(n, opts, key, why)
    qs.append(Q(f'IT1-L{n:02d}', 'listening', n, 'pilihan_tunggal', f'Question {n}\n{SPOKEN}', key, opts, unit='IT1-LA', source='Part A · Short conversation',
                why=f'Pertanyaan di audio: "{question}" {why}'))
PART_A_SCRIPT = '\n'.join(lines + ['NARRATOR: This is the end of Part A.'])

CONV1 = """NARRATOR: Part B. Directions: In this part of the test, you will hear longer conversations. After each conversation, you will hear several questions. Questions 31 through 34. Listen to a conversation between two students.
MAN: Hi Lisa, are you going on the geology field trip this Saturday?
WOMAN: I signed up, but I'm not sure what to bring. Do you know?
MAN: Professor Grant said we need hiking boots, a notebook, and a hand lens for looking at rocks. Oh, and lunch, because we won't be back until five.
WOMAN: Five? I thought it was a half-day trip.
MAN: It used to be, but this year we're visiting two sites. In the morning we'll look at the river canyon, and after lunch we'll drive to an old quarry.
WOMAN: A quarry? What will we do there?
MAN: We're supposed to collect samples of limestone and look for fossils. The professor said the quarry is full of shells from an ancient sea.
WOMAN: That sounds interesting. How are we getting there?
MAN: The department is providing a bus. It leaves from the parking lot behind the science building at seven thirty.
WOMAN: Seven thirty on a Saturday! Well, I guess I'll go to bed early on Friday.
NARRATOR: Question 31. What are the speakers mainly discussing?
NARRATOR: Question 32. Why will the trip last longer this year?
NARRATOR: Question 33. What will the students look for at the quarry?
NARRATOR: Question 34. Where will the bus leave from?"""
CONV2 = """NARRATOR: Questions 35 through 38. Listen to a conversation between a student and a professor.
MAN: Professor Diaz, do you have a minute? I wanted to talk about my research paper.
WOMAN: Of course, Kevin. Have you chosen a topic?
MAN: I was thinking of writing about the history of the internet.
WOMAN: That's a very broad topic. You could write a whole book on it. You need to narrow it down.
MAN: Maybe I could focus on how the internet changed education?
WOMAN: Still quite broad. What about one specific change, like the growth of online courses in the last ten years?
MAN: That's a good idea. I actually took an online course last summer.
WOMAN: Then you could use your own experience as an example. Just make sure most of your sources are academic journals, not websites.
MAN: How many sources do we need?
WOMAN: At least eight, and the paper should be about fifteen pages. Bring me an outline by next Wednesday so I can check that you're on the right track.
NARRATOR: Question 35. Why does the student go to see the professor?
NARRATOR: Question 36. What does the professor say about his first topic?
NARRATOR: Question 37. What kind of sources should the student mostly use?
NARRATOR: Question 38. What must the student do by next Wednesday?"""
TALK1 = """NARRATOR: Part C. Directions: In this part of the test, you will hear several talks. After each talk, you will hear some questions. Questions 39 through 42. Listen to part of a lecture in a biology class.
MAN: Today I'd like to talk about the monarch butterfly and its remarkable migration. Every autumn, millions of monarchs in Canada and the northern United States fly south to central Mexico, a journey of up to four thousand kilometers.
MAN: What makes this migration so unusual is that no single butterfly completes the round trip. The butterflies that fly south in autumn are born at the end of summer and live for about eight months, much longer than the summer generations, which live only a few weeks.
MAN: They spend the winter clustered together on fir trees in the mountains of Mexico. In spring, they begin flying north, lay eggs on milkweed plants, and die. It takes three or four generations to reach Canada again.
MAN: Scientists believe the butterflies use the position of the sun to find their direction, and on cloudy days they may use the earth's magnetic field. Sadly, monarch numbers have fallen in recent decades, mainly because milkweed, the only plant their caterpillars eat, has been disappearing from farmland.
NARRATOR: Question 39. What is the talk mainly about?
NARRATOR: Question 40. What is unusual about the migration?
NARRATOR: Question 41. How long do the butterflies born at the end of summer live?
NARRATOR: Question 42. According to the speaker, why have monarch numbers fallen?"""
TALK2 = """NARRATOR: Questions 43 through 46. Listen to a talk given at a student orientation.
WOMAN: Good afternoon, and welcome to the Writing Center orientation. I'm Rachel, one of the peer tutors. The Writing Center is located on the second floor of the library, and it's open from nine in the morning to eight in the evening, Monday through Thursday, and until five on Fridays.
WOMAN: Our service is free for all students. You can make an appointment online, and each session lasts forty-five minutes. Please bring a printed copy of your assignment and the instructions from your professor.
WOMAN: One thing I want to make clear: tutors will not edit or correct your paper for you. Instead, we'll help you organize your ideas, strengthen your arguments, and learn to find your own mistakes.
WOMAN: We also run free workshops every Tuesday afternoon on topics such as citing sources and writing strong introductions. If you can't come in person, you can also book an online session by video.
NARRATOR: Question 43. Where is the Writing Center?
NARRATOR: Question 44. How long is each session?
NARRATOR: Question 45. What will the tutors NOT do?
NARRATOR: Question 46. When are the workshops held?"""
TALK3 = """NARRATOR: Questions 47 through 50. Listen to part of a lecture in an economics class.
MAN: In today's class, we'll look at the origins of paper money. For thousands of years, people used coins made of metals such as gold, silver, and copper. But coins were heavy, and carrying large amounts was difficult and dangerous for merchants.
MAN: The first true paper money appeared in China during the Song dynasty, around the eleventh century. At first, merchants left their heavy coins with trusted shops and received paper receipts, which they could exchange later. Eventually, the government took over and began printing official notes.
MAN: When the explorer Marco Polo visited China in the thirteenth century, he was amazed that people accepted paper in exchange for goods. Europe did not use paper money widely until several hundred years later.
MAN: However, paper money brought a new problem. When governments printed too many notes, prices rose quickly, a situation we now call inflation.
NARRATOR: Question 47. What is the lecture mainly about?
NARRATOR: Question 48. Why did merchants want an alternative to coins?
NARRATOR: Question 49. Where did paper money first appear?
NARRATOR: Question 50. What problem did printing too many notes cause?
NARRATOR: This is the end of the Listening Comprehension section."""

for i, (code, title, tr) in enumerate([
    ('IT1-LA', 'Part A · Short conversations (1-30)', PART_A_SCRIPT),
    ('IT1-LB1', 'Part B · Conversation 1 (31-34)', CONV1),
    ('IT1-LB2', 'Part B · Conversation 2 (35-38)', CONV2),
    ('IT1-LC1', 'Part C · Talk 1 (39-42)', TALK1),
    ('IT1-LC2', 'Part C · Talk 2 (43-46)', TALK2),
    ('IT1-LC3', 'Part C · Talk 3 (47-50)', TALK3),
], start=1):
    units.append(unit(code, 'listening', title, E, transcript=tr))
    media['units'][code] = {'audio': f'itp1-listening-{i}.mp3', 'duration': audio(tr, f'itp1-listening-{i}.mp3')}

LONG = [
 ('IT1-LB1', 'Part B', [
  ('What are the speakers mainly discussing?', ['A geology field trip', 'A history lecture', 'A hiking club', 'A summer job'], 'A', 'Seluruh percakapan membahas persiapan field trip geologi hari Sabtu. Pertanyaan "mainly discussing" = topik utama.'),
  ('Why will the trip last longer this year?', ['The bus is slower.', 'Two sites will be visited.', 'The professor will arrive late.', 'The weather will be bad.'], 'B', '"This year we\'re visiting two sites": ngarai sungai pagi hari dan tambang batu siang hari.'),
  ('What will the students look for at the quarry?', ['Gold', 'Fossils', 'Rare plants', 'Water sources'], 'B', '"Collect samples of limestone and look for fossils."'),
  ('Where will the bus leave from?', ['The library', 'The quarry', 'The parking lot behind the science building', "The professor's house"], 'C', '"It leaves from the parking lot behind the science building at seven thirty."'),
 ]),
 ('IT1-LB2', 'Part B', [
  ('Why does the student go to see the professor?', ['To discuss his paper topic', 'To ask for a grade change', 'To register for a course', 'To return a book'], 'A', '"I wanted to talk about my research paper", lalu mereka membahas topiknya.'),
  ('What does the professor say about his first topic?', ['It is too broad.', 'It is too narrow.', 'It is boring.', 'Another student chose it.'], 'A', '"That\'s a very broad topic ... You need to narrow it down."'),
  ('What kind of sources should the student mostly use?', ['Websites', 'Newspapers', 'Academic journals', 'Interviews'], 'C', '"Make sure most of your sources are academic journals, not websites."'),
  ('What must the student do by next Wednesday?', ['Finish the paper', 'Bring an outline', 'Take an online course', 'Find fifteen sources'], 'B', '"Bring me an outline by next Wednesday." Angka 15 adalah jumlah halaman, bukan sumber (pengecoh).'),
 ]),
 ('IT1-LC1', 'Part C', [
  ('What is the talk mainly about?', ['The migration of monarch butterflies', 'Trees in Mexico', 'How to grow milkweed', 'Insects of Canada'], 'A', 'Kalimat pembuka: "the monarch butterfly and its remarkable migration".'),
  ('What is unusual about the migration?', ['It happens every ten years.', 'No single butterfly makes the whole round trip.', 'The butterflies fly only at night.', 'The butterflies travel west.'], 'B', '"No single butterfly completes the round trip": butuh 3-4 generasi untuk kembali.'),
  ('How long do the butterflies born at the end of summer live?', ['A few days', 'A few weeks', 'About eight months', 'Several years'], 'C', '"Live for about eight months". "A few weeks" adalah umur generasi musim panas.'),
  ('According to the speaker, why have monarch numbers fallen?', ['Cold winters', 'Loss of milkweed plants', 'Too many predators', 'Air pollution'], 'B', '"Mainly because milkweed ... has been disappearing from farmland."'),
 ]),
 ('IT1-LC2', 'Part C', [
  ('Where is the Writing Center?', ['In the student union', 'On the second floor of the library', 'In the science building', 'Next to the cafeteria'], 'B', '"Located on the second floor of the library."'),
  ('How long is each session?', ['30 minutes', '45 minutes', 'One hour', '90 minutes'], 'B', '"Each session lasts forty-five minutes."'),
  ('What will the tutors NOT do?', ['Help students organize ideas', 'Edit the paper for the student', 'Help strengthen arguments', 'Teach students to find mistakes'], 'B', '"Tutors will not edit or correct your paper for you." Perhatikan kata NOT di pertanyaan.'),
  ('When are the workshops held?', ['Monday mornings', 'Tuesday afternoons', 'Friday evenings', 'Every weekend'], 'B', '"Free workshops every Tuesday afternoon".'),
 ]),
 ('IT1-LC3', 'Part C', [
  ('What is the lecture mainly about?', ['The history of paper money', 'The life of Marco Polo', 'How coins are made', 'Modern banking'], 'A', '"We\'ll look at the origins of paper money." Marco Polo hanya contoh pendukung.'),
  ('Why did merchants want an alternative to coins?', ['Coins were too heavy to carry in large amounts.', 'Coins were illegal.', 'Coins broke easily.', 'Coins were too small.'], 'A', '"Coins were heavy, and carrying large amounts was difficult and dangerous".'),
  ('Where did paper money first appear?', ['Europe', 'China', 'Italy', 'India'], 'B', '"The first true paper money appeared in China during the Song dynasty".'),
  ('What problem did printing too many notes cause?', ['Lower taxes', 'Rising prices', 'Fewer merchants', 'A shortage of paper'], 'B', '"Prices rose quickly, a situation we now call inflation."'),
 ]),
]
n = 31
for code, part, items in LONG:
    for question, opts, key, why in items:
        opts, key, why = balance(n, opts, key, why)
        qs.append(Q(f'IT1-L{n:02d}', 'listening', n, 'pilihan_tunggal', f'Question {n}\n{SPOKEN}', key, opts, unit=code, source=f'{part} · Longer listening',
                    why=f'Pertanyaan di audio: "{question}" {why}'))
        n += 1

# ---------------------------------------------------------------- STRUCTURE AND WRITTEN EXPRESSION
units.append(unit('IT1-S1', 'structure', 'Structure · Petunjuk', E,
                  passage='# Structure (soal 1-15)\n\nPilih kata atau frasa yang **melengkapi kalimat** dengan benar.'))
units.append(unit('IT1-S2', 'structure', 'Written Expression · Petunjuk', E,
                  passage='# Written Expression (soal 16-40)\n\nSetiap kalimat punya empat bagian bertanda **[A] [B] [C] [D]**. Pilih bagian yang **SALAH** dan harus diperbaiki agar kalimat benar.'))
STRUCTURE = [
 ('_____ ocean on Earth, the Pacific covers about one third of the planet\'s surface.', ['It is the largest', 'The largest', 'Is the largest', 'Which the largest'], 'B', 'Kalimat sudah punya subjek (the Pacific) dan kata kerja (covers). Bagian kosong hanya keterangan tambahan (appositive) tanpa kata kerja: "The largest ocean on Earth".'),
 ('The human heart _____ about 100,000 times a day.', ['beating', 'beats', 'to beat', 'it beats'], 'B', 'Kalimat butuh kata kerja utama untuk subjek tunggal "The human heart": beats. D salah karena subjek ganda (heart + it).'),
 ('Not until the nineteenth century _____ widely used in factories.', ['steam engines were', 'were steam engines', 'steam engines', 'when steam engines were'], 'B', 'Kalimat diawali "Not until ..." wajib inversi: kata kerja bantu sebelum subjek, "were steam engines".'),
 ('Bamboo is one of the fastest-growing plants, _____ up to one meter in a single day.', ['grows', 'growing', 'it grows', 'has grown'], 'B', 'Setelah koma butuh frasa keterangan (reduced clause): "growing up to one meter". Kalimat utama sudah lengkap.'),
 ('The more you practice a language, _____ you become.', ['the more fluent', 'more fluent', 'the fluent', 'fluent more'], 'A', 'Pola perbandingan ganda: "The more ..., the more ..."'),
 ('Coffee, _____ originated in Ethiopia, is now grown in more than fifty countries.', ['it', 'which', 'what', 'that it'], 'B', 'Klausa sisipan di antara koma memakai "which" (bukan "that"), dan berfungsi sebagai subjek "originated".'),
 ('Neither the students nor the teacher _____ aware of the change in schedule.', ['were being', 'was', 'have been', 'are'], 'B', '"Neither ... nor ..." mengikuti subjek terdekat, yaitu "the teacher" (tunggal): was.'),
 ('Earthquakes occur _____ large pieces of the earth\'s crust suddenly move.', ['when', 'during', 'because of', 'despite'], 'A', 'Setelah bagian kosong ada klausa lengkap (subjek + kata kerja), jadi butuh konjungsi: when. "During/because of/despite" diikuti kata benda.'),
 ('_____ in 1636, Harvard is the oldest university in the United States.', ['Founding', 'It was founded', 'Founded', 'Was founded'], 'C', 'Frasa partisip pasif di awal kalimat: "Founded in 1636" (didirikan). "Founding" berarti aktif, tidak cocok.'),
 ('Penguins cannot fly, _____ they are excellent swimmers.', ['and so', 'but', 'because', 'or'], 'B', 'Dua klausa yang berlawanan (tidak bisa terbang vs perenang hebat): but.'),
 ('It was in 1969 _____ humans first walked on the moon.', ['when', 'that', 'which', 'and'], 'B', 'Pola kalimat penekanan (cleft sentence): "It was ... that ...".'),
 ('Most plants need sunlight, water, and nutrients _____.', ['to grow', 'for grow', 'growing', 'grows'], 'A', 'Menyatakan tujuan: "to + kata kerja dasar" (to grow = untuk tumbuh).'),
 ('The Amazon River carries more water _____ any other river in the world.', ['as', 'than', 'then', 'that'], 'B', 'Perbandingan "more ... than". "Then" (lalu) sering jadi pengecoh karena bunyinya mirip.'),
 ('Only after the data had been checked _____ published.', ['the results were', 'were the results', 'the results', 'results were'], 'B', 'Kalimat diawali "Only after ..." memakai inversi pada klausa utama: "were the results published".'),
 ('Honey never spoils _____ its low water content and high acidity.', ['because', 'because of', 'although', 'since of'], 'B', 'Setelahnya frasa kata benda (its low water content), jadi pakai "because of". "Because" butuh klausa lengkap.'),
]
for n, (prompt, opts, key, why) in enumerate(STRUCTURE, start=1):
    opts, key, why = balance(n, opts, key, why)
    qs.append(Q(f'IT1-S{n:02d}', 'structure', n, 'pilihan_tunggal', prompt, key, opts, unit='IT1-S1', source='Structure', why=why))

# Sentence parts are marked {A:text}; the options are the marked parts.
WRITTEN = [
 ('The {A:results} of the experiment {B:was} published {C:in} a {D:well-known} journal.', 'B', 'Subjek "The results" jamak, jadi "were published".'),
 ('Mount Everest {A:is} the {B:most highest} mountain {C:above} sea level {D:in the world}.', 'B', '"High" sudah memakai bentuk -est: "highest". "Most highest" adalah superlatif ganda.'),
 ('She {A:has lived} {B:in} Jakarta {C:since} {D:five years}.', 'C', 'Untuk durasi pakai "for five years". "Since" untuk titik waktu (since 2020).'),
 ('Every {A:students} in the class {B:must} submit {C:the} assignment {D:by} Friday.', 'A', '"Every" diikuti kata benda tunggal: every student.'),
 ('Dolphins are {A:known} for their intelligence {B:and} {C:its} ability {D:to communicate}.', 'C', 'Merujuk ke "dolphins" (jamak): their ability.'),
 ('The library {A:offers} books, magazines, {B:and} {C:it has} newspapers {D:for} students.', 'C', 'Struktur paralel: daftar tiga kata benda "books, magazines, and newspapers". "It has" merusak paralelisme.'),
 ('Water {A:boils} at 100 degrees Celsius {B:at} sea level, {C:but} at higher altitudes it {D:boil} at lower temperatures.', 'D', 'Subjek "it" tunggal: it boils.'),
 ('The {A:informations} in the report {B:was} {C:carefully} {D:checked}.', 'A', '"Information" kata benda tak terhitung, tidak memakai -s.'),
 ('{A:Despite} the rain was heavy, the game {B:continued} {C:until} the {D:end}.', 'A', 'Setelahnya klausa lengkap (the rain was heavy), jadi pakai "Although". "Despite" diikuti kata benda (despite the heavy rain).'),
 ('The professor asked the students {A:to read} the chapter, {B:answer} the questions, and {C:writing} a {D:short} summary.', 'C', 'Paralel dengan "to read ..., answer ..., and write ...". "Writing" merusak pola.'),
 ('Tigers are the {A:largest} {B:members} of the cat family, {C:weigh} up to 300 kilograms {D:in some cases}.', 'C', 'Setelah koma butuh frasa keterangan: "weighing up to 300 kilograms".'),
 ('He {A:has already} {B:went} to the bank {C:to} deposit {D:his} salary.', 'B', 'Present perfect: has + V3, jadi "has already gone".'),
 ('The number of students {A:who} study abroad {B:have} increased {C:significantly} {D:in recent years}.', 'B', '"The number of ..." tunggal: has increased. (Beda dengan "A number of ..." yang jamak.)'),
 ('{A:Although} vitamins are important, {B:taking} too {C:many} of them can be {D:harmfully}.', 'D', 'Setelah "be" butuh kata sifat: harmful, bukan kata keterangan harmfully.'),
 ('Coral reefs {A:provide} {B:a} home for thousands of species {C:of} fish {D:and others} marine animals.', 'D', 'Sebelum kata benda jamak dipakai "other" (tanpa -s): other marine animals.'),
 ('The city {A:was} {B:found} in the twelfth century {C:by} traders {D:from} the north.', 'B', '"Found" (menemukan) berbeda dengan "found/founded" (mendirikan). Bentuk pasif mendirikan: was founded.'),
 ('{A:Each of} the paintings in the gallery {B:are} {C:protected} by {D:glass}.', 'B', '"Each of ..." selalu tunggal: is protected.'),
 ('Electric cars produce {A:less} pollution {B:than} cars that {C:runs} on {D:gasoline}.', 'C', '"That" merujuk ke "cars" (jamak): cars that run.'),
 ('The {A:children} were {B:so} excited {C:that} they could not {D:slept}.', 'D', 'Setelah modal "could not" pakai kata kerja dasar: sleep.'),
 ('Scientists {A:have discovered} that sleep {B:help} the brain {C:to store} memories {D:effectively}.', 'B', 'Subjek "sleep" tunggal: sleep helps.'),
 ('The {A:ancient} Egyptians built pyramids {B:as} tombs for {C:theirs} {D:kings}.', 'C', 'Sebelum kata benda pakai kata ganti kepemilikan "their". "Theirs" berdiri sendiri tanpa kata benda.'),
 ('{A:Because} its long neck, the giraffe {B:can} reach leaves {C:that} other animals {D:cannot}.', 'A', '"Its long neck" adalah frasa kata benda, jadi pakai "Because of".'),
 ('Mathematics {A:are} a subject {B:that} many students {C:find} {D:challenging}.', 'A', 'Nama bidang ilmu berakhiran -s (mathematics, economics, physics) dianggap tunggal: is.'),
 ('The new bridge is {A:twice} {B:as} long {C:than} the old {D:one}.', 'C', 'Pola "twice as long as". "As ... than" adalah campuran pola yang salah.'),
 ('Rarely {A:a student does} finish the exam {B:before} the {C:time} {D:is up}.', 'A', 'Kata negatif "Rarely" di awal kalimat memicu inversi: "Rarely does a student finish".'),
]
import re as _re
for i, (sentence, key, why) in enumerate(WRITTEN, start=16):
    parts = dict(_re.findall(r'\{([A-D]):([^}]*)\}', sentence))
    shown = _re.sub(r'\{([A-D]):([^}]*)\}', lambda m: f'[{m.group(1)}: {m.group(2)}]', sentence)
    qs.append(Q(f'IT1-S{i:02d}', 'structure', i, 'pilihan_tunggal', shown + '\n\nBagian mana yang SALAH?', key, {k: parts[k] for k in 'ABCD'},
                unit='IT1-S2', source='Written Expression', why=why))

# ---------------------------------------------------------------- READING
R1 = """# Passage 1 · Mangrove forests

Mangroves are trees that grow in salty water along tropical coastlines. Few plants can survive in such conditions, but mangroves have developed several remarkable adaptations. Some species filter salt through their roots, while others store it in older leaves, which later fall off. Many mangroves also have roots that rise above the mud like pencils. These roots allow the trees to breathe, because the mud in which they grow contains very little oxygen.

Mangrove forests are extremely valuable to coastal communities. Their dense roots slow down waves and reduce the damage caused by storms. After the Indian Ocean tsunami of 2004, villages protected by healthy mangroves generally suffered less damage than those without them. The roots also trap soil, which prevents coastlines from being washed away.

In addition, mangroves serve as nurseries for many kinds of fish, crabs, and shrimp. Young animals hide among the roots, where large predators cannot easily reach them. As a result, fishing communities near mangroves often catch more fish than those in other areas.

Mangroves also store large amounts of carbon, mostly in the soil beneath them. Some studies suggest that a hectare of mangrove forest can store several times more carbon than a hectare of tropical rainforest. Unfortunately, mangroves have been cleared in many countries to make room for shrimp farms, hotels, and ports. Indonesia, which has the largest area of mangroves in the world, has started large replanting programs to restore what has been lost."""
R2 = """# Passage 2 · The first hot-air balloon flights

In 1783, two French brothers, Joseph-Michel and Jacques-Étienne Montgolfier, astonished the world by sending a balloon into the sky. The brothers came from a family of paper makers, and they had noticed that paper bags rose when they were filled with hot air from a fire. They believed, incorrectly, that the smoke itself contained a special gas that made objects rise.

Their first public demonstration took place in June 1783 in the town of Annonay. The balloon, made of cloth lined with paper, rose to a height of about two thousand meters and stayed in the air for around ten minutes. News of the event spread quickly, and the brothers were invited to Paris to show their invention to King Louis XVI.

In September of the same year, they launched a balloon at Versailles carrying three passengers: a sheep, a duck, and a rooster. The animals landed safely after a flight of about eight minutes, proving that living creatures could survive at height. Two months later, in November 1783, two men made the first free flight in a hot-air balloon over Paris. They traveled about nine kilometers in roughly twenty-five minutes, feeding the fire with straw to keep the air hot.

Ballooning quickly became fashionable. Scientists used balloons to study the atmosphere, and later, armies used them to observe enemy positions. Today, hot-air balloons are used mainly for sport and tourism, but they remain a reminder of the first time humans left the ground."""
R3 = """# Passage 3 · Why we yawn

Almost every animal with a backbone yawns, from fish to elephants, yet scientists still do not fully agree on why. For many years, the most popular explanation was that yawning brings more oxygen into the body. However, experiments in the 1980s showed that people did not yawn more when they breathed air with less oxygen, nor did they yawn less when they were given extra oxygen. This theory has therefore been largely abandoned.

A more recent idea is that yawning helps to cool the brain. When we yawn, we take in a large amount of air and stretch the jaw, which increases blood flow to the head. Supporters of this theory point out that people yawn more often in moderate temperatures than in very hot or very cold conditions. In hot weather, the air is too warm to cool the brain, and in cold weather, cooling is not necessary.

Yawning is also contagious. Seeing, hearing, or even reading about yawning can make a person yawn. Interestingly, contagious yawning appears to be linked to empathy, the ability to understand the feelings of others. People are more likely to yawn after a family member or friend yawns than after a stranger does. Young children under the age of about four rarely catch yawns, which some researchers believe is because their social skills are still developing.

Whatever its purpose, yawning is clearly an ancient behavior. Researchers have observed it even in babies before they are born."""
R4 = """# Passage 4 · Tides

Anyone who has spent a day at the beach has noticed that the level of the sea rises and falls. These regular changes are called tides. Most coastlines experience two high tides and two low tides approximately every twenty-four hours and fifty minutes.

Tides are caused mainly by the gravitational pull of the moon. The moon pulls on the earth's oceans, causing the water on the side of the earth facing the moon to bulge outward. At the same time, a second bulge forms on the opposite side of the earth. As the earth rotates, each coastline passes through both bulges, which explains why there are two high tides each day.

The sun also affects the tides, although its influence is less than half that of the moon because it is so much farther away. When the sun, the moon, and the earth are in a straight line, during the full moon and the new moon, their forces combine to produce especially high and low tides, known as spring tides. The name has nothing to do with the season; it comes from the idea of the water "springing up." When the sun and the moon are at right angles to each other, their forces partly cancel out, producing smaller tides called neap tides.

The shape of the coastline also matters. In narrow bays, the water can be squeezed upward, creating very large tides. The Bay of Fundy in Canada has the highest tides in the world, with a difference of up to sixteen meters between high and low water."""
R5 = """# Passage 5 · The origins of the public library

Libraries have existed for thousands of years, but for most of history they were not open to everyone. Ancient libraries, such as the famous library of Alexandria, were used mainly by scholars, priests, and government officials. In medieval Europe, books were copied by hand in monasteries and were so valuable that they were often chained to the shelves.

The invention of the printing press in the fifteenth century made books much cheaper, but most people still could not afford to buy many of them. In the eighteenth century, "subscription libraries" became popular in Britain and North America. Members paid a yearly fee and could borrow books from a shared collection. Benjamin Franklin helped to found one of the first of these in Philadelphia in 1731.

The modern public library, free and open to all, developed in the nineteenth century. In Britain, the Public Libraries Act of 1850 allowed towns to use local taxes to build libraries. Supporters argued that libraries would encourage working people to educate themselves and would offer a better alternative to spending evenings in bars. In the United States, the businessman Andrew Carnegie gave money to build more than 1,600 public libraries, on the condition that local towns paid for books and staff.

Today, public libraries offer much more than books. Many provide free internet access, language classes, and spaces where people can study or meet. In this way, they continue the nineteenth-century idea that knowledge should be available to everyone."""
for code, title, text in [('IT1-R1', 'Passage 1', R1), ('IT1-R2', 'Passage 2', R2), ('IT1-R3', 'Passage 3', R3), ('IT1-R4', 'Passage 4', R4), ('IT1-R5', 'Passage 5', R5)]:
    units.append(unit(code, 'reading', title, E, passage=text))

READING = [
 ('IT1-R1', [
  ('What is the passage mainly about?', ['How to plant mangroves', 'The features and value of mangrove forests', 'Shrimp farming in Indonesia', 'The 2004 tsunami'], 'B', 'Paragraf 1 adaptasi mangrove, paragraf 2-4 manfaatnya. Tsunami dan tambak udang hanya contoh.'),
  ('According to paragraph 1, why do some mangrove roots rise above the mud?', ['To collect rainwater', 'To allow the trees to breathe', 'To catch fish', 'To store salt'], 'B', '"These roots allow the trees to breathe, because the mud ... contains very little oxygen."'),
  ('The word "dense" in paragraph 2 is closest in meaning to', ['thick', 'dry', 'weak', 'tall'], 'A', 'Akar yang "dense" bisa memperlambat ombak: rapat/tebal = thick.'),
  ('What does the passage say about villages after the 2004 tsunami?', ['All villages were destroyed equally.', 'Villages with healthy mangroves generally suffered less damage.', 'Mangroves caused more damage.', 'Villages moved away from the coast.'], 'B', '"Villages protected by healthy mangroves generally suffered less damage".'),
  ('The word "them" in paragraph 3 refers to', ['fishing communities', 'young animals', 'large predators', 'roots'], 'B', '"Young animals hide among the roots, where large predators cannot easily reach them": yang tidak bisa dijangkau adalah hewan muda.'),
  ('Why are mangroves called "nurseries"?', ['People grow vegetables in them.', 'Young sea animals live and hide there.', 'They grow very quickly.', 'They are planted by children.'], 'B', 'Nursery = tempat membesarkan anak. Paragraf 3: hewan muda bersembunyi di antara akar.'),
  ('According to the passage, where is most of the carbon in mangrove forests stored?', ['In the leaves', 'In the soil', 'In the water', 'In the air'], 'B', '"Mostly in the soil beneath them."'),
  ('Which of the following is NOT mentioned as a reason mangroves have been cleared?', ['Shrimp farms', 'Hotels', 'Ports', 'Rice fields'], 'D', 'Teks menyebut shrimp farms, hotels, and ports. Sawah tidak disebut.'),
  ('The word "restore" in paragraph 4 is closest in meaning to', ['sell', 'bring back', 'measure', 'protect'], 'B', 'Program tanam ulang untuk "restore what has been lost" = mengembalikan.'),
  ('It can be inferred from the passage that Indonesia', ['has no mangrove forests left', 'considers mangroves worth protecting', 'banned all shrimp farms', 'has the smallest mangrove area in Asia'], 'B', 'Indonesia memulai program tanam ulang besar, artinya menganggap mangrove layak dilindungi. Pilihan lain bertentangan atau tidak disebut.'),
 ]),
 ('IT1-R2', [
  ('What is the main topic of the passage?', ['The life of King Louis XVI', 'The early history of hot-air balloons', 'How paper is made', 'Modern balloon tourism'], 'B', 'Teks menceritakan penerbangan balon udara pertama tahun 1783.'),
  ('How did the Montgolfier brothers get the idea for the balloon?', ['From reading a book', 'By watching birds', 'By noticing paper bags rise above a fire', 'From the king'], 'C', '"They had noticed that paper bags rose when they were filled with hot air from a fire."'),
  ('The word "incorrectly" in paragraph 1 suggests that the brothers', ['understood the science perfectly', 'had a wrong idea about why the balloon rose', 'were not interested in science', 'used a special gas'], 'B', 'Mereka mengira asap mengandung gas khusus. Kata "incorrectly" menandakan anggapan itu salah (yang benar: udara panas lebih ringan).'),
  ('How long did the balloon stay in the air at Annonay?', ['About two minutes', 'About ten minutes', 'About twenty-five minutes', 'About one hour'], 'B', '"Stayed in the air for around ten minutes." 25 menit adalah penerbangan manusia pertama.'),
  ('Why were animals sent up in the September flight?', ['To entertain the king', 'To test whether living creatures could survive at height', 'Because the brothers were afraid', 'To make the balloon heavier'], 'B', '"Proving that living creatures could survive at height."'),
  ('The word "They" in paragraph 3 ("They traveled about nine kilometers") refers to', ['the animals', 'the two men', 'the brothers', 'the scientists'], 'B', 'Kalimat sebelumnya: "two men made the first free flight". Mereka yang menempuh 9 km.'),
  ('How did the passengers keep the air in the balloon hot?', ['By using gas', 'By burning straw', 'By using the sun', 'By closing the balloon'], 'B', '"Feeding the fire with straw to keep the air hot."'),
  ('When did the first free flight carrying people take place?', ['June 1783', 'September 1783', 'November 1783', 'In 1784'], 'C', '"Two months later, in November 1783".'),
  ('The word "fashionable" in paragraph 4 is closest in meaning to', ['dangerous', 'popular', 'expensive', 'forbidden'], 'B', 'Ballooning "quickly became fashionable" = cepat populer/tren.'),
  ('According to the passage, what are hot-air balloons mainly used for today?', ['Military observation', 'Studying the atmosphere', 'Sport and tourism', 'Carrying goods'], 'C', '"Today, hot-air balloons are used mainly for sport and tourism".'),
 ]),
 ('IT1-R3', [
  ('What is the passage mainly about?', ['Different explanations for yawning', 'How animals sleep', 'The dangers of low oxygen', 'Child development'], 'A', 'Teks membahas beberapa teori kenapa kita menguap.'),
  ('What happened to the oxygen theory of yawning?', ['It was proven correct.', 'It has been largely abandoned.', 'It was replaced by the empathy theory only.', 'It is still the most popular.'], 'B', 'Eksperimen tahun 1980-an tidak mendukungnya, "This theory has therefore been largely abandoned."'),
  ('The word "abandoned" in paragraph 1 is closest in meaning to', ['given up', 'tested', 'improved', 'published'], 'A', 'Teori yang ditinggalkan = given up.'),
  ('According to the brain-cooling theory, why do people yawn less in very hot weather?', ['They are too tired.', 'The air is too warm to cool the brain.', 'They drink more water.', 'Their jaws are stiff.'], 'B', '"In hot weather, the air is too warm to cool the brain".'),
  ('The word "contagious" in paragraph 3 is closest in meaning to', ['dangerous', 'easily spread to others', 'very loud', 'rare'], 'B', 'Menguap "menular": melihat orang menguap membuat kita ikut menguap.'),
  ('According to the passage, people are more likely to catch a yawn from', ['strangers', 'family members or friends', 'animals', 'children under four'], 'B', '"More likely to yawn after a family member or friend yawns than after a stranger".'),
  ('Why do some researchers think young children rarely catch yawns?', ['They sleep more.', 'Their social skills are still developing.', 'They breathe faster.', 'They do not see adults yawn.'], 'B', '"Because their social skills are still developing."'),
  ('Which of the following is NOT mentioned as a way to trigger a contagious yawn?', ['Seeing someone yawn', 'Hearing someone yawn', 'Reading about yawning', 'Smelling food'], 'D', 'Teks menyebut seeing, hearing, reading. Mencium makanan tidak disebut.'),
  ('The author mentions babies before they are born in order to', ['show that yawning is a very old, natural behavior', 'prove the oxygen theory', 'explain empathy', 'describe a medical problem'], 'A', 'Kalimat sebelumnya: "yawning is clearly an ancient behavior". Contoh bayi dalam kandungan mendukung bahwa menguap sangat alami/purba.'),
  ('Which statement would the author most likely agree with?', ['Scientists fully understand yawning.', 'The purpose of yawning is still debated.', 'Only humans yawn.', 'Yawning is caused by boredom only.'], 'B', 'Kalimat pertama: "scientists still do not fully agree on why".'),
 ]),
 ('IT1-R4', [
  ('What does the passage mainly discuss?', ['The causes and types of tides', 'Beaches in Canada', 'The phases of the moon', 'Ocean animals'], 'A', 'Teks menjelaskan penyebab pasang surut, spring tides, neap tides, dan pengaruh bentuk pantai.'),
  ('How often do most coastlines have two high tides?', ['Every 12 hours', 'About every 24 hours and 50 minutes', 'Once a week', 'Twice a month'], 'B', '"Two high tides and two low tides approximately every twenty-four hours and fifty minutes."'),
  ('According to the passage, what mainly causes tides?', ["The earth's rotation alone", 'The gravitational pull of the moon', 'Strong winds', 'The temperature of the water'], 'B', '"Tides are caused mainly by the gravitational pull of the moon."'),
  ('The word "bulge" in paragraph 2 is closest in meaning to', ['swell outward', 'freeze', 'disappear', 'sink'], 'A', 'Air "bulge outward" = menggembung keluar.'),
  ("Why is the sun's effect on tides weaker than the moon's?", ['The sun is smaller.', 'The sun is much farther away.', 'The sun moves faster.', 'The sun only shines during the day.'], 'B', '"Because it is so much farther away."'),
  ('When do spring tides occur?', ['Only in the spring season', 'When the sun, moon, and earth are in a straight line', 'When the sun and moon are at right angles', 'Only in narrow bays'], 'B', 'Saat bulan purnama dan bulan baru, ketiganya segaris. Namanya tidak berhubungan dengan musim semi (pengecoh A).'),
  ('The word "their" in paragraph 3 ("their forces partly cancel out") refers to', ['the sun and the moon', 'the tides', 'the coastlines', 'the seasons'], 'A', '"When the sun and the moon are at right angles to each other, their forces ...".'),
  ('What are neap tides?', ['The highest tides of the year', 'Smaller tides when the forces partly cancel out', 'Tides caused by storms', 'Tides in the Bay of Fundy'], 'B', 'Neap tides terjadi saat matahari dan bulan membentuk sudut siku-siku sehingga gayanya saling mengurangi.'),
  ('Why does the author mention the Bay of Fundy?', ['To give an example of how coastline shape can create very large tides', 'To describe a famous beach', 'To explain neap tides', 'To show that tides are dangerous'], 'A', 'Paragraf terakhir membahas pengaruh bentuk pantai; Bay of Fundy adalah contoh pasang tertinggi.'),
  ('It can be inferred from the passage that the highest tides on a coastline occur', ['during the full moon and new moon', 'only in winter', 'when the moon is not visible at all times', 'every afternoon'], 'A', 'Spring tides (tertinggi) terjadi saat bulan purnama dan bulan baru.'),
 ]),
 ('IT1-R5', [
  ('What is the main purpose of the passage?', ['To describe how libraries became open to everyone', 'To explain how books are printed', 'To praise Benjamin Franklin', 'To compare British and American taxes'], 'A', 'Teks menelusuri perpustakaan dari khusus kalangan tertentu hingga terbuka untuk semua.'),
  ('According to the passage, who mainly used ancient libraries?', ['Children', 'Scholars, priests, and officials', 'Merchants', 'Farmers'], 'B', '"Used mainly by scholars, priests, and government officials."'),
  ('Why were books in medieval Europe chained to the shelves?', ['They were very valuable.', 'They were very heavy.', 'People were not allowed to read.', 'Shelves were weak.'], 'A', '"So valuable that they were often chained to the shelves."'),
  ('How did subscription libraries work?', ['Books were free for everyone.', 'Members paid a yearly fee to borrow books.', 'The king paid for the books.', 'Only scholars could join.'], 'B', '"Members paid a yearly fee and could borrow books from a shared collection."'),
  ('The word "found" in paragraph 2 is closest in meaning to', ['discover', 'establish', 'lose', 'visit'], 'B', '"Found a library" = mendirikan (establish), bukan bentuk lampau "find".'),
  ('What did the Public Libraries Act of 1850 allow?', ['Towns to use local taxes to build libraries', 'Libraries to charge fees', 'Churches to own libraries', 'Free books for students'], 'A', '"Allowed towns to use local taxes to build libraries."'),
  ('According to supporters of public libraries in Britain, libraries would', ['make towns richer immediately', 'encourage working people to educate themselves', 'replace schools', 'reduce taxes'], 'B', '"Would encourage working people to educate themselves".'),
  ('What condition did Andrew Carnegie set for his donations?', ['Libraries had to be named after him.', 'Local towns had to pay for books and staff.', 'Only adults could use the libraries.', 'The libraries had to charge a fee.'], 'B', '"On the condition that local towns paid for books and staff."'),
  ('Which of the following is NOT mentioned as a modern library service?', ['Free internet access', 'Language classes', 'Study spaces', 'Free meals'], 'D', 'Teks menyebut internet, kelas bahasa, ruang belajar/bertemu. Makan gratis tidak disebut.'),
  ('It can be inferred that the author believes modern libraries', ['have lost their original purpose', 'continue the idea that knowledge should be open to all', 'should charge fees again', 'are less important than before'], 'B', 'Kalimat terakhir: "they continue the nineteenth-century idea that knowledge should be available to everyone."'),
 ]),
]
n = 1
for code, items in READING:
    for prompt, opts, key, why in items:
        opts, key, why = balance(n + 3, opts, key, why)
        qs.append(Q(f'IT1-R{n:02d}', 'reading', n, 'pilihan_tunggal', prompt, key, opts, unit=code, source='Reading Comprehension', why=why))
        n += 1

assert len([x for x in qs if x['subtes'] == 'listening']) == 50
assert len([x for x in qs if x['subtes'] == 'structure']) == 40
assert len([x for x in qs if x['subtes'] == 'reading']) == 50

save('toefl-itp-set1.json', {
    'tryout': {'code': 'ITP-SET1', 'exam_type': E, 'title': 'TOEFL ITP · Set 1 (Full Test)', 'slug': 'toefl-itp-set-1',
               'description': 'Simulasi lengkap TOEFL ITP Level 1: Listening 50 soal, Structure and Written Expression 40 soal, Reading 50 soal. Skor estimasi 310-677 dengan pembahasan bahasa Indonesia.',
               'instructions': 'Seperti ujian asli: di Listening pertanyaan dibacakan di audio dan audio tidak diulang. Siapkan headset.', 'ordering': 4},
    'sections': [
        {'skill': 'listening', 'duration_seconds': 35 * 60, 'question_count': 50, 'questions_per_unit': 30,
         'units': ['IT1-LA', 'IT1-LB1', 'IT1-LB2', 'IT1-LC1', 'IT1-LC2', 'IT1-LC3'],
         'instructions': 'Part A 30 percakapan pendek, Part B 2 percakapan panjang, Part C 3 talk. Pertanyaan hanya dibacakan sekali.'},
        {'skill': 'structure', 'duration_seconds': 25 * 60, 'question_count': 40, 'questions_per_unit': 25, 'units': ['IT1-S1', 'IT1-S2'],
         'instructions': 'Soal 1-15 lengkapi kalimat, soal 16-40 temukan bagian yang salah.'},
        {'skill': 'reading', 'duration_seconds': 55 * 60, 'question_count': 50, 'questions_per_unit': 10,
         'units': ['IT1-R1', 'IT1-R2', 'IT1-R3', 'IT1-R4', 'IT1-R5'], 'instructions': '5 teks, masing-masing 10 soal.'},
    ],
    'units': units, 'questions': qs, 'media': media,
})
