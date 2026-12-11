"""TOEFL ITP Level 1 · Easy 1 (pemanasan; original content by the Skular team).

Easy = percakapan pendek dengan jawaban tersurat, idiom sehari-hari yang umum, grammar dasar (subject-verb agreement,
tenses, parallel sederhana), teks bacaan sekitar 200 kata dengan kosakata umum. Audio: docs/listening-audio-brief.md.
Run: python3 database/data/tryout/tools/build_itp_easy.py
"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from itp_tiers import build

PART_A = [
 ('W', 'Are you going to the library after class?', "Yes, I need to return two books before it closes.", 'Why is the man going to the library?',
  ['To return some books', 'To meet a friend', 'To study for a test', 'To use a computer'], 'A', 'Ia berkata langsung: "I need to return two books".'),
 ('M', 'Do you know what time the movie starts?', "It starts at seven, so we should leave by six thirty.", 'What time does the movie start?',
  ['At six', 'At six thirty', 'At seven', 'At seven thirty'], 'C', 'Film mulai jam tujuh. Enam tiga puluh adalah jam berangkat, bukan jam mulai.'),
 ('W', "I'm so hungry. I didn't have time for breakfast.", "There's a sandwich in my bag. You can have it.", 'What does the man offer the woman?',
  ['Some money', 'A sandwich', 'A cup of coffee', 'A ride to the cafeteria'], 'B', '"There\'s a sandwich in my bag. You can have it."'),
 ('M', 'How did you do on the biology quiz?', 'I got ninety percent. I studied all weekend.', 'What does the woman say about the quiz?',
  ['She did well.', 'She did not take it.', 'She failed it.', 'She forgot to study.'], 'A', 'Nilai 90 dan belajar sepanjang akhir pekan berarti hasilnya bagus.'),
 ('W', 'Is this seat taken?', "No, go ahead and sit down.", 'What does the man mean?',
  ['The seat belongs to his friend.', 'The woman can sit there.', 'The woman should stand.', 'He is leaving soon.'], 'B', '"Go ahead" = silakan. Kursinya kosong dan boleh dipakai.'),
 ('M', "It's raining really hard outside.", "Then let's take a taxi instead of walking.", 'What does the woman suggest?',
  ['Walking quickly', 'Waiting for the rain to stop', 'Taking a taxi', 'Staying home'], 'C', '"Let\'s take a taxi instead of walking" = saran naik taksi.'),
 ('W', 'Have you met our new roommate yet?', 'Yes, I met her this morning. She seems really friendly.', 'What does the man think of the new roommate?',
  ['She is friendly.', 'She is noisy.', 'She is shy.', 'She is late.'], 'A', '"She seems really friendly."'),
 ('M', 'Can you help me move this table?', "Sure, but give me five minutes to finish this email.", 'What will the woman probably do first?',
  ['Move the table', 'Finish her email', 'Leave the room', 'Call a friend'], 'B', 'Ia mau membantu, tetapi minta lima menit untuk menyelesaikan email dulu.'),
 ('W', 'Where did you buy that jacket?', "At the store on Main Street. It was on sale.", 'What does the man say about the jacket?',
  ['He made it himself.', 'It was a gift.', 'He bought it on sale.', 'It was very expensive.'], 'C', '"It was on sale" = dibeli saat diskon.'),
 ('M', "I can't find my keys anywhere.", 'Did you check your coat pocket?', 'What does the woman suggest?',
  ['Buying new keys', 'Looking in his coat pocket', 'Calling a locksmith', 'Asking a neighbor'], 'B', 'Pertanyaan "Did you check ...?" di sini adalah saran untuk memeriksa saku jaket.'),
 ('W', 'Is the cafeteria open on Sundays?', "Only for lunch, from twelve to two.", 'What does the man say about the cafeteria?',
  ['It is closed on Sundays.', 'It is open all day on Sundays.', 'It serves only lunch on Sundays.', 'It opens at two on Sundays.'], 'C', '"Only for lunch, from twelve to two."'),
 ('M', 'Are you taking the bus home today?', "No, my brother is picking me up.", 'How will the woman get home?',
  ['By bus', 'On foot', 'Her brother will drive her.', 'By taxi'], 'C', '"Pick someone up" = menjemput. Kakak/adiknya menjemputnya.'),
 ('W', "This box is too heavy for me.", "Let me carry it for you.", 'What will the man do?',
  ['Open the box', 'Carry the box', 'Buy a new box', 'Leave the box'], 'B', '"Let me carry it for you" = ia akan membawakan kotaknya.'),
 ('M', 'Did you like the soup?', "It was a little too salty for me.", 'What does the woman mean?',
  ['The soup was perfect.', 'The soup had too much salt.', 'She did not eat the soup.', 'The soup was cold.'], 'B', '"A little too salty" = terlalu asin.'),
 ('W', 'When is the history paper due?', "Next Monday, but the professor said we can hand it in on Wednesday.", 'What does the man say about the paper?',
  ['It is due today.', 'Students can submit it on Wednesday.', 'There is no paper this term.', 'It must be submitted on Friday.'], 'B', 'Batas aslinya Senin, tetapi dosen mengizinkan dikumpulkan hari Rabu.'),
 ('M', "I'm thinking about joining the swimming club.", "That's a great idea. You love being in the water.", 'What does the woman think of the man\'s plan?',
  ['She thinks it is a good idea.', 'She thinks it is too expensive.', 'She does not like swimming.', 'She wants him to wait.'], 'A', '"That\'s a great idea" = mendukung rencananya.'),
 ('W', 'Do you have a pen I could borrow?', "Sorry, I only have a pencil.", 'What does the man mean?',
  ['He has a pen.', 'He can lend her a pencil, not a pen.', 'He has nothing to write with.', 'He needs a pen too.'], 'B', 'Ia tidak punya pulpen, hanya pensil.'),
 ('M', 'How long have you lived in this city?', 'About three years. I moved here for college.', 'Why did the woman move to the city?',
  ['For a job', 'To be near her family', 'To go to college', 'Because it is cheap'], 'C', '"I moved here for college."'),
 ('W', 'The printer in the lab is broken again.', "You can use the one in the library. It works fine.", 'What does the man suggest?',
  ['Fixing the printer', 'Using the library printer', 'Buying a printer', 'Writing by hand'], 'B', 'Ia menyarankan printer di perpustakaan yang berfungsi baik.'),
 ('M', 'Are you ready for the presentation tomorrow?', "Almost. I just need to practice it one more time.", 'What does the woman need to do?',
  ['Write the presentation', 'Practice once more', 'Find a partner', 'Cancel the presentation'], 'B', '"I just need to practice it one more time."'),
 ('W', 'Would you like some more tea?', "No, thanks. I've had enough.", 'What does the man mean?',
  ['He wants more tea.', 'He does not want more tea.', 'He prefers coffee.', 'The tea is cold.'], 'B', '"No, thanks. I\'ve had enough" = menolak dengan sopan.'),
 ('M', "My laptop is so slow these days.", "Maybe it's time to get a new one.", 'What does the woman suggest?',
  ['Repairing the laptop', 'Buying a new laptop', 'Borrowing her laptop', 'Deleting some files'], 'B', '"Maybe it\'s time to get a new one" = saran membeli yang baru.'),
 ('W', "Professor Kim's office hours are on Tuesday, right?", "They were, but now they're on Thursday afternoon.", 'When are Professor Kim\'s office hours now?',
  ['Tuesday morning', 'Tuesday afternoon', 'Thursday morning', 'Thursday afternoon'], 'D', '"They were" = dulu Selasa. Sekarang "Thursday afternoon".'),
 ('M', "I'm going to the store. Do you need anything?", 'Could you get me some milk?', 'What does the woman want?',
  ['Bread', 'Milk', 'Eggs', 'Nothing'], 'B', '"Could you get me some milk?"'),
 ('W', 'You look tired today.', "I stayed up late to finish my project.", 'Why is the man tired?',
  ['He was sick.', 'He worked on his project late at night.', 'He went to a party.', 'He woke up early to exercise.'], 'B', '"Stay up late" = begadang. Ia begadang menyelesaikan proyek.'),
 ('M', 'Is it far to the train station?', "It's only a ten-minute walk from here.", 'What does the woman say about the train station?',
  ['It is very far.', 'It is close.', 'It is closed.', 'It is next door.'], 'B', 'Hanya sepuluh menit jalan kaki, berarti dekat.'),
 ('W', 'Did you watch the game last night?', "No, I had to work. Who won?", 'What does the man mean?',
  ['He watched the game.', 'He did not see the game.', 'He played in the game.', 'He knows who won.'], 'B', 'Ia harus bekerja sehingga tidak menonton, dan bertanya siapa yang menang.'),
 ('M', 'I heard you got a part-time job.', "Yes, I work at the bookstore on weekends.", 'When does the woman work?',
  ['Every evening', 'On weekdays', 'On weekends', 'Only in summer'], 'C', '"I work at the bookstore on weekends."'),
 ('W', 'This room is really cold.', "I'll turn up the heat.", 'What will the man do?',
  ['Open a window', 'Make the room warmer', 'Leave the room', 'Bring a jacket'], 'B', '"Turn up the heat" = menaikkan pemanas, ruangan jadi lebih hangat.'),
 ('M', 'Do you want to study together for the exam?', "Sure. How about at my place at three?", 'What does the woman suggest?',
  ['Studying at her place', 'Studying at the library', 'Studying alone', 'Studying tomorrow morning'], 'A', '"How about at my place at three?" = belajar di tempatnya jam tiga.'),
]

CONV1 = """NARRATOR: Part B. Directions: In this part of the test, you will hear longer conversations. After each conversation, you will hear several questions. Questions 31 through 34. Listen to a conversation between two students.
WOMAN: Hi Daniel. Are you going to the campus job fair on Friday?
MAN: I didn't know there was one. Where is it?
WOMAN: It's in the student center, from ten in the morning until three in the afternoon. More than forty companies are coming.
MAN: That sounds useful. I'm looking for a summer job. Do I need to bring anything?
WOMAN: Yes, you should bring copies of your résumé. The career office says to bring at least ten copies.
MAN: Ten? I only have one copy, and it's old.
WOMAN: The career office can help you update it. They have free appointments every afternoon this week.
MAN: Great. I'll go there tomorrow. Do I need to wear a suit?
WOMAN: Not a suit, but you should dress neatly. A shirt and nice trousers are fine.
MAN: Thanks, Maria. I'll see you on Friday."""

CONV2 = """NARRATOR: Questions 35 through 38. Listen to a conversation between a student and a librarian.
MAN: Excuse me, I'd like to borrow this book, but the computer says it's on reserve.
WOMAN: Yes, books on reserve can't leave the library. You can read it here for up to two hours.
MAN: Two hours isn't enough. I need it for a whole chapter.
WOMAN: Then you could make copies of the pages you need. The copy machine is on the second floor, next to the elevator.
MAN: How much does it cost?
WOMAN: Ten cents a page. You can pay with your student card.
MAN: Okay. Is there another copy of the book I can take home?
WOMAN: Let me check. Yes, there's one more copy, but someone has it right now. It's due back next Tuesday. I can put your name on the waiting list.
MAN: Yes, please. My name is Kevin Lee.
WOMAN: Done. We'll send you an email when it comes back."""

TALK1 = """NARRATOR: Part C. Directions: In this part of the test, you will hear several talks. After each talk, you will hear some questions. Questions 39 through 42. Listen to an announcement at the beginning of a campus tour.
WOMAN: Good morning, everyone, and welcome to Riverside College. My name is Anna, and I'm a second-year student here. Today's tour will last about one hour. We'll start here at the main gate and walk to the library first. The library is open twenty-four hours a day during exam weeks. After that, we'll visit the science building and the sports center. The sports center has a swimming pool that is free for all students. We will finish the tour at the student cafeteria, where you can have a free lunch with this ticket. Please stay with the group, and if you have any questions, just raise your hand. Let's begin."""

TALK2 = """NARRATOR: Questions 43 through 46. Listen to part of a talk in a biology class.
MAN: Today we're going to talk about honeybees. A honeybee colony usually has one queen, a few hundred male bees called drones, and thousands of female worker bees. The queen's main job is to lay eggs. She can lay up to two thousand eggs in a single day. The worker bees do almost everything else. They collect food, clean the hive, and take care of the young bees. Worker bees also communicate in an interesting way. When a bee finds flowers with a lot of food, she returns to the hive and performs a special dance. The dance tells the other bees in which direction to fly and how far away the flowers are. Next week, we will watch a short video of this dance."""

TALK3 = """NARRATOR: Questions 47 through 50. Listen to a talk in a history class.
WOMAN: Many people use the bicycle every day, but the first bicycles looked very different from the ones we ride today. The earliest bicycle was built in Germany in 1817. It was made of wood and had no pedals. Riders sat on it and pushed the ground with their feet. Later, in the 1860s, pedals were added to the front wheel. In the 1870s, a type of bicycle with a very large front wheel became popular. It was fast, but it was also dangerous, because riders often fell off. Finally, in the 1880s, the safety bicycle appeared. It had two wheels of the same size and a chain, much like modern bicycles. Because it was safer, many more people, including women, started riding bicycles."""

LONG = [
 ('Job fair', CONV1, [
  ('What are the speakers mainly discussing?', ['A campus job fair', 'A history class', 'A summer vacation', 'A sports event'], 'A', 'Seluruh percakapan membahas bursa kerja kampus hari Jumat.'),
  ('Where will the job fair take place?', ['In the library', 'In the student center', 'In the career office', 'In the cafeteria'], 'B', '"It\'s in the student center".'),
  ('How many copies of his résumé should the man bring?', ['One', 'Three', 'Ten', 'Forty'], 'C', '"Bring at least ten copies." Empat puluh adalah jumlah perusahaan.'),
  ('What will the man probably do tomorrow?', ['Buy a suit', 'Visit the career office', 'Call a company', 'Go to the job fair'], 'B', '"I\'ll go there tomorrow" = ke career office untuk memperbarui CV.'),
 ]),
 ('Library reserve', CONV2, [
  ('What is the man\'s problem?', ['He lost a library book.', 'He cannot take a reserve book home.', 'He cannot find the library.', 'He forgot his student card.'], 'B', 'Buku itu "on reserve" sehingga tidak boleh dibawa keluar perpustakaan.'),
  ('Where is the copy machine?', ['On the first floor', 'On the second floor', 'Next to the front desk', 'In the basement'], 'B', '"The copy machine is on the second floor, next to the elevator."'),
  ('How much does a copy cost?', ['Five cents', 'Ten cents', 'Twenty cents', 'It is free.'], 'B', '"Ten cents a page."'),
  ('How will the man know when the other copy is available?', ['He will call the library.', 'The library will send him an email.', 'He will check the computer every day.', 'The librarian will visit him.'], 'B', '"We\'ll send you an email when it comes back."'),
 ]),
 ('Campus tour', TALK1, [
  ('Who is the speaker?', ['A professor', 'A student', 'A librarian', 'A coach'], 'B', '"I\'m a second-year student here."'),
  ('Where will the tour go first?', ['The library', 'The sports center', 'The cafeteria', 'The science building'], 'A', '"We\'ll start here at the main gate and walk to the library first."'),
  ('What does the speaker say about the swimming pool?', ['It is closed now.', 'It is free for students.', 'It is open twenty-four hours.', 'It is in the science building.'], 'B', '"A swimming pool that is free for all students." Dua puluh empat jam adalah jam buka perpustakaan saat ujian.'),
  ('What can the listeners get at the end of the tour?', ['A map', 'A free lunch', 'A library card', 'A T-shirt'], 'B', '"You can have a free lunch with this ticket."'),
 ]),
 ('Honeybees', TALK2, [
  ('What is the talk mainly about?', ['How to keep bees', 'Life in a honeybee colony', 'Different kinds of flowers', 'How honey is sold'], 'B', 'Kuliah membahas ratu, lebah jantan, lebah pekerja, dan cara mereka berkomunikasi.'),
  ('What is the queen\'s main job?', ['Collecting food', 'Cleaning the hive', 'Laying eggs', 'Protecting the hive'], 'C', '"The queen\'s main job is to lay eggs."'),
  ('According to the speaker, what do worker bees do?', ['Only lay eggs', 'Most of the work in the hive', 'Nothing important', 'Only dance'], 'B', '"The worker bees do almost everything else": mencari makanan, membersihkan sarang, merawat lebah muda.'),
  ('What does the bee\'s dance show other bees?', ['Where to find food', 'When to sleep', 'Who the queen is', 'How to build the hive'], 'A', 'Tarian memberi tahu arah dan jarak bunga yang banyak makanannya.'),
 ]),
 ('History of the bicycle', TALK3, [
  ('What is the talk mainly about?', ['How to ride a bicycle safely', 'The development of the bicycle', 'Bicycle races in Germany', 'Why women ride bicycles'], 'B', 'Kuliah menelusuri sepeda dari 1817 sampai safety bicycle.'),
  ('What was unusual about the first bicycle?', ['It had three wheels.', 'It had no pedals.', 'It was made of metal.', 'It had a chain.'], 'B', '"It was made of wood and had no pedals."'),
  ('Why was the bicycle with a large front wheel dangerous?', ['It was too slow.', 'Riders often fell off.', 'It had no seat.', 'It was very heavy.'], 'B', '"It was dangerous, because riders often fell off."'),
  ('What happened after the safety bicycle appeared?', ['Bicycles became more expensive.', 'More people started riding bicycles.', 'People stopped using bicycles.', 'Bicycles lost their chains.'], 'B', '"Because it was safer, many more people, including women, started riding bicycles."'),
 ]),
]

STRUCTURE = [
 ('My sister _____ to school by bus every day.', ['go', 'goes', 'going', 'gone'], 'B', 'Subjek tunggal orang ketiga (my sister) + kebiasaan (every day) = simple present + -s: goes.'),
 ('The students _____ their homework before the class started.', ['finish', 'finishing', 'had finished', 'have finish'], 'C', 'Kejadian yang selesai sebelum kejadian lampau lain memakai past perfect: had finished.'),
 ('There _____ many books on the table.', ['is', 'are', 'be', 'was being'], 'B', '"Many books" jamak, jadi "There are".'),
 ('She is _____ than her brother.', ['tall', 'taller', 'tallest', 'more tall'], 'B', 'Perbandingan dua orang dengan "than": taller.'),
 ('_____ you like to join us for dinner?', ['Would', 'Are', 'Do', 'Have'], 'A', 'Ajakan sopan: "Would you like to ...?"'),
 ('The museum _____ in 1950.', ['built', 'was built', 'is building', 'builds'], 'B', 'Museum tidak membangun dirinya sendiri, jadi pasif lampau: was built.'),
 ('I have lived in this city _____ 2019.', ['for', 'since', 'from', 'during'], 'B', '"Since" + titik waktu (2019). "For" + lama waktu (for three years).'),
 ('He was tired, _____ he went to bed early.', ['but', 'so', 'or', 'because'], 'B', 'Sebab (lelah) lalu akibat (tidur cepat): so.'),
 ('The book _____ I borrowed from the library is very interesting.', ['who', 'which', 'where', 'what'], 'B', 'Kata ganti relatif untuk benda (the book): which (atau that). "Who" untuk orang.'),
 ('If it rains tomorrow, we _____ at home.', ['stay', 'will stay', 'stayed', 'would stayed'], 'B', 'Conditional tipe 1: if + present, will + kata kerja dasar.'),
 ('Neither Tom _____ Ann came to the meeting.', ['or', 'nor', 'and', 'but'], 'B', 'Pasangan tetap: neither ... nor.'),
 ('She enjoys _____ novels in her free time.', ['read', 'to reading', 'reading', 'reads'], 'C', 'Setelah "enjoy" kata kerja berbentuk -ing (gerund): reading.'),
 ('The Nile is _____ river in Africa.', ['long', 'longer', 'the longest', 'more longer'], 'C', 'Superlatif untuk satu yang paling di antara banyak: the longest.'),
 ('_____ the weather was bad, the game continued.', ['Because', 'Although', 'So', 'Unless'], 'B', 'Dua hal berlawanan (cuaca buruk tetapi permainan lanjut): although.'),
 ('My parents want me _____ medicine.', ['study', 'studying', 'to study', 'studied'], 'C', 'Pola "want + orang + to + kata kerja": want me to study.'),
]

WRITTEN = [
 ('My {A:brother} {B:work} in a bank {C:near} {D:our house}.', 'B', 'Subjek tunggal "My brother" butuh "works".'),
 ('{A:Yesterday} we {B:go} to the {C:beach} and {D:swam}.', 'B', 'Ada "Yesterday" dan "swam" (lampau), jadi harus "went".'),
 ('She {A:has} {B:two} {C:child} and {D:a dog}.', 'C', 'Setelah "two" kata benda jamak: children.'),
 ('The {A:teacher} {B:gave} {C:we} a {D:difficult} test.', 'C', 'Objek setelah kata kerja memakai "us", bukan "we".'),
 ('He {A:is} {B:more} {C:taller} than {D:his father}.', 'B', '"Taller" sudah perbandingan, "more" harus dihapus.'),
 ('I {A:am} {B:interesting} {C:in} learning {D:Japanese}.', 'B', 'Perasaan orang memakai -ed: "interested in".'),
 ('{A:There} {B:is} many {C:students} in {D:the hall}.', 'B', '"Many students" jamak, jadi "There are".'),
 ('My friend {A:and} I {B:likes} to play {C:football} {D:on Sundays}.', 'B', 'Subjek "My friend and I" jamak, jadi "like".'),
 ('She {A:can} {B:to speak} three {C:languages} {D:fluently}.', 'B', 'Setelah modal "can" kata kerja dasar tanpa "to": can speak.'),
 ('The {A:children} {B:was} playing {C:in} the {D:park}.', 'B', '"The children" jamak, jadi "were playing".'),
 ('We {A:have} {B:visited} Bali {C:last} {D:year}.', 'B', 'Waktu lampau tertentu (last year) memakai simple past: "We visited". Present perfect tidak dipakai dengan "last year".'),
 ('He {A:drinks} {B:a} {C:milk} {D:every morning}.', 'B', '"Milk" tidak bisa dihitung, jadi tanpa "a".'),
 ('{A:Each} of the {B:students} {C:have} a {D:laptop}.', 'C', '"Each of ..." tunggal, jadi "has".'),
 ('This is {A:the} {B:most} {C:beautiful} park {D:than} in the city.', 'D', 'Superlatif tidak memakai "than". Hapus "than": the most beautiful park in the city.'),
 ('I {A:did not} {B:went} to {C:class} {D:yesterday}.', 'B', 'Setelah "did not" kata kerja dasar: go.'),
 ('She {A:is} {B:good} {C:in} playing the {D:piano}.', 'C', 'Ungkapan tetap: "good at", bukan "good in".'),
 ('They {A:arrived} {B:to} the airport {C:two hours} {D:early}.', 'B', '"Arrive at" untuk tempat seperti bandara, bukan "arrive to".'),
 ('{A:Water} {B:boil} at 100 degrees {C:Celsius} {D:at sea level}.', 'B', '"Water" tunggal, fakta umum: boils.'),
 ('My {A:mother} {B:cooks} {C:very} {D:good}.', 'D', 'Menerangkan kata kerja "cooks" butuh kata keterangan: well, bukan good.'),
 ('He {A:has} {B:lived} here {C:since} five {D:years}.', 'C', 'Lama waktu (five years) memakai "for", bukan "since".'),
 ('The {A:informations} on the website {B:is} {C:very} {D:useful}.', 'A', '"Information" tidak bisa dijamakkan: information.'),
 ('She {A:asked} me {B:where} {C:was I} {D:going}.', 'C', 'Pertanyaan tidak langsung memakai susunan kalimat biasa: where I was going.'),
 ('We {A:need} {B:to buy} some {C:egg} for the {D:cake}.', 'C', '"Some" + kata benda dapat dihitung jamak: eggs.'),
 ('{A:Swimming}, {B:running}, and {C:to ride} a bike are {D:good exercises}.', 'C', 'Struktur paralel: swimming, running, and riding.'),
 ('The {A:man} {B:who} {C:live} next door {D:is} a doctor.', 'C', '"Who" merujuk "the man" (tunggal), jadi "lives".'),
]

R1 = """The giant panda lives in the mountains of central China. It is easy to recognize because of its black and white fur. Although the panda belongs to the bear family, its diet is very different from that of other bears. Almost all of its food is bamboo. An adult panda may eat between twelve and thirty-eight kilograms of bamboo every day.

Bamboo is not very nutritious, so pandas must eat for up to fourteen hours a day. They have a special bone in their wrist that works like a thumb. This helps them hold bamboo stems while they eat.

For many years, the number of wild pandas fell because people cut down the forests where they lived. In the 1980s, there were only about 1,100 pandas in the wild. The Chinese government then created many protected areas called reserves. Today, there are more than 1,800 wild pandas. In 2016, the panda was moved from the list of endangered animals to the list of vulnerable animals. This means that pandas are still at risk, but the danger is smaller than before."""

R2 = """Many people drink coffee every day, but few know how it was discovered. According to a popular story, a goat herder in Ethiopia named Kaldi noticed that his goats became very energetic after eating red berries from a certain bush. He tried the berries himself and also felt more awake. The story may not be true, but coffee does come from Ethiopia.

By the fifteenth century, people in Yemen were growing coffee and making a drink from roasted coffee beans. Coffee houses soon opened in cities such as Cairo and Istanbul. These coffee houses were popular places where people met to talk, listen to music, and play games.

In the seventeenth century, coffee arrived in Europe. At first, some people were suspicious of the new drink, but it quickly became popular. Coffee houses in London were sometimes called "penny universities," because for the price of one cup of coffee, a person could listen to interesting conversations.

Today, coffee is grown in more than seventy countries. Brazil produces the most coffee in the world, followed by Vietnam."""

R3 = """Sleep is important for both the body and the brain. Doctors recommend that adults sleep seven to nine hours each night, while teenagers need eight to ten hours. However, many people sleep much less than this.

When we sleep, the body repairs muscles and other tissues. The brain also stays active. It sorts the information we learned during the day and stores important memories. For this reason, students who sleep well before an exam often remember more than students who stay up all night studying.

A lack of sleep can cause many problems. People who do not sleep enough often feel tired and have trouble paying attention. They are also more likely to have accidents, especially when driving. Over a long period, too little sleep is linked to health problems such as heart disease.

There are simple ways to sleep better. Experts suggest going to bed at the same time every night, keeping the bedroom dark and quiet, and avoiding coffee in the evening. They also recommend turning off phones and computers about an hour before bed, because the light from screens can make it harder to fall asleep."""

R4 = """The Great Wall of China is one of the most famous structures in the world. It is not a single wall but a series of walls built over many centuries. The earliest parts were built more than 2,000 years ago, but most of the wall that visitors see today was built during the Ming dynasty, between 1368 and 1644.

The main purpose of the wall was to protect China from attacks by groups from the north. Soldiers lived in towers along the wall. When they saw enemies coming, they lit fires on the towers. The smoke and light sent a message quickly from one tower to the next.

The wall was built with different materials, depending on what was available nearby. In the mountains, workers used stone. In the desert, they used earth and sand. Millions of workers, including soldiers and farmers, helped build it, and the work was very hard.

Today, the Great Wall is a popular tourist attraction. However, some parts are in poor condition because of wind, rain, and visitors who take bricks home as souvenirs."""

R5 = """Volunteering means giving your time to help others without being paid. People volunteer in many different ways. Some help at hospitals or schools, some clean beaches and parks, and others cook meals for people who are homeless.

Volunteering helps the community, but it also helps the volunteers themselves. Many volunteers say that helping others makes them feel happier. Studies have also found that people who volunteer regularly often feel less stress than people who do not.

Volunteering can also help young people prepare for their careers. A student who wants to become a teacher, for example, can volunteer at a school to gain experience. Volunteers also learn skills such as teamwork and communication, which employers value. In addition, volunteering is a good way to meet new people and make friends.

Before choosing where to volunteer, experts suggest thinking about your interests and how much time you have. It is better to volunteer for two hours every week than to promise ten hours and then stop after a month."""

READING = [
 ('The giant panda', R1, [
  ('What is the passage mainly about?', ['The life and protection of the giant panda', 'Different kinds of bears', 'How bamboo grows', 'The mountains of China'], 'A', 'Teks membahas makanan panda, kebiasaan makannya, dan upaya perlindungannya.'),
  ('According to the passage, what do pandas mostly eat?', ['Fish', 'Fruit', 'Bamboo', 'Meat'], 'C', '"Almost all of its food is bamboo."'),
  ('How much bamboo can an adult panda eat in one day?', ['Up to 14 kilograms', 'Between 12 and 38 kilograms', 'About 100 kilograms', 'Less than 5 kilograms'], 'B', '"Between twelve and thirty-eight kilograms of bamboo every day."'),
  ('Why do pandas eat for many hours a day?', ['Bamboo is not very nutritious.', 'They are always hungry.', 'Bamboo is hard to find.', 'They eat very slowly.'], 'A', '"Bamboo is not very nutritious, so pandas must eat for up to fourteen hours a day."'),
  ('The word "hold" in paragraph 2 is closest in meaning to', ['grip', 'cut', 'find', 'grow'], 'A', '"Hold bamboo stems" = memegang/menggenggam batang bambu: grip.'),
  ('What helps pandas hold bamboo?', ['Their long teeth', 'A special bone in their wrist', 'Their strong tail', 'Their thick fur'], 'B', '"A special bone in their wrist that works like a thumb."'),
  ('Why did the number of wild pandas fall?', ['People hunted them for fur.', 'Forests where they lived were cut down.', 'There was too little rain.', 'Other bears attacked them.'], 'B', '"Because people cut down the forests where they lived."'),
  ('About how many wild pandas are there today?', ['1,100', 'Fewer than 1,000', 'More than 1,800', 'About 16,000'], 'C', '"Today, there are more than 1,800 wild pandas." 1.100 adalah jumlah pada 1980-an.'),
  ('The word "they" in paragraph 3 refers to', ['people', 'pandas', 'forests', 'reserves'], 'B', '"The forests where they lived" = hutan tempat panda tinggal.'),
  ('What does the change in 2016 mean?', ['Pandas are no longer at any risk.', 'Pandas are still at risk, but less than before.', 'Pandas have disappeared from the wild.', 'Pandas can now be hunted.'], 'B', '"Pandas are still at risk, but the danger is smaller than before."'),
 ]),
 ('The story of coffee', R2, [
  ('What is the passage mainly about?', ['How to make coffee', 'The history of coffee', 'Coffee prices', 'Goats in Ethiopia'], 'B', 'Teks menelusuri kopi dari Ethiopia, Yaman, Eropa, sampai hari ini.'),
  ('According to the story, what did Kaldi notice?', ['His goats became energetic after eating berries.', 'His goats would not eat the berries.', 'The berries made his goats sleepy.', 'The bush grew very quickly.'], 'A', '"His goats became very energetic after eating red berries".'),
  ('The author says that the story of Kaldi', ['is definitely true', 'may not be true', 'was written in Yemen', 'is about Brazil'], 'B', '"The story may not be true, but coffee does come from Ethiopia."'),
  ('Where were people growing coffee by the fifteenth century?', ['In Brazil', 'In London', 'In Yemen', 'In Vietnam'], 'C', '"By the fifteenth century, people in Yemen were growing coffee".'),
  ('The word "popular" in paragraph 2 is closest in meaning to', ['well-liked', 'expensive', 'quiet', 'new'], 'A', 'Tempat yang "popular" = banyak disukai/didatangi orang.'),
  ('Which activity is NOT mentioned as happening in coffee houses?', ['Talking', 'Listening to music', 'Playing games', 'Reading newspapers'], 'D', 'Teks menyebut bicara, musik, dan permainan. Membaca koran tidak disebut.'),
  ('When did coffee arrive in Europe?', ['In the fifteenth century', 'In the sixteenth century', 'In the seventeenth century', 'In the nineteenth century'], 'C', '"In the seventeenth century, coffee arrived in Europe."'),
  ('Why were London coffee houses called "penny universities"?', ['They taught university classes.', 'People could hear interesting conversations for the price of a coffee.', 'Students owned them.', 'Coffee was free.'], 'B', 'Dengan harga secangkir kopi, orang bisa mendengar percakapan yang menarik.'),
  ('The word "suspicious" in paragraph 3 is closest in meaning to', ['not trusting', 'excited', 'hungry', 'happy'], 'A', 'Awalnya orang curiga pada minuman baru itu = not trusting.'),
  ('Which country produces the most coffee today?', ['Ethiopia', 'Vietnam', 'Yemen', 'Brazil'], 'D', '"Brazil produces the most coffee in the world, followed by Vietnam."'),
 ]),
 ('Why we need sleep', R3, [
  ('What is the main idea of the passage?', ['Sleep is important, and there are ways to sleep better.', 'Teenagers sleep too much.', 'Coffee helps people stay awake.', 'Exams cause stress.'], 'A', 'Teks membahas pentingnya tidur, akibat kurang tidur, dan tips tidur lebih baik.'),
  ('How many hours of sleep do doctors recommend for adults?', ['Five to six', 'Seven to nine', 'Eight to ten', 'Ten to twelve'], 'B', '"Adults sleep seven to nine hours". Delapan sampai sepuluh untuk remaja.'),
  ('According to the passage, what does the brain do during sleep?', ['It stops working.', 'It stores important memories.', 'It forgets everything.', 'It repairs muscles.'], 'B', '"It sorts the information ... and stores important memories." Memperbaiki otot adalah tugas tubuh.'),
  ('Why do students who sleep well often do better on exams?', ['They study less.', 'They remember more.', 'They wake up earlier.', 'They drink more coffee.'], 'B', '"Students who sleep well before an exam often remember more".'),
  ('The word "lack" in paragraph 3 is closest in meaning to', ['absence', 'amount', 'quality', 'time'], 'A', '"A lack of sleep" = kekurangan tidur, absence/shortage.'),
  ('Which problem is NOT mentioned as a result of too little sleep?', ['Feeling tired', 'Trouble paying attention', 'Accidents', 'Weight loss'], 'D', 'Teks menyebut lelah, sulit fokus, kecelakaan, penyakit jantung. Berat badan turun tidak disebut.'),
  ('Too little sleep over a long period is linked to', ['heart disease', 'better memory', 'stronger muscles', 'faster driving'], 'A', '"Linked to health problems such as heart disease."'),
  ('Which of the following do experts suggest?', ['Drinking coffee in the evening', 'Going to bed at the same time every night', 'Keeping the bedroom bright', 'Using a phone in bed'], 'B', '"Going to bed at the same time every night".'),
  ('Why should people turn off screens before bed?', ['Screens are expensive.', 'The light can make it harder to fall asleep.', 'Screens make noise.', 'It saves electricity.'], 'B', '"The light from screens can make it harder to fall asleep."'),
  ('The word "it" in the last sentence refers to', ['falling asleep', 'the light', 'the bedroom', 'the phone'], 'A', '"Make it harder to fall asleep" = membuat tertidur lebih sulit; "it" menunjuk "to fall asleep".'),
 ]),
 ('The Great Wall of China', R4, [
  ('What is the passage mainly about?', ['The history and purpose of the Great Wall', 'Tourism in China', 'The Ming emperors', 'Desert travel'], 'A', 'Teks membahas sejarah, fungsi, bahan, dan keadaan Tembok Besar.'),
  ('According to the passage, the Great Wall is', ['one single wall', 'a series of walls', 'less than 100 years old', 'made only of stone'], 'B', '"It is not a single wall but a series of walls".'),
  ('When was most of the wall that visitors see today built?', ['More than 2,000 years ago', 'During the Ming dynasty', 'In the twentieth century', 'In 1817'], 'B', '"Most of the wall ... was built during the Ming dynasty".'),
  ('What was the main purpose of the wall?', ['To mark a road', 'To protect China from attacks', 'To keep animals inside', 'To attract tourists'], 'B', '"To protect China from attacks by groups from the north."'),
  ('How did soldiers send messages along the wall?', ['By letters', 'By lighting fires', 'By ringing bells', 'By riding horses'], 'B', '"They lit fires on the towers."'),
  ('The word "enemies" in paragraph 2 is closest in meaning to', ['attackers', 'friends', 'workers', 'visitors'], 'A', 'Musuh yang datang menyerang = attackers.'),
  ('Why were different materials used?', ['Workers used what was available nearby.', 'The emperor liked variety.', 'Stone was too expensive everywhere.', 'Sand was stronger than stone.'], 'A', '"Depending on what was available nearby."'),
  ('In the desert, workers built the wall with', ['stone', 'wood', 'earth and sand', 'metal'], 'C', '"In the desert, they used earth and sand."'),
  ('Which group is mentioned as helping to build the wall?', ['Farmers', 'Teachers', 'Tourists', 'Merchants'], 'A', '"Millions of workers, including soldiers and farmers".'),
  ('Why are some parts of the wall in poor condition?', ['Because of wind, rain, and visitors taking bricks', 'Because the wall was never finished', 'Because of earthquakes only', 'Because soldiers damaged it'], 'A', 'Paragraf terakhir menyebut angin, hujan, dan pengunjung yang membawa pulang bata.'),
 ]),
 ('Volunteering', R5, [
  ('What is the passage mainly about?', ['The benefits of volunteering', 'How to find a paid job', 'Hospitals and schools', 'Homeless people'], 'A', 'Teks menjelaskan manfaat menjadi relawan bagi masyarakat dan relawan itu sendiri.'),
  ('According to the passage, volunteering means', ['working for a high salary', 'helping others without being paid', 'studying at a university', 'traveling abroad'], 'B', '"Giving your time to help others without being paid."'),
  ('Which activity is mentioned as a type of volunteering?', ['Cleaning beaches', 'Selling clothes', 'Driving taxis', 'Teaching online for money'], 'A', '"Some ... clean beaches and parks".'),
  ('What have studies found about people who volunteer regularly?', ['They feel more stress.', 'They often feel less stress.', 'They earn more money.', 'They sleep less.'], 'B', '"People who volunteer regularly often feel less stress".'),
  ('The word "regularly" in paragraph 2 is closest in meaning to', ['often and repeatedly', 'never', 'quickly', 'alone'], 'A', '"Regularly" = rutin, sering dan berulang.'),
  ('Why does the author mention a student who wants to become a teacher?', ['To show how volunteering can give career experience', 'To describe a school problem', 'To complain about teachers', 'To explain how teachers are paid'], 'A', 'Contoh itu menunjukkan relawan bisa mendapat pengalaman kerja.'),
  ('Which skills does the passage say volunteers learn?', ['Cooking and cleaning', 'Teamwork and communication', 'Driving and swimming', 'Math and science'], 'B', '"Volunteers also learn skills such as teamwork and communication".'),
  ('The word "which" in paragraph 3 refers to', ['skills such as teamwork and communication', 'employers', 'volunteers', 'friends'], 'A', '"Skills ..., which employers value" = keterampilan yang dihargai pemberi kerja.'),
  ('What do experts suggest before choosing where to volunteer?', ['Asking for a salary', 'Thinking about your interests and time', 'Choosing the closest place', 'Volunteering for ten hours a week'], 'B', '"Thinking about your interests and how much time you have."'),
  ('It can be inferred that the author believes', ['volunteering a little regularly is better than a lot for a short time', 'only students should volunteer', 'volunteering is a waste of time', 'people should volunteer every day'], 'A', 'Kalimat terakhir: lebih baik dua jam tiap minggu daripada sepuluh jam lalu berhenti.'),
 ]),
]

build({
    'file': 'toefl-itp-easy1.json', 'code': 'ITP-EASY1', 'prefix': 'ITE', 'media_prefix': 'itp-easy1', 'salt': 2, 'difficulty': 'easy', 'ordering': 40,
    'slug': 'toefl-itp-easy-1', 'title': 'TOEFL ITP · Easy 1',
    'description': 'TOEFL ITP Level 1 tingkat Easy: percakapan jelas, grammar dasar, dan teks bacaan pendek. Pemanasan sebelum Set 1. Skor estimasi 310-677, disetarakan sementara ke tingkat Medium.',
    'part_a': PART_A, 'long': LONG, 'structure': STRUCTURE, 'written': WRITTEN, 'reading': READING,
})
