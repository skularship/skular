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
| NARRATOR | Calm, neutral British male, slow and formal (like an exam announcer). | _isi_ |
| MAN | Adult British male, friendly, natural conversational pace. | _isi_ |
| WOMAN | Adult British female, warm and clear (receptionist / coordinator / student). | _isi_ |
| MAN2 | Second male voice, Australian accent. | _isi_ |

### TOEFL

Aksen: North American English, natural campus tone.

| Tag | Karakter | Suara Gemini dipilih |
|---|---|---|
| NARRATOR | Neutral American male, clear instruction voice. | _isi_ |
| MAN | American male: student in conversations, professor in academic talks (calm lecturing tone). | _isi_ |
| WOMAN | American female: advisor / announcer / student, friendly and clear. | _isi_ |
| MAN2 | Second American male voice. | _isi_ |

## 4. Daftar file

| File | Set | Bagian | Durasi sintetis sekarang |
|---|---|---|---|
| `ielts1-listening-1.mp3` | IELTS Academic · Set 1 (Full Test) | Part 1 · Riverside Community Centre | 141 detik |
| `ielts1-listening-2.mp3` | IELTS Academic · Set 1 (Full Test) | Part 2 · Ashford Wildlife Park | 104 detik |
| `ielts1-listening-3.mp3` | IELTS Academic · Set 1 (Full Test) | Part 3 · Project on urban gardens | 120 detik |
| `ielts1-listening-4.mp3` | IELTS Academic · Set 1 (Full Test) | Part 4 · Lecture: the history of salt | 112 detik |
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
