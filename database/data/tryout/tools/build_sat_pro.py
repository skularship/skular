"""SAT Digital · Pro 1 (lebih sulit dari rata-rata ujian; original content by the Skular team).

Same structure as Set 1 (Medium). Pro = teks akademik padat, kosakata presisi, klaim yang dibatasi (hedged), data dengan
jebakan, aljabar lanjut, fungsi eksponensial, sistem, lingkaran, dan trigonometri. Paket Pro: requires_pro.
Run: python3 database/data/tryout/tools/build_sat_pro.py
"""
import math, os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sat_tiers import build, notes, WIC, SEC, TRANS, MAIN, LOGIC, SYNTH

# Math key checks (each one recomputes the key of the item it names).
from fractions import Fraction as F
assert 3 * (2 * 11 - 5) == 4 * 11 + 7                                  # M01 x = 11
assert round(0.88 ** 3, 3) == 0.681                                    # M05 about 68%
assert (6 - 3) ** 2 + 4 ** 2 == 25                                     # M06 (6, 4) on circle
assert F(3, 2) * 2 == 3                                                # M07 4^x = 2^(2x) = 2^3
assert 4 ** 2 - 4 * 1 * 4 == 0                                         # M08 k = 4
assert 2 * 6 == 3 * (6 - 2)                                            # M09 a = 6
assert math.isclose(1.25 * 0.8, 1.0)                                   # M10 100%
assert F(4, 2) == F(6, 3) and 4 * 6 / 2 != 20                          # M11 k = 6, inconsistent constants
assert math.isclose(14 * math.sin(math.radians(30)), 7)                # M12 BC = 7
assert (5 + 13) / 2 == 9                                               # M13 vertex x = 9
assert -2 * (4) == -8 and (-4) ** 2 == 16                              # M15 b = -8
assert (10 * 3 + 20 * 6) / 30 == 5                                     # M16 weighted mean
assert 7 * 2 - 3 * 4 == 2                                              # M17 x = 2
assert math.isclose(0.6 * 0.5, 0.3)                                    # M18 30%
assert math.isclose(1.5 ** 2 - 1, 1.25)                                # M19 125%
assert 4 * 3 ** 2 == 36 and 6 / 3 == 2                                 # M20 a = 3
assert math.isclose(1 - 0.2 - 0.35, 0.45)                              # M22
assert 3 * 7 + 1 == 22                                                 # M23 h^-1(22) = 7
assert math.isclose(60 / 360 * 2 * math.pi * 6, 2 * math.pi)           # M24 arc 2pi
assert 2 * 4 ** 2 - 3 * 4 - 20 == 0                                    # M25 x = 4
assert math.isclose(math.sqrt(50) + math.sqrt(18), 8 * math.sqrt(2))   # M26
assert 5 ** 2 - 4 * 2 * 3 == 1                                         # M27 two roots
assert round(250 * 1.04 ** 2, 2) == 270.40                             # M28
assert math.isqrt(13 ** 2 - 12 ** 2) == 5 and 12 * 5 / 2 == 30         # M29 area 30
assert (18 - 6) / (5 - 1) == 3 and 6 - 3 * 1 == 3                      # M30 intercept 3
assert F(1, 3) * 9 * 4 == 12                                           # M31 k = 12
assert 5 + 2 == 7 and abs(2 * 5 - 7) == 3 and abs(2 * 2 - 7) == 3       # M32 sum 7
assert F(2, 5) + F(1, 3) == F(11, 15)                                  # M33
assert 2 * (4 - 2) ** 2 - 8 == 0                                       # M34 a = 2
assert F(3, 8) * 8 == 3                                                # M35 sugar 3
assert [x for x in range(-5, 6) if x ** 3 - 4 * x == 0] == [-2, 0, 2]  # M36 three intercepts
assert 2 * 10 + 5 == 25                                                # M38
assert math.isclose(math.cos(math.radians(60)), 0.5) and 90 - 60 == 30 # M39 Q = 30
assert 12 * 5 / 2 == 30                                                # M40
assert round(27 ** (2 / 3)) == 9                                       # M41
assert (2 + 2 * 2 + 6) / 3 == 4                                        # M42 x = 2
assert 45 / 60 * 80 == 60                                              # M44

RW = [
    # ---- Module 1
    ("Although critics initially dismissed the architect's glass pavilion as a passing novelty, its influence proved ______: within a decade, its open floor plan had been adopted by firms across three continents.", WIC,
     ['ephemeral', 'enduring', 'negligible', 'conjectural'], 'B', 'Bukti setelah titik dua (diadopsi lintas benua selama satu dekade) menunjukkan pengaruh yang bertahan lama (enduring), kebalikan dari dugaan "passing novelty". Ephemeral = sesaat, justru dugaan kritikus.'),
    ("The new data ______ the long-held assumption that the comet originated in the Kuiper Belt; its unusual chemical composition points instead to the more distant Oort Cloud.", WIC,
     ['corroborated', 'undermined', 'popularized', 'anticipated'], 'B', '"Points instead to" berarti data baru melemahkan (undermined) asumsi lama. Corroborated (menguatkan) justru kebalikannya.'),
    ("Historian Lindiwe Mabuza's account of the trade negotiations is notably ______: she presents the competing claims of each delegation without signaling which she finds more persuasive.", WIC,
     ['partisan', 'evenhanded', 'cursory', 'sentimental'], 'B', 'Menyajikan klaim semua pihak tanpa memihak = evenhanded (adil/seimbang). Partisan = memihak.'),
    ("For decades, the monk seal population declined steadily, but conservationists remain ______ about its future, noting that recent pup counts have exceeded every projection.", WIC,
     ['sanguine', 'indifferent', 'despondent', 'incredulous'], 'A', 'Jumlah anak anjing laut melampaui proyeksi menjadi alasan untuk optimis (sanguine). "But" mempertentangkan tren lama dengan sikap sekarang. Despondent = putus asa.'),
    ("The economist cautioned that the correlation between coffee prices and rainfall, while striking, might be ______, arising from a third factor that influences both.", WIC,
     ['spurious', 'intrinsic', 'deliberate', 'exhaustive'], 'A', 'Korelasi yang muncul karena faktor ketiga disebut spurious (semu). Intrinsic (melekat) berlawanan dengan ide faktor luar.'),
    ("Rather than replacing the region's traditional irrigation channels, the engineers sought to ______ them, adding sensors that adjust water flow while leaving the centuries-old stonework intact.", WIC,
     ['supplant', 'augment', 'dismantle', 'replicate'], 'B', 'Menambah sensor tanpa membongkar batu lama = memperkuat/menambah (augment). Supplant = menggantikan, justru yang dihindari ("rather than replacing").'),
    ("Biologist Rachel Carson's 1962 book Silent Spring documented the harm that the pesticide DDT caused to birds and other wildlife. The book is often credited with launching the modern environmental movement in the United States. Yet some historians caution that grassroots activists had been organizing against pesticide spraying for years before the book appeared, and that Carson herself relied heavily on their reports.",
     'Which choice best describes the function of the third sentence in the overall structure of the text?',
     ['It qualifies the claim in the second sentence by noting earlier efforts that the book drew on.', 'It rejects the description of Carson\'s findings in the first sentence.', 'It offers an example that illustrates the claim in the second sentence.', 'It summarizes the effects of DDT described in the first sentence.'], 'A',
     'Kalimat ketiga tidak membantah, tetapi membatasi (qualify) klaim "launching the movement" dengan menunjukkan gerakan akar rumput yang lebih dulu ada dan menjadi sumber Carson.'),
    ("Text 1\nMany linguists hold that children acquire grammar mainly by detecting statistical patterns in the speech around them; given enough exposure, the argument goes, no special innate knowledge is needed.\n\nText 2\nLinguist Mariam Odeh grants that statistical learning plays a role, but she points to children who create consistent grammatical rules that do not appear in the speech they hear. Such innovations, she argues, are difficult to explain by pattern detection alone.",
     "Based on the texts, how would Odeh most likely respond to the linguists' view in Text 1?",
     ['She would argue that it cannot fully account for some evidence about how children use grammar.', 'She would argue that children are not exposed to enough speech to learn any patterns.', 'She would agree with it and add that innate knowledge is unnecessary.', 'She would claim that statistical learning plays no role in language acquisition.'], 'A',
     'Odeh "grants" peran statistik (jadi bukan menolak total), tetapi menunjukkan bukti (aturan baru ciptaan anak) yang sulit dijelaskan oleh pola saja.'),
    ("In the Arctic archipelago of Svalbard, reindeer have shrunk in body size over the past four decades. Researchers link the change to warmer winters, which bring more rain. The rain freezes on the ground into thick ice that locks away the lichens the reindeer eat, so more animals go hungry during pregnancy and give birth to smaller calves. Paradoxically, warmer summers have also increased the number of reindeer, because more plants grow.", MAIN,
     ['Climate change has affected Svalbard reindeer in complex ways, reducing their size while increasing their numbers.', 'Svalbard reindeer have become larger because warmer summers provide more food.', 'Rain in Svalbard has eliminated the lichens that reindeer depend on.', 'Researchers disagree about why Svalbard reindeer have become smaller.'], 'A',
     'Teks menyampaikan dua efek yang tampak bertentangan ("paradoxically"): ukuran tubuh mengecil, jumlah populasi bertambah.'),
    ("Some researchers have proposed that the ancient city of Cahokia, near present-day St. Louis, declined because its residents deforested the surrounding hills, causing floods. However, a recent analysis of soil layers found no evidence of the flood deposits that such deforestation would have produced during the period of decline. This finding suggests that ______", LOGIC,
     ['the deforestation-flooding explanation may not account for Cahokia\'s decline.', "Cahokia's residents never cut down any trees.", 'floods were the main cause of Cahokia\'s decline.', 'soil analysis cannot reveal anything about past floods.'], 'A',
     'Tidak ada endapan banjir yang seharusnya muncul bila teori itu benar, jadi teori itu mungkin tidak menjelaskan kemunduran. "Never cut down any trees" terlalu jauh; data hanya membahas banjir.'),
    ("In the 1860s, economist William Stanley Jevons observed that as steam engines became more efficient at using coal, Britain's total coal consumption rose rather than fell. Cheaper, more efficient engines made coal-powered production profitable for many more industries. Some energy researchers argue that a similar effect could occur with today's energy-efficient lighting: if lighting becomes cheaper to run, ______", LOGIC,
     ['people may use more of it, offsetting some of the expected savings.', 'total energy use will certainly fall by the full amount of the efficiency gain.', 'people will stop buying new lights altogether.', 'coal will again become the main source of energy.'], 'A',
     'Analogi Jevons: efisiensi membuat pemakaian naik. Jadi lampu hemat bisa dipakai lebih banyak dan mengurangi penghematan. "Certainly" dan "full amount" bertentangan dengan logika teks.'),
    ("A team of ecologists tracked pollinator visits to sunflowers in plots with and without nearby wildflower strips. Mean visits per flower per hour: plots with strips, 7.4; plots without strips, 4.1. However, the plots with strips were also, on average, 300 meters closer to a forest edge, where many bees nest.",
     'Which statement is best supported by the information above?',
     ['The difference in visits may be partly due to distance from the forest edge rather than the wildflower strips alone.', 'Wildflower strips nearly doubled pollinator visits, regardless of other factors.', 'Bees do not nest near forest edges.', 'Sunflowers without wildflower strips received no pollinator visits.'], 'A',
     'Ada variabel pengganggu (jarak ke hutan) yang ikut berbeda antar petak, jadi pengaruh strip bunga tidak bisa dipisahkan sepenuhnya. Pilihan B mengabaikan "However".'),
    ("The following text is from Willa Cather's 1913 novel O Pioneers! Alexandra, a young woman, looks out over the prairie land her family farms.\n\nFor the first time, perhaps, since that land emerged from the waters of geologic ages, a human face was set toward it with love and yearning. It seemed beautiful to her, rich and strong and glorious.",
     'Which choice best describes the shift in Alexandra\'s relationship to the land that the text suggests?',
     ['She begins to regard the land with deep affection and hope.', 'She decides to leave the land and move to the city.', 'She becomes fearful of the land\'s power.', 'She grows indifferent to the land after years of farming.'], 'A',
     '"Set toward it with love and yearning" dan "beautiful... rich and strong and glorious" menunjukkan kasih sayang dan harapan.'),
    ("A student is writing about a study on sleep and memory. Participants learned a list of word pairs, then either slept for eight hours or stayed awake for eight hours before being tested. The table shows the mean percentage of word pairs recalled.\n\nGroup | Recalled, tested immediately | Recalled after 8 hours\nSleep | 82% | 79%\nAwake | 83% | 61%",
     'Which choice most effectively uses data from the table to support the claim that sleep helps protect newly learned information?',
     ['Both groups recalled about the same percentage at first, but after eight hours the sleep group recalled 79% while the awake group recalled only 61%.', 'The awake group recalled 83% of word pairs when tested immediately.', 'The sleep group recalled 82% of word pairs when tested immediately.', 'Both groups recalled more than 60% of the word pairs after eight hours.'], 'A',
     'Klaim "melindungi" butuh perbandingan: titik awal setara (82 vs 83) lalu penurunan berbeda (79 vs 61). Pilihan lain hanya satu angka.'),
    ("Researchers hypothesize that urban songbirds sing at higher pitches than rural songbirds of the same species because low-pitched songs are masked by traffic noise.",
     "Which finding, if true, would most directly support the researchers' hypothesis?",
     ['When traffic noise in a city was temporarily reduced, urban songbirds lowered the pitch of their songs.', 'Urban songbirds have longer wings than rural songbirds.', 'Rural songbirds sing more often in the morning than in the evening.', 'Some urban songbirds eat food left by people.'], 'A',
     'Bukti terkuat adalah intervensi: bising turun lalu nada turun. Ini menghubungkan bising langsung dengan nada.'),
    ("Physicist Chien-Shiung Wu's 1956 experiment showed that a fundamental law then believed to be universal, the conservation of parity, does not hold for certain nuclear processes. Two colleagues who had proposed the idea received the Nobel Prize the following year, while Wu, who designed and carried out the experiment that confirmed it, did not.",
     'According to the text, what was Wu\'s role in the discovery?',
     ['She designed and conducted the experiment that confirmed the idea.', 'She first proposed that parity might not be conserved.', 'She received the Nobel Prize for the discovery.', 'She argued that parity is conserved in all processes.'], 'A',
     'Teks menyebut Wu "designed and carried out the experiment that confirmed it". Yang mengusulkan ide dan menerima Nobel adalah dua koleganya.'),
    ("The grant committee, after weeks of deliberation and several rounds of interviews with the finalists, ______ its decision on Friday.", SEC,
     ['announce', 'announced', 'announcing', 'having announced'], 'B', 'Subjek "the grant committee" (tunggal) butuh predikat finite. Abaikan sisipan di antara koma. "Announcing"/"having announced" tidak bisa menjadi predikat.'),
    ("Among the artifacts recovered from the shipwreck ______ a bronze astrolabe, a navigational instrument used to measure the angle of stars above the horizon.", SEC,
     ['was', 'were', 'have been', 'are'], 'A', 'Kalimat terbalik: subjek sebenarnya "a bronze astrolabe" (tunggal) setelah kata kerja, jadi "was". "Artifacts" ada di frasa preposisi.'),
    ("The novelist drafted each chapter by hand, a practice she believed slowed her thinking in productive ______ only after a full draft was complete did she begin typing.", SEC,
     ['ways,', 'ways;', 'ways', 'ways, and,'], 'B', 'Dua klausa lengkap tanpa konjungsi dipisah titik koma. Koma saja = comma splice.'),
    ("Developed in the 1940s, ______", SEC,
     ['many hospitals still use the iron lung as a backup ventilator.', 'the iron lung is still used by some hospitals as a backup ventilator.', 'some hospitals still use the iron lung as a backup ventilator.', 'using the iron lung as a backup ventilator is still common in some hospitals.'], 'B',
     'Yang dikembangkan tahun 1940-an adalah iron lung, jadi "the iron lung" harus langsung setelah modifier.'),
    ("Each of the three proposals submitted to the city council ______ a different approach to reducing traffic congestion.", SEC,
     ['take', 'takes', 'are taking', 'have taken'], 'B', 'Subjeknya "each" (tunggal), bukan "proposals" atau "council". Jadi "takes".'),
    ("The coral species Acropora palmata, once ______ across the Caribbean, has declined by more than 80 percent since the 1980s.", SEC,
     ['abundant', 'abundantly', 'abundance', 'more abundantly'], 'A', 'Butuh kata sifat yang menerangkan "Acropora palmata" (seperti "once [was] abundant"), bukan adverb.'),
    ("The team's measurements, which were taken at dawn, at noon, and at ______ all showed the same pattern.", SEC,
     ['dusk;', 'dusk,', 'dusk', 'dusk:'], 'B', 'Klausa sisipan dibuka koma setelah "measurements", jadi harus ditutup koma juga sebelum "all showed".'),
    ("Wind turbines produce no emissions while operating. ______ manufacturing their steel towers and fiberglass blades does require substantial energy, much of it from fossil fuels.", TRANS,
     ['Admittedly,', 'Consequently,', 'Likewise,', 'In other words,'], 'A', '"Admittedly" mengakui sisi lemah dari klaim sebelumnya tanpa membatalkannya. Ini nuansa yang tepat.'),
    ("Early telescopes were limited by distortion from Earth's atmosphere. ______ astronomers began placing instruments on high mountains, where the air is thinner and steadier.", TRANS,
     ['To address this problem,', 'Nevertheless,', 'By contrast,', 'For example,'], 'A', 'Kalimat kedua adalah solusi atas masalah di kalimat pertama.'),
    ("The first sample showed high levels of lead. ______ the second sample, taken from the same pipe a week later, showed almost none, suggesting the first reading may have been contaminated.", TRANS,
     ['Strikingly,', 'Similarly,', 'Therefore,', 'In addition,'], 'A', 'Hasil kedua berlawanan secara mencolok dengan hasil pertama. Similarly/In addition salah arah, Therefore salah logika.'),
    (notes('emphasize a difference between the two studies. ', 'A 2015 study tracked 2,000 adults for five years and found that daily walking was associated with lower blood pressure.', 'A 2019 study randomly assigned 400 adults to either a walking program or no program for one year.', 'The 2019 study also found lower blood pressure in the walking group.', 'Only a randomized study can show that walking causes the change.'),
     SYNTH, ['While both studies linked walking to lower blood pressure, only the 2019 study, which randomly assigned participants, could show that walking caused the change.', 'Both studies found that walking was associated with lower blood pressure.', 'The 2015 study tracked 2,000 adults, and the 2019 study had 400 adults.', 'The 2019 study lasted one year and found lower blood pressure in the walking group.'], 'A',
     'Tujuannya menekankan perbedaan yang bermakna: desain acak vs pengamatan, dan dampaknya pada klaim sebab-akibat. Pilihan C memang perbedaan, tetapi tidak menjelaskan maknanya.'),
    # ---- Module 2 (lebih sulit)
    ("The senator's speech was less a policy proposal than a ______ of her party's values: it listed principles at length but offered few specific measures.", WIC,
     ['reaffirmation', 'repudiation', 'quantification', 'parody'], 'A', 'Mengulang prinsip panjang tanpa langkah konkret = menegaskan ulang nilai (reaffirmation). Repudiation = penolakan.'),
    ("Though the mathematician's proof was elegant, reviewers found it ______: several key steps were asserted rather than demonstrated, leaving gaps that others had to fill.", WIC,
     ['rigorous', 'incomplete', 'derivative', 'redundant'], 'B', 'Langkah yang hanya ditegaskan tanpa dibuktikan menyisakan celah = belum lengkap (incomplete). Rigorous justru kebalikannya.'),
    ("The archive's letters ______ the popular image of the inventor as a solitary genius, revealing that he depended on a large team of assistants whose contributions he rarely acknowledged.", WIC,
     ['complicate', 'confirm', 'predate', 'commemorate'], 'A', 'Surat-surat menunjukkan sisi lain yang tidak sesuai citra populer, sehingga mempersulit/mengoreksi (complicate) citra itu.'),
    ("Because tardigrades can survive extreme dehydration by entering a state of suspended animation, biologists describe them as remarkably ______.", WIC,
     ['resilient', 'fragile', 'gregarious', 'nocturnal'], 'A', 'Bertahan dari dehidrasi ekstrem = sangat tangguh (resilient).'),
    ("The committee's report was deliberately ______, avoiding firm conclusions so that no member would feel obliged to withdraw support.", WIC,
     ['equivocal', 'emphatic', 'meticulous', 'inflammatory'], 'A', 'Sengaja menghindari kesimpulan tegas = equivocal (ambigu). Emphatic = tegas, kebalikannya.'),
    ("Far from being a minor footnote, the discovery of the second manuscript proved ______ to the debate, forcing scholars to revise the accepted date of the poem's composition by nearly a century.", WIC,
     ['pivotal', 'tangential', 'superfluous', 'premature'], 'A', '"Far from being a minor footnote" dan memaksa revisi besar menunjukkan peran yang sangat menentukan (pivotal). Tangential = tidak berkaitan langsung.'),
    ("The following text is adapted from Zora Neale Hurston's 1937 novel Their Eyes Were Watching God.\n\nShips at a distance have every man's wish on board. For some they come in with the tide. For others they sail forever on the horizon, never out of sight, never landing until the Watcher turns his eyes away in resignation, his dreams mocked to death by Time.",
     'Which choice best states the main purpose of the text?',
     ['To use an extended image to reflect on how hopes are fulfilled for some people but not for others', 'To describe the daily work of sailors on distant ships', 'To argue that people should stop hoping for things they cannot have', 'To explain why ships rarely reach the shore'], 'A',
     'Kapal adalah metafora harapan: ada yang tiba, ada yang terus di cakrawala. Teks merenungkan, bukan menasihati (pilihan C terlalu jauh).'),
    ("Text 1\nArchaeologist Teodor Ilic argues that the large stone circles found across the plateau were built as astronomical calendars, since several stones align with the sunrise on the summer solstice.\n\nText 2\nArchaeologist Hana Sato notes that with dozens of stones in each circle, some alignment with the solstice sunrise would be expected by chance alone. She argues that the circles' purpose cannot be inferred from a few alignments unless researchers first show that they occur more often than random placement would predict.",
     "Based on the texts, how would Sato most likely evaluate Ilic's argument?",
     ['As insufficiently supported, because the alignments he cites might be coincidental', 'As convincing, because solstice alignments prove an astronomical purpose', 'As irrelevant, because the stone circles were never aligned with anything', 'As incorrect, because the circles were clearly used for ceremonies'], 'A',
     'Sato tidak bilang Ilic pasti salah, tetapi buktinya belum cukup karena kesejajaran bisa kebetulan.'),
    ("Psychologists studying decision-making have found that people often value an item more highly once they own it, a tendency known as the endowment effect. In one classic experiment, participants given a mug demanded about twice as much money to sell it as other participants were willing to pay to buy the same mug. Some researchers now argue, however, that the effect shrinks considerably when people trade goods frequently, as experienced traders at sports-card shows did in a later study.", MAIN,
     ['People tend to overvalue what they own, though this tendency may weaken with trading experience.', 'Experienced traders always value items more than beginners do.', 'Mugs are valued more highly than sports cards.', 'The endowment effect has been disproven by later studies.'], 'A',
     'Gagasan utama punya dua bagian: efek kepemilikan ada, tetapi bisa melemah dengan pengalaman. "Disproven" terlalu kuat.'),
    ("Many deep-sea fish produce light through bioluminescence. Some researchers have proposed that the lights serve mainly to attract prey. But in several species, only males produce light, and they do so mostly during the breeding season. These observations suggest that, at least in those species, bioluminescence ______", LOGIC,
     ['may play a role in attracting mates.', 'is used only to escape predators.', 'has no function at all.', 'is equally common in males and females.'], 'A',
     'Hanya jantan, hanya musim kawin: pola yang mengarah ke fungsi menarik pasangan. "May" dan "at least in those species" menjaga kesimpulan tetap terbatas.'),
    ("A city introduced a congestion charge for driving downtown during weekday rush hours. In the following year, downtown traffic during those hours fell by 18 percent. Traffic on weekends, when there was no charge, stayed about the same. A transportation analyst concludes that ______", LOGIC,
     ['the charge likely contributed to the decrease in weekday rush-hour traffic.', 'the charge reduced traffic at all times of the week.', 'weekend drivers began paying the charge voluntarily.', 'the charge had no effect on traffic.'], 'A',
     'Weekend (tanpa tarif) berfungsi sebagai pembanding yang tidak berubah, jadi penurunan di jam sibuk kemungkinan karena tarif. Pilihan B bertentangan dengan data weekend.'),
    ("An environmental scientist measured microplastic particles per liter of water at four sites along a river.\n\nSite (upstream to downstream) | Particles per liter\nSite 1 (forest) | 2\nSite 2 (farmland) | 5\nSite 3 (city center) | 31\nSite 4 (below wastewater plant) | 46\n\nThe scientist claims that urban activity contributes substantially to microplastic pollution in the river.",
     "Which choice most effectively uses data from the table to support the scientist's claim?",
     ['Particle levels rose from 5 per liter at the farmland site to 31 per liter at the city center site.', 'The forest site had 2 particles per liter.', 'The site below the wastewater plant had the most particles per liter.', 'The farmland site had more particles per liter than the forest site.'], 'A',
     'Bukti untuk "aktivitas kota" adalah lonjakan saat sungai masuk kota (5 ke 31). Pilihan C tidak memisahkan peran kota dari instalasi limbah.'),
    ("Researchers propose that a certain species of ant chooses nest sites by sending scouts that assess each site, then recruiting others to the best site found.",
     "Which finding, if true, would most strongly support the researchers' proposal?",
     ['When colonies were offered two sites, scouts visited both, and the number of ants recruited to the better site increased until the colony moved there.', 'The ants are most active during warm weather.', 'Some ant colonies contain more than one queen.', 'Ant nests are often found under rocks.'], 'A',
     'Temuan ini menunjukkan kedua tahap proposal: pengintai menilai beberapa lokasi, lalu rekrutmen menuju lokasi terbaik.'),
    ("In a novel, a character, Mr. Okafor, is portrayed as outwardly confident but privately uncertain.",
     "Which quotation from the novel most effectively illustrates this portrayal?",
     ['"He told the board, in his steadiest voice, that the merger could not fail; that night he rewrote his resignation letter three times."', '"Mr. Okafor had worked at the firm for twenty years."', '"He was known for wearing bright ties to every meeting."', '"His colleagues often asked him for advice."'], 'A',
     'Kutipan pertama memuat dua sisi sekaligus: yakin di depan dewan, ragu diam-diam (menulis ulang surat pengunduran diri).'),
    ("Neither the original blueprints nor the later survey ______ the tunnel that workers discovered beneath the station.", SEC,
     ['show', 'shows', 'showing', 'have shown'], 'B', 'Pada "neither... nor", kata kerja mengikuti subjek terdekat: "the later survey" (tunggal) → shows.'),
    ("The data, which researchers collected from more than forty weather stations, ______ that the region's growing season has lengthened by nearly two weeks.", SEC,
     ['indicates', 'indicate', 'indicating', 'to indicate'], 'B', 'Di SAT, "data" diperlakukan jamak (data → indicate). Juga butuh predikat finite, jadi bukan "indicating".'),
    ("Marine biologist Sylvia Earle, who has led more than 100 ocean ______ spent more than 7,000 hours underwater.", SEC,
     ['expeditions, has', 'expeditions has', 'expeditions; has', 'expeditions, having'], 'A', 'Klausa sisipan "who has led..." ditutup koma, lalu predikat utama "has spent".'),
    ("The museum's collection includes works by artists from three ______ Mexico, Peru, and Argentina.", SEC,
     ['countries:', 'countries;', 'countries,', 'countries, which are:'], 'A', 'Titik dua setelah klausa lengkap untuk memperkenalkan daftar. "which are:" memisahkan kata kerja dari pelengkapnya.'),
    ("By the time the rescue team reached the summit, the storm ______ for nearly six hours.", SEC,
     ['raged', 'had been raging', 'has been raging', 'will rage'], 'B', 'Aksi yang berlangsung sebelum titik waktu lampau lain ("by the time... reached") memakai past perfect continuous.'),
    ("Unlike the other candidates' proposals, ______ included a detailed plan for funding.", SEC,
     ["Ramirez's proposal", 'Ramirez', 'Ramirez, who', 'that of Ramirez, it'], 'A', 'Perbandingan harus setara: proposal dengan proposal. "Ramirez" (orang) tidak sebanding dengan "proposals".'),
    ("The researchers examined not only the chemical composition of the meteorite ______ its magnetic properties.", SEC,
     ['but also', 'and also', 'as well', 'but'], 'A', 'Pasangan korelatif yang benar: "not only... but also".'),
    ("The documentary, praised for its striking footage of deep-sea creatures, ______ several awards at international film festivals last year.", SEC,
     ['winning', 'won', 'having won', 'to win'], 'B', 'Subjek "the documentary" butuh predikat finite. Sisipan "praised for..." bukan predikat, jadi "won".'),
    ("The bridge's original design called for steel cables. ______ engineers later chose a lighter synthetic fiber that resists corrosion better.", TRANS,
     ['Ultimately, however,', 'For instance,', 'Accordingly,', 'Similarly,'], 'A', 'Ada pergeseran dari rencana awal ke keputusan akhir yang berbeda: "ultimately, however".'),
    ("The new vaccine produced a strong immune response in laboratory mice. ______ researchers caution that results in mice often fail to carry over to humans.", TRANS,
     ['Even so,', 'Thus,', 'For example,', 'Specifically,'], 'A', '"Even so" menandai kehati-hatian meski hasilnya positif.'),
    ("Honeybee colonies regulate hive temperature with remarkable precision. When the hive overheats, workers fan their wings to circulate air. ______ when it is too cold, they cluster together and shiver their flight muscles to generate heat.", TRANS,
     ['Conversely,', 'As a result,', 'In summary,', 'For this reason,'], 'A', 'Situasi kebalikan (terlalu dingin vs terlalu panas) dengan respons yang berlawanan: conversely.'),
    (notes('present the study\'s finding to an audience unfamiliar with the research, while acknowledging a limitation. ', 'In a 2022 study, researchers gave 120 high school students a short daily lesson on how memory works.', 'After eight weeks, these students scored, on average, 9 points higher on science tests than students who did not receive the lessons.', 'All of the students attended the same school.', 'The researchers noted that the results may not apply to schools with different teaching styles.'),
     SYNTH, ['A 2022 study found that students who received short daily lessons on how memory works improved their science scores by an average of 9 points, though the results, drawn from a single school, may not apply everywhere.', 'In a 2022 study, 120 students who all attended the same school received short daily lessons for eight weeks.', 'Students who received the lessons scored 9 points higher on science tests.', 'The researchers noted that the results may not apply to schools with different teaching styles.'], 'A',
     'Tujuannya dua: menyampaikan temuan untuk pembaca awam DAN mengakui keterbatasan. Hanya pilihan A yang memuat keduanya.'),
    (notes('contrast the two materials\' environmental impacts. ', 'Producing one metric ton of conventional cement releases about 900 kilograms of carbon dioxide.', 'A new cement made with volcanic ash releases about 450 kilograms of carbon dioxide per metric ton.', 'The volcanic-ash cement takes longer to harden.', 'Builders have used volcanic ash in concrete since Roman times.'),
     SYNTH, ['Volcanic-ash cement releases about 450 kilograms of carbon dioxide per metric ton, roughly half the 900 kilograms released by conventional cement.', 'Volcanic-ash cement takes longer to harden than conventional cement.', 'Builders have used volcanic ash in concrete since Roman times.', 'Producing conventional cement releases about 900 kilograms of carbon dioxide per metric ton.'], 'A',
     'Kontras dampak lingkungan butuh kedua angka emisi. Waktu mengeras adalah perbedaan, tetapi bukan dampak lingkungan.'),
]

MATH = [
    ('If 3(2x − 5) = 4x + 7, what is the value of x?', ['6', '11', '22', '1'], 'B', None, '6x − 15 = 4x + 7 → 2x = 22 → x = 11.'),
    ('The function f is defined by f(x) = −2(x − 3)² + 13. What is the maximum value of f(x)?', None, '13', ['13.0'], 'Bentuk verteks a(x − h)² + k dengan a < 0: nilai maksimum = k = 13, tercapai saat x = 3.'),
    ('Which expression is equivalent to (x² − 9)/(x + 3), for x ≠ −3?', ['x + 3', 'x − 3', 'x − 9', 'x² − 3'], 'B', None, 'x² − 9 = (x − 3)(x + 3). Coret (x + 3), sisa x − 3.'),
    ('A line in the xy-plane passes through (−2, 7) and (4, −5). What is the slope of the line?', ['2', '−2', '−1/2', '1/2'], 'B', None, '(−5 − 7) ÷ (4 − (−2)) = −12 ÷ 6 = −2.'),
    ('The value of a car decreases by 12% each year. Approximately what percent of its original value remains after 3 years?', ['64%', '68%', '72%', '88%'], 'B', None, 'Sisa tiap tahun 0,88. 0,88³ ≈ 0,681 ≈ 68%. Jebakan: 100 − 3 × 12 = 64%.'),
    ('In the xy-plane, a circle has equation (x − 3)² + y² = 25. Which point lies on the circle?', ['(3, 0)', '(6, 4)', '(8, 1)', '(0, 5)'], 'B', None, '(6 − 3)² + 4² = 9 + 16 = 25. Titik (3, 0) adalah pusat, bukan pada lingkaran.'),
    ('If 4^(x) = 8, what is the value of x?', ['1/2', '3/2', '2', '3'], 'B', None, '4^x = 2^(2x) dan 8 = 2³. Jadi 2x = 3, x = 3/2.'),
    ('For what positive value of k does the equation x² + kx + 4 = 0 have exactly one real solution?', None, '4', ['4.0'], 'Satu solusi bila diskriminan 0: k² − 16 = 0 → k = 4 (positif).'),
    ('If (2a)/(a − 2) = 3, what is the value of a?', ['3', '6', '−6', '2'], 'B', None, '2a = 3(a − 2) = 3a − 6 → a = 6.'),
    ('A price is increased by 25% and then the new price is decreased by 20%. The final price is what percent of the original price?', ['95%', '100%', '105%', '80%'], 'B', None, '1,25 × 0,8 = 1,00. Harga akhir sama dengan harga awal.'),
    ('The system 2x + 3y = 12 and 4x + ky = 20 has no solution. What is the value of k?', None, '6', ['6.0'], 'Tidak ada solusi bila garis sejajar: rasio koefisien x dan y sama tetapi konstanta beda. 4/2 = k/3 → k = 6, dan 20 ≠ 24.'),
    ('In right triangle ABC, angle C is 90° and angle A is 30°. If the hypotenuse AB = 14, what is the length of BC?', ['7√3', '7', '14√3', '28'], 'B', None, 'BC berhadapan dengan sudut 30°, panjangnya separuh hipotenusa: 7. (Segitiga 30-60-90.)'),
    ('The graph of y = (x − 5)(x − 13) is a parabola. What is the x-coordinate of its vertex?', None, '9', ['9.0'], 'Verteks berada di tengah kedua akar: (5 + 13) ÷ 2 = 9.'),
    ('A population of bacteria doubles every 3 hours. If the population starts at 500, which expression gives the population after t hours?', ['500 · 2^(3t)', '500 · 2^(t/3)', '500 · 3^(t/2)', '500 + 2^(t/3)'], 'B', None, 'Berlipat dua setiap 3 jam → jumlah penggandaan t/3. Jadi 500 · 2^(t/3).'),
    ('If x² + bx + 16 = (x − 4)² for all values of x, what is the value of b?', None, '-8', ['−8', '-8.0'], '(x − 4)² = x² − 8x + 16, jadi b = −8.'),
    ('In a class, 10 students had a mean score of 3 on a quiz and 20 students had a mean score of 6. What is the mean score of all 30 students?', ['4.5', '5', '5.5', '6'], 'B', None, 'Rata-rata berbobot: (10 × 3 + 20 × 6) ÷ 30 = 150 ÷ 30 = 5. Jebakan: (3 + 6) ÷ 2 = 4,5.'),
    ('Which ordered pair (x, y) satisfies both 7x − 3y = 2 and y = 4?', ['(1, 4)', '(2, 4)', '(14/7, 3)', '(0, 4)'], 'B', None, '7x − 12 = 2 → 7x = 14 → x = 2.'),
    ('In a survey, 60% of respondents own a bicycle, and 50% of the bicycle owners ride to work. What percent of all respondents ride a bicycle to work?', ['50%', '30%', '10%', '110%'], 'B', None, '0,6 × 0,5 = 0,3 = 30%. Persen dari persen dikalikan, bukan dikurang atau dijumlah.'),
    ('Each side of a square is increased by 50%. By what percent does the area of the square increase?', ['50%', '125%', '100%', '225%'], 'B', None, 'Faktor luas 1,5² = 2,25. Kenaikan 2,25 − 1 = 125%. Jebakan 225% adalah luas baru, bukan kenaikannya.'),
    ('The function g is defined by g(x) = 4x². If g(a) = 36 and a > 0, what is the value of 6/a?', None, '2', ['2.0'], '4a² = 36 → a² = 9 → a = 3. 6 ÷ 3 = 2.'),
    ('Which of the following is equivalent to (3x²y)(−2xy³)?', ['−6x³y⁴', '−6x²y³', '6x³y⁴', 'x³y⁴'], 'A', None, 'Kalikan koefisien (3 × −2 = −6), jumlahkan pangkat: x^(2+1) y^(1+3) = x³y⁴.'),
    ('In a jar, the probability of drawing a red marble is 0.2 and the probability of drawing a blue marble is 0.35. The rest of the marbles are green. What is the probability of drawing a green marble?', None, '0.45', ['.45', '9/20', '45%'], '1 − 0,2 − 0,35 = 0,45.'),
    # ---- Module 2
    ('The function h is defined by h(x) = 3x + 1. If h⁻¹ is the inverse of h, what is the value of h⁻¹(22)?', ['67', '7', '23/3', '21'], 'B', None, 'Cari x dengan 3x + 1 = 22 → x = 7.'),
    ('A circle has a radius of 6. What is the length of an arc that subtends a central angle of 60°?', ['π', '2π', '6π', '12π'], 'B', None, 'Panjang busur = (60/360) × 2π(6) = (1/6) × 12π = 2π.'),
    ('What positive value of x satisfies 2x² − 3x − 20 = 0?', None, '4', ['4.0'], '(2x + 5)(x − 4) = 0 → x = −5/2 atau x = 4. Yang positif: 4.'),
    ('Which expression is equivalent to √(50) + √(18)?', ['√68', '8√2', '15√2', '4√17'], 'B', None, '√50 = 5√2, √18 = 3√2. Jumlah 8√2. Jebakan: √68 (akar tidak bisa dijumlahkan langsung).'),
    ('How many distinct real solutions does the equation 2x² + 5x + 3 = 0 have?', ['0', '1', '2', 'Infinitely many'], 'C', None, 'Diskriminan 5² − 4(2)(3) = 25 − 24 = 1 > 0, jadi dua solusi real berbeda.'),
    ('An investment of $250 earns 4% interest compounded annually. What is the value of the investment, in dollars, after 2 years?', ['270.00', '270.40', '260.00', '280.80'], 'B', None, '250 × 1,04² = 250 × 1,0816 = 270,40. Jebakan 270 adalah bunga sederhana.'),
    ('A right triangle has a hypotenuse of length 13 and one leg of length 12. What is the area of the triangle?', None, '30', ['30.0'], 'Kaki lain √(169 − 144) = 5. Luas = ½ × 12 × 5 = 30.'),
    ('A line passes through (1, 6) and (5, 18). What is the y-intercept of the line?', ['6', '3', '1', '−3'], 'B', None, 'Slope (18 − 6) ÷ (5 − 1) = 3. y = 3x + b, 6 = 3 + b → b = 3.'),
    ('A cone has a radius of 3 and a height of 4. Its volume is kπ. What is the value of k?', None, '12', ['12.0'], 'V = (1/3)πr²h = (1/3)π(9)(4) = 12π.'),
    ('If |2x − 7| = 3, what is the sum of all possible values of x?', ['5', '7', '2', '10'], 'B', None, '2x − 7 = 3 → x = 5, atau 2x − 7 = −3 → x = 2. Jumlah 7.'),
    ('What is the value of 2/5 + 1/3?', ['3/8', '11/15', '3/15', '2/15'], 'B', None, 'Samakan penyebut 15: 6/15 + 5/15 = 11/15.'),
    ('The equation y = a(x − 2)² − 8 represents a parabola that passes through the point (4, 0). What is the value of a?', None, '2', ['2.0'], '0 = a(2)² − 8 → 4a = 8 → a = 2.'),
    ('A recipe calls for flour and sugar in the ratio 5 : 3. If 8 cups of the two ingredients are used in total, how many cups of sugar are used?', ['3', '4.8', '5', '2.4'], 'A', None, 'Total bagian 8, sugar 3/8 × 8 = 3.'),
    ('For the function f(x) = x³ − 4x, how many x-intercepts does the graph of f have?', ['1', '2', '3', '4'], 'C', None, 'x³ − 4x = x(x − 2)(x + 2). Tiga akar: −2, 0, 2.'),
    ('A data set has a mean of 10 and a standard deviation of 8. Each value in the data set is increased by 6. What is the standard deviation of the new data set?', None, '8', ['8.0'], 'Menambah konstanta menggeser data tanpa mengubah sebaran. Standar deviasi tetap 8. (Rata-rata menjadi 16.)'),
    ('If 3a − 2b = 10, what is the value of 6a − 4b + 5?', ['15', '25', '20', '30'], 'B', None, '6a − 4b = 2(3a − 2b) = 20. Ditambah 5 = 25. Tidak perlu mencari a dan b.'),
    ('In right triangle PQR, angle R is 90°. If cos P = 0.5, what is the measure of angle Q, in degrees?', ['60', '30', '45', '90'], 'B', None, 'cos P = 0,5 → P = 60°. Q = 90 − 60 = 30°.'),
    ('A rhombus has diagonals of lengths 12 and 5. What is the area of the rhombus?', None, '30', ['30.0'], 'Luas belah ketupat = (d₁ × d₂) ÷ 2 = (12 × 5) ÷ 2 = 30.'),
    ('What is the value of 27^(2/3)?', ['18', '9', '6', '3'], 'B', None, '27^(1/3) = 3, lalu 3² = 9.'),
    ('The mean of x, 2x, and 6 is 4. What is the value of x?', None, '2', ['2.0'], '(x + 2x + 6) ÷ 3 = 4 → 3x + 6 = 12 → x = 2.'),
    ('Which of the following functions has a graph that decreases as x increases for all real x?', ['f(x) = 2^x', 'f(x) = (0.5)^x', 'f(x) = x²', 'f(x) = 3x'], 'B', None, 'Eksponensial dengan basis antara 0 dan 1 selalu turun. x² turun lalu naik.'),
    ('A train travels at a constant speed of 80 kilometers per hour. How many kilometers does it travel in 45 minutes?', ['50', '60', '64', '75'], 'B', None, '45 menit = 0,75 jam. 80 × 0,75 = 60 km.'),
]

SPEC = {
    'file': 'sat-pro1.json', 'code': 'SAT-PRO1', 'prefix': 'SAP', 'salt': 1, 'difficulty': 'pro', 'ordering': 32, 'requires_pro': True,
    'slug': 'sat-digital-pro-1', 'title': 'SAT Digital · Pro 1',
    'description': 'SAT digital level Pro: teks akademik padat, data dengan jebakan, aljabar lanjut, eksponensial, lingkaran, dan trigonometri. Buat yang ngejar skor 1400+.',
    'rw': RW, 'math': MATH,
}

if __name__ == '__main__':
    build(SPEC)
