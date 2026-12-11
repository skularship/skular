# Brief audio Listening Try Out (untuk Antigravity + Gemini TTS)

> File ini dibuat otomatis oleh `database/data/tryout/tools/export_audio_brief.py`. Jangan edit bagian naskah
> secara manual; ubah naskah di skrip builder (`build_*.py`), jalankan builder, lalu jalankan skrip ini lagi.

## 0. Konteks untuk agent audio

- **Proyek:** Skular (Laravel), fitur Try Out. Set soal ada di `database/data/tryout/*.json`, dibangun skrip
  `database/data/tryout/tools/build_*.py`. Audio Listening disimpan di `database/data/tryout/media/`.
- **Tingkat paket (keputusan 2026-12-11):** tiap ujian punya Easy, Medium (Set 1 lama), Pro, dan Max (dikunci,
  "Segera hadir"). Paket Easy/Pro baru **sengaja tidak memakai suara sintetis**: audionya dibuat di sini dengan
  Gemini TTS.
- **Selama ada file berstatus BELUM ADA, paket itu tetap draf** (tidak tampil ke mentee). Begitu semua file paketnya
  ada dan `php artisan tryout:sync-sets` jalan di server, paket otomatis terbit. Jadi file yang hilang tidak merusak
  apa pun, hanya menunda paketnya.
- **Jangan mengubah** naskah, kunci jawaban, atau file JSON selain angka `duration` lewat `sync_audio.py`.
- **Tugasmu:** buat semua file berstatus **BELUM ADA** di tabel no. 4 (urutkan per paket supaya satu paket cepat
  lengkap), cek kualitas (no. 5), jalankan `sync_audio.py`, lalu commit ke branch `staging` (bukan `main`).
- **Tempo per tingkat:** Easy lebih pelan dan jelas (sekitar 130 kata/menit, jeda antar giliran 0,8 detik), Medium
  natural (sekitar 150), Pro natural cepat seperti ujian asli (sekitar 165, jeda pendek, koreksi diri terdengar
  spontan). Tingkat tiap file tertulis di tabel no. 4 dan di atas setiap naskah.
- **Prioritas 2 (opsional):** file Medium berstatus Ada masih suara sintetis (espeak). Setelah semua BELUM ADA
  selesai, file itu boleh ditimpa rekaman Gemini dengan nama yang sama.

## 1. Alur singkat (5 langkah)

1. Buka bagian **Master prompt** (no. 2) dan tempel ke Gemini, lalu tempel satu blok **naskah file** (no. 6).
2. Gemini membuat audio **persis** sesuai naskah, dengan suara dari tabel casting (no. 3).
3. Simpan hasilnya dengan **nama file yang sama persis** di `database/data/tryout/media/` (mp3, atau wav; wav otomatis
   diubah ke mp3 di langkah 4).
4. Jalankan `python3 database/data/tryout/tools/sync_audio.py` (butuh ffmpeg) untuk konversi wav dan memperbarui durasi
   di file set. Bila Gemini tidak bisa menjalankan ffmpeg: unggah mp3 saja dan ubah angka `duration` (detik) di
   `database/data/tryout/{set}.json` bagian `media.units.{KODE}`.
5. Commit + push ke `staging` (pesan: `feat(tryout): rekaman Listening {set} part {n}`; jangan push ke `main`),
   lalu di server jalankan `php artisan tryout:sync-sets`. File yang berubah otomatis disalin ulang, paket draf yang
   audionya sudah lengkap otomatis terbit, dan jawaban mentee aman.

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
6. Pace: follow the LEVEL given with the script. Easy: slow and very clear (about 130 words per minute). Medium:
   natural conversational speed (about 150). Pro: natural, slightly fast like the real exam (about 165). The
   NARRATOR is always a little slower. Natural intonation, light hesitation is fine, no exaggerated acting.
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

### TOEFL_ITP

Aksen: North American English, classic TOEFL ITP style: clear, slightly slower than natural, neutral tone.

| Tag | Karakter | Suara Gemini dipilih |
|---|---|---|
| NARRATOR | Neutral American male announcer; also reads every spoken question ("What does the woman mean?"). | _isi_ |
| MAN | American male: student in dialogues, professor in Part C lectures. | _isi_ |
| WOMAN | American female: student, professor, or tutor; friendly and clear. | _isi_ |
| MAN2 | Second American male voice. | _isi_ |

## 4. Daftar file

| Status | File | Set | Tingkat | Bagian | Durasi |
|---|---|---|---|---|---|
| **BELUM ADA** | `ielts-easy1-listening-1.mp3` | IELTS Academic · Easy 1 | Easy | Part 1 · Lakeside Sports Centre | - |
| **BELUM ADA** | `ielts-easy1-listening-2.mp3` | IELTS Academic · Easy 1 | Easy | Part 2 · Hartley Town Museum | - |
| **BELUM ADA** | `ielts-easy1-listening-3.mp3` | IELTS Academic · Easy 1 | Easy | Part 3 · Presentation on recycling | - |
| **BELUM ADA** | `ielts-easy1-listening-4.mp3` | IELTS Academic · Easy 1 | Easy | Part 4 · Lecture: the history of the bicycle | - |
| **BELUM ADA** | `ielts-pro1-listening-1.mp3` | IELTS Academic · Pro 1 | Pro | Part 1 · Keystone Lettings | - |
| **BELUM ADA** | `ielts-pro1-listening-2.mp3` | IELTS Academic · Pro 1 | Pro | Part 2 · Brookfield Community Energy | - |
| **BELUM ADA** | `ielts-pro1-listening-3.mp3` | IELTS Academic · Pro 1 | Pro | Part 3 · Microplastics research project | - |
| **BELUM ADA** | `ielts-pro1-listening-4.mp3` | IELTS Academic · Pro 1 | Pro | Part 4 · Lecture: urban soundscapes | - |
| Ada | `ielts1-listening-1.mp3` | IELTS Academic · Set 1 (Full Test) | Medium | Part 1 · Riverside Community Centre | 126 detik |
| Ada | `ielts1-listening-2.mp3` | IELTS Academic · Set 1 (Full Test) | Medium | Part 2 · Ashford Wildlife Park | 106 detik |
| Ada | `ielts1-listening-3.mp3` | IELTS Academic · Set 1 (Full Test) | Medium | Part 3 · Project on urban gardens | 114 detik |
| Ada | `ielts1-listening-4.mp3` | IELTS Academic · Set 1 (Full Test) | Medium | Part 4 · Lecture: the history of salt | 119 detik |
| **BELUM ADA** | `toefl-easy1-listening-1.mp3` | TOEFL iBT (format 2026) · Easy 1 | Easy | Listen and Choose a Response | - |
| **BELUM ADA** | `toefl-easy1-listening-2.mp3` | TOEFL iBT (format 2026) · Easy 1 | Easy | Listen to a Conversation | - |
| **BELUM ADA** | `toefl-easy1-listening-3.mp3` | TOEFL iBT (format 2026) · Easy 1 | Easy | Listen to an Announcement | - |
| **BELUM ADA** | `toefl-easy1-listening-4.mp3` | TOEFL iBT (format 2026) · Easy 1 | Easy | Listen to an Academic Talk | - |
| **BELUM ADA** | `itp-easy1-listening-1.mp3` | TOEFL ITP · Easy 1 | Easy | Part A · Short conversations (1-30) | - |
| **BELUM ADA** | `itp-easy1-listening-2.mp3` | TOEFL ITP · Easy 1 | Easy | Part B · Conversation 1 (31-34) · Job fair | - |
| **BELUM ADA** | `itp-easy1-listening-3.mp3` | TOEFL ITP · Easy 1 | Easy | Part B · Conversation 2 (35-38) · Library reserve | - |
| **BELUM ADA** | `itp-easy1-listening-4.mp3` | TOEFL ITP · Easy 1 | Easy | Part C · Talk 1 (39-42) · Campus tour | - |
| **BELUM ADA** | `itp-easy1-listening-5.mp3` | TOEFL ITP · Easy 1 | Easy | Part C · Talk 2 (43-46) · Honeybees | - |
| **BELUM ADA** | `itp-easy1-listening-6.mp3` | TOEFL ITP · Easy 1 | Easy | Part C · Talk 3 (47-50) · History of the bicycle | - |
| **BELUM ADA** | `itp-pro1-listening-1.mp3` | TOEFL ITP · Pro 1 | Pro | Part A · Short conversations (1-30) | - |
| **BELUM ADA** | `itp-pro1-listening-2.mp3` | TOEFL ITP · Pro 1 | Pro | Part B · Conversation 1 (31-34) · Adding a minor | - |
| **BELUM ADA** | `itp-pro1-listening-3.mp3` | TOEFL ITP · Pro 1 | Pro | Part B · Conversation 2 (35-38) · Survey design | - |
| **BELUM ADA** | `itp-pro1-listening-4.mp3` | TOEFL ITP · Pro 1 | Pro | Part C · Talk 1 (39-42) · Sailing stones | - |
| **BELUM ADA** | `itp-pro1-listening-5.mp3` | TOEFL ITP · Pro 1 | Pro | Part C · Talk 2 (43-46) · Anchoring effect | - |
| **BELUM ADA** | `itp-pro1-listening-6.mp3` | TOEFL ITP · Pro 1 | Pro | Part C · Talk 3 (47-50) · Fresco painting | - |
| Ada | `itp1-listening-1.mp3` | TOEFL ITP · Set 1 (Full Test) | Medium | Part A · Short conversations (1-30) | 405 detik |
| Ada | `itp1-listening-2.mp3` | TOEFL ITP · Set 1 (Full Test) | Medium | Part B · Conversation 1 (31-34) | 152 detik |
| Ada | `itp1-listening-3.mp3` | TOEFL ITP · Set 1 (Full Test) | Medium | Part B · Conversation 2 (35-38) | 131 detik |
| Ada | `itp1-listening-4.mp3` | TOEFL ITP · Set 1 (Full Test) | Medium | Part C · Talk 1 (39-42) | 83 detik |
| Ada | `itp1-listening-5.mp3` | TOEFL ITP · Set 1 (Full Test) | Medium | Part C · Talk 2 (43-46) | 78 detik |
| Ada | `itp1-listening-6.mp3` | TOEFL ITP · Set 1 (Full Test) | Medium | Part C · Talk 3 (47-50) | 86 detik |
| **BELUM ADA** | `toefl-pro1-listening-1.mp3` | TOEFL iBT (format 2026) · Pro 1 | Pro | Listen and Choose a Response | - |
| **BELUM ADA** | `toefl-pro1-listening-2.mp3` | TOEFL iBT (format 2026) · Pro 1 | Pro | Listen to a Conversation | - |
| **BELUM ADA** | `toefl-pro1-listening-3.mp3` | TOEFL iBT (format 2026) · Pro 1 | Pro | Listen to an Announcement | - |
| **BELUM ADA** | `toefl-pro1-listening-4.mp3` | TOEFL iBT (format 2026) · Pro 1 | Pro | Listen to an Academic Talk | - |
| Ada | `toefl1-listening-1.mp3` | TOEFL iBT (format 2026) · Set 1 | Medium | Listen and Choose a Response | 51 detik |
| Ada | `toefl1-listening-2.mp3` | TOEFL iBT (format 2026) · Set 1 | Medium | Listen to a Conversation | 50 detik |
| Ada | `toefl1-listening-3.mp3` | TOEFL iBT (format 2026) · Set 1 | Medium | Listen to an Announcement | 26 detik |
| Ada | `toefl1-listening-4.mp3` | TOEFL iBT (format 2026) · Set 1 | Medium | Listen to an Academic Talk | 59 detik |

## 5. Cek kualitas sebelum push (wajib)

- [ ] Putar penuh sambil membaca naskah: tidak ada kata hilang/tambahan, terutama angka, nama, dan ejaan.
- [ ] Setiap jawaban di daftar "harus terdengar jelas" bisa ditulis benar oleh orang yang mendengar sekali.
- [ ] Pengecoh (koreksi, "not the Main Hall", "last year's dates") terdengar jelas, tidak terpotong.
- [ ] Suara tiap peran konsisten dari awal sampai akhir; tidak ada label speaker yang ikut dibaca.
- [ ] Tidak ada musik/efek/noise; volume rata antar file.
- [ ] Nama file sama persis; durasi di file set sudah diperbarui (sync_audio.py atau manual).
- [ ] Kerjakan soal Part itu dari audio baru (mode latihan) dan pastikan skor 100%.

## 6. Naskah per file

### `ielts-easy1-listening-1.mp3`

- Set: IELTS Academic · Easy 1 (`ielts-easy1.json`), unit `IEE-L1`: Part 1 · Lakeside Sports Centre
- Speaker: MAN, NARRATOR, WOMAN (casting IELTS)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Part 1. You will hear a woman phoning a sports centre to join a swimming class. First, you have some time to look at questions 1 to 10. Now listen carefully and answer questions 1 to 10.
MAN: Good afternoon, Lakeside Sports Centre. How can I help?
WOMAN: Hello. I'd like to join a swimming class for adults, please.
MAN: Of course. We have a beginners' class and an improvers' class. Which one would you like?
WOMAN: The beginners' class, please. I can't really swim yet.
MAN: No problem. Can I have your name?
WOMAN: Yes, it's Sarah Penfold.
MAN: Could you spell your surname for me?
WOMAN: P, E, N, F, O, L, D.
MAN: Thank you. And how old are you, Sarah?
WOMAN: I'm thirty-four.
MAN: And your email address?
WOMAN: It's sarah dot penfold at mailbox dot com.
MAN: Great. The beginners' class is on Tuesday evenings.
WOMAN: What time does it start?
MAN: At six thirty, and it lasts for forty-five minutes.
WOMAN: How much does it cost?
MAN: It's forty pounds for eight lessons.
WOMAN: That's fine. Do I need to bring anything?
MAN: Just a swimming costume and a towel. We give you a swimming cap.
WOMAN: And where do I go when I arrive?
MAN: Go to the reception desk first. The pool is downstairs.
WOMAN: Lovely. When does the next course start?
MAN: On the fourth of May.
WOMAN: Perfect. Thank you very much.
NARRATOR: That is the end of Part 1.
```

**Jawaban yang harus terdengar jelas:**

- Soal 1: **beginners** (juga diterima: beginner, beginners')
- Soal 2: **Penfold**
- Soal 3: **34** (juga diterima: thirty-four)
- Soal 4: **Tuesday** (juga diterima: Tuesdays)
- Soal 5: **6.30** (juga diterima: 6:30, six thirty, 630)
- Soal 6: **40** (juga diterima: forty, 40.00)
- Soal 7: **towel**
- Soal 8: **reception**
- Soal 9: **downstairs**
- Soal 10: **4** (juga diterima: 4th, fourth, four)

### `ielts-easy1-listening-2.mp3`

- Set: IELTS Academic · Easy 1 (`ielts-easy1.json`), unit `IEE-L2`: Part 2 · Hartley Town Museum
- Speaker: MAN, NARRATOR (casting IELTS)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Part 2. You will hear a guide talking to visitors at the start of a tour of a town museum. First, look at questions 11 to 20.
MAN: Good morning, everyone, and welcome to the Hartley Town Museum. My name is David, and I'll be your guide today.
MAN: The museum building is quite old. It was built in eighteen ninety as a school, and it became a museum in nineteen sixty.
MAN: The tour takes about one hour. Please don't touch the objects in the glass cases, but you are welcome to take photos without a flash.
MAN: Our most famous object is a large wooden boat that was found in the river. Children usually like the toy room best, but the boat is what most visitors come to see.
MAN: The museum is free for everyone on Wednesdays. On other days, adults pay five pounds.
MAN: Now, please look at the plan of the ground floor. We are standing at the entrance, at the bottom of the plan.
MAN: The ticket desk is on your right as you come in.
MAN: The cloakroom, where you can leave your bags, is on your left.
MAN: Walk straight ahead into the main hall. The wooden boat is in the middle of the main hall.
MAN: At the end of the main hall, on the left, is the toy room.
MAN: On the right at the end of the hall is the gift shop.
MAN: And finally, the café is in the top left corner, next to the garden.
NARRATOR: That is the end of Part 2.
```

**Jawaban yang harus terdengar jelas:**

- Soal 11 (The museum building was originally): a school.
- Soal 12 (Visitors are allowed to): take photos without a flash.
- Soal 13 (What do most visitors come to see?): the wooden boat
- Soal 14 (The museum is free for everyone on): Wednesdays.
- Soal 15 (Label the plan: Ticket desk): Area A
- Soal 16 (Label the plan: Cloakroom): Area B
- Soal 17 (Label the plan: Wooden boat): Area C
- Soal 18 (Label the plan: Toy room): Area D
- Soal 19 (Label the plan: Gift shop): Area E
- Soal 20 (Label the plan: Café): Area F

### `ielts-easy1-listening-3.mp3`

- Set: IELTS Academic · Easy 1 (`ielts-easy1.json`), unit `IEE-L3`: Part 3 · Presentation on recycling
- Speaker: AMY, LEO, NARRATOR (casting IELTS)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Part 3. You will hear two students, Amy and Leo, talking about a presentation they have to give. First, look at questions 21 to 30.
AMY: Hi Leo. Have you thought about our presentation on recycling?
LEO: Yes, a little. I think we should talk about recycling at our university.
AMY: Good idea. I found some information. The university recycles about forty percent of its rubbish.
LEO: That's lower than I thought. What do students throw away most?
AMY: Mostly paper. Plastic bottles are second.
LEO: OK. How long should the presentation be?
AMY: The teacher said ten minutes, and then five minutes for questions.
LEO: Should we use slides?
AMY: Yes, slides with lots of pictures. Not too many words.
LEO: And what will we suggest at the end?
AMY: I think we should suggest more recycling bins in the library. That's where people throw away the most paper.
LEO: Good. Now, let's divide the work. I can find the pictures.
AMY: Great. I'll write the introduction.
LEO: What about the survey of students? It's a lot of work.
AMY: Let's do it together.
LEO: OK. And I'll make the slides, because I'm good with computers.
AMY: Then I'll practise the timing and keep us under ten minutes.
NARRATOR: That is the end of Part 3.
```

**Jawaban yang harus terdengar jelas:**

- Soal 21 (What percentage of its rubbish does the university recycle?): 40%
- Soal 22 (What do students throw away most?): paper
- Soal 23 (How long should the presentation be?): ten minutes
- Soal 24 (What kind of slides will they use?): slides with lots of pictures
- Soal 25 (What will they suggest at the end?): more bins in the library
- Soal 26 (Who will find the pictures?): Leo
- Soal 27 (Who will write the introduction?): Amy
- Soal 28 (Who will do the survey of students?): both Amy and Leo
- Soal 29 (Who will make the slides?): Leo
- Soal 30 (Who will practise the timing?): Amy

### `ielts-easy1-listening-4.mp3`

- Set: IELTS Academic · Easy 1 (`ielts-easy1.json`), unit `IEE-L4`: Part 4 · Lecture: the history of the bicycle
- Speaker: NARRATOR, WOMAN (casting IELTS)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Part 4. You will hear part of a lecture about the history of the bicycle. First, look at questions 31 to 40.
WOMAN: Today I'm going to talk about the history of the bicycle. The first machine like a bicycle was made in Germany in eighteen seventeen. It was made of wood and it had no pedals. People sat on it and pushed it along with their feet.
WOMAN: In the eighteen sixties, pedals were added to the front wheel. These bicycles were very uncomfortable, so people called them "boneshakers".
WOMAN: Next came the high-wheel bicycle, which had a very big front wheel. It was fast, but it was also dangerous, because riders often fell off.
WOMAN: The safety bicycle arrived in the eighteen eighties. It had two wheels of the same size and a chain, just like bicycles today.
WOMAN: Soon after that, air-filled tyres made riding much more comfortable.
WOMAN: Bicycles changed people's lives. For example, they gave women more freedom, because women could travel on their own.
WOMAN: Today, many cities are building special bicycle lanes. Cycling is cheap, it is good for your health, and it does not cause pollution.
WOMAN: In some countries, such as the Netherlands, there are more bicycles than people.
NARRATOR: That is the end of Part 4.
```

**Jawaban yang harus terdengar jelas:**

- Soal 31: **Germany**
- Soal 32: **wood**
- Soal 33: **front**
- Soal 34: **uncomfortable**
- Soal 35: **dangerous**
- Soal 36: **chain**
- Soal 37: **tyres** (juga diterima: tires)
- Soal 38: **women**
- Soal 39: **lanes**
- Soal 40: **Netherlands** (juga diterima: the Netherlands)

### `ielts-pro1-listening-1.mp3`

- Set: IELTS Academic · Pro 1 (`ielts-pro1.json`), unit `IEP-L1`: Part 1 · Keystone Lettings
- Speaker: MAN, NARRATOR, WOMAN (casting IELTS)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Part 1. You will hear a man calling a letting agency about renting a flat. First, you have some time to look at questions 1 to 10. Now listen carefully and answer questions 1 to 10.
WOMAN: Good morning, Keystone Lettings, Priya speaking.
MAN: Hi, I'm calling about the two-bedroom flat on Albany Crescent that's advertised on your website.
WOMAN: Ah yes, number forty-two. Well, actually, I should say the website's wrong there, it's number twenty-four. Sorry about that.
MAN: No problem. Is it still available?
WOMAN: It is. Can I take a few details first? Your name?
MAN: It's Tomasz Wierzbicki. That's T, O, M, A, S, Z for the first name.
WOMAN: And the surname?
MAN: W, I, E, R, Z, B, I, C, K, I.
WOMAN: Thank you. And what do you do, Tomasz?
MAN: I'm a lab technician at the university. Well, I start there next month; at the moment I'm still at the hospital.
WOMAN: So the university's your new employer. Fine. The rent is nine hundred and fifty pounds a month.
MAN: The ad said nine hundred and twenty.
WOMAN: That was last month's price, I'm afraid. The landlord raised it when the new boiler was put in.
MAN: I see. And does that include bills?
WOMAN: Water is included, but not electricity or internet.
MAN: OK. What about the deposit?
WOMAN: It's five weeks' rent, which comes to just over a thousand pounds. You'd pay that before you move in.
MAN: And is the flat furnished?
WOMAN: Partly. There's a sofa and beds, but no desk, which is something people often ask about.
MAN: Right, I'd need to buy one, then. Is there parking?
WOMAN: There's no private parking, but residents can apply for a permit from the council. It's free for the first car.
MAN: Good. When could I see it?
WOMAN: Thursday at five is possible, or Saturday morning.
MAN: Saturday doesn't work for me. Thursday, please.
WOMAN: Great. Please bring photo identification, a passport is best, and a reference from your current landlord.
MAN: Will do. Thanks.
NARRATOR: That is the end of Part 1.
```

**Jawaban yang harus terdengar jelas:**

- Soal 1: **24** (juga diterima: twenty-four)
- Soal 2: **Wierzbicki**
- Soal 3: **university**
- Soal 4: **950** (juga diterima: nine hundred and fifty)
- Soal 5: **water**
- Soal 6: **5** (juga diterima: five)
- Soal 7: **desk**
- Soal 8: **council**
- Soal 9: **Thursday**
- Soal 10: **landlord**

### `ielts-pro1-listening-2.mp3`

- Set: IELTS Academic · Pro 1 (`ielts-pro1.json`), unit `IEP-L2`: Part 2 · Brookfield Community Energy
- Speaker: NARRATOR, WOMAN (casting IELTS)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Part 2. You will hear the manager of a community energy project talking to a group of volunteers. First, look at questions 11 to 20.
WOMAN: Thanks for coming, everyone. I'm Grace, and I manage the Brookfield Community Energy site. Before you start, a little background.
WOMAN: People sometimes assume the project was funded by the council. In fact, the council only gave us the land on a long lease. The money came from residents, who bought shares, and they now receive a small return each year.
WOMAN: The site produces enough electricity for about four hundred homes. That's less than we originally planned, because one field turned out to flood too often to be safe for panels, so we use it for sheep instead. They keep the grass short, which saves us mowing costs.
WOMAN: What I'd really like volunteers to help with is our school visits. Maintenance needs qualified engineers, and the admin is mostly done online, but guiding groups of children around the site is where we're always short of people.
WOMAN: As for health and safety, the main risk on site isn't electricity, as most people think. It's actually the uneven ground, so boots are essential.
WOMAN: Right, if you look at the plan, we're standing in the car park, at the bottom, by the main gate. The visitor centre is the building straight ahead of you, about halfway up the main track.
WOMAN: The tool store is on your left as you enter, just inside the gate.
WOMAN: Follow the track past the visitor centre and you reach the river. Just before the bridge, on the right, is the battery building, which stores energy for the evening.
WOMAN: The sheep field I mentioned is on the far side of the river, in the top left-hand corner.
WOMAN: The main solar field takes up most of the right-hand side of the site, east of the track.
WOMAN: And the bird hide is on the riverbank, to the left of the bridge, where you can watch the herons.
NARRATOR: That is the end of Part 2.
```

**Jawaban yang harus terdengar jelas:**

- Soal 11 (The project was mainly funded by): residents who bought shares.
- Soal 12 (Why does the site produce less electricity than planned?): One field floods too often for panels.
- Soal 13 (Volunteers are most needed for): guiding school groups.
- Soal 14 (According to Grace, the main safety risk on site is): uneven ground.
- Soal 15 (Label the plan: Visitor centre): Area A
- Soal 16 (Label the plan: Tool store): Area B
- Soal 17 (Label the plan: Battery building): Area C
- Soal 18 (Label the plan: Sheep field): Area D
- Soal 19 (Label the plan: Main solar field): Area E
- Soal 20 (Label the plan: Bird hide): Area F

### `ielts-pro1-listening-3.mp3`

- Set: IELTS Academic · Pro 1 (`ielts-pro1.json`), unit `IEP-L3`: Part 3 · Microplastics research project
- Speaker: HANNAH, KOFI, NARRATOR (casting IELTS)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Part 3. You will hear two postgraduate students, Hannah and Kofi, discussing their research project with their supervisor, Dr. Mills. First, look at questions 21 to 30.
DR MILLS: So, you're looking at microplastics in the river. Where have you got to?
HANNAH: We've collected samples from six sites. We'd planned eight, but two sites were inaccessible after the flooding.
DR MILLS: Six should be enough if they're well spread out. What surprised you so far?
KOFI: We assumed most of the particles would be fragments from bottles and bags. But the majority are actually fibres.
HANNAH: Probably from washing clothes. Synthetic fabrics shed fibres in washing machines.
DR MILLS: That's consistent with recent studies. How are you identifying the particles?
KOFI: At the moment, by looking at them under the microscope. But it's slow, and we're not always sure.
DR MILLS: You should use the spectrometer in the chemistry department for a sample of them. It'll confirm whether your visual identification is reliable.
HANNAH: Is it difficult to book?
DR MILLS: Not if you go through the technician rather than the online system, which is always full.
KOFI: Another thing: we're not sure how to present the results. Hannah wants a map.
HANNAH: Because it shows where concentrations are highest at a glance.
KOFI: But I think a table is more precise.
DR MILLS: Why not both? Use the map in the main text and put the full table in an appendix.
HANNAH: That works.
DR MILLS: Now, about dividing the work for the next stage. Who's doing what?
KOFI: I'll take the spectrometer work, since I've used one before.
HANNAH: And I'll write the literature review. I've already read most of the papers.
DR MILLS: What about the statistical analysis?
KOFI: We thought we'd do that together, so we both understand it.
DR MILLS: Sensible. And contacting the water company for their data?
HANNAH: I can do that. My cousin works there, which might help.
DR MILLS: Hmm, better to go through the official channel, but yes, you handle it. And the map?
KOFI: That's mine. I've done mapping software courses.
NARRATOR: That is the end of Part 3.
```

**Jawaban yang harus terdengar jelas:**

- Soal 21 (How many sites have the students collected samples from?): six
- Soal 22 (What surprised the students about the particles?): Most were fibres.
- Soal 23 (Why does Dr. Mills recommend using the spectrometer?): to check whether visual identification is reliable
- Soal 24 (What is the best way to book the spectrometer?): through the technician
- Soal 25 (How will the results be presented?): a map in the main text and a table in an appendix
- Soal 26 (Who will do the spectrometer work?): Kofi
- Soal 27 (Who will write the literature review?): Hannah
- Soal 28 (Who will do the statistical analysis?): both Hannah and Kofi
- Soal 29 (Who will contact the water company?): Hannah
- Soal 30 (Who will produce the map?): Kofi

### `ielts-pro1-listening-4.mp3`

- Set: IELTS Academic · Pro 1 (`ielts-pro1.json`), unit `IEP-L4`: Part 4 · Lecture: urban soundscapes
- Speaker: MAN, NARRATOR (casting IELTS)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Part 4. You will hear part of a lecture about urban soundscapes. First, look at questions 31 to 40.
MAN: Today I want to talk about the way cities sound, and why urban planners are beginning to treat sound as something to be designed rather than merely reduced.
MAN: Traditionally, noise policy focused on a single measurement: decibels. The aim was simply to make places quieter. But researchers studying what they call soundscapes argue that loudness alone tells us surprisingly little about how people experience a place. A busy market can be loud and yet feel lively and pleasant, while a quiet underpass can feel threatening.
MAN: What seems to matter more is the source of the sound. In surveys across several European cities, natural sounds such as birdsong and running water were consistently rated as restorative, even when they were fairly loud. Traffic noise, by contrast, was rated negatively at almost any level.
MAN: This has practical consequences. In one project in Sheffield, planners installed a series of water features along a busy road. The traffic was no quieter, but residents reported significantly less annoyance, because the water partly masked the engine noise.
MAN: Another key factor is control. People tolerate noise they have chosen far better than noise imposed on them. This is why the sound of a neighbour's music is often more irritating than the same volume from your own speakers.
MAN: Health research adds urgency. Long-term exposure to traffic noise has been linked to raised blood pressure and disturbed sleep. The effect on sleep appears to be strongest for intermittent sounds, such as passing motorbikes, rather than a constant hum.
MAN: So what can planners do? First, they can map soundscapes as carefully as they map traffic flows. Second, they can create what some call quiet areas, not silent spaces, but places where natural sounds dominate. And third, they can involve residents directly, for instance by asking them to record the sounds they value.
MAN: The broader lesson is that a city's acoustic environment is a resource, not just a problem to be minimised.
NARRATOR: That is the end of Part 4.
```

**Jawaban yang harus terdengar jelas:**

- Soal 31: **decibels** (juga diterima: decibel)
- Soal 32: **underpass**
- Soal 33: **source**
- Soal 34: **restorative**
- Soal 35: **water**
- Soal 36: **annoyance**
- Soal 37: **control**
- Soal 38: **pressure**
- Soal 39: **intermittent**
- Soal 40: **resource**

### `ielts1-listening-1.mp3`

- Set: IELTS Academic · Set 1 (Full Test) (`ielts-set1.json`), unit `IE1-L1`: Part 1 · Riverside Community Centre
- Speaker: MAN, NARRATOR, WOMAN (casting IELTS)
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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

### `toefl-easy1-listening-1.mp3`

- Set: TOEFL iBT (format 2026) · Easy 1 (`toefl-easy1.json`), unit `TFE-L1`: Listen and Choose a Response
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Listen and Choose a Response. You will hear a short question or statement. Choose the best response. Number 1.
WOMAN: What time does the bookstore close today?
NARRATOR: Number 2.
MAN: Thank you so much for helping me with my homework.
NARRATOR: Number 3.
WOMAN: Do you want to have lunch together?
NARRATOR: Number 4.
MAN: Where did you buy that jacket?
NARRATOR: Number 5.
WOMAN: I lost my pen. Can I borrow one?
```

**Jawaban yang harus terdengar jelas:**

- Soal 1 (Number 1: Choose the best response.): At six o'clock.
- Soal 2 (Number 2: Choose the best response.): You're welcome.
- Soal 3 (Number 3: Choose the best response.): Sure, that sounds great.
- Soal 4 (Number 4: Choose the best response.): At the mall near my house.
- Soal 5 (Number 5: Choose the best response.): Of course. Here you are.

### `toefl-easy1-listening-2.mp3`

- Set: TOEFL iBT (format 2026) · Easy 1 (`toefl-easy1.json`), unit `TFE-L2`: Listen to a Conversation
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Listen to a conversation between a student and a librarian.
MAN: Hi, I'd like to borrow this book, please.
WOMAN: Sure. Can I see your student card?
MAN: Here you go.
WOMAN: Thanks. You can keep the book for two weeks. It's due back on the twentieth.
MAN: What if I need it for longer?
WOMAN: You can renew it online one time, for another two weeks.
MAN: Great. And where can I print my essay?
WOMAN: The printers are on the second floor, next to the computer room.
MAN: Thank you. I'll go there now.
```

**Jawaban yang harus terdengar jelas:**

- Soal 6 (What does the student want to do first?): Borrow a book
- Soal 7 (How long can the student keep the book at first?): Two weeks
- Soal 8 (How many times can the book be renewed online?): Once
- Soal 9 (Where are the printers?): On the second floor, next to the computer room

### `toefl-easy1-listening-3.mp3`

- Set: TOEFL iBT (format 2026) · Easy 1 (`toefl-easy1.json`), unit `TFE-L3`: Listen to an Announcement
- Speaker: NARRATOR, WOMAN (casting TOEFL)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Listen to an announcement on a university campus.
WOMAN: Hello, everyone. The campus bus will not run tomorrow morning because of road repairs. The bus will start again at twelve noon. Students who need to get to class in the morning can use the free bicycles in front of the main gate. Thank you.
```

**Jawaban yang harus terdengar jelas:**

- Soal 10 (Why will the bus not run tomorrow morning?): Because of road repairs
- Soal 11 (When will the bus start again?): At twelve noon
- Soal 12 (What can students use in the morning?): Free bicycles

### `toefl-easy1-listening-4.mp3`

- Set: TOEFL iBT (format 2026) · Easy 1 (`toefl-easy1.json`), unit `TFE-L4`: Listen to an Academic Talk
- Speaker: MAN, NARRATOR (casting TOEFL)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Listen to part of a talk in a biology class.
MAN: Today we're going to talk about camels. Camels live in deserts, where there is very little water. Many people think camels keep water in their humps, but that is not true. The hump is full of fat.
MAN: When there is no food, a camel can use this fat for energy. That's why a camel's hump becomes smaller when it doesn't eat for a long time.
MAN: So how do camels survive without water? Their bodies lose very little water. They don't sweat much, even when it is very hot. And when they find water, they can drink a lot very quickly, more than one hundred liters in about ten minutes.
```

**Jawaban yang harus terdengar jelas:**

- Soal 13 (What is the talk mainly about?): How camels survive in deserts
- Soal 14 (What is inside a camel's hump?): Fat
- Soal 15 (Why does a camel's hump get smaller?): It uses the fat when it has no food.
- Soal 16 (How much water can a camel drink in about ten minutes?): More than one hundred liters

### `itp-easy1-listening-1.mp3`

- Set: TOEFL ITP · Easy 1 (`toefl-itp-easy1.json`), unit `ITE-LA`: Part A · Short conversations (1-30)
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Part A. Directions: In Part A you will hear short conversations between two people. After each conversation, you will hear a question about the conversation. The conversations and questions will not be repeated. After you hear a question, read the four possible answers and choose the best answer.
NARRATOR: Number 1.
WOMAN: Are you going to the library after class?
MAN: Yes, I need to return two books before it closes.
NARRATOR: Why is the man going to the library?
NARRATOR: Number 2.
MAN: Do you know what time the movie starts?
WOMAN: It starts at seven, so we should leave by six thirty.
NARRATOR: What time does the movie start?
NARRATOR: Number 3.
WOMAN: I'm so hungry. I didn't have time for breakfast.
MAN: There's a sandwich in my bag. You can have it.
NARRATOR: What does the man offer the woman?
NARRATOR: Number 4.
MAN: How did you do on the biology quiz?
WOMAN: I got ninety percent. I studied all weekend.
NARRATOR: What does the woman say about the quiz?
NARRATOR: Number 5.
WOMAN: Is this seat taken?
MAN: No, go ahead and sit down.
NARRATOR: What does the man mean?
NARRATOR: Number 6.
MAN: It's raining really hard outside.
WOMAN: Then let's take a taxi instead of walking.
NARRATOR: What does the woman suggest?
NARRATOR: Number 7.
WOMAN: Have you met our new roommate yet?
MAN: Yes, I met her this morning. She seems really friendly.
NARRATOR: What does the man think of the new roommate?
NARRATOR: Number 8.
MAN: Can you help me move this table?
WOMAN: Sure, but give me five minutes to finish this email.
NARRATOR: What will the woman probably do first?
NARRATOR: Number 9.
WOMAN: Where did you buy that jacket?
MAN: At the store on Main Street. It was on sale.
NARRATOR: What does the man say about the jacket?
NARRATOR: Number 10.
MAN: I can't find my keys anywhere.
WOMAN: Did you check your coat pocket?
NARRATOR: What does the woman suggest?
NARRATOR: Number 11.
WOMAN: Is the cafeteria open on Sundays?
MAN: Only for lunch, from twelve to two.
NARRATOR: What does the man say about the cafeteria?
NARRATOR: Number 12.
MAN: Are you taking the bus home today?
WOMAN: No, my brother is picking me up.
NARRATOR: How will the woman get home?
NARRATOR: Number 13.
WOMAN: This box is too heavy for me.
MAN: Let me carry it for you.
NARRATOR: What will the man do?
NARRATOR: Number 14.
MAN: Did you like the soup?
WOMAN: It was a little too salty for me.
NARRATOR: What does the woman mean?
NARRATOR: Number 15.
WOMAN: When is the history paper due?
MAN: Next Monday, but the professor said we can hand it in on Wednesday.
NARRATOR: What does the man say about the paper?
NARRATOR: Number 16.
MAN: I'm thinking about joining the swimming club.
WOMAN: That's a great idea. You love being in the water.
NARRATOR: What does the woman think of the man's plan?
NARRATOR: Number 17.
WOMAN: Do you have a pen I could borrow?
MAN: Sorry, I only have a pencil.
NARRATOR: What does the man mean?
NARRATOR: Number 18.
MAN: How long have you lived in this city?
WOMAN: About three years. I moved here for college.
NARRATOR: Why did the woman move to the city?
NARRATOR: Number 19.
WOMAN: The printer in the lab is broken again.
MAN: You can use the one in the library. It works fine.
NARRATOR: What does the man suggest?
NARRATOR: Number 20.
MAN: Are you ready for the presentation tomorrow?
WOMAN: Almost. I just need to practice it one more time.
NARRATOR: What does the woman need to do?
NARRATOR: Number 21.
WOMAN: Would you like some more tea?
MAN: No, thanks. I've had enough.
NARRATOR: What does the man mean?
NARRATOR: Number 22.
MAN: My laptop is so slow these days.
WOMAN: Maybe it's time to get a new one.
NARRATOR: What does the woman suggest?
NARRATOR: Number 23.
WOMAN: Professor Kim's office hours are on Tuesday, right?
MAN: They were, but now they're on Thursday afternoon.
NARRATOR: When are Professor Kim's office hours now?
NARRATOR: Number 24.
MAN: I'm going to the store. Do you need anything?
WOMAN: Could you get me some milk?
NARRATOR: What does the woman want?
NARRATOR: Number 25.
WOMAN: You look tired today.
MAN: I stayed up late to finish my project.
NARRATOR: Why is the man tired?
NARRATOR: Number 26.
MAN: Is it far to the train station?
WOMAN: It's only a ten-minute walk from here.
NARRATOR: What does the woman say about the train station?
NARRATOR: Number 27.
WOMAN: Did you watch the game last night?
MAN: No, I had to work. Who won?
NARRATOR: What does the man mean?
NARRATOR: Number 28.
MAN: I heard you got a part-time job.
WOMAN: Yes, I work at the bookstore on weekends.
NARRATOR: When does the woman work?
NARRATOR: Number 29.
WOMAN: This room is really cold.
MAN: I'll turn up the heat.
NARRATOR: What will the man do?
NARRATOR: Number 30.
MAN: Do you want to study together for the exam?
WOMAN: Sure. How about at my place at three?
NARRATOR: What does the woman suggest?
NARRATOR: This is the end of Part A.
```

**Jawaban yang harus terdengar jelas:**

- Soal 1 (Question 1 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): To return some books
- Soal 2 (Question 2 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): At seven
- Soal 3 (Question 3 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): A sandwich
- Soal 4 (Question 4 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She did well.
- Soal 5 (Question 5 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The woman can sit there.
- Soal 6 (Question 6 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Taking a taxi
- Soal 7 (Question 7 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She is friendly.
- Soal 8 (Question 8 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Finish her email
- Soal 9 (Question 9 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He bought it on sale.
- Soal 10 (Question 10 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Looking in his coat pocket
- Soal 11 (Question 11 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It serves only lunch on Sundays.
- Soal 12 (Question 12 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Her brother will drive her.
- Soal 13 (Question 13 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Carry the box
- Soal 14 (Question 14 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The soup had too much salt.
- Soal 15 (Question 15 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Students can submit it on Wednesday.
- Soal 16 (Question 16 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She thinks it is a good idea.
- Soal 17 (Question 17 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He can lend her a pencil, not a pen.
- Soal 18 (Question 18 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): To go to college
- Soal 19 (Question 19 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Using the library printer
- Soal 20 (Question 20 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Practice once more
- Soal 21 (Question 21 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He does not want more tea.
- Soal 22 (Question 22 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Buying a new laptop
- Soal 23 (Question 23 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Thursday afternoon
- Soal 24 (Question 24 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Milk
- Soal 25 (Question 25 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He worked on his project late at night.
- Soal 26 (Question 26 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It is close.
- Soal 27 (Question 27 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He did not see the game.
- Soal 28 (Question 28 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): On weekends
- Soal 29 (Question 29 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Make the room warmer
- Soal 30 (Question 30 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Studying at her place

### `itp-easy1-listening-2.mp3`

- Set: TOEFL ITP · Easy 1 (`toefl-itp-easy1.json`), unit `ITE-LB1`: Part B · Conversation 1 (31-34) · Job fair
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Part B. Directions: In this part of the test, you will hear longer conversations. After each conversation, you will hear several questions. Questions 31 through 34. Listen to a conversation between two students.
WOMAN: Hi Daniel. Are you going to the campus job fair on Friday?
MAN: I didn't know there was one. Where is it?
WOMAN: It's in the student center, from ten in the morning until three in the afternoon. More than forty companies are coming.
MAN: That sounds useful. I'm looking for a summer job. Do I need to bring anything?
WOMAN: Yes, you should bring copies of your résumé. The career office says to bring at least ten copies.
MAN: Ten? I only have one copy, and it's old.
WOMAN: The career office can help you update it. They have free appointments every afternoon this week.
MAN: Great. I'll go there tomorrow. Do I need to wear a suit?
WOMAN: Not a suit, but you should dress neatly. A shirt and nice trousers are fine.
MAN: Thanks, Maria. I'll see you on Friday.
NARRATOR: Question 31. What are the speakers mainly discussing?
NARRATOR: Question 32. Where will the job fair take place?
NARRATOR: Question 33. How many copies of his résumé should the man bring?
NARRATOR: Question 34. What will the man probably do tomorrow?
```

**Jawaban yang harus terdengar jelas:**

- Soal 31 (Question 31 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): A campus job fair
- Soal 32 (Question 32 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): In the student center
- Soal 33 (Question 33 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Ten
- Soal 34 (Question 34 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Visit the career office

### `itp-easy1-listening-3.mp3`

- Set: TOEFL ITP · Easy 1 (`toefl-itp-easy1.json`), unit `ITE-LB2`: Part B · Conversation 2 (35-38) · Library reserve
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Questions 35 through 38. Listen to a conversation between a student and a librarian.
MAN: Excuse me, I'd like to borrow this book, but the computer says it's on reserve.
WOMAN: Yes, books on reserve can't leave the library. You can read it here for up to two hours.
MAN: Two hours isn't enough. I need it for a whole chapter.
WOMAN: Then you could make copies of the pages you need. The copy machine is on the second floor, next to the elevator.
MAN: How much does it cost?
WOMAN: Ten cents a page. You can pay with your student card.
MAN: Okay. Is there another copy of the book I can take home?
WOMAN: Let me check. Yes, there's one more copy, but someone has it right now. It's due back next Tuesday. I can put your name on the waiting list.
MAN: Yes, please. My name is Kevin Lee.
WOMAN: Done. We'll send you an email when it comes back.
NARRATOR: Question 35. What is the man's problem?
NARRATOR: Question 36. Where is the copy machine?
NARRATOR: Question 37. How much does a copy cost?
NARRATOR: Question 38. How will the man know when the other copy is available?
```

**Jawaban yang harus terdengar jelas:**

- Soal 35 (Question 35 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He cannot take a reserve book home.
- Soal 36 (Question 36 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): On the second floor
- Soal 37 (Question 37 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Ten cents
- Soal 38 (Question 38 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The library will send him an email.

### `itp-easy1-listening-4.mp3`

- Set: TOEFL ITP · Easy 1 (`toefl-itp-easy1.json`), unit `ITE-LC1`: Part C · Talk 1 (39-42) · Campus tour
- Speaker: NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Part C. Directions: In this part of the test, you will hear several talks. After each talk, you will hear some questions. Questions 39 through 42. Listen to an announcement at the beginning of a campus tour.
WOMAN: Good morning, everyone, and welcome to Riverside College. My name is Anna, and I'm a second-year student here. Today's tour will last about one hour. We'll start here at the main gate and walk to the library first. The library is open twenty-four hours a day during exam weeks. After that, we'll visit the science building and the sports center. The sports center has a swimming pool that is free for all students. We will finish the tour at the student cafeteria, where you can have a free lunch with this ticket. Please stay with the group, and if you have any questions, just raise your hand. Let's begin.
NARRATOR: Question 39. Who is the speaker?
NARRATOR: Question 40. Where will the tour go first?
NARRATOR: Question 41. What does the speaker say about the swimming pool?
NARRATOR: Question 42. What can the listeners get at the end of the tour?
```

**Jawaban yang harus terdengar jelas:**

- Soal 39 (Question 39 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): A student
- Soal 40 (Question 40 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The library
- Soal 41 (Question 41 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It is free for students.
- Soal 42 (Question 42 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): A free lunch

### `itp-easy1-listening-5.mp3`

- Set: TOEFL ITP · Easy 1 (`toefl-itp-easy1.json`), unit `ITE-LC2`: Part C · Talk 2 (43-46) · Honeybees
- Speaker: MAN, NARRATOR (casting TOEFL_ITP)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Questions 43 through 46. Listen to part of a talk in a biology class.
MAN: Today we're going to talk about honeybees. A honeybee colony usually has one queen, a few hundred male bees called drones, and thousands of female worker bees. The queen's main job is to lay eggs. She can lay up to two thousand eggs in a single day. The worker bees do almost everything else. They collect food, clean the hive, and take care of the young bees. Worker bees also communicate in an interesting way. When a bee finds flowers with a lot of food, she returns to the hive and performs a special dance. The dance tells the other bees in which direction to fly and how far away the flowers are. Next week, we will watch a short video of this dance.
NARRATOR: Question 43. What is the talk mainly about?
NARRATOR: Question 44. What is the queen's main job?
NARRATOR: Question 45. According to the speaker, what do worker bees do?
NARRATOR: Question 46. What does the bee's dance show other bees?
```

**Jawaban yang harus terdengar jelas:**

- Soal 43 (Question 43 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Life in a honeybee colony
- Soal 44 (Question 44 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Laying eggs
- Soal 45 (Question 45 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Most of the work in the hive
- Soal 46 (Question 46 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Where to find food

### `itp-easy1-listening-6.mp3`

- Set: TOEFL ITP · Easy 1 (`toefl-itp-easy1.json`), unit `ITE-LC3`: Part C · Talk 3 (47-50) · History of the bicycle
- Speaker: NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Easy** (sekitar 130 kata/menit, sangat jelas) · status: **BELUM ADA**

```text
NARRATOR: Questions 47 through 50. Listen to a talk in a history class.
WOMAN: Many people use the bicycle every day, but the first bicycles looked very different from the ones we ride today. The earliest bicycle was built in Germany in 1817. It was made of wood and had no pedals. Riders sat on it and pushed the ground with their feet. Later, in the 1860s, pedals were added to the front wheel. In the 1870s, a type of bicycle with a very large front wheel became popular. It was fast, but it was also dangerous, because riders often fell off. Finally, in the 1880s, the safety bicycle appeared. It had two wheels of the same size and a chain, much like modern bicycles. Because it was safer, many more people, including women, started riding bicycles.
NARRATOR: Question 47. What is the talk mainly about?
NARRATOR: Question 48. What was unusual about the first bicycle?
NARRATOR: Question 49. Why was the bicycle with a large front wheel dangerous?
NARRATOR: Question 50. What happened after the safety bicycle appeared?
NARRATOR: This is the end of the Listening Comprehension section.
```

**Jawaban yang harus terdengar jelas:**

- Soal 47 (Question 47 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The development of the bicycle
- Soal 48 (Question 48 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It had no pedals.
- Soal 49 (Question 49 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Riders often fell off.
- Soal 50 (Question 50 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): More people started riding bicycles.

### `itp-pro1-listening-1.mp3`

- Set: TOEFL ITP · Pro 1 (`toefl-itp-pro1.json`), unit `ITP-LA`: Part A · Short conversations (1-30)
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Part A. Directions: In Part A you will hear short conversations between two people. After each conversation, you will hear a question about the conversation. The conversations and questions will not be repeated. After you hear a question, read the four possible answers and choose the best answer.
NARRATOR: Number 1.
WOMAN: I thought you'd already handed in your thesis proposal.
MAN: I would have, if my advisor hadn't asked for another round of revisions.
NARRATOR: What does the man imply?
NARRATOR: Number 2.
MAN: Are you going to sign up for the advanced statistics course?
WOMAN: I'd sooner take it next year than struggle through it now.
NARRATOR: What does the woman mean?
NARRATOR: Number 3.
WOMAN: The lab results don't match what we predicted at all.
MAN: Well, that's hardly the end of the world. Let's go over the procedure again.
NARRATOR: What does the man suggest?
NARRATOR: Number 4.
MAN: Did Professor Grant say anything about the final exam?
WOMAN: Only that it won't be a walk in the park.
NARRATOR: What does the woman imply about the exam?
NARRATOR: Number 5.
WOMAN: I can't believe Jason volunteered to organize the conference.
MAN: Neither can I. He usually steers clear of extra responsibilities.
NARRATOR: What does the man say about Jason?
NARRATOR: Number 6.
MAN: Should I bring my laptop to the workshop?
WOMAN: It couldn't hurt.
NARRATOR: What does the woman mean?
NARRATOR: Number 7.
WOMAN: Have you finished reading the novel for our literature seminar?
MAN: I've been meaning to, but I keep getting sidetracked.
NARRATOR: What does the man mean?
NARRATOR: Number 8.
MAN: This apartment would be perfect if it weren't so far from campus.
WOMAN: You could always get a bike.
NARRATOR: What does the woman suggest?
NARRATOR: Number 9.
WOMAN: I heard the library is extending its hours during finals.
MAN: Not that it makes much difference to me. I study better at home.
NARRATOR: What does the man imply?
NARRATOR: Number 10.
MAN: Do you think Kate will accept the job offer in Chicago?
WOMAN: I'd be surprised if she didn't.
NARRATOR: What does the woman think?
NARRATOR: Number 11.
WOMAN: The bookstore was out of the chemistry manual again.
MAN: You'd think they'd order more copies by now.
NARRATOR: What does the man imply?
NARRATOR: Number 12.
MAN: Why didn't you come to the study group last night?
WOMAN: Something came up at work at the last minute.
NARRATOR: What does the woman mean?
NARRATOR: Number 13.
WOMAN: Maybe we should ask Dr. Patel to review our survey questions.
MAN: That's not a bad idea. She's designed dozens of surveys.
NARRATOR: What does the man think of the woman's suggestion?
NARRATOR: Number 14.
MAN: I'm not sure whether to take the internship or stay for summer classes.
WOMAN: If I were you, I'd jump at the internship.
NARRATOR: What does the woman suggest?
NARRATOR: Number 15.
WOMAN: Professor Lin's lecture was really hard to follow today.
MAN: You're telling me. I was lost after the first ten minutes.
NARRATOR: What does the man mean?
NARRATOR: Number 16.
MAN: Is the shuttle to the airport still running?
WOMAN: It was supposed to stop last month, but they've kept it going for now.
NARRATOR: What does the woman say about the shuttle?
NARRATOR: Number 17.
WOMAN: Didn't Mark say he'd give us a ride to the museum?
MAN: He did, but his car is in the shop.
NARRATOR: What does the man imply?
NARRATOR: Number 18.
MAN: I don't know how you manage to work and take five courses.
WOMAN: Neither do I, to be honest.
NARRATOR: What does the woman mean?
NARRATOR: Number 19.
WOMAN: The professor wants a ten-page report by Monday.
MAN: Ten pages? She can't be serious.
NARRATOR: What does the man mean?
NARRATOR: Number 20.
MAN: Have you decided which graduate program to apply to?
WOMAN: I've narrowed it down to two.
NARRATOR: What does the woman mean?
NARRATOR: Number 21.
WOMAN: You must be relieved that your presentation is over.
MAN: You can say that again.
NARRATOR: What does the man mean?
NARRATOR: Number 22.
MAN: I'm thinking of dropping my French class.
WOMAN: Before you do, why not talk to the tutor at the language center?
NARRATOR: What does the woman suggest?
NARRATOR: Number 23.
WOMAN: Was the field trip worth getting up so early?
MAN: Every minute of it.
NARRATOR: What does the man mean?
NARRATOR: Number 24.
MAN: Our project data is due tomorrow, and we're missing half the measurements.
WOMAN: Then we'd better burn the midnight oil.
NARRATOR: What does the woman suggest?
NARRATOR: Number 25.
WOMAN: I wonder if the café on Elm Street is still open.
MAN: It closed down months ago.
NARRATOR: What does the man say about the café?
NARRATOR: Number 26.
MAN: Did you get the scholarship you applied for?
WOMAN: I'm still waiting to hear back.
NARRATOR: What does the woman mean?
NARRATOR: Number 27.
WOMAN: Could you look over my essay before I submit it?
MAN: I'd be glad to, as soon as I finish grading these lab reports.
NARRATOR: What will the man probably do first?
NARRATOR: Number 28.
MAN: The new parking rules are so confusing.
WOMAN: Tell me about it. I got a ticket yesterday.
NARRATOR: What does the woman imply?
NARRATOR: Number 29.
WOMAN: Isn't it Professor Moore who teaches the ecology seminar?
MAN: Not this term. She's on leave until spring.
NARRATOR: What does the man say about Professor Moore?
NARRATOR: Number 30.
MAN: That documentary about the deep ocean was fascinating.
WOMAN: I'll say. I had no idea so much life existed down there.
NARRATOR: What does the woman mean?
NARRATOR: This is the end of Part A.
```

**Jawaban yang harus terdengar jelas:**

- Soal 1 (Question 1 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He has not submitted the proposal yet.
- Soal 2 (Question 2 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She prefers to postpone the course.
- Soal 3 (Question 3 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Reviewing their method
- Soal 4 (Question 4 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It will be difficult.
- Soal 5 (Question 5 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He normally avoids additional work.
- Soal 6 (Question 6 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Bringing the laptop is a good idea.
- Soal 7 (Question 7 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He has not finished the novel.
- Soal 8 (Question 8 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Using a bicycle to solve the distance problem
- Soal 9 (Question 9 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The change will not affect him much.
- Soal 10 (Question 10 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Kate will probably accept the offer.
- Soal 11 (Question 11 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The bookstore should have ordered more copies.
- Soal 12 (Question 12 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She had an unexpected work problem.
- Soal 13 (Question 13 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He agrees with it.
- Soal 14 (Question 14 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Accepting the internship eagerly
- Soal 15 (Question 15 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He also had trouble understanding the lecture.
- Soal 16 (Question 16 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It is still operating at the moment.
- Soal 17 (Question 17 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Mark cannot drive them.
- Soal 18 (Question 18 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She finds her schedule very difficult too.
- Soal 19 (Question 19 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He is surprised the report is so long.
- Soal 20 (Question 20 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She is considering two programs.
- Soal 21 (Question 21 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): He strongly agrees.
- Soal 22 (Question 22 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Getting help before deciding
- Soal 23 (Question 23 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The trip was very worthwhile.
- Soal 24 (Question 24 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Working late into the night
- Soal 25 (Question 25 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): It is no longer in business.
- Soal 26 (Question 26 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She has not received an answer yet.
- Soal 27 (Question 27 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Grade the lab reports
- Soal 28 (Question 28 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She also finds the rules confusing.
- Soal 29 (Question 29 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She is away until spring.
- Soal 30 (Question 30 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): She agrees the documentary was interesting.

### `itp-pro1-listening-2.mp3`

- Set: TOEFL ITP · Pro 1 (`toefl-itp-pro1.json`), unit `ITP-LB1`: Part B · Conversation 1 (31-34) · Adding a minor
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Part B. Directions: In this part of the test, you will hear longer conversations. After each conversation, you will hear several questions. Questions 31 through 34. Listen to a conversation between a student and her academic advisor.
WOMAN: Thanks for seeing me, Dr. Harris. I'm hoping to add a minor in environmental policy, but I'm worried it'll delay my graduation.
MAN: Let's look at your record. You're a junior in economics, and you've already taken two of the five courses the minor requires, because they count as economics electives too.
WOMAN: Oh, I didn't realize those counted.
MAN: They do. So you'd need three more. The problem is that the policy seminar is only offered in the fall, and it has a prerequisite, Introduction to Public Law.
WOMAN: Could I take both in the fall?
MAN: Normally, no. But if you take Public Law over the summer, online, you could take the seminar in the fall and the last course in the spring. You'd graduate on time.
WOMAN: The summer course isn't free, though, is it?
MAN: No, but the department offers a small grant for students who take required summer courses. The application deadline is the fifteenth of next month.
WOMAN: Great. I'll fill it out this week.
NARRATOR: Question 31. What is the woman's main concern?
NARRATOR: Question 32. Why has the woman already completed two of the required courses?
NARRATOR: Question 33. What does the advisor suggest?
NARRATOR: Question 34. What will the woman probably do this week?
```

**Jawaban yang harus terdengar jelas:**

- Soal 31 (Question 31 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Whether adding a minor will delay her graduation
- Soal 32 (Question 32 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): They also counted as economics electives.
- Soal 33 (Question 33 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Taking Public Law online during the summer
- Soal 34 (Question 34 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Apply for a department grant

### `itp-pro1-listening-3.mp3`

- Set: TOEFL ITP · Pro 1 (`toefl-itp-pro1.json`), unit `ITP-LB2`: Part B · Conversation 2 (35-38) · Survey design
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Questions 35 through 38. Listen to a conversation between two students working on a research project.
MAN: Lena, I've finished the first draft of the survey on how students use the campus gym. I think we should send it to all eight thousand undergraduates.
WOMAN: All of them? The ethics committee approved a sample of five hundred, not the whole student body.
MAN: Right, I forgot. Five hundred it is. But won't that be too small?
WOMAN: Not if the sample is random. Dr. Okafor said a random sample of five hundred is more reliable than a large group of volunteers, because people who volunteer tend to be the ones who already use the gym.
MAN: That makes sense. What about question twelve? I asked people how often they exercise per week.
WOMAN: The problem is that people tend to overestimate that. It might be better to ask them to record their visits for one week.
MAN: That'll take longer, though. Our report is due in five weeks.
WOMAN: If we send the survey out on Monday, we'll still have three weeks for the analysis. I'll ask Dr. Okafor about it after class tomorrow.
NARRATOR: Question 35. How many students will the speakers survey?
NARRATOR: Question 36. According to the woman, why is a random sample better than volunteers?
NARRATOR: Question 37. What problem does the woman see with question twelve?
NARRATOR: Question 38. What will the woman do tomorrow?
```

**Jawaban yang harus terdengar jelas:**

- Soal 35 (Question 35 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Five hundred
- Soal 36 (Question 36 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Volunteers tend to be people who already use the gym.
- Soal 37 (Question 37 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): People tend to overestimate how often they exercise.
- Soal 38 (Question 38 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Talk to Dr. Okafor

### `itp-pro1-listening-4.mp3`

- Set: TOEFL ITP · Pro 1 (`toefl-itp-pro1.json`), unit `ITP-LC1`: Part C · Talk 1 (39-42) · Sailing stones
- Speaker: MAN, NARRATOR (casting TOEFL_ITP)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Part C. Directions: In this part of the test, you will hear several talks. After each talk, you will hear some questions. Questions 39 through 42. Listen to part of a lecture in a geology class.
MAN: Today I want to talk about a phenomenon that puzzled geologists for decades: the so-called sailing stones of Racetrack Playa, a dry lakebed in Death Valley, California. Rocks there, some weighing more than three hundred kilograms, leave long trails behind them across the flat ground, yet nobody had ever seen one move. Early explanations focused on strong winds alone, but calculations showed that the wind there was far too weak to push such heavy rocks across dry mud. In 2014, a team of researchers finally solved the mystery by placing GPS devices on several rocks and setting up cameras. They discovered that the rocks move only under a rare combination of conditions. First, a shallow layer of rainwater must cover the lakebed. Then, the water must freeze overnight into thin sheets of ice. When the sun melts the ice the next day, the sheets break up, and light winds push the floating ice against the rocks, which slowly slide forward, sometimes for several minutes. So the answer was not powerful wind, but thin ice and patience.
NARRATOR: Question 39. What is the lecture mainly about?
NARRATOR: Question 40. Why did geologists reject the early explanation?
NARRATOR: Question 41. How did the researchers solve the mystery?
NARRATOR: Question 42. What is the final step that makes the rocks move?
```

**Jawaban yang harus terdengar jelas:**

- Soal 39 (Question 39 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): An explanation for the movement of rocks in a dry lakebed
- Soal 40 (Question 40 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): The wind was too weak to move the rocks over dry ground.
- Soal 41 (Question 41 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): By attaching GPS devices and using cameras
- Soal 42 (Question 42 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Melting ice sheets pushed by light winds press against them.

### `itp-pro1-listening-5.mp3`

- Set: TOEFL ITP · Pro 1 (`toefl-itp-pro1.json`), unit `ITP-LC2`: Part C · Talk 2 (43-46) · Anchoring effect
- Speaker: NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Questions 43 through 46. Listen to part of a talk in an economics class.
WOMAN: Last week we discussed how prices are set in competitive markets. Today I'd like to introduce a concept from behavioral economics called the anchoring effect. Anchoring occurs when people rely too heavily on the first piece of information they receive when making a decision. In a well-known experiment, participants were asked to write down the last two digits of their social security number and then bid on items such as wine and computer equipment. Those with higher numbers consistently offered significantly more money, even though the numbers obviously had nothing to do with the value of the items. Retailers use anchoring constantly. A store might display a jacket with an original price of three hundred dollars crossed out and replaced by a sale price of one hundred and fifty. Whether or not anyone ever paid three hundred, the first number makes the second look like a bargain. Interestingly, research suggests that even experts, such as real estate agents, are influenced by anchors, although they tend to deny it. For Thursday, please read chapter seven, which discusses ways consumers can reduce the effect.
NARRATOR: Question 43. What is the main topic of the talk?
NARRATOR: Question 44. What did the experiment with social security numbers show?
NARRATOR: Question 45. Why does the speaker mention a jacket with a crossed-out price?
NARRATOR: Question 46. What does the speaker imply about experts?
```

**Jawaban yang harus terdengar jelas:**

- Soal 43 (Question 43 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): A tendency to rely too much on initial information
- Soal 44 (Question 44 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): People with higher numbers offered more money.
- Soal 45 (Question 45 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): To show how stores use anchoring
- Soal 46 (Question 46 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): They are influenced but often do not admit it.

### `itp-pro1-listening-6.mp3`

- Set: TOEFL ITP · Pro 1 (`toefl-itp-pro1.json`), unit `ITP-LC3`: Part C · Talk 3 (47-50) · Fresco painting
- Speaker: MAN, NARRATOR (casting TOEFL_ITP)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Questions 47 through 50. Listen to part of a lecture in an art history class.
MAN: When we think of fresco painting, we usually think of the Italian Renaissance, but the technique is much older. A true fresco, or buon fresco, is created by applying pigment mixed with water onto wet lime plaster. As the plaster dries, a chemical reaction binds the pigment into the wall itself, which is why true frescoes can survive for centuries. The difficulty is time. An artist has only a few hours before the plaster sets, so a large wall had to be divided into sections called giornate, an Italian word meaning a day's work. Each morning, plasterers prepared only as much fresh surface as the painter could finish that day. If you look closely at Michelangelo's ceiling in the Sistine Chapel, you can still see the faint seams between these sections; experts have counted roughly four hundred and fifty of them. Mistakes were extremely difficult to correct. Usually, the plaster had to be cut away and the section painted again. Because of this, painters often used a technique called secco, painting on dry plaster, for final details, although these details tend to flake off over time.
NARRATOR: Question 47. What makes a true fresco last for centuries?
NARRATOR: Question 48. What does the word "giornate" refer to?
NARRATOR: Question 49. Why does the speaker mention the Sistine Chapel ceiling?
NARRATOR: Question 50. What is a disadvantage of the secco technique?
NARRATOR: This is the end of the Listening Comprehension section.
```

**Jawaban yang harus terdengar jelas:**

- Soal 47 (Question 47 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): A chemical reaction that binds pigment into the plaster
- Soal 48 (Question 48 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Sections painted in a single day
- Soal 49 (Question 49 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): To show that the seams between sections can still be seen
- Soal 50 (Question 50 (Pertanyaan dibacakan di audio. Pilih jawaban terbaik.)): Details tend to flake off over time.

### `itp1-listening-1.mp3`

- Set: TOEFL ITP · Set 1 (Full Test) (`toefl-itp-set1.json`), unit `IT1-LA`: Part A · Short conversations (1-30)
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL_ITP)
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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

### `toefl-pro1-listening-1.mp3`

- Set: TOEFL iBT (format 2026) · Pro 1 (`toefl-pro1.json`), unit `TFP-L1`: Listen and Choose a Response
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Listen and Choose a Response. You will hear a short question or statement. Choose the best response. Number 1.
MAN: You haven't seen my lab notebook anywhere, have you?
NARRATOR: Number 2.
WOMAN: I was hoping to get some feedback on my draft before Friday, if that's not too much trouble.
NARRATOR: Number 3.
MAN: Isn't the seminar supposed to start at two?
NARRATOR: Number 4.
WOMAN: I'm thinking of dropping statistics. It's taking up all my time.
NARRATOR: Number 5.
MAN: The committee still hasn't made up its mind about the funding.
```

**Jawaban yang harus terdengar jelas:**

- Soal 1 (Number 1: Choose the best response.): Did you check the shelf by the window?
- Soal 2 (Number 2: Choose the best response.): Sure, send it to me by Wednesday and I'll take a look.
- Soal 3 (Number 3: Choose the best response.): It was moved to three, didn't you get the email?
- Soal 4 (Number 4: Choose the best response.): Have you thought about getting a tutor first?
- Soal 5 (Number 5: Choose the best response.): So we still don't know if the project can go ahead.

### `toefl-pro1-listening-2.mp3`

- Set: TOEFL iBT (format 2026) · Pro 1 (`toefl-pro1.json`), unit `TFP-L2`: Listen to a Conversation
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Listen to a conversation between a student and a professor.
WOMAN: Professor Adeyemi, do you have a minute? It's about my research proposal.
MAN: Of course, Lina. I read it last night. The question is interesting, but I'm a little worried about the scope.
WOMAN: You think it's too broad?
MAN: Well, you're proposing to survey water use in every district of the city. With one semester and no assistants, that's ambitious, to say the least.
WOMAN: I wanted the data to be representative.
MAN: That's a good instinct. But a smaller, well-designed sample can be just as representative as a huge one, if you choose it carefully. What if you focused on three districts with very different income levels?
WOMAN: Then I could compare them, which would actually make the analysis more interesting.
MAN: Exactly. And you'd have time to interview residents, not just collect numbers. Your proposal mentions interviews, but there's no time for them in your current plan.
WOMAN: That's true. I suppose I'd assumed I could squeeze them in at the end.
MAN: People always do. Revise the timeline and send it to me by next Wednesday.
```

**Jawaban yang harus terdengar jelas:**

- Soal 6 (What is the professor's main concern about the proposal?): The project is too large for the time available.
- Soal 7 (What does the professor imply about sample size?): A carefully chosen small sample can be representative.
- Soal 8 (Why does the student think focusing on three districts is a good idea?): It would allow her to compare districts with different income levels.
- Soal 9 (What does the professor mean when he says, "People always do"?): Many students assume they can fit extra tasks in at the end.

### `toefl-pro1-listening-3.mp3`

- Set: TOEFL iBT (format 2026) · Pro 1 (`toefl-pro1.json`), unit `TFP-L3`: Listen to an Announcement
- Speaker: NARRATOR, WOMAN (casting TOEFL)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Listen to an announcement at the beginning of a lecture.
WOMAN: Before we begin, a few changes to the course. First, the midterm will no longer be held in this room; it's moving to the Hall of Sciences, room 300, because we need more space. The date and time are unchanged. Second, several of you asked whether the practice problems count toward your grade. They don't, but the questions on the midterm will be closely modeled on them, so I'd strongly encourage you to work through them. Finally, my office hours this week are cancelled, as I'll be at a conference, but my teaching assistant will hold extra hours on Thursday afternoon instead.
```

**Jawaban yang harus terdengar jelas:**

- Soal 10 (What change is announced about the midterm?): Its location
- Soal 11 (Why does the instructor encourage students to do the practice probl...): The midterm questions will be similar to them.
- Soal 12 (What will happen on Thursday afternoon?): The teaching assistant will hold extra office hours.

### `toefl-pro1-listening-4.mp3`

- Set: TOEFL iBT (format 2026) · Pro 1 (`toefl-pro1.json`), unit `TFP-L4`: Listen to an Academic Talk
- Speaker: MAN, NARRATOR (casting TOEFL)
- Tingkat: **Pro** (sekitar 165 kata/menit, seperti ujian asli) · status: **BELUM ADA**

```text
NARRATOR: Listen to part of a lecture in an economics class.
MAN: Let's turn to something that puzzled economists for a long time: why do some people refuse free money? There's a well-known experiment called the ultimatum game. Two players are given, say, one hundred dollars to split. The first player proposes a division, and the second player can either accept it, in which case both get paid, or reject it, in which case neither gets anything.
MAN: Now, if people were purely rational in the narrow economic sense, the second player should accept any offer above zero. Even one dollar is better than nothing, right? But that's not what happens. In study after study, offers below about twenty or thirty percent are frequently rejected.
MAN: So why would someone give up money? The most common explanation is fairness. People are willing to pay a cost to punish behavior they see as unfair. And interestingly, the first players seem to anticipate this; most of them offer something close to an even split.
MAN: Now, I don't want to overstate the case. The size of the offers people accept varies quite a bit across cultures, and when the stakes are very high, people become more willing to accept low offers. So fairness matters, but it's weighed against other things.
```

**Jawaban yang harus terdengar jelas:**

- Soal 13 (What is the lecture mainly about?): Why people sometimes reject offers that would benefit them
- Soal 14 (According to the professor, what would a purely rational second pla...): Accept any offer greater than zero
- Soal 15 (What does the professor suggest about the first players?): They seem to expect that unfair offers will be rejected.
- Soal 16 (What is the professor's attitude toward the fairness explanation?): He accepts it but notes that other factors also matter.

### `toefl1-listening-1.mp3`

- Set: TOEFL iBT (format 2026) · Set 1 (`toefl-set1.json`), unit `TF1-L1`: Listen and Choose a Response
- Speaker: MAN, NARRATOR, WOMAN (casting TOEFL)
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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
- Tingkat: **Medium** (sekitar 150 kata/menit, natural)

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


## 7. Untuk set baru

- Nama file: `{kode-set}-listening-{n}.mp3` (contoh `ielts-easy1-listening-1.mp3`), didaftarkan di `media.units`
  pada file set oleh skrip builder. Paket tingkat Easy/Pro memakai `common.planned_audio()`: builder tidak pernah
  membuat suara sintetis untuknya.
- Setelah builder set baru dijalankan, jalankan lagi `export_audio_brief.py`; brief ini otomatis memuat naskah barunya.
- Builder tidak menimpa rekaman yang sudah ada. Untuk sengaja kembali ke suara sintetis: `SKULAR_TTS=force` lalu
  jalankan builder.
