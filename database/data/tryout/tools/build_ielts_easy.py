"""IELTS Academic · Easy 1 (pemanasan; original content by the Skular team).

Easy = teks bacaan sekitar 300 kata (ujian asli 800-900), jawaban tersurat, pengecoh sedikit, audio lebih pelan.
Audio: docs/listening-audio-brief.md. Run: python3 database/data/tryout/tools/build_ielts_easy.py
"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from ielts_tiers import build

L1 = """NARRATOR: Part 1. You will hear a woman phoning a sports centre to join a swimming class. First, you have some time to look at questions 1 to 10. Now listen carefully and answer questions 1 to 10.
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
NARRATOR: That is the end of Part 1."""

L2 = """NARRATOR: Part 2. You will hear a guide talking to visitors at the start of a tour of a town museum. First, look at questions 11 to 20.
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
NARRATOR: That is the end of Part 2."""

L3 = """NARRATOR: Part 3. You will hear two students, Amy and Leo, talking about a presentation they have to give. First, look at questions 21 to 30.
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
NARRATOR: That is the end of Part 3."""

L4 = """NARRATOR: Part 4. You will hear part of a lecture about the history of the bicycle. First, look at questions 31 to 40.
WOMAN: Today I'm going to talk about the history of the bicycle. The first machine like a bicycle was made in Germany in eighteen seventeen. It was made of wood and it had no pedals. People sat on it and pushed it along with their feet.
WOMAN: In the eighteen sixties, pedals were added to the front wheel. These bicycles were very uncomfortable, so people called them "boneshakers".
WOMAN: Next came the high-wheel bicycle, which had a very big front wheel. It was fast, but it was also dangerous, because riders often fell off.
WOMAN: The safety bicycle arrived in the eighteen eighties. It had two wheels of the same size and a chain, just like bicycles today.
WOMAN: Soon after that, air-filled tyres made riding much more comfortable.
WOMAN: Bicycles changed people's lives. For example, they gave women more freedom, because women could travel on their own.
WOMAN: Today, many cities are building special bicycle lanes. Cycling is cheap, it is good for your health, and it does not cause pollution.
WOMAN: In some countries, such as the Netherlands, there are more bicycles than people.
NARRATOR: That is the end of Part 4."""

PLAN = ('Hartley Town Museum · Ground floor', [
    ('Main hall', (300, 170, 600, 470), 'room'), ('Garden', (40, 70, 200, 170), 'room'), ('ENTRANCE', (400, 580, 500, 620), 'door'),
], {'A': (650, 500), 'B': (170, 500), 'C': (410, 290), 'D': (210, 180), 'E': (620, 180), 'F': (210, 80), 'G': (650, 320), 'H': (60, 320)})

R1 = """# The humble potato

The potato is one of the most important foods in the world. Today, it is grown in more than 150 countries, and only rice, wheat and maize are eaten more widely. However, the potato has not always been so popular.

Potatoes first came from South America. People in the Andes mountains, in what is now Peru, began growing them about 8,000 years ago. The mountains are cold and the soil is poor, but potatoes grow well there. The people of the Andes developed hundreds of different kinds of potato, in many shapes and colours.

In the sixteenth century, Spanish sailors brought potatoes back to Europe. At first, many Europeans did not trust the new food. Some people thought potatoes caused illness, and others simply did not like the taste. For many years, potatoes were mainly used to feed animals.

This slowly changed in the eighteenth century. Farmers discovered that potatoes could grow in places where wheat could not. They also produced much more food from the same area of land. In years when other crops failed, potatoes helped many families to avoid hunger. As a result, governments in several countries encouraged farmers to grow them.

Potatoes are also good for our health. They contain vitamin C, which helps the body fight illness, and they are a good source of energy. Most of the vitamins are found just under the skin, so cooking potatoes with their skin on is the healthiest way to eat them. Frying potatoes in oil, however, adds a lot of fat.

Today, China grows more potatoes than any other country, followed by India. Scientists are now developing new kinds of potato that can grow in hot and dry places. They hope that this will help farmers as the climate changes."""

R2 = """# Why do we yawn?

**A** Everybody yawns. We yawn when we are tired, when we are bored, and sometimes for no clear reason at all. Even babies yawn before they are born. But although yawning is very common, scientists still do not fully agree on why we do it.

**B** For a long time, people believed that we yawn because our bodies need more oxygen. However, experiments have not supported this idea. When people breathed air with extra oxygen, they did not yawn less. When they breathed air with less oxygen, they did not yawn more.

**C** A newer idea is that yawning helps to cool the brain. When we yawn, we take in a large amount of air, and this may lower the temperature of the blood going to the head. In one study, people yawned less when they held a cold pack against their forehead.

**D** Yawning is also famous for being "catching". If you see someone yawn, you are likely to yawn too. Even reading about yawning can make some people yawn. Some scientists think this is connected to empathy, our ability to understand other people's feelings, because people tend to "catch" yawns more easily from family and friends than from strangers.

**E** Humans are not the only animals that yawn. Dogs, cats, fish and birds all yawn. Interestingly, dogs can catch yawns from their owners, which suggests that they pay close attention to human behaviour.

**F** Although yawning is usually harmless, yawning far more than usual can sometimes be a sign of a health problem, such as a sleep disorder. Doctors therefore sometimes ask patients how often they yawn."""

R3 = """# Should schools stop giving homework?

In many countries, students spend several hours every week doing homework. In recent years, however, some schools have reduced homework or stopped giving it completely, especially for younger children. Is this a good idea?

Supporters of homework say that it helps students practise what they have learned in class. I agree that practice is important, particularly for subjects such as mathematics and languages. Homework can also teach students to plan their time and work on their own, skills that they will need at university and at work.

However, I believe that too much homework can do more harm than good. Research shows that for primary school children, homework has little effect on test results. For older students, homework is useful, but only up to a point: after about two hours a night, the benefits seem to disappear. Students who spend too long on homework often feel stressed and have less time for sleep, sport and family life.

Another problem is that homework is not fair to everyone. Some children have a quiet place to study and parents who can help them. Others share a small room with brothers and sisters or have parents who work in the evenings. For these students, homework can make the gap between rich and poor families even bigger.

In my opinion, the answer is not to ban homework completely but to give less of it and make it better. Short tasks, such as reading a book or preparing questions for the next lesson, are more useful than long worksheets. Schools could also offer homework clubs, where students can study after school with a teacher.

In the end, homework should help students learn, not simply fill their evenings."""

SPEC = {
    'file': 'ielts-easy1.json', 'code': 'IELTS-EASY1', 'prefix': 'IEE', 'media_prefix': 'ielts-easy1', 'salt': 2, 'difficulty': 'easy', 'ordering': 10,
    'slug': 'ielts-academic-easy-1', 'title': 'IELTS Academic · Easy 1',
    'description': 'Pemanasan IELTS Academic: format lengkap 4 skill dengan teks lebih pendek dan jawaban lebih tersurat. Skor estimasi disetarakan sementara ke tingkat Medium.',
    'listening': [
        {'title': 'Part 1 · Lakeside Sports Centre', 'context': 'Percakapan telepon tentang kelas renang.', 'transcript': L1, 'questions': [
            ('gap', 'Class: ________ (ONE WORD)', 'beginners', ['beginner', "beginners'"], 1, 'Sarah memilih "the beginners\' class" karena belum bisa berenang. Improvers adalah pilihan lain yang tidak diambil.'),
            ('gap', 'Surname: Sarah ________', 'Penfold', [], 1, 'Ejaannya disebut huruf per huruf: P-E-N-F-O-L-D.'),
            ('gap', 'Age: ________', '34', ['thirty-four'], 1, '"I\'m thirty-four."'),
            ('gap', 'Day of class: ________', 'Tuesday', ['Tuesdays'], 1, '"The beginners\' class is on Tuesday evenings."'),
            ('gap', 'Start time: ________ p.m.', '6.30', ['6:30', 'six thirty', '630'], 2, '"At six thirty, and it lasts for forty-five minutes." 45 adalah durasi, bukan jam mulai.'),
            ('gap', 'Cost for eight lessons: £ ________', '40', ['forty', '40.00'], 1, '"It\'s forty pounds for eight lessons."'),
            ('gap', 'Bring: a swimming costume and a ________', 'towel', [], 1, '"Just a swimming costume and a towel." Topi renang disediakan.'),
            ('gap', 'On arrival, go to the ________ desk', 'reception', [], 1, '"Go to the reception desk first."'),
            ('gap', 'The pool is ________ (ONE WORD)', 'downstairs', [], 1, '"The pool is downstairs."'),
            ('gap', 'Next course starts: ________ May (ONE NUMBER)', '4', ['4th', 'fourth', 'four'], 1, '"On the fourth of May."'),
        ]},
        {'title': 'Part 2 · Hartley Town Museum', 'context': 'Pemandu menjelaskan museum kepada pengunjung.', 'transcript': L2, 'plan': PLAN, 'questions': [
            ('mc', 'The museum building was originally', ['a school.', 'a hospital.', 'a library.'], 'A', '"It was built in 1890 as a school, and it became a museum in 1960."'),
            ('mc', 'Visitors are allowed to', ['touch objects in glass cases.', 'take photos without a flash.', 'bring food into the museum.'], 'B', '"you are welcome to take photos without a flash." Menyentuh benda di kaca dilarang.'),
            ('mc', 'What do most visitors come to see?', ['the toy room', 'the wooden boat', 'the garden'], 'B', '"Children usually like the toy room best, but the boat is what most visitors come to see."'),
            ('mc', 'The museum is free for everyone on', ['Mondays.', 'Wednesdays.', 'Saturdays.'], 'B', '"The museum is free for everyone on Wednesdays."'),
            ('map', 'Ticket desk', 'A', '"The ticket desk is on your right as you come in." Kanan pintu masuk = A.'),
            ('map', 'Cloakroom', 'B', '"The cloakroom... is on your left." Kiri pintu masuk = B.'),
            ('map', 'Wooden boat', 'C', '"The wooden boat is in the middle of the main hall" = C.'),
            ('map', 'Toy room', 'D', '"At the end of the main hall, on the left, is the toy room" = D.'),
            ('map', 'Gift shop', 'E', '"On the right at the end of the hall is the gift shop" = E.'),
            ('map', 'Café', 'F', '"the café is in the top left corner, next to the garden" = F.'),
        ]},
        {'title': 'Part 3 · Presentation on recycling', 'context': 'Diskusi dua mahasiswa.', 'transcript': L3, 'questions': [
            ('mc', 'What percentage of its rubbish does the university recycle?', ['14%', '40%', '50%'], 'B', '"The university recycles about forty percent of its rubbish."'),
            ('mc', 'What do students throw away most?', ['paper', 'plastic bottles', 'food'], 'A', '"Mostly paper. Plastic bottles are second."'),
            ('mc', 'How long should the presentation be?', ['five minutes', 'ten minutes', 'fifteen minutes'], 'B', '"ten minutes, and then five minutes for questions." Lima menit adalah sesi tanya jawab.'),
            ('mc', 'What kind of slides will they use?', ['slides with lots of words', 'slides with lots of pictures', 'no slides at all'], 'B', '"slides with lots of pictures. Not too many words."'),
            ('mc', 'What will they suggest at the end?', ['more bins in the library', 'a new recycling centre', 'fewer plastic bottles'], 'A', '"suggest more recycling bins in the library".'),
            ('match', 'Who will find the pictures?', 'B', {'A': 'Amy', 'B': 'Leo', 'C': 'both Amy and Leo'}, 'Leo: "I can find the pictures."'),
            ('match', 'Who will write the introduction?', 'A', {'A': 'Amy', 'B': 'Leo', 'C': 'both Amy and Leo'}, 'Amy: "I\'ll write the introduction."'),
            ('match', 'Who will do the survey of students?', 'C', {'A': 'Amy', 'B': 'Leo', 'C': 'both Amy and Leo'}, '"Let\'s do it together."'),
            ('match', 'Who will make the slides?', 'B', {'A': 'Amy', 'B': 'Leo', 'C': 'both Amy and Leo'}, 'Leo: "I\'ll make the slides, because I\'m good with computers."'),
            ('match', 'Who will practise the timing?', 'A', {'A': 'Amy', 'B': 'Leo', 'C': 'both Amy and Leo'}, 'Amy: "Then I\'ll practise the timing."'),
        ]},
        {'title': 'Part 4 · Lecture: the history of the bicycle', 'context': 'Kuliah singkat.', 'transcript': L4, 'questions': [
            ('gap', 'The first bicycle-like machine was made in ________ in 1817.', 'Germany', [], 1, '"was made in Germany in 1817".'),
            ('gap', 'It was made of ________ and had no pedals.', 'wood', [], 1, '"It was made of wood and it had no pedals."'),
            ('gap', 'In the 1860s, pedals were added to the ________ wheel.', 'front', [], 1, '"pedals were added to the front wheel".'),
            ('gap', 'These bicycles were called "boneshakers" because they were ________.', 'uncomfortable', [], 1, '"These bicycles were very uncomfortable, so people called them boneshakers."'),
            ('gap', 'The high-wheel bicycle was fast but ________.', 'dangerous', [], 1, '"It was fast, but it was also dangerous".'),
            ('gap', 'The safety bicycle had two wheels of the same size and a ________.', 'chain', [], 1, '"two wheels of the same size and a chain".'),
            ('gap', 'Air-filled ________ made riding more comfortable.', 'tyres', ['tires'], 1, '"air-filled tyres made riding much more comfortable". Ejaan Amerika "tires" juga diterima.'),
            ('gap', 'Bicycles gave ________ more freedom.', 'women', [], 1, '"they gave women more freedom".'),
            ('gap', 'Many cities are now building special bicycle ________.', 'lanes', [], 1, '"many cities are building special bicycle lanes".'),
            ('gap', 'In the ________, there are more bicycles than people.', 'Netherlands', ['the Netherlands'], 2, '"In some countries, such as the Netherlands, there are more bicycles than people."'),
        ]},
    ],
    'reading': [
        {'title': 'Passage 1 · The humble potato', 'text': R1, 'questions': [
            ('tf', 'Rice, wheat and maize are eaten more widely than potatoes.', 'TRUE', '"only rice, wheat and maize are eaten more widely".'),
            ('tf', 'Potatoes were first grown in Mexico.', 'FALSE', 'Teks: potato berasal dari Andes, "in what is now Peru".'),
            ('tf', 'Potatoes grow well in cold mountains with poor soil.', 'TRUE', '"The mountains are cold and the soil is poor, but potatoes grow well there."'),
            ('tf', 'Spanish sailors brought potatoes to Europe in the eighteenth century.', 'FALSE', 'Teks: "In the sixteenth century, Spanish sailors brought potatoes back to Europe."'),
            ('tf', 'At first, potatoes in Europe were mostly used as animal food.', 'TRUE', '"For many years, potatoes were mainly used to feed animals."'),
            ('tf', 'Potatoes were more expensive than wheat in the eighteenth century.', 'NOT GIVEN', 'Harga kentang dan gandum tidak dibandingkan di teks.'),
            ('tf', 'Frying potatoes is the healthiest way to cook them.', 'FALSE', 'Teks: memasak dengan kulit paling sehat, sedangkan menggoreng "adds a lot of fat".'),
            ('gap', 'Farmers found that potatoes produced more food from the same area of ________.', 'land', [], 1, '"produced much more food from the same area of land".'),
            ('gap', 'Potatoes helped families avoid ________ when other crops failed.', 'hunger', [], 1, '"potatoes helped many families to avoid hunger".'),
            ('gap', 'Potatoes contain vitamin ________, which helps the body fight illness.', 'C', [], 1, '"They contain vitamin C".'),
            ('gap', 'Most vitamins are found just under the ________.', 'skin', [], 1, '"Most of the vitamins are found just under the skin".'),
            ('gap', '________ grows more potatoes than any other country.', 'China', [], 1, '"China grows more potatoes than any other country, followed by India."'),
            ('gap', 'Scientists are developing potatoes that can grow in hot and ________ places.', 'dry', [], 1, '"new kinds of potato that can grow in hot and dry places".'),
        ]},
        {'title': 'Passage 2 · Why do we yawn?', 'text': R2,
         'headings': ['i  An old idea that experiments did not support', 'ii  A common action with no agreed explanation', 'iii  How to stop yawning', 'iv  Yawning in other animals',
                      'v  Yawning and keeping the head cool', 'vi  When yawning may need a doctor\'s attention', 'vii  Why yawns spread between people', 'viii  The best time of day to yawn'],
         'questions': [
            ('heading', 'A', 'B', 'Paragraf A: semua orang menguap, tetapi ilmuwan belum sepakat alasannya. Heading ii.'),
            ('heading', 'B', 'A', 'Paragraf B: teori oksigen tidak didukung eksperimen. Heading i.'),
            ('heading', 'C', 'E', 'Paragraf C: menguap mungkin mendinginkan otak. Heading v.'),
            ('heading', 'D', 'G', 'Paragraf D: menguap "menular" dan kaitannya dengan empati. Heading vii.'),
            ('heading', 'E', 'D', 'Paragraf E: hewan lain juga menguap. Heading iv.'),
            ('heading', 'F', 'F', 'Paragraf F: menguap berlebihan bisa tanda masalah kesehatan. Heading vi. Heading iii dan viii tidak dipakai.'),
            ('mc', 'What happened when people breathed air with extra oxygen?', ['They yawned less.', 'They yawned the same amount.', 'They yawned more.', 'They fell asleep.'], 'B', 'Paragraf B: "they did not yawn less", jadi jumlah menguap tidak berubah.'),
            ('mc', 'In one study, people yawned less when they', ['drank cold water.', 'held a cold pack against their forehead.', 'breathed more slowly.', 'read about yawning.'], 'B', 'Paragraf C: "people yawned less when they held a cold pack against their forehead."'),
            ('mc', 'According to paragraph D, people catch yawns most easily from', ['strangers.', 'family and friends.', 'animals.', 'children.'], 'B', '"people tend to catch yawns more easily from family and friends than from strangers."'),
            ('mc', 'What does the fact that dogs catch yawns from their owners suggest?', ['Dogs are often tired.', 'Dogs pay close attention to human behaviour.', 'Dogs need more oxygen.', 'Dogs yawn more than cats.'], 'B', 'Paragraf E: "which suggests that they pay close attention to human behaviour."'),
            ('gap', 'Summary: Even ________ yawn before they are born. (ONE WORD)', 'babies', [], 1, 'Paragraf A: "Even babies yawn before they are born."'),
            ('gap', 'Summary: Catching yawns may be connected to ________, the ability to understand others\' feelings. (ONE WORD)', 'empathy', [], 1, 'Paragraf D: "connected to empathy".'),
            ('gap', 'Summary: Yawning much more than usual may be a sign of a ________ disorder. (ONE WORD)', 'sleep', [], 1, 'Paragraf F: "such as a sleep disorder".'),
        ]},
        {'title': 'Passage 3 · Should schools stop giving homework?', 'text': R3, 'questions': [
            ('yn', 'Practice is important for subjects such as mathematics and languages.', 'YES', 'Penulis: "I agree that practice is important, particularly for subjects such as mathematics and languages."'),
            ('yn', 'Homework has a big effect on the test results of primary school children.', 'NO', 'Penulis mengutip riset: "for primary school children, homework has little effect on test results."'),
            ('yn', 'Homework is unfair to students who do not have a good place to study.', 'YES', 'Paragraf 4: homework "is not fair to everyone" dan bisa memperlebar kesenjangan.'),
            ('yn', 'Homework should be banned completely.', 'NO', 'Penulis: "the answer is not to ban homework completely but to give less of it and make it better."'),
            ('yn', 'Teachers in homework clubs should be paid more.', 'NOT GIVEN', 'Penulis menyarankan homework club, tetapi tidak membahas gaji guru.'),
            ('mc', 'According to the passage, what can homework teach students besides practice?', ['how to plan their time', 'how to use computers', 'how to work in groups', 'how to pass exams quickly'], 'A', 'Paragraf 2: "Homework can also teach students to plan their time and work on their own."'),
            ('mc', 'After about how many hours a night do the benefits of homework seem to disappear?', ['one hour', 'two hours', 'three hours', 'four hours'], 'B', '"after about two hours a night, the benefits seem to disappear."'),
            ('mc', 'Students who spend too long on homework often', ['get higher marks.', 'feel stressed.', 'sleep more.', 'play more sport.'], 'B', '"often feel stressed and have less time for sleep, sport and family life."'),
            ('mc', 'Which type of homework does the writer prefer?', ['long worksheets', 'short tasks such as reading a book', 'online tests', 'group projects'], 'B', '"Short tasks, such as reading a book or preparing questions... are more useful than long worksheets."'),
            ('mc', 'What is the writer\'s main conclusion?', ['Homework should help students learn.', 'Homework should take up all evening.', 'Homework is only for older students.', 'Parents should do more homework with children.'], 'A', 'Kalimat terakhir: "homework should help students learn, not simply fill their evenings."'),
            ('match', 'Complete the sentence: Some schools ...', 'C', {'A': 'can make the gap between rich and poor families bigger.', 'B': 'are skills needed at university and work.', 'C': 'have reduced or stopped giving homework.', 'D': 'are always quiet places to study.', 'E': 'can help students study after school with a teacher.'}, 'Paragraf 1: "some schools have reduced homework or stopped giving it completely".'),
            ('match', 'Complete the sentence: Planning time and working alone ...', 'B', {'A': 'can make the gap between rich and poor families bigger.', 'B': 'are skills needed at university and work.', 'C': 'have reduced or stopped giving homework.', 'D': 'are always quiet places to study.', 'E': 'can help students study after school with a teacher.'}, 'Paragraf 2: "skills that they will need at university and at work."'),
            ('match', 'Complete the sentence: For some students, homework ...', 'A', {'A': 'can make the gap between rich and poor families bigger.', 'B': 'are skills needed at university and work.', 'C': 'have reduced or stopped giving homework.', 'D': 'are always quiet places to study.', 'E': 'can help students study after school with a teacher.'}, 'Paragraf 4: "homework can make the gap between rich and poor families even bigger."'),
            ('match', 'Complete the sentence: Homework clubs ...', 'E', {'A': 'can make the gap between rich and poor families bigger.', 'B': 'are skills needed at university and work.', 'C': 'have reduced or stopped giving homework.', 'D': 'are always quiet places to study.', 'E': 'can help students study after school with a teacher.'}, 'Paragraf 5: "homework clubs, where students can study after school with a teacher." D tidak didukung teks.'),
        ]},
    ],
    'writing': [
        {'prompt': 'You should spend about 20 minutes on this task.\nThe bar chart shows how students at one college travelled to classes in 2015 and 2025.\nSummarise the information by selecting and reporting the main features, and make comparisons where relevant.\nWrite at least 150 words.',
         'chart': ('How students travel to college (%), 2015 and 2025', ['Car', 'Bus', 'Bicycle', 'Walking'], {'2015': [45, 30, 10, 15], '2025': [20, 35, 30, 15]}),
         'table': {'columns': ['Way of travel', '2015 (%)', '2025 (%)'], 'rows': [['Car', '45', '20'], ['Bus', '30', '35'], ['Bicycle', '10', '30'], ['Walking', '15', '15']]},
         'frame': ['Overview: mobil turun tajam, sepeda naik paling banyak, jalan kaki tetap.', 'Mobil: 45% ke 20%, dari paling populer menjadi kalah dari bus dan sepeda.', 'Sepeda: 10% ke 30%, naik tiga kali lipat.', 'Bus naik sedikit (30% ke 35%), jalan kaki tetap 15%.', 'Tanpa opini pribadi.'],
         'why': 'Task 1 dinilai dari overview yang jelas, pemilihan data penting, dan perbandingan. Pakai frasa seperti "fell sharply", "tripled", "remained stable".'},
        {'prompt': 'You should spend about 40 minutes on this task.\nMany people today spend a lot of time using their mobile phones.\nWhat are the advantages and disadvantages of this?\nGive reasons for your answer and include any relevant examples from your own knowledge or experience.\nWrite at least 250 words.',
         'frame': ['Intro: parafrase topik + sebut akan membahas kelebihan dan kekurangan.', 'Body 1: kelebihan (komunikasi mudah, belajar online) + contoh.', 'Body 2: kekurangan (kurang tidur, kurang bertemu langsung, sulit fokus) + contoh.', 'Kesimpulan: ringkas dan, bila ingin, beri pendapat singkat.'],
         'why': 'Soal advantages/disadvantages wajib membahas kedua sisi secara seimbang. Satu paragraf untuk tiap sisi sudah cukup.'},
    ],
    'speaking': [
        {'prompt': 'Part 1 · Let\'s talk about your daily routine and food.', 'questions': ['What time do you usually get up?', 'What do you usually eat for breakfast?', 'Do you like cooking? Why or why not?', 'What is a popular food in your country?'],
         'why': 'Part 1 menilai kelancaran menjawab hal sehari-hari. Jawab 2-3 kalimat: jawaban langsung + alasan + contoh singkat.'},
        {'prompt': 'Part 2 · Describe a park or garden you like to visit.', 'questions': ['where it is', 'how often you go there', 'what you do there', 'and explain why you like it'],
         'why': 'Kamu punya 1 menit persiapan lalu bicara 1-2 menit. Ikuti urutan poin di kartu agar tidak kehabisan ide.'},
        {'prompt': 'Part 3 · Let\'s discuss parks and free time.', 'questions': ['Why are parks important in cities?', 'Do people in your country spend more time indoors or outdoors? Why?', 'What can governments do to help people be more active?'],
         'why': 'Part 3 menguji kemampuan memberi pendapat dengan alasan dan contoh. Bandingkan dua sisi bila bisa.'},
    ],
}

if __name__ == '__main__':
    build(SPEC)
