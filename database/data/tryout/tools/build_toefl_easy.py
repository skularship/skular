"""TOEFL iBT (format 2026) · Easy 1 (pemanasan; original content by the Skular team).

Easy = teks pendek, kosakata sehari-hari, jawaban tersurat, percakapan lambat. Audio: docs/listening-audio-brief.md.
Run: python3 database/data/tryout/tools/build_toefl_easy.py
"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from toefl_tiers import build

CW = """# Complete the Words

Many people enjoy dri(1)_____ a cup of tea in the morning. Tea was fir(2)__ grown in China thousands of years ago. Today, it is pop(3)____ all over the world. There are many dif(4)______ kinds of tea, such as green tea and black tea. All of them co(5)__ from the same plant. The difference is how the lea(6)___ are dried after they are picked. Green tea is dried qui(7)____, so it keeps a light color. Black tea is left in the air for a lon(8)___ time, so it becomes dark. Some people add milk or su(9)___ to their tea, but others like it pla(10)__."""

DL1 = """# Read in Daily Life · Text message

**From:** Maya
**To:** Ben

Hi Ben! The study group is meeting at **4 p.m. today**, not 3 p.m. Room 210 is busy, so we will use **Room 105** on the first floor. Please bring your chemistry notes. I will bring snacks. See you there!"""

DL2 = """# Read in Daily Life · Notice

**CAMPUS CAFÉ · NEW HOURS**

From **Monday, 3 March**, the Campus Café will open at **7 a.m.** instead of 8 a.m.

- Breakfast is served until 10:30 a.m.
- Show your student card for 10% off all drinks.
- The café is closed on Sundays."""

AP = """# Read an Academic Passage · Why we sleep

Every animal with a brain needs sleep. Humans spend about one third of their lives asleep. For a long time, scientists did not fully understand why sleep is so important, but research has given us some clear answers.

First, sleep helps the brain store memories. During the day, we learn many new things. At night, the brain sorts this information and keeps the important parts. Students who sleep well after studying usually remember more than students who stay up all night.

Second, sleep helps the body repair itself. While we sleep, the body fixes small injuries and builds new cells. This is one reason why people who are sick often feel very tired.

Doctors say that most adults need seven to nine hours of sleep each night. Teenagers need even more, about eight to ten hours. Using phones late at night can make it harder to fall asleep, because the bright screen tells the brain that it is still daytime."""

SPEC = {
    'file': 'toefl-easy1.json', 'code': 'TOEFL-EASY1', 'prefix': 'TFE', 'media_prefix': 'toefl-easy1', 'salt': 3, 'difficulty': 'easy', 'ordering': 20,
    'slug': 'toefl-ibt-easy-1', 'title': 'TOEFL iBT (format 2026) · Easy 1',
    'description': 'Pemanasan TOEFL iBT format 2026: teks lebih pendek dan kosakata sehari-hari, struktur sama dengan ujian asli. Skor estimasi skala 1-6 dengan pembahasan bahasa Indonesia.',
    'cw_passage': CW,
    'cw_words': [
        ('dri_____', 'drinking', '"enjoy" diikuti kata kerja bentuk -ing: enjoy drinking.'),
        ('fir__', 'first', '"was first grown" = pertama kali ditanam.'),
        ('pop____', 'popular', '"is popular all over the world" = populer di seluruh dunia.'),
        ('dif______', 'different', '"many different kinds" = banyak jenis berbeda.'),
        ('co__', 'come', '"come from the same plant": subjek jamak "All of them", jadi come (tanpa -s).'),
        ('lea___', 'leaves', '"the leaves are dried": jamak dari leaf adalah leaves.'),
        ('qui____', 'quickly', 'Menerangkan kata kerja "is dried", jadi adverb: quickly.'),
        ('lon___', 'longer', '"for a longer time" membandingkan dengan teh hijau.'),
        ('su___', 'sugar', '"milk or sugar": dua hal yang biasa ditambahkan ke teh.'),
        ('pla__', 'plain', '"like it plain" = tanpa tambahan apa pun.'),
    ],
    'dl1_title': 'Read in Daily Life · Text message', 'dl1': DL1,
    'dl1_q': [
        ('What time does the study group meet today?', ['3 p.m.', '4 p.m.', '10 a.m.', '2 p.m.'], 'B', 'Pesannya: "meeting at 4 p.m. today, not 3 p.m." 3 p.m. adalah jam lama.'),
        ('Why is the group using a different room?', ['Room 105 is bigger.', 'Room 210 is busy.', 'Room 210 is closed for cleaning.', 'Ben asked to change rooms.'], 'B', '"Room 210 is busy, so we will use Room 105."'),
        ('What should Ben bring?', ['Snacks', 'His chemistry notes', 'A laptop', 'His student card'], 'B', '"Please bring your chemistry notes." Snack dibawa Maya.'),
    ],
    'dl2_title': 'Read in Daily Life · Notice', 'dl2': DL2,
    'dl2_q': [
        ('What is changing at the Campus Café?', ['Its prices', 'Its opening time', 'Its location', 'Its menu'], 'B', '"will open at 7 a.m. instead of 8 a.m." Yang berubah jam buka.'),
        ('How can students get a discount?', ['By coming before 8 a.m.', 'By showing their student card', 'By ordering breakfast', 'By visiting on Sunday'], 'B', '"Show your student card for 10% off all drinks."'),
        ('When is the café closed?', ['On Mondays', 'On Saturdays', 'On Sundays', 'After 10:30 a.m.'], 'C', '"The café is closed on Sundays." 10:30 hanya batas sarapan.'),
    ],
    'ap': AP,
    'ap_q': [
        ('What is the passage mainly about?', ['Why sleep is important', 'How to fall asleep quickly', 'Why animals have brains', 'How phones are made'], 'A', 'Paragraf 1 dan isi bacaan membahas alasan tidur itu penting.'),
        ('According to the passage, what does the brain do at night?', ['It stops working.', 'It sorts and stores important information.', 'It forgets everything.', 'It builds new muscles.'], 'B', '"At night, the brain sorts this information and keeps the important parts."'),
        ('Why do sick people often feel tired?', ['They use their phones too much.', 'Their body is repairing itself during sleep.', 'They study too much.', 'They drink too much tea.'], 'B', 'Paragraf 3: tubuh memperbaiki diri saat tidur, "This is one reason why people who are sick often feel very tired."'),
        ('How many hours of sleep do teenagers need?', ['Six to seven', 'Seven to nine', 'Eight to ten', 'Ten to twelve'], 'C', '"Teenagers need even more, about eight to ten hours." Tujuh sampai sembilan untuk orang dewasa.'),
        ('Why can phones make it harder to fall asleep?', ['They are too loud.', 'The bright screen tells the brain it is still daytime.', 'They make people hungry.', 'They are too heavy.'], 'B', '"the bright screen tells the brain that it is still daytime."'),
    ],
    'build': [
        ('A: Where are you going?\nB: ________ (to / am / I / going / the library)', ['I am going to the library.', 'I going am to the library.', 'Am I going to the library.', 'I am to going the library.'], 'A', 'Present continuous: Subjek + am + V-ing + keterangan tempat.'),
        ('A: What do you usually eat for breakfast?\nB: ________ (eat / I / usually / rice)', ['I usually eat rice.', 'I eat usually rice.', 'Usually I rice eat.', 'I rice usually eat.'], 'A', 'Adverb frekuensi (usually) ditaruh sebelum kata kerja utama: I usually eat.'),
        ('A: Is this your bag?\nB: ________ (mine / it / not / is)', ['No, it is not mine.', 'No, it not is mine.', 'No, mine is not it.', 'No, is it not mine.'], 'A', 'Kalimat negatif: Subjek + is + not + pelengkap.'),
        ('A: When did you arrive?\nB: ________ (arrived / I / ago / two hours)', ['I two hours arrived ago.', 'I arrived two hours ago.', 'Ago I arrived two hours.', 'I arrived ago two hours.'], 'B', '"ago" ditaruh setelah jangka waktu: two hours ago.'),
        ('A: Can you help me?\nB: ________ (what / you / do / need)?', ['What need you do?', 'What do you need?', 'Do what you need?', 'What you do need?'], 'B', 'Pertanyaan langsung: Kata tanya + do + subjek + kata kerja.'),
    ],
    'transcripts': [
        """NARRATOR: Listen and Choose a Response. You will hear a short question or statement. Choose the best response. Number 1.
WOMAN: What time does the bookstore close today?
NARRATOR: Number 2.
MAN: Thank you so much for helping me with my homework.
NARRATOR: Number 3.
WOMAN: Do you want to have lunch together?
NARRATOR: Number 4.
MAN: Where did you buy that jacket?
NARRATOR: Number 5.
WOMAN: I lost my pen. Can I borrow one?""",
        """NARRATOR: Listen to a conversation between a student and a librarian.
MAN: Hi, I'd like to borrow this book, please.
WOMAN: Sure. Can I see your student card?
MAN: Here you go.
WOMAN: Thanks. You can keep the book for two weeks. It's due back on the twentieth.
MAN: What if I need it for longer?
WOMAN: You can renew it online one time, for another two weeks.
MAN: Great. And where can I print my essay?
WOMAN: The printers are on the second floor, next to the computer room.
MAN: Thank you. I'll go there now.""",
        """NARRATOR: Listen to an announcement on a university campus.
WOMAN: Hello, everyone. The campus bus will not run tomorrow morning because of road repairs. The bus will start again at twelve noon. Students who need to get to class in the morning can use the free bicycles in front of the main gate. Thank you.""",
        """NARRATOR: Listen to part of a talk in a biology class.
MAN: Today we're going to talk about camels. Camels live in deserts, where there is very little water. Many people think camels keep water in their humps, but that is not true. The hump is full of fat.
MAN: When there is no food, a camel can use this fat for energy. That's why a camel's hump becomes smaller when it doesn't eat for a long time.
MAN: So how do camels survive without water? Their bodies lose very little water. They don't sweat much, even when it is very hot. And when they find water, they can drink a lot very quickly, more than one hundred liters in about ten minutes.""",
    ],
    'lc_q': [
        (None, ['At six o\'clock.', 'On Main Street.', 'Yes, I bought two books.', 'It was expensive.'], 'A', '"What time" menanyakan jam, jadi "At six o\'clock."'),
        (None, ['You\'re welcome.', 'Yes, it is.', 'I don\'t have homework.', 'At home.'], 'A', 'Respons wajar untuk ucapan terima kasih: "You\'re welcome."'),
        (None, ['Sure, that sounds great.', 'I had it yesterday.', 'It\'s on the table.', 'No, I\'m not a student.'], 'A', 'Ajakan makan siang dijawab dengan menerima: "Sure, that sounds great."'),
        (None, ['Last winter.', 'At the mall near my house.', 'It\'s blue.', 'Because it was cold.'], 'B', '"Where" menanyakan tempat: "At the mall near my house."'),
        (None, ['Of course. Here you are.', 'I lost it too.', 'It\'s a red pen.', 'No, I don\'t write.'], 'A', 'Permintaan meminjam dijawab dengan memberi: "Of course. Here you are."'),
    ],
    'conv_q': [
        ('What does the student want to do first?', ['Print an essay', 'Borrow a book', 'Return a book', 'Use a computer'], 'B', 'Kalimat pertamanya: "I\'d like to borrow this book."'),
        ('How long can the student keep the book at first?', ['One week', 'Two weeks', 'Three weeks', 'One month'], 'B', '"You can keep the book for two weeks."'),
        ('How many times can the book be renewed online?', ['Once', 'Twice', 'Three times', 'It cannot be renewed'], 'A', '"You can renew it online one time."'),
        ('Where are the printers?', ['On the first floor', 'On the second floor, next to the computer room', 'Next to the main entrance', 'In the computer room on the third floor'], 'B', '"The printers are on the second floor, next to the computer room."'),
    ],
    'ann_q': [
        ('Why will the bus not run tomorrow morning?', ['Because of bad weather', 'Because of road repairs', 'Because it is a holiday', 'Because the driver is sick'], 'B', '"because of road repairs".'),
        ('When will the bus start again?', ['At 8 a.m.', 'At 10 a.m.', 'At twelve noon', 'The next day'], 'C', '"The bus will start again at twelve noon."'),
        ('What can students use in the morning?', ['Free bicycles', 'Taxis', 'A different bus', 'The train'], 'A', '"can use the free bicycles in front of the main gate."'),
    ],
    'talk_q': [
        ('What is the talk mainly about?', ['How camels survive in deserts', 'Why deserts are hot', 'How to ride a camel', 'Where camels come from'], 'A', 'Seluruh pembicaraan membahas cara unta bertahan di gurun.'),
        ('What is inside a camel\'s hump?', ['Water', 'Fat', 'Air', 'Muscle'], 'B', '"The hump is full of fat." Air adalah anggapan keliru yang dibantah dosen.'),
        ('Why does a camel\'s hump get smaller?', ['It drinks too much water.', 'It uses the fat when it has no food.', 'It sweats a lot.', 'It gets older.'], 'B', '"a camel can use this fat for energy... hump becomes smaller when it doesn\'t eat."'),
        ('How much water can a camel drink in about ten minutes?', ['About ten liters', 'About fifty liters', 'More than one hundred liters', 'Less than one liter'], 'C', '"more than one hundred liters in about ten minutes".'),
    ],
    'writing': [
        ('Write an Email (about 7 minutes)\n\nYour friend Alex invited you to a birthday party this Saturday, but you have a family event on the same day.\n\nWrite an email to Alex. In your email:\n- thank Alex for the invitation\n- explain why you cannot come\n- suggest another time to meet',
         ['Salam: "Hi Alex,"', 'Terima kasih atas undangannya.', 'Alasan singkat: ada acara keluarga di hari yang sama.', 'Usulan: "How about having lunch together next week?"', 'Penutup ramah + nama.'],
         'Penilai melihat apakah ketiga poin terjawab dengan kalimat jelas dan nada ramah. Sekitar 80-120 kata sudah cukup.'),
        ('Write for an Academic Discussion (about 10 minutes)\n\nProfessor: This week we are talking about healthy habits. Should schools give students more time for sports and exercise, even if it means fewer hours for other subjects? Why or why not?\n\nRina: Yes. Exercise helps students stay healthy and focus better in class.\n\nTom: I don\'t think so. Students already have too little time for important subjects like math and science.\n\nWrite a response that contributes to the discussion. Write at least 100 words.',
         ['Posisi jelas di kalimat pertama.', 'Satu alasan utama + contoh dari pengalamanmu.', 'Tanggapi Rina atau Tom: "I understand Tom\'s point, but ..."', 'Tambahkan ide baru (misalnya olahraga singkat di sela pelajaran).', 'Kalimat penutup.'],
         'Nilai tinggi didapat bila kamu menambah ide baru, bukan mengulang Rina atau Tom, dan memakai contoh spesifik.'),
    ],
    'speaking': [
        ['Good morning, everyone.', 'The class starts at nine.', 'Please turn off your phones.', 'The cafeteria is next to the library.', 'You can find the schedule on the school website.', 'If you are late, please enter the room quietly.'],
        ['What is your favorite food? Why do you like it?', 'Tell me about a friend you spend a lot of time with.', 'Do you like to wake up early or late? Why?', 'What do you usually do on weekends?'],
    ],
    'interview_why': 'Pola aman: jawab langsung, beri 1-2 alasan, lalu contoh dari hidupmu. Kalimat sederhana yang lancar lebih baik daripada kalimat rumit yang terputus.',
}

if __name__ == '__main__':
    build(SPEC)
