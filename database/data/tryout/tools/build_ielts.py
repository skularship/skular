"""IELTS Academic Set 1 (original content by the Skular team, format like the real test)."""
import sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import q, unit, audio, save, MEDIA
from PIL import Image, ImageDraw, ImageFont

E = 'ielts'
TF = ['TRUE', 'FALSE', 'NOT GIVEN']
YN = ['YES', 'NO', 'NOT GIVEN']
units, qs, media = [], [], {'units': {}, 'questions': {}}

# ---------------------------------------------------------------- LISTENING
L1 = """NARRATOR: Part 1. You will hear a man phoning a community centre about an evening course. First, you have some time to look at questions 1 to 10. Now listen carefully and answer questions 1 to 10.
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
NARRATOR: That is the end of Part 1."""

L2 = """NARRATOR: Part 2. You will hear a volunteer coordinator talking to new volunteers at a wildlife park. First, look at questions 11 to 20.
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
NARRATOR: That is the end of Part 2."""

L3 = """NARRATOR: Part 3. You will hear two students, Maya and Tom, discussing their project on urban gardens. First, look at questions 21 to 30.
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
NARRATOR: That is the end of Part 3."""

L4 = """NARRATOR: Part 4. You will hear a lecture about the history of salt. First, look at questions 31 to 40.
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
NARRATOR: That is the end of Part 4. You now have time to check your answers."""

for i, (tr, title, ctx) in enumerate([
    (L1, 'Part 1 · Riverside Community Centre', 'Percakapan telepon tentang pendaftaran kursus.'),
    (L2, 'Part 2 · Ashford Wildlife Park', 'Penjelasan untuk relawan baru.'),
    (L3, 'Part 3 · Project on urban gardens', 'Diskusi dua mahasiswa.'),
    (L4, 'Part 4 · Lecture: the history of salt', 'Kuliah singkat.'),
], start=1):
    code = f'IE1-L{i}'
    units.append(unit(code, 'listening', title, E, transcript=tr, context=ctx))
    media['units'][code] = {'audio': f'ielts1-listening-{i}.mp3', 'duration': audio(tr, f'ielts1-listening-{i}.mp3')}

# Part 2 map
def draw_map(path):
    W, H = 900, 640
    im = Image.new('RGB', (W, H), (246, 241, 230))
    d = ImageDraw.Draw(im)
    try:
        f = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', 26)
        s = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', 20)
    except OSError:
        f = s = ImageFont.load_default()
    d.rectangle([20, 20, W - 20, H - 20], outline=(90, 110, 90), width=4)
    d.ellipse([330, 30, 570, 130], fill=(170, 210, 235), outline=(70, 120, 160), width=3)
    d.text((410, 68), 'LAKE', font=s, fill=(40, 80, 120))
    d.rectangle([430, 130, 470, H - 60], fill=(225, 210, 180))
    d.rectangle([120, 300, 780, 340], fill=(225, 210, 180))
    d.ellipse([410, 280, 490, 360], fill=(190, 225, 240), outline=(70, 120, 160), width=3)
    d.text((395, 365), 'Fountain', font=s, fill=(40, 80, 120))
    d.rectangle([400, H - 60, 500, H - 20], fill=(120, 90, 60))
    d.text((395, H - 95), 'ENTRANCE', font=s, fill=(60, 40, 20))
    boxes = {'A': (250, 500), 'B': (560, 500), 'C': (200, 250), 'D': (580, 250), 'E': (90, 60), 'F': (420, 150),
             'G': (700, 60), 'H': (130, 400)}
    for letter, (x, y) in boxes.items():
        d.rounded_rectangle([x, y, x + 90, y + 60], radius=10, fill=(255, 255, 255), outline=(40, 40, 40), width=3)
        d.text((x + 33, y + 14), letter, font=f, fill=(30, 30, 30))
    d.text((40, H - 50), 'N ↑', font=f, fill=(30, 30, 30))
    im.save(path)

os.makedirs(MEDIA, exist_ok=True)
draw_map(os.path.join(MEDIA, 'ielts1-map.png'))
media['units']['IE1-L2']['image'] = 'ielts1-map.png'

L = 'listening'
qs += [
    q('IE1-L01', L, 1, 'teks_isian', 'Course chosen: ________ Photography (ONE WORD)', 'Digital', unit='IE1-L1', word_limit=1, source='Form completion',
      why='Ada dua kursus: Film (Senin) dan Digital (Rabu). James bilang "I\'ll take the digital one". Film adalah pengecoh yang disebut lebih dulu.'),
    q('IE1-L02', L, 2, 'teks_isian', 'Surname: James ________', 'Holloway', unit='IE1-L1', word_limit=1, source='Form completion',
      why='Ejaannya disebut huruf per huruf: H-O-double L-O-W-A-Y. "Double L" artinya dua huruf L. Ejaan salah = jawaban salah di IELTS.'),
    q('IE1-L03', L, 3, 'teks_isian', 'Address: Flat 3, 27 ________ Road', 'Marston', unit='IE1-L1', word_limit=1, source='Form completion',
      why='Resepsionis mengonfirmasi ejaan M-A-R-S-T-O-N. Nomor 27 sudah ada di soal, jadi yang ditulis hanya nama jalannya.'),
    q('IE1-L04', L, 4, 'teks_isian', 'Mobile number: 07946 381 ________', '520', unit='IE1-L1', word_limit=1, source='Form completion',
      why='Resepsionis ragu "520 atau 530?", lalu James menegaskan "5 2 0". Jawaban yang dikoreksi pembicara selalu yang terakhir.'),
    q('IE1-L05', L, 5, 'teks_isian', 'Start date: ________ September (ONE NUMBER)', '9', alt=['9th', 'ninth', 'nine'], unit='IE1-L1', word_limit=1, source='Form completion',
      why='Tanggal 12 adalah jadwal tahun lalu (pengecoh). Yang benar: "This year it begins on the ninth of September".'),
    q('IE1-L06', L, 6, 'teks_isian', 'Classes finish at ________ p.m.', '8.30', alt=['8:30', 'half past eight', '830', '8.30pm', '8:30pm'], unit='IE1-L1', word_limit=3, source='Form completion',
      why='"From seven o\'clock until half past eight". Soal menanyakan jam selesai, jadi jawabannya 8.30, bukan 7.'),
    q('IE1-L07', L, 7, 'teks_isian', 'Fee James will pay: £ ________', '95', alt=['ninety-five', '95.00'], unit='IE1-L1', word_limit=1, source='Form completion',
      why='Harga anggota £70, tapi James bukan anggota, jadi bayar harga penuh £95.'),
    q('IE1-L08', L, 8, 'teks_isian', 'Students must bring a digital camera and a ________ (TWO WORDS)', 'memory card', unit='IE1-L1', word_limit=2, source='Form completion',
      why='"You\'ll also need a memory card." Software disediakan oleh centre, jadi bukan barang yang dibawa.'),
    q('IE1-L09', L, 9, 'teks_isian', 'Room: the ________ Room (first floor)', 'Garden', unit='IE1-L1', word_limit=1, source='Form completion',
      why='"In the Garden Room on the first floor. Not the Main Hall". Main Hall adalah pengecoh.'),
    q('IE1-L10', L, 10, 'teks_isian', 'Heard about the course from a ________', 'neighbour', alt=['neighbor'], unit='IE1-L1', word_limit=1, source='Form completion',
      why='"My neighbour recommended it. I only saw the leaflet afterwards." Leaflet dilihat setelahnya, jadi sumber pertama adalah tetangga. Ejaan Amerika "neighbor" juga diterima.'),
    q('IE1-L11', L, 11, 'pilihan_tunggal', 'Originally, the land of the park was', 'B', ['a royal hunting ground.', 'a dairy farm.', 'a private garden.'], unit='IE1-L2', source='Multiple choice',
      why='"Many visitors believe ... royal hunting ground" adalah anggapan orang. Faktanya: "the land was a dairy farm until 1972".'),
    q('IE1-L12', L, 12, 'pilihan_tunggal', 'Before starting work, every volunteer must', 'A', ['complete a safety course.', 'buy a uniform.', 'agree to work at weekends.'], unit='IE1-L2', source='Multiple choice',
      why='"Every volunteer must complete a short safety course". Seragam gratis dan akhir pekan tidak wajib, jadi B dan C salah.'),
    q('IE1-L13', L, 13, 'pilihan_tunggal', 'Which attraction brings in the most visitors?', 'B', ['the bird show', 'the otters', 'the butterfly house'], unit='IE1-L2', source='Multiple choice',
      why='"Most guess the bird show ... but the otters actually bring in the most visitors." Kata "but" dan "actually" menandai jawaban yang benar.'),
    q('IE1-L14', L, 14, 'pilihan_tunggal', 'The park closes early', 'C', ['every Friday.', 'on public holidays.', 'on the first Monday of each month.'], unit='IE1-L2', source='Multiple choice',
      why='"We close early ... on the first Monday of each month for staff training. On public holidays we stay open as normal."'),
]
MAP = {k: f'Area {k}' for k in 'ABCDEFGH'}
for n, (place, key, why) in enumerate([
    ('Café', 'C', '"To the west of the fountain, so on your left, is the café." Kotak di kiri air mancur adalah C.'),
    ('First aid', 'A', '"First aid is on your left (saat masuk), next to the toilets." Kiri pintu masuk adalah A.'),
    ('Butterfly House', 'D', '"Opposite the café, on the other side of the fountain" berarti di kanan air mancur: D.'),
    ('Picnic area', 'G', '"In the top right-hand corner, close to the lake": pojok kanan atas, G.'),
    ('Gift shop', 'B', '"As you come through the entrance, the gift shop is immediately on your right": B.'),
    ('Lake viewpoint', 'F', '"Carry on past the fountain to the very top ... straight ahead": lurus di atas air mancur, dekat danau, F.'),
], start=15):
    qs.append(q(f'IE1-L{n:02d}', L, n, 'peta_klik', f'Label the map: {place}', key, MAP, unit='IE1-L2', source='Map labelling', why=why))
qs += [
    q('IE1-L21', L, 21, 'pilihan_tunggal', 'According to the survey, the main reason people grow vegetables is to', 'C', ['save money.', 'meet neighbours.', 'reduce stress.'], unit='IE1-L3', source='Multiple choice',
      why='Tom berharap alasannya hemat uang, "but the main reason was actually to reduce stress". Hemat uang justru urutan ketiga.'),
    q('IE1-L22', L, 22, 'pilihan_tunggal', 'How many survey responses do the students have now?', 'B', ['40', '62', '80'], unit='IE1-L3', source='Multiple choice',
      why='40 adalah jumlah lama yang dikritik tutor. "We have sixty-two now, after the second round in the library."'),
    q('IE1-L23', L, 23, 'pilihan_tunggal', 'The gardeners\' most common complaint was', 'A', ['the lack of water near the plots.', 'the cost of tools.', 'the size of the plots.'], unit='IE1-L3', source='Multiple choice',
      why='"Tools were mentioned, but the most common complaint was the lack of water near the plots."'),
    q('IE1-L24', L, 24, 'pilihan_tunggal', 'What will the students recommend?', 'B', ['more land for gardens', 'shared rainwater tanks', 'free tools for gardeners'], unit='IE1-L3', source='Multiple choice',
      why='Tambahan lahan dianggap "unrealistic". Tom memilih "shared rainwater tanks, which are cheap and solve the main complaint".'),
    q('IE1-L25', L, 25, 'pilihan_tunggal', 'The final report will be', 'C', ['a short video.', 'a slide presentation only.', 'a written report with photos.'], unit='IE1-L3', source='Multiple choice',
      why='Video "would be fun" tapi berisiko. Mereka sepakat: "a written report with photos".'),
]
WHO = {'A': 'Maya', 'B': 'Tom', 'C': 'both Maya and Tom'}
for n, (task, key, why) in enumerate([
    ('contacting the city council', 'A', 'Maya: "I\'m happy to contact the city council about land data."'),
    ('editing the photos', 'B', 'Tom: "I\'ll edit the photos, since I took most of them."'),
    ('transcribing the interviews', 'C', '"Let\'s do four each" berarti dikerjakan berdua.'),
    ('finishing the bibliography', 'A', 'Maya sudah memulai daftar dan bilang "I\'ll finish it".'),
    ('designing the slides', 'B', 'Tom: "Then I\'ll design the slides for the presentation."'),
], start=26):
    qs.append(q(f'IE1-L{n:02d}', L, n, 'dropdown_pasangan', f'Who will be responsible for {task}?', key, WHO, unit='IE1-L3', source='Matching', why=why))
for n, (prompt, key, alt, why) in enumerate([
    ('Before refrigeration, salt was mainly used to ________ food.', 'preserve', ['keep'], '"Salt was valuable mainly because it preserves food." Kata kerja dasarnya: preserve.'),
    ('The oldest known salt works were found near a ________ in northern China.', 'lake', [], '"Found in China, near a lake in the north of the country".'),
    ('Via Salaria means "the salt ________".', 'road', [], '"Via Salaria, which simply means the salt road."'),
    ('The idea that soldiers were paid in salt is probably a ________.', 'myth', [], '"Historians now think this is a myth."'),
    ('The English word ________ probably comes from the soldiers\' salt allowance.', 'salary', [], '"Our modern word salary probably comes from this."'),
    ('In France, the salt tax was one of the causes of the ________.', 'revolution', [], '"The gabelle ... became one of the causes of the revolution."'),
    ('On the coast, salt was made by letting seawater ________ in shallow pools.', 'evaporate', [], '"People let seawater evaporate in shallow pools".'),
    ('In the 19th century, ________ made salt cheaper to transport.', 'railways', ['railway', 'trains'], '"New railways made it much cheaper to transport salt".'),
    ('The largest single use of salt today is in the ________ industry.', 'chemical', [], 'Hanya 6% dimakan; "the largest single use is in the chemical industry".'),
    ('Most salt people eat comes from bread and ________ food.', 'processed', [], '"Mainly from bread and processed food rather than from the salt shaker."'),
], start=31):
    qs.append(q(f'IE1-L{n:02d}', L, n, 'teks_isian', prompt + ' (ONE WORD ONLY)', key, alt=alt, unit='IE1-L4', word_limit=1, source='Note completion', why=why))

# ---------------------------------------------------------------- READING
R1 = """# The return of the night sky

For most of human history, a clear night revealed thousands of stars. Today, around **80 percent** of the world's population lives under skies so bright that the Milky Way is no longer visible. This change, known as light pollution, has happened in little more than a century, and scientists are only beginning to understand its effects.

Light pollution is not simply a matter of too many lamps. Much of it comes from poorly designed lighting that sends light upwards or sideways instead of down onto the street. This wasted light is scattered by particles in the atmosphere, producing the orange glow, or "skyglow", that hangs over cities and can be seen from more than 100 kilometres away.

The effects on wildlife are now well documented. Many insects are drawn to artificial lights and die from exhaustion, which reduces the food available to birds and bats. Newly hatched sea turtles, which normally find the ocean by moving towards the brighter horizon over the water, often crawl inland towards roads and buildings instead. Migrating birds that travel at night can become disoriented by brightly lit towers.

Humans may also be affected. Our bodies produce the hormone melatonin in darkness, and it helps regulate sleep. Several studies have linked exposure to bright light at night with poorer sleep, although researchers stress that screens inside the home probably play a larger role than street lighting.

The good news is that, unlike many forms of pollution, light pollution can be reversed almost immediately. When the town of Fulda in Germany replaced its street lamps with shielded, warmer lights in 2019, the visible stars returned within weeks, and the town also cut its energy bill. Shielding lamps so that they point downwards, using warmer colours, and dimming lights late at night are the three most effective measures.

Some places have gone further and become official "dark sky" reserves. These areas follow strict lighting rules and attract tourists who want to see the stars. In several rural regions, astronomy tourism now brings in more income in winter than any other activity, giving local businesses a reason to protect the darkness."""

R2 = """# The science of learning a second language

**A** For decades, it was widely believed that children learn languages more easily than adults because their brains are more flexible. Recent research suggests the picture is more complicated. In controlled classroom studies, adults often make faster progress than children in the first months, particularly in grammar and vocabulary, because they can use strategies and compare the new language with their own.

**B** Where children clearly have an advantage is pronunciation. People who begin learning a language before roughly the age of ten are far more likely to sound like native speakers. A large online study of almost 670,000 people also suggested that the ability to learn grammar to a native-like level stays strong until about seventeen and then slowly declines.

**C** However, age is only one factor. The amount and quality of exposure matter at least as much. A child who hears a language for only two hours a week at school may learn less than an adult who lives and works in a country where it is spoken. Researchers increasingly talk about "contact hours" rather than starting age.

**D** Motivation also plays a key role. Learners who want to join a community, make friends or understand a culture tend to keep studying longer than those who study only to pass a test. This kind of motivation, called integrative motivation, is linked to better long-term results, although exam goals can be powerful in the short term.

**E** Memory research offers practical advice. Information is remembered far better when study sessions are spread out over time instead of being crammed into one long session, a pattern known as the spacing effect. Testing yourself, for example with flashcards, is also more effective than simply rereading notes.

**F** Finally, technology has changed how people learn. Apps make daily practice easy, but studies suggest that they work best for vocabulary and are less effective for speaking. Conversation with real people, whether face to face or online, remains the most reliable way to become fluent."""

R3 = """# Should cities give up on cars?

In the past twenty years, many European cities have tried to reduce the number of cars in their centres. Some have introduced charges for driving into the city, while others have simply removed parking spaces and turned roads into cycle lanes and pedestrian areas. Supporters argue that these changes make cities healthier and more pleasant; critics say they hurt businesses and make life difficult for people who cannot easily walk or cycle.

The evidence on health is fairly clear. Air pollution from traffic is linked to asthma and heart disease, and cities that reduced traffic have generally recorded cleaner air within a few years. In my view, this alone justifies bold action, because the costs of poor air quality fall most heavily on children and older people.

The argument about businesses is less straightforward. Shop owners often believe that most of their customers arrive by car. Yet surveys in several cities have found that shopkeepers greatly overestimate this figure. People who walk or cycle tend to visit more often, and although they spend less per visit, they frequently spend more in total over a month. When Madrid restricted traffic in its centre, retail spending in the area rose rather than fell.

That said, I do not believe cars should be banned completely. Delivery vehicles, emergency services and people with disabilities will always need access, and a policy that ignores them will quickly lose public support. The most successful schemes, such as the one in Ghent, did not ban cars but redesigned traffic so that driving across the centre was slower than going around it.

Public transport is the other half of the solution. Removing cars without offering frequent, affordable buses and trains simply moves the problem elsewhere. Cities that invested in transport before restricting cars faced far less opposition than those that did the opposite.

Ultimately, the question is not whether cities should give up on cars, but how to make other options so convenient that fewer people need them. This will take time, money and careful planning, but the cities that have tried it suggest the result is worth the effort."""

units += [
    unit('IE1-R1', 'reading', 'Passage 1 · The return of the night sky', E, passage=R1),
    unit('IE1-R2', 'reading', 'Passage 2 · The science of learning a second language', E, passage=R2),
    unit('IE1-R3', 'reading', 'Passage 3 · Should cities give up on cars?', E, passage=R3),
]
R = 'reading'
for n, (stmt, key, why) in enumerate([
    ('Most people in the world can no longer see the Milky Way from where they live.', 'TRUE', 'Teks: "around 80 percent of the world\'s population lives under skies so bright that the Milky Way is no longer visible". 80% = sebagian besar.'),
    ('Light pollution has existed for several thousand years.', 'FALSE', 'Teks: "has happened in little more than a century" (sedikit lebih dari 100 tahun). Bertentangan, jadi FALSE.'),
    ('Skyglow is mainly caused by lamps that are too powerful.', 'FALSE', 'Teks: "Light pollution is not simply a matter of too many lamps. Much of it comes from poorly designed lighting". Penyebab utamanya desain, bukan daya lampu.'),
    ('Skyglow from large cities can be seen more than 100 km away.', 'TRUE', '"can be seen from more than 100 kilometres away".'),
    ('Bats are more affected by artificial light than birds.', 'NOT GIVEN', 'Teks menyebut serangga berkurang sehingga makanan burung DAN kelelawar berkurang, tapi tidak membandingkan mana yang lebih terdampak.'),
    ('Screens at home probably affect sleep more than street lights do.', 'TRUE', '"screens inside the home probably play a larger role than street lighting".'),
    ('Fulda spent more money on energy after changing its street lamps.', 'FALSE', 'Teks: "the town also cut its energy bill" (tagihan energi turun).'),
], start=1):
    qs.append(q(f'IE1-R{n:02d}', R, n, 'pilihan_tunggal', stmt, {'TRUE': 'A', 'FALSE': 'B', 'NOT GIVEN': 'C'}[key], TF, unit='IE1-R1', source='True / False / Not Given', why=why))
for n, (prompt, key, alt, why) in enumerate([
    ('Newly hatched sea turtles normally move towards the brighter ________ over the water.', 'horizon', [], '"by moving towards the brighter horizon over the water".'),
    ('Night-migrating birds may become ________ by brightly lit towers.', 'disoriented', ['disorientated'], '"can become disoriented by brightly lit towers".'),
    ('The body produces the hormone ________ in darkness.', 'melatonin', [], '"Our bodies produce the hormone melatonin in darkness".'),
    ('Effective measure 1: ________ lamps so they point downwards.', 'shielding', ['shield', 'shielded'], '"Shielding lamps so that they point downwards".'),
    ('Effective measure 2: using ________ colours.', 'warmer', ['warm'], '"using warmer colours".'),
    ('In some rural regions, ________ tourism is the main winter income.', 'astronomy', [], '"astronomy tourism now brings in more income in winter than any other activity".'),
], start=8):
    qs.append(q(f'IE1-R{n:02d}', R, n, 'teks_isian', prompt + ' (ONE WORD ONLY)', key, alt=alt, unit='IE1-R1', word_limit=1, source='Note completion', why=why))

HEADINGS = ['i  Pronunciation: where an early start helps', 'ii  Why adults sometimes learn faster', 'iii  Studying smarter, not longer',
            'iv  The best age to start school', 'v  Why people want to learn matters', 'vi  Time spent with a language counts',
            'vii  What apps can and cannot do', 'viii  Learning without any teacher']
for n, (para, key, why) in enumerate([
    ('A', 'B', 'Paragraf A: orang dewasa sering lebih cepat di awal karena bisa memakai strategi. Heading ii.'),
    ('B', 'A', 'Paragraf B fokus pada pelafalan: mulai sebelum usia sekitar 10 lebih mungkin terdengar seperti penutur asli. Heading i.'),
    ('C', 'F', 'Paragraf C: jumlah dan kualitas paparan, "contact hours". Heading vi.'),
    ('D', 'E', 'Paragraf D: motivasi (integrative motivation). Heading v.'),
    ('E', 'C', 'Paragraf E: spacing effect dan menguji diri sendiri, cara belajar lebih efektif. Heading iii.'),
    ('F', 'G', 'Paragraf F: aplikasi bagus untuk kosakata, kurang untuk speaking. Heading vii. Heading iv dan viii tidak dipakai.'),
], start=14):
    qs.append(q(f'IE1-R{n:02d}', R, n, 'dropdown_judul', f'Choose the correct heading for paragraph {para}.', key, HEADINGS, unit='IE1-R2', source='Matching headings', why=why))
qs += [
    q('IE1-R20', R, 20, 'pilihan_tunggal', 'According to the writer, in classroom studies adults', 'C', ['always learn more than children.', 'learn pronunciation better than children.', 'often progress faster at first.', 'cannot learn grammar to a high level.'], unit='IE1-R2', source='Multiple choice',
      why='Paragraf A: "adults often make faster progress than children in the first months". "Always" di A terlalu mutlak.'),
    q('IE1-R21', R, 21, 'pilihan_tunggal', 'The large online study suggested that grammar learning', 'B', ['is easiest before the age of ten.', 'remains strong until around seventeen.', 'stops completely after childhood.', 'depends mainly on motivation.'], unit='IE1-R2', source='Multiple choice',
      why='Paragraf B: kemampuan grammar "stays strong until about seventeen and then slowly declines". Usia 10 adalah untuk pelafalan.'),
    q('IE1-R22', R, 22, 'pilihan_tunggal', 'What does the writer say about exam goals?', 'D', ['They are useless for learners.', 'They lead to the best long-term results.', 'They are a kind of integrative motivation.', 'They can be strong motivators for a short time.'], unit='IE1-R2', source='Multiple choice',
      why='Paragraf D: "although exam goals can be powerful in the short term".'),
    q('IE1-R23', R, 23, 'pilihan_tunggal', 'Which method is described as most reliable for becoming fluent?', 'A', ['talking with real people', 'using apps every day', 'rereading notes', 'studying in long sessions'], unit='IE1-R2', source='Multiple choice',
      why='Paragraf F: "Conversation with real people ... remains the most reliable way to become fluent."'),
    q('IE1-R24', R, 24, 'teks_isian', 'Summary: Spreading study sessions over time is called the ________ effect. (ONE WORD)', 'spacing', unit='IE1-R2', word_limit=1, source='Summary completion',
      why='Paragraf E: "a pattern known as the spacing effect".'),
    q('IE1-R25', R, 25, 'teks_isian', 'Summary: Testing yourself, for example with ________, works better than rereading. (ONE WORD)', 'flashcards', alt=['flashcard', 'flash cards'], unit='IE1-R2', word_limit=2, source='Summary completion',
      why='Paragraf E: "Testing yourself, for example with flashcards".'),
    q('IE1-R26', R, 26, 'teks_isian', 'Summary: Apps work best for learning ________. (ONE WORD)', 'vocabulary', alt=['words'], unit='IE1-R2', word_limit=1, source='Summary completion',
      why='Paragraf F: apps "work best for vocabulary and are less effective for speaking".'),
]
for n, (stmt, key, why) in enumerate([
    ('Reducing traffic improves air quality in cities.', 'YES', 'Penulis: "The evidence on health is fairly clear ... cities that reduced traffic have generally recorded cleaner air".'),
    ('Health benefits alone are enough reason for strong action.', 'YES', 'Opini penulis: "In my view, this alone justifies bold action".'),
    ('Shop owners usually know exactly how their customers travel.', 'NO', 'Penulis: "shopkeepers greatly overestimate this figure" (pemilik toko salah menebak).'),
    ('Cars should be completely banned from city centres.', 'NO', 'Penulis: "I do not believe cars should be banned completely."'),
    ('Ghent\'s scheme was cheaper than Madrid\'s.', 'NOT GIVEN', 'Biaya kedua skema tidak dibandingkan sama sekali.'),
], start=27):
    qs.append(q(f'IE1-R{n:02d}', R, n, 'pilihan_tunggal', stmt, {'YES': 'A', 'NO': 'B', 'NOT GIVEN': 'C'}[key], YN, unit='IE1-R3', source='Yes / No / Not Given (pendapat penulis)', why=why))
qs += [
    q('IE1-R32', R, 32, 'pilihan_tunggal', 'According to the passage, people who walk or cycle to shops', 'C', ['spend more on each visit.', 'rarely visit city centres.', 'may spend more in total over a month.', 'prefer large shopping centres.'], unit='IE1-R3', source='Multiple choice',
      why='"Although they spend less per visit, they frequently spend more in total over a month." A kebalikan dari teks.'),
    q('IE1-R33', R, 33, 'pilihan_tunggal', 'What happened when Madrid restricted traffic?', 'B', ['Many shops closed.', 'Retail spending increased.', 'Traffic moved to the suburbs.', 'Public transport became cheaper.'], unit='IE1-R3', source='Multiple choice',
      why='"Retail spending in the area rose rather than fell."'),
    q('IE1-R34', R, 34, 'pilihan_tunggal', 'How did the Ghent scheme work?', 'D', ['It charged drivers to enter the centre.', 'It removed all parking spaces.', 'It banned private cars.', 'It made crossing the centre by car slower than going around.'], unit='IE1-R3', source='Multiple choice',
      why='"Redesigned traffic so that driving across the centre was slower than going around it." Ghent tidak melarang mobil.'),
    q('IE1-R35', R, 35, 'pilihan_tunggal', 'Cities that faced less opposition', 'A', ['improved public transport first.', 'restricted cars very quickly.', 'reduced bus fares later.', 'asked residents to vote.'], unit='IE1-R3', source='Multiple choice',
      why='"Cities that invested in transport before restricting cars faced far less opposition".'),
    q('IE1-R36', R, 36, 'pilihan_tunggal', 'What is the writer\'s main conclusion?', 'C', ['Cars will disappear from cities soon.', 'Businesses should decide traffic rules.', 'Other options must become convenient enough that fewer people need cars.', 'Car-free schemes are too expensive.'], unit='IE1-R3', source='Multiple choice',
      why='Paragraf terakhir: "how to make other options so convenient that fewer people need them".'),
]
ENDINGS = {'A': 'will always need access to city centres.', 'B': 'moves the problem to other areas.', 'C': 'fall mostly on children and older people.',
           'D': 'were introduced by every European city.', 'E': 'spend less each time they visit.', 'F': 'is the only solution to traffic.'}
for n, (start, key, why) in enumerate([
    ('The costs of poor air quality', 'C', '"the costs of poor air quality fall most heavily on children and older people".'),
    ('Delivery vehicles and emergency services', 'A', '"Delivery vehicles, emergency services and people with disabilities will always need access".'),
    ('Removing cars without good public transport', 'B', '"simply moves the problem elsewhere".'),
    ('People who walk or cycle', 'E', '"although they spend less per visit". D dan F tidak didukung teks.'),
], start=37):
    qs.append(q(f'IE1-R{n:02d}', R, n, 'dropdown_pasangan', f'Complete the sentence: {start} ...', key, ENDINGS, unit='IE1-R3', source='Matching sentence endings', why=why))

# ---------------------------------------------------------------- WRITING
def draw_chart(path):
    W, H = 960, 600
    im = Image.new('RGB', (W, H), (255, 255, 255))
    d = ImageDraw.Draw(im)
    try:
        f = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', 18)
        b = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', 20)
    except OSError:
        f = b = ImageFont.load_default()
    d.text((80, 20), 'Households with internet access (%), 2005-2020', font=b, fill=(20, 20, 20))
    x0, y0, x1, y1 = 90, 80, 900, 520
    for v in range(0, 101, 20):
        y = y1 - (y1 - y0) * v / 100
        d.line([x0, y, x1, y], fill=(225, 225, 225))
        d.text((40, y - 10), str(v), font=f, fill=(80, 80, 80))
    d.line([x0, y0, x0, y1], fill=(0, 0, 0), width=2)
    d.line([x0, y1, x1, y1], fill=(0, 0, 0), width=2)
    data = {'Country A': [62, 78, 88, 95], 'Country B': [25, 48, 70, 86], 'Country C': [8, 15, 34, 61]}
    colors = [(37, 99, 160), (230, 140, 40), (60, 150, 90)]
    years = ['2005', '2010', '2015', '2020']
    gw = (x1 - x0) / 4
    for gi, year in enumerate(years):
        for si, (name, vals) in enumerate(data.items()):
            bx = x0 + gi * gw + 30 + si * 50
            by = y1 - (y1 - y0) * vals[gi] / 100
            d.rectangle([bx, by, bx + 42, y1], fill=colors[si])
            d.text((bx + 6, by - 22), str(vals[gi]), font=f, fill=(40, 40, 40))
        d.text((x0 + gi * gw + 75, y1 + 10), year, font=f, fill=(20, 20, 20))
    for si, name in enumerate(data):
        d.rectangle([120 + si * 230, 560, 140 + si * 230, 580], fill=colors[si])
        d.text((150 + si * 230, 558), name, font=f, fill=(20, 20, 20))
    im.save(path)

draw_chart(os.path.join(MEDIA, 'ielts1-task1-chart.png'))
units.append(unit('IE1-W', 'writing', 'Writing', E))
qs += [
    q('IE1-W1', 'writing', 1, 'teks_panjang',
      'You should spend about 20 minutes on this task.\nThe bar chart shows the percentage of households with internet access in three countries between 2005 and 2020.\nSummarise the information by selecting and reporting the main features, and make comparisons where relevant.\nWrite at least 150 words.',
      unit='IE1-W', part=1, minimal_kata=150, rubrik='writing_v1',
      prompt_table={'columns': ['Year', 'Country A', 'Country B', 'Country C'], 'rows': [['2005', '62', '25', '8'], ['2010', '78', '48', '15'], ['2015', '88', '70', '34'], ['2020', '95', '86', '61']]},
      kerangka=['Overview: akses internet naik di ketiga negara; A selalu tertinggi, C terendah tapi naik paling cepat.', 'Country A: 62% (2005) ke 95% (2020), kenaikan melambat.', 'Country B: 25% ke 86%, hampir menyamai A pada 2020.', 'Country C: 8% ke 61%, lonjakan terbesar setelah 2010.', 'Tidak ada opini pribadi; bandingkan angka penting saja.'],
      why='Task 1 dinilai dari overview yang jelas (tren utama), pemilihan data penting (bukan semua angka), perbandingan, dan variasi kalimat seperti "rose sharply", "more than doubled", "remained the highest".'),
    q('IE1-W2', 'writing', 2, 'teks_panjang',
      'You should spend about 40 minutes on this task.\nSome people believe that university education should be free for all students. Others think students should pay for their own studies.\nDiscuss both views and give your own opinion.\nGive reasons for your answer and include any relevant examples from your own knowledge or experience.\nWrite at least 250 words.',
      unit='IE1-W', part=2, minimal_kata=250, rubrik='writing_v1',
      kerangka=['Intro: parafrase topik + posisi jelas (misalnya: gratis untuk yang membutuhkan).', 'Body 1: alasan kuliah gratis (kesempatan setara, manfaat ekonomi negara) + contoh.', 'Body 2: alasan mahasiswa membayar (beban pajak, kampus butuh dana, mahasiswa lebih serius) + contoh.', 'Body 3 / bagian opini: posisi pribadi dengan alasan, misalnya beasiswa berbasis kebutuhan.', 'Kesimpulan: ringkas kedua sisi dan ulangi opini.'],
      why='Task 2 wajib membahas DUA pandangan dan memberi opini sendiri. Bobotnya dua kali Task 1, jadi alokasikan waktu 40 menit.'),
]

# ---------------------------------------------------------------- SPEAKING
units.append(unit('IE1-S', 'speaking', 'Speaking', E))
qs += [
    q('IE1-S1', 'speaking', 1, 'rekam_audio', 'Part 1 · Let\'s talk about your hometown and your studies.', unit='IE1-S', part=1, rubrik='speaking_v1',
      daftar_pertanyaan=['Where is your hometown?', 'What do you like most about it?', 'Do you work or are you a student?', 'What do you enjoy about your studies or work?'], waktu_bicara=240,
      why='Part 1 menilai kelancaran menjawab hal sehari-hari. Jawab 2-3 kalimat: jawaban langsung + alasan + contoh singkat.'),
    q('IE1-S2', 'speaking', 2, 'rekam_audio', 'Part 2 · Describe a skill you learned that you think is useful.', unit='IE1-S', part=2, rubrik='speaking_v1',
      daftar_pertanyaan=['what the skill is', 'when and how you learned it', 'how often you use it', 'and explain why you think it is useful'], waktu_persiapan=60, waktu_bicara=120,
      why='Kamu punya 1 menit persiapan lalu bicara 1-2 menit. Pakai keempat poin di kartu sebagai urutan cerita agar tidak kehabisan ide.'),
    q('IE1-S3', 'speaking', 3, 'rekam_audio', 'Part 3 · Let\'s discuss learning skills in general.', unit='IE1-S', part=3, rubrik='speaking_v1',
      daftar_pertanyaan=['Which skills do you think schools should teach that they don\'t teach now?', 'Is it better to learn a skill from a teacher or online?', 'Do you think older people find it harder to learn new skills? Why?'], waktu_bicara=300,
      why='Part 3 menguji kemampuan berdiskusi abstrak: beri pendapat, alasan, contoh, dan bandingkan dua sisi.'),
]
media['questions']['IE1-W1'] = {'image': 'ielts1-task1-chart.png'}

save('ielts-set1.json', {
    'tryout': {'code': 'IELTS-SET1', 'exam_type': E, 'title': 'IELTS Academic · Set 1 (Full Test)', 'slug': 'ielts-academic-set-1',
               'description': 'Simulasi lengkap IELTS Academic: Listening 40 soal, Reading 40 soal, Writing 2 task, Speaking 3 part. Pembahasan setiap soal dalam bahasa Indonesia.',
               'instructions': 'Kerjakan seperti ujian asli: siapkan headset, cari tempat tenang, dan jangan buka kamus.', 'ordering': 1},
    'sections': [
        {'skill': 'listening', 'duration_seconds': 30 * 60, 'transfer_seconds': 0, 'question_count': 40, 'questions_per_unit': 10, 'units': ['IE1-L1', 'IE1-L2', 'IE1-L3', 'IE1-L4'],
         'instructions': '4 part, masing-masing 10 soal. Baca soal sebelum audio diputar. Perhatikan batas kata.'},
        {'skill': 'reading', 'duration_seconds': 60 * 60, 'question_count': 40, 'questions_per_unit': 14, 'units': ['IE1-R1', 'IE1-R2', 'IE1-R3'],
         'instructions': '3 teks, 40 soal. Alokasikan sekitar 20 menit per teks.'},
        {'skill': 'writing', 'duration_seconds': 60 * 60, 'question_count': 2, 'units': ['IE1-W'], 'instructions': 'Task 1 minimal 150 kata (20 menit), Task 2 minimal 250 kata (40 menit).'},
        {'skill': 'speaking', 'duration_seconds': 14 * 60, 'question_count': 3, 'units': ['IE1-S'], 'instructions': 'Part 1 tanya jawab, Part 2 kartu topik, Part 3 diskusi.'},
    ],
    'units': units, 'questions': qs, 'media': media,
})
