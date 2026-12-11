"""TOEFL ITP Level 1 · Pro 1 (lebih sulit dari rata-rata ujian; original content by the Skular team).

Pro = implikasi dan idiom di Part A, koreksi diri di percakapan, kuliah akademik padat; grammar lanjut (inversi,
reduced clause, subjunctive, paralel panjang, word form); teks akademik sekitar 330 kata dengan soal inferensi,
tujuan penulis, dan kosakata dalam konteks. Audio: docs/listening-audio-brief.md.
Run: python3 database/data/tryout/tools/build_itp_pro.py
"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from itp_tiers import build

PART_A = [
 ('W', "I thought you'd already handed in your thesis proposal.", "I would have, if my advisor hadn't asked for another round of revisions.", 'What does the man imply?',
  ['He has not submitted the proposal yet.', 'His advisor rejected the proposal.', 'He submitted it last week.', 'He does not need to revise it.'], 'A', 'Pengandaian lampau "I would have, if ... hadn\'t" berarti kenyataannya belum diserahkan karena masih direvisi. Ditolak (B) terlalu jauh.'),
 ('M', 'Are you going to sign up for the advanced statistics course?', "I'd sooner take it next year than struggle through it now.", 'What does the woman mean?',
  ['She prefers to postpone the course.', 'She has already taken the course.', 'She thinks the course is easy.', 'She will take it this semester.'], 'A', '"I\'d sooner X than Y" = lebih memilih X. Ia memilih menunda ke tahun depan.'),
 ('W', "The lab results don't match what we predicted at all.", "Well, that's hardly the end of the world. Let's go over the procedure again.", 'What does the man suggest?',
  ['Abandoning the experiment', 'Reviewing their method', 'Changing their prediction', 'Asking for a new lab'], 'B', '"Hardly the end of the world" = tidak separah itu. "Go over the procedure" = meninjau ulang prosedur.'),
 ('M', "Did Professor Grant say anything about the final exam?", "Only that it won't be a walk in the park.", 'What does the woman imply about the exam?',
  ['It will be held outdoors.', 'It will be difficult.', 'It has been canceled.', 'It will be short.'], 'B', 'Idiom "a walk in the park" = sesuatu yang mudah. "Won\'t be" berarti ujiannya sulit. A pengecoh harfiah.'),
 ('W', "I can't believe Jason volunteered to organize the conference.", "Neither can I. He usually steers clear of extra responsibilities.", 'What does the man say about Jason?',
  ['He often organizes events.', 'He normally avoids additional work.', 'He was forced to volunteer.', 'He enjoys conferences.'], 'B', '"Steer clear of" = menghindari. Jason biasanya menghindari tanggung jawab tambahan.'),
 ('M', "Should I bring my laptop to the workshop?", "It couldn't hurt.", 'What does the woman mean?',
  ['The laptop might be damaged.', 'Bringing the laptop is a good idea.', 'Laptops are not allowed.', 'She will lend him a laptop.'], 'B', '"It couldn\'t hurt" = tidak ada ruginya, jadi sebaiknya dibawa.'),
 ('W', "Have you finished reading the novel for our literature seminar?", "I've been meaning to, but I keep getting sidetracked.", 'What does the man mean?',
  ['He has not finished the novel.', 'He did not like the novel.', 'He lost the book.', 'He finished it early.'], 'A', '"I\'ve been meaning to" = sudah berniat tetapi belum. "Sidetracked" = teralihkan.'),
 ('M', "This apartment would be perfect if it weren't so far from campus.", "You could always get a bike.", 'What does the woman suggest?',
  ['Finding a closer apartment', 'Using a bicycle to solve the distance problem', 'Moving next year', 'Taking the bus'], 'B', '"You could always ..." = saran alternatif: pakai sepeda agar jarak bukan masalah.'),
 ('W', "I heard the library is extending its hours during finals.", "Not that it makes much difference to me. I study better at home.", 'What does the man imply?',
  ['He will study at the library more.', 'The change will not affect him much.', 'The library hours are too short.', 'He cannot study at home.'], 'B', '"Not that it makes much difference to me" = perubahan itu tidak berpengaruh baginya.'),
 ('M', "Do you think Kate will accept the job offer in Chicago?", "I'd be surprised if she didn't.", 'What does the woman think?',
  ['Kate will probably accept the offer.', 'Kate will probably refuse the offer.', 'Kate has already refused.', 'Kate does not want to move.'], 'A', 'Kalau ia akan terkejut seandainya Kate tidak menerima, berarti ia yakin Kate menerima. Negatif ganda sering terbaca terbalik.'),
 ('W', "The bookstore was out of the chemistry manual again.", "You'd think they'd order more copies by now.", 'What does the man imply?',
  ['The bookstore should have ordered more copies.', 'The manual is no longer used.', 'He has an extra copy.', 'The store will close soon.'], 'A', '"You\'d think they\'d ... by now" = ungkapan heran/kritik: seharusnya toko sudah memesan lebih banyak.'),
 ('M', "Why didn't you come to the study group last night?", "Something came up at work at the last minute.", 'What does the woman mean?',
  ['She forgot about the study group.', 'She had an unexpected work problem.', 'She did not want to come.', 'She was sick.'], 'B', '"Something came up" = ada urusan mendadak. "At work" menunjukkan urusan pekerjaan.'),
 ('W', "Maybe we should ask Dr. Patel to review our survey questions.", "That's not a bad idea. She's designed dozens of surveys.", 'What does the man think of the woman\'s suggestion?',
  ['He agrees with it.', 'He thinks it is unnecessary.', 'He thinks Dr. Patel is too busy.', 'He wants to ask someone else.'], 'A', '"That\'s not a bad idea" = persetujuan halus. Alasannya: Dr. Patel berpengalaman.'),
 ('M', "I'm not sure whether to take the internship or stay for summer classes.", "If I were you, I'd jump at the internship.", 'What does the woman suggest?',
  ['Taking summer classes', 'Accepting the internship eagerly', 'Doing both', 'Waiting until next year'], 'B', '"Jump at" = menyambar kesempatan dengan antusias.'),
 ('W', "Professor Lin's lecture was really hard to follow today.", "You're telling me. I was lost after the first ten minutes.", 'What does the man mean?',
  ['He found the lecture easy.', 'He also had trouble understanding the lecture.', 'He missed the lecture.', 'He wants her to explain it.'], 'B', '"You\'re telling me" = idiom setuju sekali. Ia juga bingung.'),
 ('M', "Is the shuttle to the airport still running?", "It was supposed to stop last month, but they've kept it going for now.", 'What does the woman say about the shuttle?',
  ['It stopped last month.', 'It is still operating at the moment.', 'It only runs on weekends.', 'It will start next month.'], 'B', '"Supposed to stop" = rencananya berhenti, tetapi "they\'ve kept it going" = masih jalan.'),
 ('W', "Didn't Mark say he'd give us a ride to the museum?", "He did, but his car is in the shop.", 'What does the man imply?',
  ['Mark cannot drive them.', 'Mark is shopping.', 'The museum is closed.', 'They will walk with Mark.'], 'A', '"In the shop" = sedang di bengkel. Jadi Mark tidak bisa mengantar.'),
 ('M', "I don't know how you manage to work and take five courses.", "Neither do I, to be honest.", 'What does the woman mean?',
  ['She finds her schedule very difficult too.', 'She is not taking five courses.', 'She does not work.', 'She manages easily.'], 'A', '"Neither do I" = ia sendiri juga tidak tahu bagaimana bisa, artinya jadwalnya sangat berat.'),
 ('W', "The professor wants a ten-page report by Monday.", "Ten pages? She can't be serious.", 'What does the man mean?',
  ['He thinks the professor is joking.', 'He is surprised the report is so long.', 'He has already written it.', 'He will ask for more pages.'], 'B', '"She can\'t be serious" = ungkapan kaget/tidak percaya pada beratnya tugas, bukan benar-benar mengira bercanda.'),
 ('M', "Have you decided which graduate program to apply to?", "I've narrowed it down to two.", 'What does the woman mean?',
  ['She has chosen one program.', 'She is considering two programs.', 'She has not started looking.', 'She was rejected by two programs.'], 'B', '"Narrow it down to two" = menyaring pilihan sampai tinggal dua.'),
 ('W', "You must be relieved that your presentation is over.", "You can say that again.", 'What does the man mean?',
  ['He wants to present again.', 'He strongly agrees.', 'He did not hear her.', 'He is worried about the result.'], 'B', 'Idiom "You can say that again" = setuju sekali, bukan minta diulang.'),
 ('M', "I'm thinking of dropping my French class.", "Before you do, why not talk to the tutor at the language center?", 'What does the woman suggest?',
  ['Dropping the class immediately', 'Getting help before deciding', 'Changing to Spanish', 'Studying alone'], 'B', '"Before you do, why not ..." = saran mencari bantuan tutor sebelum memutuskan.'),
 ('W', "Was the field trip worth getting up so early?", "Every minute of it.", 'What does the man mean?',
  ['The trip was very worthwhile.', 'The trip was too long.', 'He arrived late.', 'He did not go.'], 'A', '"Every minute of it" = sepenuhnya sepadan.'),
 ('M', "Our project data is due tomorrow, and we're missing half the measurements.", "Then we'd better burn the midnight oil.", 'What does the woman suggest?',
  ['Asking for an extension', 'Working late into the night', 'Turning in half the data', 'Starting a new project'], 'B', 'Idiom "burn the midnight oil" = bekerja sampai larut malam.'),
 ('W', "I wonder if the café on Elm Street is still open.", "It closed down months ago.", 'What does the man say about the café?',
  ['It is open late.', 'It is no longer in business.', 'It moved to Elm Street.', 'It closes early.'], 'B', '"Closed down" = tutup permanen, berbeda dengan "closed" sementara.'),
 ('M', "Did you get the scholarship you applied for?", "I'm still waiting to hear back.", 'What does the woman mean?',
  ['She received the scholarship.', 'She has not received an answer yet.', 'She did not apply.', 'She was rejected.'], 'B', '"Waiting to hear back" = menunggu jawaban.'),
 ('W', "Could you look over my essay before I submit it?", "I'd be glad to, as soon as I finish grading these lab reports.", 'What will the man probably do first?',
  ['Read her essay', 'Grade the lab reports', 'Submit the essay', 'Leave the office'], 'B', 'Ia mau membantu, tetapi "as soon as I finish grading" = menyelesaikan laporan lab dulu.'),
 ('M', "The new parking rules are so confusing.", "Tell me about it. I got a ticket yesterday.", 'What does the woman imply?',
  ['She also finds the rules confusing.', 'She wants him to explain the rules.', 'She never drives to campus.', 'She likes the new rules.'], 'A', '"Tell me about it" = idiom setuju (bukan minta dijelaskan). Ia bahkan kena tilang.'),
 ('W', "Isn't it Professor Moore who teaches the ecology seminar?", "Not this term. She's on leave until spring.", 'What does the man say about Professor Moore?',
  ['She is teaching the seminar this term.', 'She is away until spring.', 'She has retired.', 'She teaches only in spring.'], 'B', '"On leave until spring" = cuti sampai musim semi, jadi tidak mengajar semester ini.'),
 ('M', "That documentary about the deep ocean was fascinating.", "I'll say. I had no idea so much life existed down there.", 'What does the woman mean?',
  ['She agrees the documentary was interesting.', 'She did not watch it.', 'She thinks it was inaccurate.', 'She wants to make a documentary.'], 'A', '"I\'ll say" = setuju kuat. Ia juga terpukau.'),
]

CONV1 = """NARRATOR: Part B. Directions: In this part of the test, you will hear longer conversations. After each conversation, you will hear several questions. Questions 31 through 34. Listen to a conversation between a student and her academic advisor.
WOMAN: Thanks for seeing me, Dr. Harris. I'm hoping to add a minor in environmental policy, but I'm worried it'll delay my graduation.
MAN: Let's look at your record. You're a junior in economics, and you've already taken two of the five courses the minor requires, because they count as economics electives too.
WOMAN: Oh, I didn't realize those counted.
MAN: They do. So you'd need three more. The problem is that the policy seminar is only offered in the fall, and it has a prerequisite, Introduction to Public Law.
WOMAN: Could I take both in the fall?
MAN: Normally, no. But if you take Public Law over the summer, online, you could take the seminar in the fall and the last course in the spring. You'd graduate on time.
WOMAN: The summer course isn't free, though, is it?
MAN: No, but the department offers a small grant for students who take required summer courses. The application deadline is the fifteenth of next month.
WOMAN: Great. I'll fill it out this week."""

CONV2 = """NARRATOR: Questions 35 through 38. Listen to a conversation between two students working on a research project.
MAN: Lena, I've finished the first draft of the survey on how students use the campus gym. I think we should send it to all eight thousand undergraduates.
WOMAN: All of them? The ethics committee approved a sample of five hundred, not the whole student body.
MAN: Right, I forgot. Five hundred it is. But won't that be too small?
WOMAN: Not if the sample is random. Dr. Okafor said a random sample of five hundred is more reliable than a large group of volunteers, because people who volunteer tend to be the ones who already use the gym.
MAN: That makes sense. What about question twelve? I asked people how often they exercise per week.
WOMAN: The problem is that people tend to overestimate that. It might be better to ask them to record their visits for one week.
MAN: That'll take longer, though. Our report is due in five weeks.
WOMAN: If we send the survey out on Monday, we'll still have three weeks for the analysis. I'll ask Dr. Okafor about it after class tomorrow."""

TALK1 = """NARRATOR: Part C. Directions: In this part of the test, you will hear several talks. After each talk, you will hear some questions. Questions 39 through 42. Listen to part of a lecture in a geology class.
MAN: Today I want to talk about a phenomenon that puzzled geologists for decades: the so-called sailing stones of Racetrack Playa, a dry lakebed in Death Valley, California. Rocks there, some weighing more than three hundred kilograms, leave long trails behind them across the flat ground, yet nobody had ever seen one move. Early explanations focused on strong winds alone, but calculations showed that the wind there was far too weak to push such heavy rocks across dry mud. In 2014, a team of researchers finally solved the mystery by placing GPS devices on several rocks and setting up cameras. They discovered that the rocks move only under a rare combination of conditions. First, a shallow layer of rainwater must cover the lakebed. Then, the water must freeze overnight into thin sheets of ice. When the sun melts the ice the next day, the sheets break up, and light winds push the floating ice against the rocks, which slowly slide forward, sometimes for several minutes. So the answer was not powerful wind, but thin ice and patience."""

TALK2 = """NARRATOR: Questions 43 through 46. Listen to part of a talk in an economics class.
WOMAN: Last week we discussed how prices are set in competitive markets. Today I'd like to introduce a concept from behavioral economics called the anchoring effect. Anchoring occurs when people rely too heavily on the first piece of information they receive when making a decision. In a well-known experiment, participants were asked to write down the last two digits of their social security number and then bid on items such as wine and computer equipment. Those with higher numbers consistently offered significantly more money, even though the numbers obviously had nothing to do with the value of the items. Retailers use anchoring constantly. A store might display a jacket with an original price of three hundred dollars crossed out and replaced by a sale price of one hundred and fifty. Whether or not anyone ever paid three hundred, the first number makes the second look like a bargain. Interestingly, research suggests that even experts, such as real estate agents, are influenced by anchors, although they tend to deny it. For Thursday, please read chapter seven, which discusses ways consumers can reduce the effect."""

TALK3 = """NARRATOR: Questions 47 through 50. Listen to part of a lecture in an art history class.
MAN: When we think of fresco painting, we usually think of the Italian Renaissance, but the technique is much older. A true fresco, or buon fresco, is created by applying pigment mixed with water onto wet lime plaster. As the plaster dries, a chemical reaction binds the pigment into the wall itself, which is why true frescoes can survive for centuries. The difficulty is time. An artist has only a few hours before the plaster sets, so a large wall had to be divided into sections called giornate, an Italian word meaning a day's work. Each morning, plasterers prepared only as much fresh surface as the painter could finish that day. If you look closely at Michelangelo's ceiling in the Sistine Chapel, you can still see the faint seams between these sections; experts have counted roughly four hundred and fifty of them. Mistakes were extremely difficult to correct. Usually, the plaster had to be cut away and the section painted again. Because of this, painters often used a technique called secco, painting on dry plaster, for final details, although these details tend to flake off over time."""

LONG = [
 ('Adding a minor', CONV1, [
  ('What is the woman\'s main concern?', ['Paying for her tuition', 'Whether adding a minor will delay her graduation', 'Changing her major to environmental policy', 'Finding a summer job'], 'B', '"I\'m worried it\'ll delay my graduation."'),
  ('Why has the woman already completed two of the required courses?', ['She took them in high school.', 'They also counted as economics electives.', 'The advisor waived them.', 'She took them online last summer.'], 'B', '"Because they count as economics electives too."'),
  ('What does the advisor suggest?', ['Taking Public Law online during the summer', 'Taking all three courses in the fall', 'Postponing graduation by a semester', 'Dropping the minor'], 'A', 'Ambil Public Law daring di musim panas agar seminar bisa diambil di musim gugur.'),
  ('What will the woman probably do this week?', ['Register for the seminar', 'Apply for a department grant', 'Meet the professor of Public Law', 'Change her major'], 'B', 'Ia akan mengisi formulir hibah: "I\'ll fill it out this week." Batasnya tanggal 15 bulan depan, bukan minggu ini (pengecoh waktu).'),
 ]),
 ('Survey design', CONV2, [
  ('How many students will the speakers survey?', ['Fifty', 'Five hundred', 'Five thousand', 'Eight thousand'], 'B', 'Pria mengusulkan 8.000, tetapi dikoreksi: komite etik menyetujui sampel 500. "Five hundred it is."'),
  ('According to the woman, why is a random sample better than volunteers?', ['It is cheaper.', 'Volunteers tend to be people who already use the gym.', 'Volunteers answer too slowly.', 'The ethics committee forbids volunteers.'], 'B', '"People who volunteer tend to be the ones who already use the gym" = bias sampel.'),
  ('What problem does the woman see with question twelve?', ['It is too long.', 'People tend to overestimate how often they exercise.', 'It asks for personal information.', 'It duplicates another question.'], 'B', '"People tend to overestimate that." Ia mengusulkan pencatatan kunjungan selama seminggu.'),
  ('What will the woman do tomorrow?', ['Send out the survey', 'Talk to Dr. Okafor', 'Submit the report', 'Visit the gym'], 'B', '"I\'ll ask Dr. Okafor about it after class tomorrow." Survei dikirim Senin.'),
 ]),
 ('Sailing stones', TALK1, [
  ('What is the lecture mainly about?', ['How deserts form', 'An explanation for the movement of rocks in a dry lakebed', 'The use of GPS in geology', 'Strong winds in Death Valley'], 'B', 'Kuliah membahas misteri batu yang bergerak di Racetrack Playa dan pemecahannya.'),
  ('Why did geologists reject the early explanation?', ['Nobody had measured the rocks.', 'The wind was too weak to move the rocks over dry ground.', 'The rocks were too small.', 'There was never any water.'], 'B', '"The wind there was far too weak to push such heavy rocks across dry mud."'),
  ('How did the researchers solve the mystery?', ['By moving the rocks themselves', 'By attaching GPS devices and using cameras', 'By studying old photographs', 'By measuring rainfall only'], 'B', '"Placing GPS devices on several rocks and setting up cameras."'),
  ('What is the final step that makes the rocks move?', ['Heavy rain washes them forward.', 'Melting ice sheets pushed by light winds press against them.', 'Strong winds lift them.', 'The ground freezes and cracks.'], 'B', 'Es tipis pecah saat mencair, lalu angin ringan mendorong lembaran es ke batu. Kesimpulan dosen: "not powerful wind, but thin ice".'),
 ]),
 ('Anchoring effect', TALK2, [
  ('What is the main topic of the talk?', ['How competitive markets set prices', 'A tendency to rely too much on initial information', 'The history of retail sales', 'Social security numbers'], 'B', 'Definisi anchoring: "rely too heavily on the first piece of information".'),
  ('What did the experiment with social security numbers show?', ['People with higher numbers offered more money.', 'People bid randomly.', 'Experts were not influenced.', 'Wine was valued more than computers.'], 'A', '"Those with higher numbers consistently offered significantly more money".'),
  ('Why does the speaker mention a jacket with a crossed-out price?', ['To show how stores use anchoring', 'To explain how sales taxes work', 'To criticize expensive clothing', 'To describe a real purchase she made'], 'A', 'Harga coret menjadi jangkar yang membuat harga diskon terlihat murah.'),
  ('What does the speaker imply about experts?', ['They are immune to anchoring.', 'They are influenced but often do not admit it.', 'They invented the concept.', 'They should set all prices.'], 'B', '"Even experts ... are influenced by anchors, although they tend to deny it."'),
 ]),
 ('Fresco painting', TALK3, [
  ('What makes a true fresco last for centuries?', ['A protective varnish', 'A chemical reaction that binds pigment into the plaster', 'The use of oil paint', 'The dry climate of Italy'], 'B', '"As the plaster dries, a chemical reaction binds the pigment into the wall itself".'),
  ('What does the word "giornate" refer to?', ['Sections painted in a single day', 'Assistants who mixed pigment', 'Tools for applying plaster', 'Dry plaster details'], 'A', 'Giornate = "a day\'s work", bagian dinding yang diselesaikan dalam sehari.'),
  ('Why does the speaker mention the Sistine Chapel ceiling?', ['To show that the seams between sections can still be seen', 'To prove that Michelangelo used only secco', 'To describe a restoration project', 'To compare Italian and Greek art'], 'A', 'Sambungan samar antarbagian masih terlihat, sekitar 450.'),
  ('What is a disadvantage of the secco technique?', ['It takes too long.', 'Details tend to flake off over time.', 'It requires wet plaster.', 'It cannot use color.'], 'B', '"These details tend to flake off over time."'),
 ]),
]

STRUCTURE = [
 ('Seldom _____ such a rapid rise in sea temperatures in a single decade.', ['scientists have observed', 'have scientists observed', 'scientists observing', 'observed scientists'], 'B', 'Kata negatif "Seldom" di awal kalimat memicu inversi: have scientists observed.'),
 ('_____ by the committee, the proposal was sent back for revision.', ['Having been rejected', 'Rejecting', 'It was rejected', 'To reject'], 'A', 'Frasa partisip perfek pasif: proposal yang ditolak (pasif) sebelum dikirim kembali. Subjek yang sama dengan klausa utama.'),
 ('The professor insisted that every student _____ the safety training before entering the lab.', ['completes', 'complete', 'completed', 'will complete'], 'B', 'Subjunctive setelah "insist that": kata kerja dasar tanpa -s: complete.'),
 ('Not only _____ the first vaccine, but he also coined the word itself.', ['Edward Jenner developed', 'did Edward Jenner develop', 'Edward Jenner developing', 'developed Edward Jenner'], 'B', '"Not only" di awal kalimat diikuti inversi dengan "did": did Edward Jenner develop.'),
 ('Glaciers form in regions _____ more snow falls in winter than melts in summer.', ['which', 'where', 'that', 'whose'], 'B', 'Keterangan tempat (regions) + klausa lengkap: where.'),
 ('_____ the expedition had been carefully planned, several members fell ill in the first week.', ['Despite', 'Even though', 'Because of', 'In spite'], 'B', 'Diikuti klausa lengkap, menyatakan pertentangan: Even though. "Despite" diikuti kata benda.'),
 ('The data were so inconsistent _____ the researchers had to repeat the entire study.', ['as', 'that', 'than', 'which'], 'B', 'Pola "so + adjektiva + that".'),
 ('Copper, _____ excellent conductor of electricity, is widely used in wiring.', ['is an', 'an', 'which an', 'it is an'], 'B', 'Appositive (keterangan sisipan) tanpa kata kerja: "an excellent conductor".'),
 ('Had the bridge been inspected earlier, the accident _____.', ['could be prevented', 'might have been prevented', 'would prevent', 'is prevented'], 'B', 'Conditional tipe 3 terbalik (Had + subjek + V3): klausa utama would/might/could have + V3.'),
 ('The more complex a language\'s grammar, _____ for adults to learn.', ['it is harder', 'the harder it is', 'harder is it', 'the hardest'], 'B', 'Perbandingan ganda: "The more ..., the harder it is".'),
 ('Most of the early settlers, _____ had little farming experience, struggled through the first winter.', ['who', 'whom', 'they', 'which'], 'A', 'Kata ganti relatif subjek untuk orang: who. "Whom" untuk objek.'),
 ('It was not until the invention of the telescope _____ astronomers could observe the moons of Jupiter.', ['when', 'that', 'so', 'then'], 'B', 'Pola tetap "It was not until ... that ...".'),
 ('_____ in the nineteenth century, the theory remained controversial for decades.', ['Although proposed', 'Although it proposing', 'Despite proposed', 'Proposing'], 'A', 'Klausa keterangan tereduksi: Although (it was) proposed. Subjeknya sama (the theory).'),
 ('The museum\'s collection includes paintings, sculptures, and _____.', ['ancient manuscripts', 'manuscripts that are being ancient', 'to collect manuscripts', 'manuscripts ancient'], 'A', 'Paralel: tiga kata benda (paintings, sculptures, ancient manuscripts).'),
 ('So effective _____ that it was adopted by hospitals across the country.', ['the new treatment was', 'was the new treatment', 'the new treatment', 'being the new treatment'], 'B', '"So + adjektiva" di awal kalimat memicu inversi: So effective was the new treatment that ...'),
]

WRITTEN = [
 ('The {A:number} of applicants for the program {B:have} increased {C:steadily} {D:since 2015}.', 'B', '"The number of ..." tunggal, jadi "has increased". Bandingkan "A number of" yang jamak.'),
 ('{A:Although} the results were {B:promising}, {C:but} the researchers {D:remained cautious}.', 'C', '"Although" dan "but" tidak dipakai bersamaan. Hapus "but".'),
 ('The {A:economical} benefits of the new policy {B:were} {C:greater} than {D:expected}.', 'A', '"Economical" = hemat. Yang dimaksud terkait ekonomi: economic.'),
 ('Neither the director {A:nor} the board members {B:was} {C:aware} of the {D:error}.', 'B', '"Neither ... nor" mengikuti subjek terdekat: "the board members" (jamak) jadi "were".'),
 ('The study {A:found} that children {B:who read} regularly {C:tends} to {D:have} larger vocabularies.', 'C', 'Subjek klausa "children" jamak, jadi "tend".'),
 ('{A:Despite of} the heavy rain, the {B:outdoor} concert {C:went} {D:ahead as planned}.', 'A', '"Despite" tanpa "of" (atau "In spite of").'),
 ('The phenomenon was {A:first} {B:describing} by a {C:Danish} physicist {D:in 1820}.', 'B', 'Pasif: "was first described". Fenomena tidak mendeskripsikan, tetapi dideskripsikan.'),
 ('Dolphins use {A:echolocation} to find food, {B:navigate}, and {C:communicating} with {D:one another}.', 'C', 'Paralel setelah "to": find, navigate, and communicate.'),
 ('{A:Few} scientists {B:doubt} that the climate {C:has changing} significantly {D:over the past century}.', 'C', 'Present perfect: "has changed". Atau progresif "has been changing".'),
 ('The {A:amount} of {B:students} attending the lecture {C:was} {D:surprisingly} small.', 'A', '"Students" dapat dihitung, jadi "number", bukan "amount".'),
 ('It is {A:essential} that each participant {B:signs} the consent form {C:before} the {D:interview}.', 'B', 'Subjunctive setelah "It is essential that": kata kerja dasar "sign".'),
 ('The {A:Roman} aqueducts were so {B:well} built {C:that} many {D:are still use} today.', 'D', 'Pasif: "are still used".'),
 ('{A:Having finished} the experiment, the {B:results} {C:were analyzed} by {D:the team}.', 'B', 'Dangling modifier: yang menyelesaikan eksperimen adalah tim, bukan hasil. Subjeknya harus "the team" (the team analyzed the results).'),
 ('The {A:professor} {B:suggested} us {C:to revise} our {D:conclusions}.', 'B', '"Suggest" tidak memakai pola objek + to. Benar: suggested that we revise / suggested revising.'),
 ('The {A:older} of the three {B:bridges} {C:was built} {D:in 1874}.', 'A', 'Membandingkan tiga atau lebih memakai superlatif: the oldest.'),
 ('{A:Only} recently {B:researchers have begun} {C:to understand} {D:how} sleep affects memory.', 'B', '"Only recently" di awal kalimat memicu inversi: Only recently have researchers begun.'),
 ('The museum {A:houses} {B:a} collection of {C:rarely} {D:fossils}.', 'C', 'Menerangkan kata benda "fossils" butuh adjektiva: rare.'),
 ('{A:Unlike} most metals, mercury {B:is} liquid {C:in} room {D:temperatures}.', 'C', 'Ungkapan tetap: "at room temperature" (tunggal, dengan "at").'),
 ('Scientists {A:has} long {B:debated} {C:whether} the dinosaurs {D:were} warm-blooded.', 'A', 'Subjek "Scientists" jamak: have long debated.'),
 ('The novel, {A:which} was {B:published} in 1851, {C:were} {D:poorly received} at first.', 'C', 'Subjek utama "The novel" tunggal: was poorly received. Klausa "which ..." hanya sisipan.'),
 ('The {A:committee} has {B:not yet} {C:reach} a {D:decision}.', 'C', 'Present perfect: has not yet reached.'),
 ('Bees {A:play} a {B:crucial} role in {C:pollinate} many {D:food crops}.', 'C', 'Setelah preposisi "in" kata kerja berbentuk -ing: pollinating.'),
 ('The {A:city\'s} population {B:is} larger {C:than} {D:Paris}.', 'D', 'Perbandingan harus setara: population dengan population. Benar: than that of Paris / than Paris\'s.'),
 ('{A:Each} of the {B:paintings} in the exhibition {C:were} created {D:by} the same artist.', 'C', '"Each of ..." tunggal: was created.'),
 ('The {A:discovery} of penicillin {B:was} {C:largely} {D:accidentally}.', 'D', 'Setelah "was" (linking verb) dibutuhkan adjektiva: accidental.'),
]

R1 = """For much of the twentieth century, most scientists believed that the adult human brain was essentially fixed. Neurons, it was thought, could die but never be replaced, and the connections between them were largely settled by early adulthood. This view has since been overturned by research on what is now called neuroplasticity, the brain's capacity to reorganize itself in response to experience.

Some of the most striking evidence came from studies of London taxi drivers. To obtain a license, drivers must memorize the city's roughly twenty-five thousand streets, a process that takes three to four years. Brain scans revealed that the posterior hippocampus, a region involved in spatial memory, was significantly larger in experienced drivers than in comparable adults, and that its size correlated with years spent driving. Crucially, a follow-up study scanned trainees before and after their training and found that the growth occurred only in those who passed the examination, suggesting that the change was caused by learning rather than being a pre-existing trait.

Plasticity is not limited to learning new skills. After a stroke, for example, undamaged regions of the brain can sometimes take over functions previously performed by damaged areas, particularly when patients undergo intensive rehabilitation. Musicians, too, show enlarged areas of the cortex that control the fingers they use most.

Nevertheless, researchers caution against exaggerating the brain's flexibility. Plasticity declines with age, and some changes that occur in childhood cannot be fully reproduced later in life. Moreover, plasticity is not always beneficial: chronic pain, for instance, may partly result from the nervous system "learning" to send pain signals even after an injury has healed. The brain, in short, is neither fixed nor infinitely adaptable."""

R2 = """The domestication of the horse transformed human societies more profoundly than almost any other development before the industrial age. Horses made it possible to travel and trade over long distances, to farm larger areas, and to wage war on an unprecedented scale. Yet the question of where and when horses were first domesticated has proved remarkably difficult to answer.

For many years, the leading candidate was the Botai culture of northern Kazakhstan, which flourished around 3500 B.C.E. Archaeologists found enormous quantities of horse bones at Botai sites, along with pottery containing traces of mare's milk and teeth showing possible wear from bits. However, a genetic study published in 2018 delivered an unexpected verdict. The Botai horses turned out to be the ancestors not of modern domestic horses but of Przewalski's horses, long regarded as the last truly wild horses. Przewalski's horses, it appears, are in fact the descendants of escaped domestic animals.

The search therefore continued. In 2021, an international team analyzed the genomes of more than two hundred ancient horses and concluded that modern domestic horses descend from a population that lived in the western Eurasian steppe, near the lower Volga and Don rivers, around 2200 B.C.E. Within a few centuries, this lineage had spread across Asia and Europe, replacing almost all other horse populations. The researchers identified two genetic changes that may explain its success: one associated with a calmer temperament and another with a stronger backbone, both valuable traits in animals that carry riders.

These findings do not mean that earlier peoples, such as the Botai, never used horses. They may have herded or even ridden local horses. What the genetic evidence suggests is that those early experiments did not produce the animals that eventually spread across the world."""

R3 = """Among the most remarkable adaptations in the animal kingdom is the ability of certain frogs to survive being frozen. The wood frog, which ranges as far north as the Arctic Circle in North America, spends the winter on the forest floor beneath a thin layer of leaves. As temperatures drop below freezing, up to two-thirds of the water in its body turns to ice. Its heart stops beating, its breathing ceases, and by most measures it is clinically dead. Yet when spring arrives, the frog thaws and, within a few hours, resumes normal activity.

Freezing is usually fatal to living tissue because ice crystals that form inside cells puncture cell membranes, and because the loss of liquid water causes cells to shrink and collapse. The wood frog avoids these problems through a combination of strategies. When ice first touches its skin, the frog's liver begins converting stored starch into glucose at an extraordinary rate, flooding the blood with sugar at concentrations up to one hundred times the normal level. This glucose acts as a cryoprotectant: it lowers the freezing point inside cells and prevents them from losing too much water. As a result, ice forms only in the spaces between cells, not within them.

Researchers in medicine have taken a keen interest in the wood frog. Human organs for transplantation can currently be preserved for only a matter of hours, and many donated organs are lost because they cannot be transported in time. If the frog's methods could be reproduced, organs might be stored for weeks or months. Progress, however, has been slow. Glucose at the frog's concentrations would be toxic to most human tissue, and scientists are still searching for substances that offer similar protection without harmful side effects."""

R4 = """The rise of the modern newspaper in the early nineteenth century depended not only on editors and journalists but also on a series of technological innovations. Before 1800, newspapers were printed on hand-operated presses capable of producing perhaps two hundred and fifty sheets an hour. Because paper was made from linen rags, it was expensive, and newspapers were correspondingly costly. Most were read by merchants and the well-educated, often in coffee houses or reading rooms where a single copy might pass through dozens of hands.

The introduction of the steam-powered press transformed this situation. In 1814, The Times of London became the first newspaper printed on such a machine, which could produce over a thousand sheets an hour. Later improvements, particularly the rotary press, raised output to many thousands of copies an hour. At roughly the same time, the invention of machines that made paper in continuous rolls, followed in the mid-century by methods of producing paper from wood pulp, dramatically lowered the cost of the raw material.

The consequences were not merely economic. In 1833, the New York Sun began selling for a single penny, a fraction of the price of its competitors. To attract a mass readership, the so-called penny press emphasized crime, human-interest stories, and local news over political commentary. Because their low price did not cover the cost of production, these papers relied increasingly on advertising revenue, a model that would shape the newspaper industry for the next century and a half.

Critics at the time complained that cheap newspapers appealed to sensation rather than reason. Their defenders replied that, for the first time, ordinary working people had regular access to information about the society in which they lived."""

R5 = """Desert ecosystems are often imagined as barren expanses of sand, but in many arid regions the ground is covered by a living layer known as biological soil crust. These crusts, which may be only a few millimeters thick, are communities of cyanobacteria, lichens, mosses, and fungi that bind the surface particles of soil together. In some deserts, they cover as much as seventy percent of the ground.

The ecological importance of soil crusts is difficult to overstate. By binding particles together, they make the surface far more resistant to erosion by wind and water. Cyanobacteria within the crust also capture nitrogen from the atmosphere and convert it into forms that plants can use, which is particularly valuable in deserts, where nitrogen is scarce. In addition, the dark color of mature crusts absorbs heat, and some studies suggest that crusts influence how much rainwater soaks into the ground, although the direction of this effect appears to vary from one region to another.

Despite their resilience to drought and extreme temperatures, soil crusts are extraordinarily vulnerable to physical disturbance. A single footprint, tire track, or passing cow can crush the delicate structure, and recovery is remarkably slow. Visible crusts may return within a decade, but full recovery of the mosses and lichens can take several centuries. As a result, land managers in national parks often ask visitors to stay on marked trails, a request that many visitors initially find puzzling.

Climate change poses an additional threat. Experiments in which researchers artificially warmed crusts and altered the timing of rainfall have shown sharp declines in mosses and lichens, which were replaced by less effective cyanobacteria. Because crusts protect soil across vast areas, their loss could increase dust storms far beyond the deserts themselves."""

READING = [
 ('Neuroplasticity', R1, [
  ('What is the main purpose of the passage?', ['To describe evidence that the adult brain can change and the limits of that ability', 'To explain how taxi drivers are licensed in London', 'To argue that the brain is completely flexible', 'To describe treatments for chronic pain'], 'A', 'Paragraf 1-3 bukti plastisitas, paragraf 4 batasnya. Kesimpulan: "neither fixed nor infinitely adaptable". C bertentangan dengan paragraf terakhir.'),
  ('The word "overturned" in paragraph 1 is closest in meaning to', ['reversed', 'confirmed', 'published', 'ignored'], 'A', 'Pandangan lama "dibalikkan" oleh riset baru = reversed.'),
  ('According to the passage, how long does it take to learn London\'s streets?', ['One year', 'Three to four years', 'Ten years', 'Twenty-five years'], 'B', '"A process that takes three to four years." 25.000 adalah jumlah jalan.'),
  ('Why was the follow-up study of trainees important?', ['It showed that only drivers with large hippocampi applied.', 'It suggested that learning caused the brain change.', 'It proved that all trainees passed.', 'It showed that the change disappeared after training.'], 'B', 'Pertumbuhan hanya pada yang lulus, "suggesting that the change was caused by learning rather than being a pre-existing trait."'),
  ('The word "its" in paragraph 2 ("its size correlated") refers to', ['the posterior hippocampus', 'the city', 'the license', 'the examination'], 'A', 'Ukuran hipokampus posterior berkorelasi dengan lama menyetir.'),
  ('Why does the author mention musicians in paragraph 3?', ['To give another example of experience changing the brain', 'To contrast them with stroke patients', 'To show that plasticity is harmful', 'To explain how music is learned'], 'A', 'Musisi punya area korteks jari yang membesar, contoh lain plastisitas di luar belajar jalan.'),
  ('According to the passage, recovery after a stroke is more likely when patients', ['are young children', 'receive intensive rehabilitation', 'learn a musical instrument', 'avoid physical activity'], 'B', '"Particularly when patients undergo intensive rehabilitation."'),
  ('The word "exaggerating" in paragraph 4 is closest in meaning to', ['overstating', 'measuring', 'questioning', 'explaining'], 'A', 'Melebih-lebihkan = overstating.'),
  ('What does the author suggest about chronic pain?', ['It is caused only by unhealed injuries.', 'It may be an example of harmful plasticity.', 'It can be cured by learning.', 'It affects mainly musicians.'], 'B', '"Plasticity is not always beneficial: chronic pain ... may partly result from the nervous system \'learning\' ..."'),
  ('Which of the following can be inferred from the passage?', ['Some brain changes are easier to achieve in childhood than in adulthood.', 'Adults cannot learn new skills.', 'Taxi drivers have better memories than musicians.', 'Neurons are replaced every year.'], 'A', '"Some changes that occur in childhood cannot be fully reproduced later in life."'),
 ]),
 ('The domestication of the horse', R2, [
  ('What is the passage mainly about?', ['Research into where and when modern horses were domesticated', 'How horses were used in warfare', 'The lifestyle of the Botai culture', 'Differences between wild and domestic animals'], 'A', 'Teks membahas pencarian asal domestikasi kuda modern dan bukti genetiknya.'),
  ('Which of the following was NOT found at Botai sites?', ['Horse bones', 'Traces of mare\'s milk in pottery', 'Teeth with possible bit wear', 'Horse genomes from the Volga region'], 'D', 'Genom dari wilayah Volga adalah studi 2021, bukan temuan di situs Botai.'),
  ('The word "verdict" in paragraph 2 is closest in meaning to', ['conclusion', 'question', 'method', 'delay'], 'A', '"Verdict" = putusan/kesimpulan.'),
  ('What did the 2018 genetic study reveal?', ['Botai horses were ancestors of modern domestic horses.', 'Botai horses were ancestors of Przewalski\'s horses.', 'Przewalski\'s horses were never domesticated.', 'The Botai did not keep horses.'], 'B', '"Ancestors not of modern domestic horses but of Przewalski\'s horses".'),
  ('It can be inferred that Przewalski\'s horses', ['are not truly wild in origin', 'were domesticated in 2200 B.C.E.', 'live only in the Volga region', 'are the ancestors of all modern horses'], 'A', 'Mereka keturunan hewan domestik yang lepas, jadi asal-usulnya tidak benar-benar liar.'),
  ('According to the 2021 study, where did the ancestors of modern domestic horses live?', ['In northern Kazakhstan', 'In the western Eurasian steppe', 'In western Europe', 'In central Asia near the Botai'], 'B', '"In the western Eurasian steppe, near the lower Volga and Don rivers".'),
  ('The word "lineage" in paragraph 3 is closest in meaning to', ['line of descent', 'trade route', 'type of saddle', 'river valley'], 'A', 'Garis keturunan = line of descent.'),
  ('What genetic changes may explain the success of the new horse population?', ['Larger size and faster speed', 'A calmer temperament and a stronger backbone', 'Better eyesight and hearing', 'Resistance to disease and cold'], 'B', '"One associated with a calmer temperament and another with a stronger backbone".'),
  ('Why does the author mention that the Botai may have ridden local horses?', ['To clarify that the findings do not rule out earlier horse use', 'To prove that the Botai domesticated modern horses', 'To criticize the 2021 study', 'To explain why horse bones were found'], 'A', 'Paragraf terakhir: temuan genetik tidak berarti orang Botai tidak pernah memakai kuda.'),
  ('Which statement best reflects the author\'s attitude toward the genetic evidence?', ['It has changed earlier conclusions significantly.', 'It is too limited to be useful.', 'It confirms the Botai theory.', 'It is less reliable than pottery evidence.'], 'A', 'Studi genetik membalik kandidat lama (Botai) dan menunjuk lokasi baru.'),
 ]),
 ('Frozen frogs', R3, [
  ('What is the passage mainly about?', ['How the wood frog survives freezing and why scientists study it', 'Where wood frogs live', 'Problems with organ transplantation in general', 'Why most animals die in winter'], 'A', 'Paragraf 1-2 mekanisme bertahan beku, paragraf 3 minat dunia medis.'),
  ('According to paragraph 1, what happens to the wood frog in winter?', ['It migrates south.', 'Much of its body water turns to ice.', 'It hides deep underground.', 'Its heart beats faster.'], 'B', '"Up to two-thirds of the water in its body turns to ice."'),
  ('The phrase "by most measures" in paragraph 1 suggests that the frog', ['appears dead according to usual signs of life', 'is measured by scientists every day', 'is larger than other frogs', 'is completely healthy'], 'A', 'Jantung dan napas berhenti, jadi menurut ukuran biasa ia tampak mati.'),
  ('According to the passage, why is freezing usually fatal to tissue?', ['Ice crystals damage cell membranes, and cells lose water.', 'Cold temperatures stop digestion.', 'Glucose becomes toxic.', 'Oxygen cannot reach the brain.'], 'A', 'Kristal es menusuk membran sel dan sel kehilangan air lalu mengerut.'),
  ('The word "puncture" in paragraph 2 is closest in meaning to', ['pierce', 'repair', 'cover', 'cool'], 'A', 'Menusuk/melubangi = pierce.'),
  ('What triggers the production of glucose in the frog?', ['Ice touching its skin', 'The arrival of spring', 'Lack of food', 'Its heart stopping'], 'A', '"When ice first touches its skin, the frog\'s liver begins converting stored starch into glucose".'),
  ('What is the result of the glucose?', ['Ice forms only between cells rather than inside them.', 'The frog never freezes at all.', 'The frog\'s heart keeps beating.', 'The liver stops working.'], 'A', '"As a result, ice forms only in the spaces between cells, not within them."'),
  ('Why are medical researchers interested in the wood frog?', ['Its methods might help preserve human organs longer.', 'It can be used as a source of glucose.', 'It carries diseases that affect humans.', 'Its liver can be transplanted.'], 'A', 'Bila caranya bisa ditiru, organ dapat disimpan berminggu-minggu atau berbulan-bulan.'),
  ('The word "toxic" in paragraph 3 is closest in meaning to', ['poisonous', 'useful', 'cold', 'rare'], 'A', 'Toxic = beracun.'),
  ('What can be inferred about current research on organ preservation?', ['A safe substitute for the frog\'s glucose has not yet been found.', 'Organs can already be stored for months.', 'Glucose is safe for all human tissue.', 'Researchers have stopped studying frogs.'], 'A', '"Scientists are still searching for substances that offer similar protection without harmful side effects."'),
 ]),
 ('Technology and the newspaper', R4, [
  ('What is the main idea of the passage?', ['Technological changes made newspapers cheaper and changed their content and readership.', 'The Times was the most important newspaper of the nineteenth century.', 'Advertising ruined the newspaper industry.', 'Paper made from rags was superior to wood pulp paper.'], 'A', 'Teknologi cetak dan kertas menurunkan harga, lalu penny press mengubah isi dan pembaca.'),
  ('According to paragraph 1, why were newspapers expensive before 1800?', ['Paper was made from costly linen rags.', 'Journalists were paid very well.', 'Governments taxed them heavily.', 'They were printed in color.'], 'A', '"Because paper was made from linen rags, it was expensive".'),
  ('The phrase "pass through dozens of hands" in paragraph 1 means that a copy', ['was read by many people', 'was easily damaged', 'was sold many times', 'was written by many authors'], 'A', 'Satu eksemplar dibaca bergantian oleh banyak orang di kedai kopi atau ruang baca.'),
  ('What was significant about The Times in 1814?', ['It was the first newspaper printed on a steam-powered press.', 'It was the first newspaper sold for a penny.', 'It invented the rotary press.', 'It stopped printing political news.'], 'A', '"The first newspaper printed on such a machine".'),
  ('The word "dramatically" in paragraph 2 is closest in meaning to', ['greatly', 'slowly', 'secretly', 'temporarily'], 'A', 'Menurunkan biaya secara drastis = greatly.'),
  ('Which development lowered the cost of paper?', ['Machines that produced paper in continuous rolls and the use of wood pulp', 'The use of linen rags', 'Hand-operated presses', 'Coffee houses buying in bulk'], 'A', 'Mesin kertas gulungan dan kertas dari pulp kayu.'),
  ('Why did the penny press emphasize crime and human-interest stories?', ['To attract a large number of readers', 'Because political news was banned', 'Because journalists disliked politics', 'To reduce printing costs'], 'A', '"To attract a mass readership".'),
  ('How did penny newspapers cover their costs?', ['By relying on advertising', 'By charging high prices', 'By receiving government money', 'By printing fewer copies'], 'A', '"These papers relied increasingly on advertising revenue".'),
  ('The word "their" in paragraph 4 ("Their defenders") refers to', ['cheap newspapers', 'critics', 'working people', 'editors'], 'A', 'Pembela surat kabar murah.'),
  ('What can be inferred about the author\'s view of the penny press?', ['The author presents both criticism and a positive effect.', 'The author believes it was purely harmful.', 'The author thinks it had no lasting effect.', 'The author prefers newspapers before 1800.'], 'A', 'Paragraf terakhir menyajikan kritik dan pembelaan (akses informasi bagi pekerja) tanpa memihak penuh. Model iklan disebut bertahan 150 tahun, jadi C salah.'),
 ]),
 ('Biological soil crusts', R5, [
  ('What is the passage mainly about?', ['The importance and vulnerability of biological soil crusts', 'How deserts are formed', 'Types of moss in national parks', 'The causes of dust storms worldwide'], 'A', 'Teks membahas apa itu kerak tanah, manfaatnya, kerentanannya, dan ancaman iklim.'),
  ('The word "bind" in paragraph 1 is closest in meaning to', ['hold together', 'break apart', 'heat up', 'wash away'], 'A', 'Mengikat partikel = hold together.'),
  ('According to the passage, soil crusts can cover up to', ['ten percent of the ground in some deserts', 'seventy percent of the ground in some deserts', 'all desert ground', 'a few millimeters of desert'], 'B', '"In some deserts, they cover as much as seventy percent of the ground." Beberapa milimeter adalah ketebalannya.'),
  ('Why is nitrogen capture by cyanobacteria especially valuable in deserts?', ['Nitrogen is scarce there.', 'Desert plants do not need nitrogen.', 'It keeps the soil cool.', 'It prevents rain from soaking in.'], 'A', '"Particularly valuable in deserts, where nitrogen is scarce."'),
  ('What does the passage say about the effect of crusts on rainwater?', ['It varies from one region to another.', 'Crusts always prevent water from soaking in.', 'Crusts always increase water absorption.', 'Crusts have no effect on water.'], 'A', '"The direction of this effect appears to vary from one region to another."'),
  ('The word "vulnerable" in paragraph 3 is closest in meaning to', ['easily harmed', 'very strong', 'widely spread', 'slowly growing'], 'A', 'Rentan = easily harmed.'),
  ('According to paragraph 3, full recovery of mosses and lichens may take', ['less than a year', 'about a decade', 'several centuries', 'one season'], 'C', '"Full recovery of the mosses and lichens can take several centuries." Satu dekade hanya untuk kerak yang terlihat.'),
  ('Why do visitors find the request to stay on trails "puzzling"?', ['They may not realize the ground is covered by living crusts.', 'The trails are poorly marked.', 'They are not allowed to enter parks.', 'The crusts are dangerous to touch.'], 'A', 'Paragraf awal: gurun sering dikira pasir kosong. Pengunjung tidak menyadari ada lapisan hidup.'),
  ('What did warming experiments show?', ['Mosses and lichens declined and were replaced by cyanobacteria.', 'Crusts grew faster.', 'Lichens replaced cyanobacteria.', 'Rainfall increased.'], 'A', '"Sharp declines in mosses and lichens, which were replaced by less effective cyanobacteria."'),
  ('What can be inferred from the final sentence of the passage?', ['The loss of soil crusts could affect areas outside deserts.', 'Dust storms only occur in deserts.', 'Soil crusts cause dust storms.', 'Climate change will end dust storms.'], 'A', '"Increase dust storms far beyond the deserts themselves."'),
 ]),
]

build({
    'file': 'toefl-itp-pro1.json', 'code': 'ITP-PRO1', 'prefix': 'ITP', 'media_prefix': 'itp-pro1', 'salt': 5, 'difficulty': 'pro', 'ordering': 42, 'requires_pro': True,
    'slug': 'toefl-itp-pro-1', 'title': 'TOEFL ITP · Pro 1',
    'description': 'TOEFL ITP Level 1 tingkat Pro: implikasi dan idiom di Listening, grammar lanjut (inversi, subjunctive, reduced clause), dan teks akademik padat. Buat yang ngejar 550+.',
    'part_a': PART_A, 'long': LONG, 'structure': STRUCTURE, 'written': WRITTEN, 'reading': READING,
})
