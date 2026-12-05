# Brief audio Listening Try Out (untuk Gemini)

> File ini dibuat otomatis oleh `database/data/tryout/tools/export_audio_brief.py`. Jangan edit bagian naskah
> secara manual; ubah naskah di skrip builder (`build_*.py`), jalankan builder, lalu jalankan skrip ini lagi.

## 1. Alur singkat (5 langkah)

1. Buka bagian **Master prompt** (no. 2) dan tempel ke Gemini, lalu tempel satu blok **naskah file** (no. 6).
2. Gemini membuat audio **persis** sesuai naskah, dengan suara dari tabel casting (no. 3).
3. Simpan hasilnya dengan **nama file yang sama persis** di `database/data/tryout/media/` (mp3, atau wav; wav otomatis
   diubah ke mp3 di langkah 4).
4. Jalankan `python3 database/data/tryout/tools/sync_audio.py` (butuh ffmpeg) untuk konversi wav dan memperbarui durasi
   di file set. Bila Gemini tidak bisa menjalankan ffmpeg: unggah mp3 saja dan ubah angka `duration` (detik) di
   `database/data/tryout/{set}.json` bagian `media.units.{KODE}`.
5. Commit + push ke `main` (pesan: `feat(tryout): rekaman Listening {set} part {n}`), lalu di server jalankan
   `php artisan db:seed --class=TryoutSetSeeder`. File yang berubah otomatis disalin ulang; jawaban mentee aman.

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
6. Pace: natural conversational speed (about 150 words per minute), slightly slower for the NARRATOR. Natural
   intonation, light hesitation is fine, no exaggerated acting.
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

### IELTS

Aksen: British English (mix in one Australian voice where a second speaker of the same gender is needed). Clear, natural, exam-like.

| Tag | Karakter | Suara Gemini dipilih |
|---|---|---|
| NARRATOR | Calm, neutral British male, slow and formal (like an exam announcer). | `Charon` |
| MAN | Adult British male, friendly, natural conversational pace. | `Orus` |
| WOMAN | Adult British female, warm and clear (receptionist / coordinator / student). | `Aoede` |
| MAN2 | Second male voice, Australian accent. | _isi_ |

### TOEFL_ITP

Aksen: North American English, classic TOEFL ITP style: clear, slightly slower than natural, neutral tone.

| Tag | Karakter | Suara Gemini dipilih |
|---|---|---|
| NARRATOR | Neutral American male announcer; also reads every spoken question ("What does the woman mean?"). | _isi_ |
| MAN | American male: student in dialogues, professor in Part C lectures. | _isi_ |
| WOMAN | American female: student, professor, or tutor; friendly and clear. | _isi_ |
| MAN2 | Second American male voice. | _isi_ |

### TOEFL

Aksen: North American English, natural campus tone.

| Tag | Karakter | Suara Gemini dipilih |
|---|---|---|
| NARRATOR | Neutral American male, clear instruction voice. | `Iapetus` |
| MAN | American male: student in conversations, professor in academic talks (calm lecturing tone). | `Puck` |
| WOMAN | American female: advisor / announcer / student, friendly and clear. | `Kore` |
| MAN2 | Second American male voice. | _isi_ |

## 4. Daftar file

| File | Set | Bagian | Durasi sintetis sekarang |
|---|---|---|---|
| `ielts1-listening-1.mp3` | IELTS Academic · Set 1 (Full Test) | Part 1 · Riverside Community Centre | 141 detik |
| `ielts1-listening-2.mp3` | IELTS Academic · Set 1 (Full Test) | Part 2 · Ashford Wildlife Park | 104 detik |
| `ielts1-listening-3.mp3` | IELTS Academic · Set 1 (Full Test) | Part 3 · Project on urban gardens | 120 detik |
| `ielts1-listening-4.mp3` | IELTS Academic · Set 1 (Full Test) | Part 4 · Lecture: the history of salt | 112 detik |
| `itp1-listening-1.mp3` | TOEFL ITP · Set 1 (Full Test) | Part A · Short conversations (1-30) | 326 detik |
| `itp1-listening-2.mp3` | TOEFL ITP · Set 1 (Full Test) | Part B · Conversation 1 (31-34) | 90 detik |
| `itp1-listening-3.mp3` | TOEFL ITP · Set 1 (Full Test) | Part B · Conversation 2 (35-38) | 80 detik |
| `itp1-listening-4.mp3` | TOEFL ITP · Set 1 (Full Test) | Part C · Talk 1 (39-42) | 93 detik |
| `itp1-listening-5.mp3` | TOEFL ITP · Set 1 (Full Test) | Part C · Talk 2 (43-46) | 76 detik |
| `itp1-listening-6.mp3` | TOEFL ITP · Set 1 (Full Test) | Part C · Talk 3 (47-50) | 83 detik |
| `toefl1-listening-1.mp3` | TOEFL iBT (format 2026) · Set 1 | Listen and Choose a Response | 32 detik |
| `toefl1-listening-2.mp3` | TOEFL iBT (format 2026) · Set 1 | Listen to a Conversation | 55 detik |
| `toefl1-listening-3.mp3` | TOEFL iBT (format 2026) · Set 1 | Listen to an Announcement | 27 detik |
| `toefl1-listening-4.mp3` | TOEFL iBT (format 2026) · Set 1 | Listen to an Academic Talk | 61 detik |

## 5. Cek kualitas sebelum push (wajib)

- [ ] Putar penuh sambil membaca naskah: tidak ada kata hilang/tambahan, terutama angka, nama, dan ejaan.
- [ ] Setiap jawaban di daftar "harus terdengar jelas" bisa ditulis benar oleh orang yang mendengar sekali.
- [ ] Pengecoh (koreksi, "not the Main Hall", "last year's dates") terdengar jelas, tidak terpotong.
- [ ] Suara tiap peran konsisten dari awal sampai akhir; tidak ada label speaker yang ikut dibaca.
- [ ] Tidak ada musik/efek/noise; volume rata antar file.
- [ ] Nama file sama persis; durasi di file set sudah diperbarui (sync_audio.py atau manual).
- [ ] Kerjakan soal Part itu dari audio baru (mode latihan) dan pastikan skor 100%.

## 6. Naskah per file

### `ielts1-listening-1.mp3`

- Set: IELTS Academic · Set 1 (Full Test) (`ielts-set1.json`), unit `IE1-L1`: Part 1 · Riverside Community Centre
- Speaker: MAN, NARRATOR, WOMAN (casting IELTS)

```text
NARRATOR: Part 1. You will hear a man phoning a community centre about an evening course. First, you have some time to look at questions 1 to 10. Now listen carefully and answer questions 1 to 10.
WOMAN: Good morning, Riverside Community Centre. How can I help you?
MAN: Hi. I saw your leaflet about evening courses and I'd like to enrol in one.
WOMAN: Of course. Which course are you interested in?
MAN: The photography course. Is it the one for beginners?
WOMAN: We actually have two. There's Film Photography on Mondays, and Digital Photography on Wednesdays. The digital one is for complete beginners.
MAN: Then I'll take the digital one, please.
WOMAN: Great. Can I take your full name?
MAN: James Holloway.
WOMAN: How do you spell your surname?
MAN: H, O, double L, O, W, A, Y.
WOMAN: Thank you. And your address?
MAN: Flat 3, 27 Marston Road.
WOMAN: Is that M, A, R, S, T, O, N?
MAN: That's right.
WOMAN: And a contact number?
MAN: My mobile is 0 7 9 4 6, 3 8 1, 5 2 0.
WOMAN: Was the last part 5 2 0 or 5 3 0?
MAN: 5 2 0.
WOMAN: Lovely. Now, the course starts on the twelfth of September. Oh, sorry, I'm looking at last year's dates. This year it begins on the ninth of September and runs for ten weeks.
MAN: And what time are the classes?
WOMAN: From seven o'clock until half past eight in the evening.
MAN: How much is it?
WOMAN: The full price is ninety-five pounds. Members of the centre pay seventy pounds.
MAN: I'm not a member, although I might join later.
WOMAN: Then it's ninety-five pounds for now.
MAN: Do I need to bring my own camera?
WOMAN: Yes, any digital camera is fine, even a basic one. You'll also need a memory card. We provide the editing software on our computers.
MAN: And where are the classes held?
WOMAN: In the Garden Room on the first floor. Not the Main Hall, that's for the dance classes.
MAN: Perfect.
WOMAN: Just one more thing. How did you hear about the course?
MAN: My neighbour recommended it. I only saw the leaflet afterwards.
WOMAN: Wonderful. I'll email you a confirmation today.
NARRATOR: That is the end of Part 1.
```

**Jawaban yang harus terdengar jelas:**

- Soal 1: **Digital**
- Soal 2: **Holloway**
- Soal 3: **Marston**
- Soal 4: **520**
- Soal 5: **9** (juga diterima: 9th, ninth, nine)
- Soal 6: **8.30** (juga diterima: 8:30, half past eight, 830, 8.30pm, 8:30pm)
- Soal 7: **95** (juga diterima: ninety-five, 95.00)
- Soal 8: **memory card**
- Soal 9: **Garden**
- Soal 10: **neighbour** (juga diterima: neighbor)

### `ielts1-listening-2.mp3`

- Set: IELTS Academic · Set 1 (Full Test) (`ielts-set1.json`), unit `IE1-L2`: Part 2 · Ashford Wildlife Park
- Speaker: NARRATOR, WOMAN (casting IELTS)

```text
NARRATOR: Part 2. You will hear a volunteer coordinator talking to new volunteers at a wildlife park. First, look at questions 11 to 20.
WOMAN: Good morning everyone, and welcome to Ashford Wildlife Park. I'm Helen, the volunteer coordinator. Before we walk around, let me tell you a little about the park.
WOMAN: Many visitors believe the park was once a royal hunting ground, because of the old stone gate. In fact, the land was a dairy farm until nineteen seventy-two, when the owners turned it into a home for injured animals.
WOMAN: Now, every volunteer must complete a short safety course before doing anything else. You don't need to buy a uniform, we give you one for free, and you can choose your own hours, so weekends are not compulsory.
WOMAN: People often ask which attraction is the most popular. Most guess the bird show, and it is very popular, but the otters actually bring in the most visitors. The butterfly house is lovely too, but it's mainly busy in summer.
WOMAN: Please note our opening times. We're open every day, but we close early, at three o'clock, on the first Monday of each month for staff training. On public holidays we stay open as normal.
WOMAN: Now, please look at the map. As you come through the entrance, the gift shop is immediately on your right, and first aid is on your left, next to the toilets.
WOMAN: Walk straight up the main path until you reach the fountain. To the west of the fountain, so on your left, is the café.
WOMAN: Opposite the café, on the other side of the fountain, is the Butterfly House.
WOMAN: If you carry on past the fountain to the very top of the park, the lake viewpoint is straight ahead of you.
WOMAN: And finally, the picnic area is in the top right-hand corner, close to the lake.
NARRATOR: That is the end of Part 2.
```

**Jawaban yang harus terdengar jelas:**

- Soal 11 (Originally, the land of the park was): a dairy farm.
- Soal 12 (Before starting work, every volunteer must): complete a safety course.
- Soal 13 (Which attraction brings in the most visitors?): the otters
- Soal 14 (The park closes early): on the first Monday of each month.
- Soal 15 (Label the map: Café): Area C
- Soal 16 (Label the map: First aid): Area A
- Soal 17 (Label the map: Butterfly House): Area D
- Soal 18 (Label the map: Picnic area): Area G
- Soal 19 (Label the map: Gift shop): Area B
- Soal 20 (Label the map: Lake viewpoint): Area F

### `ielts1-listening-3.mp3`

- Set: IELTS Academic · Set 1 (Full Test) (`ielts-set1.json`), unit `IE1-L3`: Part 3 · Project on urban gardens
- Speaker: MAN, NARRATOR, WOMAN (casting IELTS)

```text
NARRATOR: Part 3. You will hear two students, Maya and Tom, discussing their project on urban gardens. First, look at questions 21 to 30.
WOMAN: Tom, have you had a chance to look at the survey results yet?
MAN: I have. I was surprised. I expected most people to say they grow vegetables to save money, but the main reason was actually to reduce stress.
WOMAN: Yes, saving money came third, after spending time with neighbours.
MAN: Exactly. So I think our presentation should start with the stress findings.
WOMAN: Agreed. What about the sample size? Our tutor said forty responses was too small.
MAN: Well, we have sixty-two now, after the second round in the library. I think that's enough for a student project.
WOMAN: Me too. Now, the biggest problem the gardeners mentioned, was it the cost of tools?
MAN: Not really. Tools were mentioned, but the most common complaint was the lack of water near the plots. Some of them carry water from home.
WOMAN: That's a good point to include. And for our recommendation, should we suggest more land?
MAN: Land would be great, but it's unrealistic. I'd rather recommend shared rainwater tanks, which are cheap and solve the main complaint.
WOMAN: Good idea. And the format of the final report? The tutor said we could choose.
MAN: A short video would be fun, but I think a written report with photos is safer for marking.
WOMAN: Fine, a written report with photos then. Now, let's divide the remaining tasks.
WOMAN: I'm happy to contact the city council about land data.
MAN: OK. I'll edit the photos, since I took most of them.
WOMAN: What about the interviews with the gardeners? Shall we both transcribe them?
MAN: Yes, there are eight of them, so let's do four each.
WOMAN: And the bibliography? I've already started a list, so I'll finish it.
MAN: Great. Then I'll design the slides for the presentation.
NARRATOR: That is the end of Part 3.
```

**Jawaban yang harus terdengar jelas:**

- Soal 21 (According to the survey, the main reason people grow vegetables is to): reduce stress.
- Soal 22 (How many survey responses do the students have now?): 62
- Soal 23 (The gardeners' most common complaint was): the lack of water near the plots.
- Soal 24 (What will the students recommend?): shared rainwater tanks
- Soal 25 (The final report will be): a written report with photos.
- Soal 26 (Who will be responsible for contacting the city council?): Maya
- Soal 27 (Who will be responsible for editing the photos?): Tom
- Soal 28 (Who will be responsible for transcribing the interviews?): both Maya and Tom
- Soal 29 (Who will be responsible for finishing the bibliography?): Maya
- Soal 30 (Who will be responsible for designing the slides?): Tom

### `ielts1-listening-4.mp3`

- Set: IELTS Academic · Set 1 (Full Test) (`ielts-set1.json`), unit `IE1-L4`: Part 4 · Lecture: the history of salt
- Speaker: MAN, NARRATOR (casting IELTS)

```text
NARRATOR: Part 4. You will hear a lecture about the history of salt. First, look at questions 31 to 40.
MAN: Good afternoon. Today we're looking at a substance so common that we rarely think about it: salt.
MAN: For most of human history, salt was valuable mainly because it preserves food. Before refrigeration, meat and fish were packed in salt so that they could be stored through the winter.
MAN: The oldest known salt works were found in China, near a lake in the north of the country, and are around eight thousand years old.
MAN: In ancient Rome, salt was so important that the main road into the city was called the Via Salaria, which simply means the salt road.
MAN: It is often said that Roman soldiers were paid in salt. Historians now think this is a myth. However, the soldiers did receive an allowance to buy salt, and our modern word salary probably comes from this.
MAN: In the Middle Ages, salt was taxed by many governments. In France, the salt tax, called the gabelle, was so unpopular that it became one of the causes of the revolution.
MAN: There were two main ways to produce salt. Along the coast, people let seawater evaporate in shallow pools, using the heat of the sun and the wind. Inland, salt was mined from deep underground, where ancient seas had dried up.
MAN: In the nineteenth century, new railways made it much cheaper to transport salt, and its price fell sharply.
MAN: Today, only about six percent of the salt produced worldwide is eaten. The largest single use is in the chemical industry, and a large amount is spread on roads in winter to melt ice.
MAN: Finally, a health note. Doctors recommend that adults eat less than five grams of salt a day, but most people eat almost twice that amount, mainly from bread and processed food rather than from the salt shaker.
NARRATOR: That is the end of Part 4. You now have time to check your answers.
```

**Jawaban yang harus terdengar jelas:**

- Soal 31: **preserve** (juga diterima: keep)
- Soal 32: **lake**
- Soal 33: **road**
- Soal 34: **myth**
- Soal 35: **salary**
- Soal 36: **revolution**
- Soal 37: **evaporate**
- Soal 38: **railways** (juga diterima: railway, trains)
- Soal 39: **chemical**
- Soal 40: **processed**

### `itp1-listening-1.mp3`

- Set: TOEFL ITP · Set 1 (Full Test) (`toefl-itp-set1.json`), unit `IT1-LA`: Part A · Short conversations (1-30)
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)

```text
NARRATOR: Part A. Directions: In Part A you will hear short conversations between two people. After each conversation, you will hear a question about the conversation. The conversations and questions will not be repeated. After you hear a question, read the four possible answers and choose the best answer.
NARRATOR: Number 1.
WOMAN: I can't believe how long the line is at the cafeteria today.
MAN: Why don't we just grab something from the vending machine instead?
NARRATOR: What does the man suggest?
NARRATOR: Number 2.
MAN: Have you finished the reading for Professor Hall's class?
WOMAN: I've barely started.
NARRATOR: What does the woman mean?
NARRATOR: Number 3.
WOMAN: Could you lend me your notes from yesterday's lecture?
MAN: I would if I hadn't left them at home.
NARRATOR: What does the man imply?
NARRATOR: Number 4.
MAN: The bookstore is out of the textbook for chemistry.
WOMAN: You might try the library. They usually keep a copy on reserve.
NARRATOR: What does the woman suggest?
NARRATOR: Number 5.
WOMAN: Did you enjoy the concert last night?
MAN: I wish I had stayed home.
NARRATOR: What does the man mean?
NARRATOR: Number 6.
MAN: I'm thinking of taking five courses next semester.
WOMAN: Isn't that a bit much, with your part-time job?
NARRATOR: What does the woman imply?
NARRATOR: Number 7.
WOMAN: The heater in my apartment broke again.
MAN: You should have the landlord take care of it this time.
NARRATOR: What does the man suggest?
NARRATOR: Number 8.
MAN: Did Susan get the scholarship?
WOMAN: Not only did she get it, but she also got a research grant.
NARRATOR: What do we learn about Susan?
NARRATOR: Number 9.
WOMAN: I'm going to the post office. Do you need anything?
MAN: Now that you mention it, could you pick up some stamps for me?
NARRATOR: What does the man want?
NARRATOR: Number 10.
MAN: This math problem is impossible.
WOMAN: Why don't you ask Jim? He's a whiz at math.
NARRATOR: What does the woman say about Jim?
NARRATOR: Number 11.
WOMAN: Are you coming to the study group tonight?
MAN: I wouldn't miss it for the world.
NARRATOR: What does the man mean?
NARRATOR: Number 12.
MAN: The professor postponed the exam until next Friday.
WOMAN: That's a relief. I need all the time I can get.
NARRATOR: How does the woman feel?
NARRATOR: Number 13.
WOMAN: How was the job interview?
MAN: It couldn't have gone better.
NARRATOR: What does the man mean?
NARRATOR: Number 14.
MAN: Do you know where the biology lab is?
WOMAN: It's in the basement of Taylor Hall, next to the elevators.
NARRATOR: Where is the biology lab?
NARRATOR: Number 15.
WOMAN: I heard the museum is free on Sundays.
MAN: It used to be, but they started charging last year.
NARRATOR: What does the man say about the museum?
NARRATOR: Number 16.
MAN: Would you mind closing the window? It's getting cold.
WOMAN: Not at all.
NARRATOR: What will the woman probably do?
NARRATOR: Number 17.
WOMAN: I can't decide whether to major in history or economics.
MAN: Why not talk to an advisor before you make up your mind?
NARRATOR: What does the man suggest?
NARRATOR: Number 18.
MAN: The bus is late again.
WOMAN: It's always late when it rains.
NARRATOR: What does the woman imply?
NARRATOR: Number 19.
WOMAN: Did you remember to call the dentist?
MAN: Oh no, it completely slipped my mind.
NARRATOR: What does the man mean?
NARRATOR: Number 20.
MAN: Is Professor Lee's class difficult?
WOMAN: Only if you don't keep up with the reading.
NARRATOR: What does the woman mean?
NARRATOR: Number 21.
WOMAN: I'd like to buy this jacket, but it's a little too expensive.
MAN: Wait until next week. Everything will be thirty percent off.
NARRATOR: What does the man suggest?
NARRATOR: Number 22.
MAN: Have you seen my calculator?
WOMAN: Isn't that it under your notebook?
NARRATOR: What does the woman imply?
NARRATOR: Number 23.
WOMAN: The library closes at ten, doesn't it?
MAN: On weekdays, yes, but on weekends it closes at six.
NARRATOR: What does the man say?
NARRATOR: Number 24.
MAN: I've been trying to reach Tom all day.
WOMAN: He's out of town until Thursday.
NARRATOR: What does the woman say about Tom?
NARRATOR: Number 25.
WOMAN: That was the best lecture I've heard all year.
MAN: You can say that again.
NARRATOR: What does the man mean?
NARRATOR: Number 26.
MAN: Should I bring anything to the party?
WOMAN: Just bring yourself.
NARRATOR: What does the woman mean?
NARRATOR: Number 27.
WOMAN: My car wouldn't start this morning.
MAN: So that's why you were late for class.
NARRATOR: What does the man imply?
NARRATOR: Number 28.
MAN: Are you going to apply for the summer internship?
WOMAN: I would if the deadline weren't tomorrow.
NARRATOR: What does the woman imply?
NARRATOR: Number 29.
WOMAN: I'm exhausted. I've been studying since six this morning.
MAN: Maybe you should take a break and get some fresh air.
NARRATOR: What does the man suggest?
NARRATOR: Number 30.
MAN: Did you hand in the report?
WOMAN: I'm still waiting for Mark to send me his section.
NARRATOR: Why hasn't the woman submitted the report?
NARRATOR: This is the end of Part A.
```

**Jawaban yang harus terdengar jelas:**

- Soal 1 (Question 1 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Getting food from a machine
- Soal 2 (Question 2 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She has done very little of the reading.
- Soal 3 (Question 3 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He does not have the notes with him.
- Soal 4 (Question 4 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Checking the library
- Soal 5 (Question 5 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He did not enjoy the concert.
- Soal 6 (Question 6 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Five courses may be too many for him.
- Soal 7 (Question 7 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Asking the landlord to repair it
- Soal 8 (Question 8 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She got both a scholarship and a grant.
- Soal 9 (Question 9 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Some stamps
- Soal 10 (Question 10 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He is very good at math.
- Soal 11 (Question 11 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He will definitely come.
- Soal 12 (Question 12 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Relieved
- Soal 13 (Question 13 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The interview went very well.
- Soal 14 (Question 14 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): In the basement of Taylor Hall
- Soal 15 (Question 15 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It is no longer free on Sundays.
- Soal 16 (Question 16 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Close the window
- Soal 17 (Question 17 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Consulting an advisor
- Soal 18 (Question 18 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Rain often delays the bus.
- Soal 19 (Question 19 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He forgot to call.
- Soal 20 (Question 20 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The class is manageable if you do the reading regularly.
- Soal 21 (Question 21 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Waiting for a sale
- Soal 22 (Question 22 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The calculator is under his notebook.
- Soal 23 (Question 23 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The library closes earlier on weekends.
- Soal 24 (Question 24 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He is away until Thursday.
- Soal 25 (Question 25 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He agrees with her.
- Soal 26 (Question 26 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He does not need to bring anything.
- Soal 27 (Question 27 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He now understands why she was late.
- Soal 28 (Question 28 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She probably will not apply because there is too little time.
- Soal 29 (Question 29 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Resting outside for a while
- Soal 30 (Question 30 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Mark has not sent his part yet.

### `itp1-listening-2.mp3`

- Set: TOEFL ITP · Set 1 (Full Test) (`toefl-itp-set1.json`), unit `IT1-LB1`: Part B · Conversation 1 (31-34)
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)

```text
NARRATOR: Part B. Directions: In this part of the test, you will hear longer conversations. After each conversation, you will hear several questions. Questions 31 through 34. Listen to a conversation between two students.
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
NARRATOR: Question 34. Where will the bus leave from?
```

**Jawaban yang harus terdengar jelas:**

- Soal 31 (Question 31 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): A geology field trip
- Soal 32 (Question 32 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Two sites will be visited.
- Soal 33 (Question 33 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Fossils
- Soal 34 (Question 34 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The parking lot behind the science building

### `itp1-listening-3.mp3`

- Set: TOEFL ITP · Set 1 (Full Test) (`toefl-itp-set1.json`), unit `IT1-LB2`: Part B · Conversation 2 (35-38)
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)

```text
NARRATOR: Questions 35 through 38. Listen to a conversation between a student and a professor.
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
NARRATOR: Question 38. What must the student do by next Wednesday?
```

**Jawaban yang harus terdengar jelas:**

- Soal 35 (Question 35 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): To discuss his paper topic
- Soal 36 (Question 36 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It is too broad.
- Soal 37 (Question 37 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Academic journals
- Soal 38 (Question 38 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Bring an outline

### `itp1-listening-4.mp3`

- Set: TOEFL ITP · Set 1 (Full Test) (`toefl-itp-set1.json`), unit `IT1-LC1`: Part C · Talk 1 (39-42)
- Speaker: MAN, NARRATOR (casting TOEFL_ITP)

```text
NARRATOR: Part C. Directions: In this part of the test, you will hear several talks. After each talk, you will hear some questions. Questions 39 through 42. Listen to part of a lecture in a biology class.
MAN: Today I'd like to talk about the monarch butterfly and its remarkable migration. Every autumn, millions of monarchs in Canada and the northern United States fly south to central Mexico, a journey of up to four thousand kilometers.
MAN: What makes this migration so unusual is that no single butterfly completes the round trip. The butterflies that fly south in autumn are born at the end of summer and live for about eight months, much longer than the summer generations, which live only a few weeks.
MAN: They spend the winter clustered together on fir trees in the mountains of Mexico. In spring, they begin flying north, lay eggs on milkweed plants, and die. It takes three or four generations to reach Canada again.
MAN: Scientists believe the butterflies use the position of the sun to find their direction, and on cloudy days they may use the earth's magnetic field. Sadly, monarch numbers have fallen in recent decades, mainly because milkweed, the only plant their caterpillars eat, has been disappearing from farmland.
NARRATOR: Question 39. What is the talk mainly about?
NARRATOR: Question 40. What is unusual about the migration?
NARRATOR: Question 41. How long do the butterflies born at the end of summer live?
NARRATOR: Question 42. According to the speaker, why have monarch numbers fallen?
```

**Jawaban yang harus terdengar jelas:**

- Soal 39 (Question 39 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The migration of monarch butterflies
- Soal 40 (Question 40 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): No single butterfly makes the whole round trip.
- Soal 41 (Question 41 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): About eight months
- Soal 42 (Question 42 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Loss of milkweed plants

### `itp1-listening-5.mp3`

- Set: TOEFL ITP · Set 1 (Full Test) (`toefl-itp-set1.json`), unit `IT1-LC2`: Part C · Talk 2 (43-46)
- Speaker: NARRATOR, WOMAN (casting TOEFL_ITP)

```text
NARRATOR: Questions 43 through 46. Listen to a talk given at a student orientation.
WOMAN: Good afternoon, and welcome to the Writing Center orientation. I'm Rachel, one of the peer tutors. The Writing Center is located on the second floor of the library, and it's open from nine in the morning to eight in the evening, Monday through Thursday, and until five on Fridays.
WOMAN: Our service is free for all students. You can make an appointment online, and each session lasts forty-five minutes. Please bring a printed copy of your assignment and the instructions from your professor.
WOMAN: One thing I want to make clear: tutors will not edit or correct your paper for you. Instead, we'll help you organize your ideas, strengthen your arguments, and learn to find your own mistakes.
WOMAN: We also run free workshops every Tuesday afternoon on topics such as citing sources and writing strong introductions. If you can't come in person, you can also book an online session by video.
NARRATOR: Question 43. Where is the Writing Center?
NARRATOR: Question 44. How long is each session?
NARRATOR: Question 45. What will the tutors NOT do?
NARRATOR: Question 46. When are the workshops held?
```

**Jawaban yang harus terdengar jelas:**

- Soal 43 (Question 43 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): On the second floor of the library
- Soal 44 (Question 44 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): 45 minutes
- Soal 45 (Question 45 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Edit the paper for the student
- Soal 46 (Question 46 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Tuesday afternoons

### `itp1-listening-6.mp3`

- Set: TOEFL ITP · Set 1 (Full Test) (`toefl-itp-set1.json`), unit `IT1-LC3`: Part C · Talk 3 (47-50)
- Speaker: MAN, NARRATOR (casting TOEFL_ITP)

```text
NARRATOR: Questions 47 through 50. Listen to part of a lecture in an economics class.
MAN: In today's class, we'll look at the origins of paper money. For thousands of years, people used coins made of metals such as gold, silver, and copper. But coins were heavy, and carrying large amounts was difficult and dangerous for merchants.
MAN: The first true paper money appeared in China during the Song dynasty, around the eleventh century. At first, merchants left their heavy coins with trusted shops and received paper receipts, which they could exchange later. Eventually, the government took over and began printing official notes.
MAN: When the explorer Marco Polo visited China in the thirteenth century, he was amazed that people accepted paper in exchange for goods. Europe did not use paper money widely until several hundred years later.
MAN: However, paper money brought a new problem. When governments printed too many notes, prices rose quickly, a situation we now call inflation.
NARRATOR: Question 47. What is the lecture mainly about?
NARRATOR: Question 48. Why did merchants want an alternative to coins?
NARRATOR: Question 49. Where did paper money first appear?
NARRATOR: Question 50. What problem did printing too many notes cause?
NARRATOR: This is the end of the Listening Comprehension section.
```

**Jawaban yang harus terdengar jelas:**

- Soal 47 (Question 47 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The history of paper money
- Soal 48 (Question 48 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Coins were too heavy to carry in large amounts.
- Soal 49 (Question 49 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): China
- Soal 50 (Question 50 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Rising prices

### `toefl1-listening-1.mp3`

- Set: TOEFL iBT (format 2026) · Set 1 (`toefl-set1.json`), unit `TF1-L1`: Listen and Choose a Response
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL)

```text
NARRATOR: Listen and Choose a Response. You will hear a short question or statement. Choose the best response. Number 1.
WOMAN: Excuse me, do you know when the next train to the airport leaves?
NARRATOR: Number 2.
MAN: I can't believe the exam was moved to Friday.
NARRATOR: Number 3.
WOMAN: Would you mind if I borrowed your notes from Tuesday?
NARRATOR: Number 4.
MAN: The printer on this floor is out of paper again.
NARRATOR: Number 5.
WOMAN: How long have you been working at the lab?
```

**Jawaban yang harus terdengar jelas:**

- Soal 1 (Number 1: Choose the best response.): In about ten minutes.
- Soal 2 (Number 2: Choose the best response.): At least we have more time to study.
- Soal 3 (Number 3: Choose the best response.): Sure, here you go.
- Soal 4 (Number 4: Choose the best response.): I'll get some from the office.
- Soal 5 (Number 5: Choose the best response.): Since last March.

### `toefl1-listening-2.mp3`

- Set: TOEFL iBT (format 2026) · Set 1 (`toefl-set1.json`), unit `TF1-L2`: Listen to a Conversation
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL)

```text
NARRATOR: Listen to a conversation between a student and a university advisor.
MAN: Hi, I wanted to ask about changing my major. I'm in biology, but I've been really enjoying my statistics class.
WOMAN: That's not unusual. Have you thought about keeping biology and adding a minor in statistics instead?
MAN: I didn't know that was possible.
WOMAN: It is. A minor needs six courses, and the statistics class you're taking now already counts as one of them.
MAN: That sounds better than starting a new major. I'd still graduate on time?
WOMAN: Most likely, yes. If you changed majors completely, you'd probably need an extra semester.
MAN: Then the minor makes more sense. What do I need to do?
WOMAN: Fill out the minor declaration form online, and ask your statistics professor to sign it. The deadline is the end of this month.
MAN: Great, I'll talk to her after class tomorrow.
```

**Jawaban yang harus terdengar jelas:**

- Soal 6 (Why does the student visit the advisor?): To ask about changing his major
- Soal 7 (What does the advisor suggest?): Adding a minor in statistics
- Soal 8 (How many more courses does the student need for the minor after his...): Five
- Soal 9 (What will the student probably do next?): Speak to his statistics professor

### `toefl1-listening-3.mp3`

- Set: TOEFL iBT (format 2026) · Set 1 (`toefl-set1.json`), unit `TF1-L3`: Listen to an Announcement
- Speaker: NARRATOR, WOMAN (casting TOEFL)

```text
NARRATOR: Listen to an announcement on a university campus.
WOMAN: Good morning, students. This is a reminder that the main library will be closed this Saturday for electrical repairs. The science library will stay open with extended hours, from eight in the morning until midnight. Books that are due on Saturday can be returned on Monday without a late fee. Also, the online catalogue will be unavailable for about two hours on Saturday morning. We apologise for the inconvenience.
```

**Jawaban yang harus terdengar jelas:**

- Soal 10 (Why will the main library be closed?): For electrical repairs
- Soal 11 (What is said about books due on Saturday?): They can be returned on Monday with no fee.
- Soal 12 (Until what time will the science library be open?): Midnight

### `toefl1-listening-4.mp3`

- Set: TOEFL iBT (format 2026) · Set 1 (`toefl-set1.json`), unit `TF1-L4`: Listen to an Academic Talk
- Speaker: MAN, NARRATOR (casting TOEFL)

```text
NARRATOR: Listen to part of a talk in an animal behaviour class.
MAN: Today I want to talk about how some birds remember where they hide food. Take the Clark's nutcracker, a bird that lives in the mountains of North America. In autumn, a single nutcracker can hide more than thirty thousand pine seeds in thousands of different places.
MAN: Months later, in winter, it finds a large proportion of them, even under snow. So how does it do it? Researchers found that the birds don't rely on the smell of the seeds. Instead, they remember landmarks, such as rocks and trees, around each hiding place.
MAN: In one experiment, scientists moved the landmarks slightly. The birds then searched in the wrong place, but they missed by the same distance that the landmarks had been moved. This showed that they were using the landmarks as a kind of map.
MAN: Interestingly, the part of the brain linked to spatial memory, the hippocampus, is larger in nutcrackers than in related birds that do not store food. So their environment may have shaped their brains.
```

**Jawaban yang harus terdengar jelas:**

- Soal 13 (What is the talk mainly about?): How a bird remembers where it hides food
- Soal 14 (How do nutcrackers find their hidden seeds?): By remembering nearby landmarks
- Soal 15 (What did the experiment with moved landmarks show?): The birds used landmarks like a map.
- Soal 16 (What does the professor imply about the hippocampus?): It may have grown larger because of the birds' lifestyle.


## 7. Untuk set baru (TOEFL ITP, dll.)

- Nama file: `{kode-set}-listening-{n}.mp3` (contoh `itp1-listening-1.mp3`), didaftarkan di `media.units` pada file
  set oleh skrip builder.
- Setelah builder set baru dijalankan, jalankan lagi `export_audio_brief.py`; brief ini otomatis memuat naskah barunya.
- Builder tidak menimpa rekaman yang sudah ada. Untuk sengaja kembali ke suara sintetis: `SKULAR_TTS=force` lalu
  jalankan builder.
