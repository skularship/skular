"""SAT (digital) Set 1, linear version (original content by the Skular team).

Reading and Writing: one short text per question (one unit each, like Bluebook). Math: two modules of 22, the
reference sheet sits in the unit passage. Section scores 200-800 come from config tryout.sat.percent_scores.
"""
import sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import re
from common import q, unit, save

def balance(index, opts, key, why):
    """Move the right answer to a spread-out letter (real tests balance A-D) and fix letters named in the explanation."""
    letters = 'ABCD'
    target = letters[(index * 7 + 1) % len(opts)]
    order = list(range(len(opts)))
    src, dst = letters.index(key), letters.index(target)
    order[src], order[dst] = order[dst], order[src]
    new_opts = [opts[order[i]] for i in range(len(opts))]
    old_to_new = {letters[order[i]]: letters[i] for i in range(len(opts))}
    # Only letters outside quotes are option letters ("A few weeks" inside a quote is English text).
    pieces = why.split('"')
    why = '"'.join(piece if i % 2 else re.sub(r'\b([A-D])\b', lambda m: old_to_new.get(m.group(1), m.group(1)), piece) for i, piece in enumerate(pieces))
    return new_opts, target, why


E = 'sat'
units, qs = [], []

# (text, question, options[A-D], key, explanation)
RW = [
 # ---- Craft and Structure: words in context
 ("Marine biologist Sylvia Earle spent decades exploring the deep ocean. Her work was so ______ that she became the first woman to serve as chief scientist of a major U.S. agency.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["trivial", "influential", "temporary", "secretive"], 'B',
  "Hasil kerjanya membuat ia menjadi kepala ilmuwan, jadi kerjanya pasti berpengaruh besar: influential. Trivial (remeh) berlawanan dengan konteks."),
 ("Although the new bridge design looked ______ on paper, engineers discovered serious weaknesses once they built a small model and tested it in a wind tunnel.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["flawed", "sound", "expensive", "unfinished"], 'B',
  "Kata \"Although\" menandai kontras: di kertas terlihat kokoh (sound), tapi ternyata lemah. Flawed justru searah dengan kelemahan, jadi tidak kontras."),
 ("The novelist's early stories were praised for their ______ style: she used short sentences, few adjectives, and almost no description of setting.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["ornate", "sparse", "humorous", "confusing"], 'B',
  "Ciri setelah titik dua (kalimat pendek, sedikit kata sifat) menjelaskan gaya yang hemat kata: sparse. Ornate artinya penuh hiasan, kebalikannya."),
 ("Some economists argue that a four-day work week would ______ productivity rather than reduce it, because rested employees tend to make fewer mistakes.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["undermine", "measure", "enhance", "ignore"], 'C',
  "\"Rather than reduce it\" berarti kebalikannya, yaitu meningkatkan: enhance. Alasan (lebih sedikit kesalahan) juga mendukung."),
 ("Early maps of the region were often ______: rivers were drawn in the wrong places and several mountains did not exist at all.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["inaccurate", "colorful", "detailed", "modern"], 'A',
  "Bukti setelah titik dua (sungai di tempat salah, gunung tidak ada) menunjukkan peta tidak akurat."),
 ("The museum's director was ______ about the new exhibit, predicting that it would attract record crowds even before it opened.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["skeptical", "indifferent", "optimistic", "uncertain"], 'C',
  "Memprediksi pengunjung rekor sebelum dibuka menunjukkan sikap optimis. Skeptical dan uncertain berlawanan."),
 ("Because the chemical reaction occurs only at very high temperatures, it is ______ in everyday conditions and must be triggered in a laboratory.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["common", "rare", "dangerous", "visible"], 'B',
  "Reaksi hanya terjadi pada suhu sangat tinggi, jadi dalam kondisi sehari-hari jarang terjadi (rare)."),
 # ---- Text structure and purpose
 ("Honeybees communicate the location of food through a movement called the waggle dance. The angle of the dance shows the direction of the food relative to the sun, while the length of the waggle shows the distance. Researchers have used these dances to map where bees forage across entire cities.",
  "Which choice best describes the function of the third sentence in the overall structure of the text?", ["It introduces a problem that the waggle dance cannot solve.", "It describes a practical use that researchers have made of the dance.", "It questions the accuracy of the first two sentences.", "It compares honeybees with other insects."], 'B',
  "Kalimat 1-2 menjelaskan cara kerja tarian; kalimat 3 menunjukkan bagaimana peneliti memakainya (memetakan lokasi lebah mencari makan)."),
 ("Many people assume that deserts are lifeless. In fact, the Sonoran Desert is home to more than 2,000 plant species, many of which bloom only after rare rainstorms. Some seeds can wait years in the soil for the right conditions.",
  "Which choice best states the main purpose of the text?", ["To argue that deserts should be protected by law", "To challenge a common belief about deserts", "To explain how rainstorms form in deserts", "To describe the history of the Sonoran Desert"], 'B',
  "\"Many people assume ... In fact ...\" adalah pola membantah anggapan umum. Teks tidak membahas hukum atau sejarah."),
 ("The following text is adapted from a 1913 novel. The narrator describes a farm in winter.\n\nThe snow lay deep over the fields, and the only sign of life was a thin line of smoke rising from the farmhouse chimney, steady and patient, as if the house itself were breathing.",
  "Which choice best describes the effect of the comparison at the end of the text?", ["It suggests that the farmhouse is in danger.", "It presents the house as quietly alive in a still landscape.", "It shows that the narrator dislikes winter.", "It explains how the house is heated."], 'B',
  "Asap yang \"seperti rumah bernapas\" menggambarkan rumah yang hidup dengan tenang di tengah salju yang sunyi."),
 # ---- Cross-text
 ("Text 1\nSome historians argue that the printing press spread new ideas mainly because books became cheaper.\n\nText 2\nHistorian Ana Ruiz agrees that cost mattered, but she points out that literacy rates rose slowly. In her view, ideas spread mostly because printed texts were read aloud in public places to people who could not read.",
  "Based on the texts, how would Ana Ruiz (Text 2) most likely respond to the historians in Text 1?", ["By agreeing that cost was the only important factor", "By arguing that public reading was a more important factor than cost alone", "By claiming that the printing press did not spread ideas", "By saying that books were never cheap"], 'B',
  "Ruiz setuju harga berpengaruh, tapi menurutnya faktor utama adalah pembacaan di tempat umum. Jadi ia menambah faktor yang lebih penting, bukan menolak total."),
 # ---- Central ideas / details
 ("In a study of 300 urban parks, researchers found that parks with more tree cover were on average 2 degrees Celsius cooler than nearby streets on summer afternoons. Parks covered mostly by grass were only slightly cooler than streets.",
  "Which choice best states the main finding of the study?", ["Grass cools cities more than trees do.", "Parks with more trees are noticeably cooler.", "All parks are hotter than streets.", "Urban parks are becoming less common."], 'B',
  "Taman dengan banyak pohon lebih dingin 2 derajat; taman rumput hanya sedikit lebih dingin. Temuan utamanya tentang pohon."),
 ("Chef Lena Ortiz built her reputation on simple dishes made with local ingredients. When she opened her second restaurant, critics expected a more elaborate menu, but Ortiz kept the same approach, changing the dishes only to match what local farms could supply each season.",
  "According to the text, how did Ortiz design the menu of her second restaurant?", ["She made the dishes more elaborate.", "She copied the menu of famous restaurants.", "She kept a simple approach based on seasonal local produce.", "She used only imported ingredients."], 'C',
  "\"Ortiz kept the same approach, changing the dishes only to match what local farms could supply each season.\""),
 ("Octopuses have about 500 million neurons, but roughly two thirds of them are located in their arms rather than their central brain. This allows each arm to react to touch and taste without waiting for instructions from the brain.",
  "Based on the text, what is one result of where octopus neurons are located?", ["Octopuses cannot taste with their arms.", "Each arm can respond on its own to some stimuli.", "The central brain controls every movement.", "Octopuses have fewer neurons than other animals."], 'B',
  "Dua pertiga neuron ada di lengan, sehingga lengan bisa bereaksi sendiri terhadap sentuhan dan rasa."),
 # ---- Command of evidence (textual)
 ("A student claims that the poet Emily Dickinson valued privacy. ",
  "Which quotation from a description of Dickinson's life most effectively supports the student's claim?", ["\"She wrote nearly 1,800 poems.\"", "\"She rarely left her family home and preferred to communicate through letters.\"", "\"Her poems often use dashes and unusual capital letters.\"", "\"Her work became famous after her death.\""], 'B',
  "Klaimnya soal menjaga privasi. Jarang keluar rumah dan lebih suka berkomunikasi lewat surat adalah bukti langsung. Pilihan lain benar tapi tidak relevan dengan klaim."),
 ("Researchers hypothesized that background music helps people concentrate on simple tasks but hurts performance on complex tasks.",
  "Which finding, if true, would most directly support the researchers' hypothesis?", ["Participants liked music in all tasks.", "Participants sorted cards faster with music but solved logic puzzles more slowly with music.", "Participants solved puzzles faster with music.", "Music had no effect on any task."], 'B',
  "Hipotesis punya dua bagian: membantu tugas sederhana (menyortir kartu) dan menghambat tugas kompleks (teka-teki logika). Hanya B yang cocok dengan keduanya."),
 # ---- Command of evidence (quantitative)
 ("Library visits in Riverton (thousands per year)\n\n| Year | Adults | Teens |\n|---|---|---|\n| 2019 | 40 | 12 |\n| 2021 | 32 | 18 |\n| 2023 | 35 | 25 |\n\nA librarian notes that teen visits rose steadily over the period, while adult visits ______.",
  "Which choice most effectively uses data from the table to complete the statement?", ["rose every year", "fell in 2021 and then partly recovered by 2023", "stayed exactly the same", "were always lower than teen visits"], 'B',
  "Dewasa: 40 lalu 32 (turun) lalu 35 (naik lagi tapi belum kembali ke 40). Itu artinya turun lalu pulih sebagian."),
 ("Average daily screen time of students (hours)\n\n| Grade | Weekdays | Weekends |\n|---|---|---|\n| 9 | 3.1 | 5.4 |\n| 10 | 3.4 | 5.9 |\n| 11 | 3.8 | 6.0 |\n\nA researcher claims that in every grade, students spend more screen time on weekends than on weekdays.",
  "Which choice best describes data from the table that support the researcher's claim?", ["Grade 11 students spend 3.8 hours on weekdays.", "Weekend time is higher than weekday time for grades 9, 10, and 11.", "Weekday screen time increases from grade 9 to 11.", "Grade 9 students spend the least time on weekends."], 'B',
  "Klaim membandingkan akhir pekan dengan hari kerja di SETIAP kelas. Hanya B yang membandingkan keduanya untuk ketiga kelas."),
 # ---- Inferences
 ("Archaeologists found tools made from a type of stone that occurs only in mountains 300 kilometers from the site. No signs of stone working were found at the site itself. This suggests that ______",
  "Which choice most logically completes the text?", ["the people at the site lived in the mountains.", "the tools were probably made elsewhere and brought to the site.", "the stone was common near the site.", "the tools were made at the site."], 'B',
  "Batu hanya ada 300 km jauhnya dan tidak ada jejak pembuatan alat di lokasi, jadi alat dibuat di tempat lain lalu dibawa."),
 ("A city added bike lanes to Main Street in 2020. In the following year, the number of cyclists on Main Street doubled, but the number of cyclists on nearby streets without new lanes stayed the same. This suggests that ______",
  "Which choice most logically completes the text?", ["cycling became popular everywhere in the city.", "the new lanes likely encouraged more people to cycle on Main Street.", "people stopped cycling on other streets.", "Main Street became more dangerous."], 'B',
  "Hanya jalan dengan jalur baru yang naik, jalan lain tetap. Jadi kemungkinan jalur sepeda yang mendorong kenaikan."),
 ("In a survey, 70% of students said they preferred online quizzes. However, students who took paper quizzes scored slightly higher on the final exam than students who took online quizzes. Therefore, teachers deciding between the two formats ______",
  "Which choice most logically completes the text?", ["should always choose online quizzes because students prefer them.", "may need to weigh student preference against possible effects on learning.", "should stop giving quizzes.", "can ignore the exam results."], 'B',
  "Ada dua data yang saling tarik: preferensi (online) dan hasil ujian (kertas sedikit lebih baik). Kesimpulan logis: guru perlu menimbang keduanya."),
 # ---- Standard English Conventions: boundaries and form
 ("The Great Barrier Reef is the largest coral reef system in the ______ it stretches for more than 2,300 kilometers along the coast of Australia.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["world,", "world;", "world", "world, and,"], 'B',
  "Ada dua kalimat utuh (independent clause). Menyambungnya cukup dengan titik koma. Koma saja = comma splice (salah)."),
 ("Each of the students in the robotics club ______ a different part of the robot.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["build", "are building", "builds", "have built"], 'C',
  "Subjeknya \"Each\" (tunggal), bukan \"students\". Kata kerja tunggal: builds."),
 ("The scientists published ______ findings in a leading journal last spring.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["it's", "its", "their", "they're"], 'C',
  "Merujuk ke \"scientists\" (jamak), kata ganti kepemilikan jamak: their. They're = they are."),
 ("Walking through the old city, ______",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["the buildings impressed the tourists.", "the tourists admired the buildings.", "admiration was felt for the buildings.", "the buildings were admired by tourists."], 'B',
  "Yang berjalan adalah turis. Subjek setelah koma harus pelaku frasa \"Walking...\", jadi \"the tourists\". Kalau tidak, terjadi dangling modifier."),
 ("The festival includes three main events: a parade, a cooking ______ and an evening concert.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["contest;", "contest,", "contest:", "contest"], 'B',
  "Daftar tiga hal dipisahkan koma: a parade, a cooking contest, and an evening concert."),
 ("By the time the rescue team arrived, the hikers ______ for nearly six hours.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["waited", "have waited", "had been waiting", "are waiting"], 'C',
  "\"By the time ... arrived\" (masa lampau) + durasi sebelum itu: past perfect continuous, had been waiting."),
 ("The author's most famous book, which was translated into forty ______ has sold over ten million copies.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["languages,", "languages;", "languages", "languages:"], 'A',
  "Klausa sisipan \"which was translated into forty languages\" dibuka dengan koma, jadi harus ditutup dengan koma juga."),
 # ---- Transitions
 ("Solar panels have become far cheaper over the past decade. ______ many homeowners who once considered them too expensive are now installing them.",
  "Which choice completes the text with the most logical transition?", ["However,", "As a result,", "For example,", "In contrast,"], 'B',
  "Harga turun menyebabkan banyak orang memasang: hubungan sebab-akibat, As a result."),
 ("Most bats feed on insects. ______ the vampire bat of Central and South America feeds on the blood of animals.",
  "Which choice completes the text with the most logical transition?", ["Similarly,", "Therefore,", "By contrast,", "In addition,"], 'C',
  "Kalimat 2 berbeda dengan kalimat 1 (serangga vs darah): pertentangan, By contrast."),
 ("The recipe requires only a few basic ingredients. ______ it can be prepared in less than twenty minutes.",
  "Which choice completes the text with the most logical transition?", ["Moreover,", "Nevertheless,", "Instead,", "Otherwise,"], 'A',
  "Kalimat 2 menambah kelebihan lain (cepat dibuat): Moreover (selain itu)."),
 ("The team expected the experiment to take one week. ______ it took almost three months because the equipment kept breaking.",
  "Which choice completes the text with the most logical transition?", ["Likewise,", "In reality,", "For instance,", "Consequently,"], 'B',
  "Harapan (1 minggu) berbeda dengan kenyataan (3 bulan): In reality."),
 # ---- Rhetorical synthesis
 ("While researching a topic, a student has taken the following notes:\n- The Atacama Desert is in Chile.\n- It is one of the driest places on Earth.\n- Some weather stations there have never recorded rain.\n- Astronomers build telescopes there because the sky is usually clear.\n\nThe student wants to explain why astronomers choose the Atacama Desert.",
  "Which choice most effectively uses relevant information from the notes to accomplish this goal?", ["The Atacama Desert, located in Chile, is one of the driest places on Earth.", "Astronomers build telescopes in Chile's Atacama Desert because its sky is usually clear.", "Some weather stations in the Atacama Desert have never recorded rain.", "The Atacama Desert is in Chile and is very dry."], 'B',
  "Tujuannya menjelaskan ALASAN astronom memilih Atacama. Hanya B yang menyebut alasan (langit cerah)."),
 ("While researching a topic, a student has taken the following notes:\n- Mary Anning (1799-1847) was a fossil collector in England.\n- She found the first complete ichthyosaur skeleton.\n- She had little formal education.\n- Leading scientists used her discoveries in their work.\n\nThe student wants to emphasize Anning's influence on science.",
  "Which choice most effectively uses relevant information from the notes to accomplish this goal?", ["Mary Anning lived in England from 1799 to 1847.", "Although she had little formal education, Mary Anning made discoveries that leading scientists used in their work.", "Mary Anning collected fossils.", "Mary Anning had little formal education."], 'B',
  "Menekankan pengaruh ke sains = penemuannya dipakai ilmuwan terkemuka. B memuat itu."),
]
# Second module: same skills again with new texts
RW += [
 ("The documentary was praised for its ______ portrayal of village life: rather than romanticizing the past, it showed both the hardships and the joys of the community.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["balanced", "nostalgic", "brief", "dramatic"], 'A',
  "Menunjukkan sisi sulit dan sisi gembira, tidak meromantisasi: seimbang (balanced). Nostalgic justru meromantisasi."),
 ("Because the drought had lasted for three years, the farmers were ______ to plant crops that needed a lot of water.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["eager", "reluctant", "required", "proud"], 'B',
  "Kekeringan panjang membuat petani enggan (reluctant) menanam tanaman yang butuh banyak air."),
 ("The professor's lectures were known for being ______: she could explain complex theories in a few clear sentences.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["lengthy", "concise", "vague", "outdated"], 'B',
  "Menjelaskan teori rumit dalam beberapa kalimat jelas = ringkas (concise)."),
 ("Coral reefs cover less than 1 percent of the ocean floor. Yet about a quarter of all marine species depend on them at some point in their lives. For this reason, scientists describe reefs as \"rainforests of the sea.\"",
  "Which choice best describes the overall structure of the text?", ["It presents a surprising contrast and then explains a nickname based on it.", "It describes a problem and proposes a solution.", "It compares two different oceans.", "It tells the history of coral reefs."], 'A',
  "Kontras mengejutkan (luas kecil tapi seperempat spesies bergantung), lalu menjelaskan julukan \"rainforests of the sea\"."),
 ("The following text is adapted from a 1920 short story.\n\nMrs. Hale smiled politely at the visitors, but her hands, folded tightly in her lap, never stopped twisting the edge of her handkerchief.",
  "Based on the text, what can most reasonably be inferred about Mrs. Hale?", ["She is completely relaxed.", "She is hiding nervousness behind a polite expression.", "She dislikes handkerchiefs.", "She is angry with the visitors."], 'B',
  "Senyum sopan di luar, tapi tangan terus memelintir sapu tangan: ia gugup dan menyembunyikannya."),
 ("Text 1\nNutrition researcher Paul Kim argues that eating breakfast improves students' test scores.\n\nText 2\nA newer study found that students who ate breakfast did score higher, but they also slept more and had more stable family routines. The authors caution that breakfast alone may not explain the higher scores.",
  "Based on the texts, how would the authors of the study in Text 2 most likely respond to Kim's argument?", ["They would fully agree with it.", "They would say other factors may also explain the higher scores.", "They would say breakfast lowers scores.", "They would say test scores cannot be measured."], 'B',
  "Text 2 menemukan faktor lain (tidur, rutinitas), jadi mereka akan mengingatkan bahwa sarapan saja mungkin bukan penyebab satu-satunya."),
 ("Glass frogs are named for their transparent skin, which allows observers to see their organs. Researchers recently discovered that when the frogs sleep, they hide most of their red blood cells in their liver, making their bodies even more transparent and harder for predators to see.",
  "According to the text, why do glass frogs become more transparent while sleeping?", ["They lose their skin.", "They store most red blood cells in the liver.", "They stop breathing.", "Their organs disappear."], 'B',
  "\"They hide most of their red blood cells in their liver, making their bodies even more transparent\"."),
 ("A historian claims that the city's population grew quickly after the railway station opened in 1880.",
  "Which finding would most directly support the historian's claim?", ["The station was designed by a famous architect.", "The city's population was 8,000 in 1880 and 21,000 in 1890.", "The railway carried mostly coal.", "The city had a population of 8,000 in 1870 and 8,200 in 1880."], 'B',
  "Klaim: populasi naik cepat SETELAH 1880. Data 8.000 menjadi 21.000 dalam 10 tahun sesudah 1880 mendukungnya. D adalah data sebelum stasiun dibuka."),
 ("Percentage of energy from renewable sources\n\n| Country | 2010 | 2020 |\n|---|---|---|\n| P | 12 | 30 |\n| Q | 25 | 28 |\n| R | 40 | 38 |\n\nA student claims that Country P had the largest increase in renewable energy share from 2010 to 2020.",
  "Which choice best describes data from the table that support the student's claim?", ["Country R had the highest share in 2010.", "Country P's share rose by 18 percentage points, more than Q's 3 points, while R's share fell.", "Country Q's share was 28 percent in 2020.", "All countries increased their share."], 'B',
  "P naik 18 poin (12 ke 30), Q hanya 3 poin, R malah turun. Jadi P kenaikan terbesar. D salah karena R turun."),
 ("Two groups of tomato plants received the same water and sunlight. One group was grown in soil with added compost, and that group produced 30 percent more tomatoes. This suggests that ______",
  "Which choice most logically completes the text?", ["water is the most important factor for tomatoes.", "compost likely helped the plants produce more tomatoes.", "sunlight reduces tomato production.", "both groups were grown in compost."], 'B',
  "Air dan cahaya sama, satu-satunya beda kompos. Jadi kenaikan hasil kemungkinan karena kompos."),
 ("The museum, along with its two nearby galleries, ______ free admission on the first Sunday of every month.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["offer", "offers", "are offering", "have offered"], 'B',
  "Subjek utama \"The museum\" (tunggal). Frasa \"along with ...\" tidak membuat subjek jadi jamak: offers."),
 ("Marie Curie won two Nobel ______ one in physics and one in chemistry.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["Prizes:", "Prizes;", "Prizes,", "Prizes"], 'A',
  "Titik dua dipakai sebelum penjelasan/rincian setelah kalimat utuh. Titik koma butuh kalimat utuh setelahnya."),
 ("If the committee ______ the proposal next week, construction will begin in March.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["approve", "approves", "approved", "will approve"], 'B',
  "Conditional tipe 1: If + present simple, ... will. Subjek \"the committee\" tunggal: approves."),
 ("The children's ______ were hung along the hallway for parents to see.",
  "Which choice completes the text so that it conforms to the conventions of Standard English?", ["painting's", "paintings", "paintings'", "painting"], 'B',
  "Yang dibutuhkan bentuk jamak biasa (beberapa lukisan digantung), bukan kepemilikan: paintings."),
 ("The new vaccine was tested on thousands of volunteers. ______ it was approved for public use.",
  "Which choice completes the text with the most logical transition?", ["Afterward,", "However,", "For example,", "Similarly,"], 'A',
  "Urutan waktu: diuji dulu, setelah itu disetujui: Afterward."),
 ("Many people believe that goldfish have a memory of only a few seconds. ______ studies show that goldfish can remember information for months.",
  "Which choice completes the text with the most logical transition?", ["Therefore,", "Likewise,", "Actually,", "Finally,"], 'C',
  "Membantah anggapan umum dengan fakta: Actually (sebenarnya)."),
 ("The bakery uses only local flour. ______ all of its eggs come from a farm less than ten kilometers away.",
  "Which choice completes the text with the most logical transition?", ["Instead,", "Similarly,", "Nevertheless,", "In contrast,"], 'B',
  "Dua contoh bahan lokal yang sejenis: Similarly."),
 ("While researching a topic, a student has taken the following notes:\n- The Svalbard Global Seed Vault is in Norway.\n- It stores seeds from almost every country.\n- It protects crop diversity in case of disasters.\n- It is built inside a mountain.\n\nThe student wants to explain the purpose of the vault.",
  "Which choice most effectively uses relevant information from the notes to accomplish this goal?", ["The Svalbard Global Seed Vault is in Norway.", "The Svalbard Global Seed Vault is built inside a mountain.", "The Svalbard Global Seed Vault stores seeds from many countries to protect crop diversity in case of disasters.", "The vault is in Norway and is inside a mountain."], 'C',
  "Tujuan = fungsi vault. Hanya C yang menyebut fungsinya (melindungi keragaman tanaman)."),
 ("While researching a topic, a student has taken the following notes:\n- Bamboo is a type of grass.\n- Some species grow up to 90 cm in one day.\n- Oak trees grow about 60 cm per year.\n\nThe student wants to compare the growth rates of bamboo and oak.",
  "Which choice most effectively uses relevant information from the notes to accomplish this goal?", ["Bamboo is a type of grass that grows quickly.", "Some bamboo can grow up to 90 cm in a day, while an oak grows about 60 cm in a whole year.", "Oak trees grow about 60 cm per year.", "Bamboo and oak are both plants."], 'B',
  "Membandingkan laju tumbuh butuh angka keduanya. B menyandingkan 90 cm/hari dengan 60 cm/tahun."),
 ("Scientists once believed that the giant panda's diet of bamboo provided too little energy for an animal of its size. Recent research shows that pandas survive by ______ moving slowly and resting often to save energy.",
  "Which choice most logically completes the text?", ["eating meat instead,", "spending little energy,", "sleeping all winter,", "eating only fruit,"], 'B',
  "Bergerak lambat dan banyak istirahat = menghemat energi. Kalimat pertama juga menyiratkan masalahnya soal energi."),
 ("The architect's plan was ______: every room received natural light, yet the building used less land than any of the other designs.",
  "Which choice completes the text with the most logical and precise word or phrase?", ["ingenious", "ordinary", "careless", "incomplete"], 'A',
  "Dua keunggulan sekaligus (cahaya alami dan hemat lahan) menunjukkan rancangan cerdik: ingenious."),
 ("Sea otters often float on their backs and use stones to crack open shellfish on their chests. Some otters even keep a favorite stone in a pocket of loose skin under their arm.",
  "Which choice best states the main idea of the text?", ["Sea otters use stones as tools to eat shellfish.", "Sea otters cannot swim well.", "Sea otters live only in cold water.", "Sea otters eat mostly fish."], 'A',
  "Kedua kalimat fokus pada berang-berang laut memakai batu sebagai alat untuk makan kerang."),
]
# Keep the real test length: drop two items from the first group.
RW = [r for r in RW if not r[0].startswith(('Because the chemical reaction', 'The recipe requires'))]
assert len(RW) == 54, len(RW)

for i, (text, question, opts, key, why) in enumerate(RW, start=1):
    opts, key, why = balance(i, opts, key, why)
    code = f'SA1-RW{i:02d}'
    module = 1 if i <= 27 else 2
    units.append(unit(code, 'reading', f'Reading and Writing · Module {module} · {i if module == 1 else i - 27}', E, passage=text))
    qs.append(q(code, 'reading', i, 'pilihan_tunggal', question, key, opts, unit=code, exam=E, source='SAT Reading and Writing', why=why))

REFERENCE = """# Reference sheet

- Circle: A = πr², C = 2πr
- Rectangle: A = lw
- Triangle: A = ½bh
- Pythagorean theorem: c² = a² + b²
- Special right triangles: 30°-60°-90° sides x, x√3, 2x; 45°-45°-90° sides s, s, s√2
- Rectangular box: V = lwh
- Cylinder: V = πr²h
- Sphere: V = (4/3)πr³
- Cone: V = (1/3)πr²h
- Pyramid: V = (1/3)lwh

The number of degrees of arc in a circle is 360. The number of radians of arc in a circle is 2π. The sum of the measures in degrees of the angles of a triangle is 180.

Kalkulator boleh dipakai untuk semua soal Math (di ujian asli tersedia Desmos)."""
units += [unit('SA1-M1', 'math', 'Math · Module 1', E, passage=REFERENCE), unit('SA1-M2', 'math', 'Math · Module 2', E, passage=REFERENCE)]

# (prompt, options or None for student-produced response, key, alternatives, explanation)
MATH = [
 ("If 3x + 7 = 22, what is the value of x?", ["3", "5", "7", "15"], 'B', None, "3x = 22 - 7 = 15, lalu x = 15 / 3 = 5."),
 ("A phone plan costs $20 per month plus $0.10 for each text message. Which expression gives the monthly cost, in dollars, for t text messages?", ["20t + 0.10", "20 + 0.10t", "20.10t", "0.10(20 + t)"], 'B', None, "Biaya tetap 20 ditambah 0,10 kali jumlah SMS: 20 + 0,10t."),
 ("What is the value of 2(4)² - 3?", None, '29', ['29.0'], "Pangkat dulu: 4² = 16. Lalu 2 × 16 = 32, dikurangi 3 = 29."),
 ("The line y = 2x - 4 crosses the x-axis at which point?", ["(0, -4)", "(2, 0)", "(-2, 0)", "(4, 0)"], 'B', None, "Memotong sumbu x artinya y = 0: 0 = 2x - 4, x = 2. Titiknya (2, 0)."),
 ("A store sells 3 notebooks for $4.50. At this rate, how much do 8 notebooks cost, in dollars?", ["10.00", "12.00", "13.50", "36.00"], 'B', None, "Harga 1 buku = 4,50 / 3 = 1,50. Delapan buku = 8 × 1,50 = 12."),
 ("Which of the following is equivalent to (x + 3)(x - 3)?", ["x² - 9", "x² + 9", "x² - 6x - 9", "x² + 6x - 9"], 'A', None, "Pola selisih kuadrat: (a + b)(a - b) = a² - b², jadi x² - 9."),
 ("In a class of 30 students, 18 are learning Spanish. What percent of the class is learning Spanish?", None, '60', ['60%', '60.0'], "18 / 30 = 0,6 = 60%. Di soal isian, tulis 60 saja."),
 ("A rectangle has a length of 12 cm and a width of 5 cm. What is the length of its diagonal, in centimeters?", ["13", "15", "17", "60"], 'A', None, "Diagonal persegi panjang = sisi miring segitiga siku-siku: √(12² + 5²) = √169 = 13."),
 ("If f(x) = x² - 2x, what is f(-3)?", ["3", "-3", "15", "-15"], 'C', None, "f(-3) = (-3)² - 2(-3) = 9 + 6 = 15. Hati-hati: kuadrat bilangan negatif hasilnya positif."),
 ("The system 2x + y = 10 and x - y = 2 has solution (x, y). What is the value of x?", None, '4', ['4.0'], "Jumlahkan kedua persamaan: 3x = 12, x = 4. (Lalu y = 2.)"),
 ("A data set has values 4, 7, 7, 9, 13. What is the median?", ["7", "8", "9", "13"], 'A', None, "Data sudah urut, jumlah 5, median = data ke-3 = 7."),
 ("Which equation represents a line parallel to y = 3x + 1?", ["y = -3x + 1", "y = (1/3)x + 2", "y = 3x - 5", "y = x + 3"], 'C', None, "Garis sejajar punya kemiringan (slope) sama, yaitu 3. Hanya y = 3x - 5."),
 ("A circle has a radius of 4. What is its area?", ["8π", "16π", "4π", "64π"], 'B', None, "Luas lingkaran = πr² = π × 4² = 16π (rumus ada di reference sheet)."),
 ("If 5 workers can paint a fence in 6 hours, how many hours would it take 3 workers, working at the same rate?", None, '10', ['10.0'], "Total kerja = 5 × 6 = 30 jam-orang. Dengan 3 orang: 30 / 3 = 10 jam."),
 ("The expression 2^3 · 2^4 is equal to", ["2^7", "2^12", "4^7", "4^12"], 'A', None, "Perkalian bilangan pokok sama: pangkat dijumlahkan, 3 + 4 = 7. Jadi 2^7."),
 ("A shirt originally priced at $40 is on sale for 25% off. What is the sale price, in dollars?", ["10", "25", "30", "35"], 'C', None, "Diskon 25% dari 40 = 10. Harga jual = 40 - 10 = 30."),
 ("Which value of x satisfies x² - 5x + 6 = 0 and is greater than 2?", None, '3', ['3.0'], "Faktorkan: (x - 2)(x - 3) = 0, jadi x = 2 atau x = 3. Yang lebih dari 2 adalah 3."),
 ("In a right triangle, one acute angle measures 35°. What is the measure of the other acute angle?", ["35°", "45°", "55°", "145°"], 'C', None, "Jumlah sudut segitiga 180°. 180 - 90 - 35 = 55°."),
 ("A car travels 150 miles in 2.5 hours. What is its average speed, in miles per hour?", ["50", "60", "65", "75"], 'B', None, "Kecepatan = jarak / waktu = 150 / 2,5 = 60."),
 ("If 2/3 of a number is 18, what is the number?", None, '27', ['27.0'], "Bilangan = 18 ÷ (2/3) = 18 × 3/2 = 27."),
 ("Which inequality represents all values of x for which 4 - 2x > 10?", ["x > -3", "x < -3", "x > 3", "x < 3"], 'B', None, "-2x > 6. Saat membagi dengan bilangan negatif, tanda dibalik: x < -3."),
 ("The table shows the number of books read by 5 students: 2, 4, 4, 5, 10. What is the mean?", ["4", "5", "6", "10"], 'B', None, "Jumlah = 2 + 4 + 4 + 5 + 10 = 25. Rata-rata = 25 / 5 = 5."),
 # ---- Module 2 (harder)
 ("If (x - 4)² = 49, what is the sum of all possible values of x?", None, '8', ['8.0'], "x - 4 = 7 atau x - 4 = -7, jadi x = 11 atau x = -3. Jumlahnya 11 + (-3) = 8."),
 ("The function f is defined by f(x) = 3(2)^x. What is the value of f(4)?", ["24", "48", "96", "1296"], 'B', None, "2^4 = 16, lalu 3 × 16 = 48. Pangkat dihitung sebelum dikali 3."),
 ("A population of bacteria doubles every 3 hours. If there are 500 bacteria now, how many will there be after 12 hours?", ["2,000", "4,000", "6,000", "8,000"], 'D', None, "12 jam = 4 kali menggandakan. 500 × 2^4 = 500 × 16 = 8.000."),
 ("What is the slope of the line that passes through (1, 2) and (5, 14)?", None, '3', ['3.0'], "Slope = (14 - 2) / (5 - 1) = 12 / 4 = 3."),
 ("If 3^(x+1) = 81, what is x?", ["2", "3", "4", "27"], 'B', None, "81 = 3^4, jadi x + 1 = 4, x = 3."),
 ("The equation x² + 6x + c = 0 has exactly one real solution. What is the value of c?", None, '9', ['9.0'], "Satu solusi berarti diskriminan b² - 4ac = 0: 36 - 4c = 0, c = 9. Bentuknya (x + 3)²."),
 ("A cylinder has a radius of 3 and a height of 10. What is its volume?", ["30π", "60π", "90π", "300π"], 'C', None, "V = πr²h = π × 9 × 10 = 90π."),
 ("In the xy-plane, the graph of y = x² - 4x + 1 has its vertex at which x-coordinate?", ["-4", "-2", "2", "4"], 'C', None, "Titik puncak parabola x = -b / 2a = 4 / 2 = 2."),
 ("A survey of 200 randomly selected students at a school found that 46 walk to school. If the school has 1,500 students, which is the best estimate of how many walk to school?", ["230", "345", "460", "690"], 'B', None, "Proporsi 46/200 = 0,23. Perkiraan 0,23 × 1.500 = 345. Sampel acak boleh dipakai untuk memperkirakan populasi."),
 ("If sin(θ) = 3/5 and θ is an acute angle, what is cos(θ)?", ["3/4", "4/5", "5/3", "5/4"], 'B', None, "Segitiga 3-4-5: sisi depan 3, miring 5, maka samping 4. cos = samping/miring = 4/5."),
 ("For what value of k does the system kx + 2y = 6 and 3x + y = 5 have no solution?", None, '6', ['6.0'], "Tidak ada solusi bila garis sejajar (rasio x dan y sama, konstanta beda). k/3 = 2/1, jadi k = 6. Cek: 6/3 = 2 tapi 6/5 bukan 2, jadi benar sejajar."),
 ("The mean of five numbers is 12. If one number, 20, is removed, what is the mean of the remaining four numbers?", ["8", "10", "11", "13"], 'B', None, "Jumlah awal = 5 × 12 = 60. Setelah 20 dihapus: 40. Rata-rata 40 / 4 = 10."),
 ("Which expression is equivalent to (x² - 9)/(x + 3) for x ≠ -3?", ["x - 3", "x + 3", "x - 9", "x² - 3"], 'A', None, "x² - 9 = (x + 3)(x - 3). Coret (x + 3), sisa x - 3."),
 ("A line passes through (0, 5) and is perpendicular to y = (1/2)x - 1. What is its equation?", ["y = 2x + 5", "y = -2x + 5", "y = (1/2)x + 5", "y = -(1/2)x + 5"], 'B', None, "Garis tegak lurus: slope adalah kebalikan negatif, 1/2 menjadi -2. Melalui (0, 5): y = -2x + 5."),
 ("An investment of $1,000 grows by 5% each year. Which expression gives its value after t years?", ["1000(0.05)^t", "1000(1.05)^t", "1000 + 0.05t", "1000(1.5)^t"], 'B', None, "Tumbuh 5% per tahun = dikali 1,05 setiap tahun: 1000(1,05)^t."),
 ("The sum of two numbers is 25 and their difference is 7. What is the larger number?", None, '16', ['16.0'], "x + y = 25 dan x - y = 7. Jumlahkan: 2x = 32, x = 16."),
 ("A cone has a radius of 3 and a volume of 12π. What is its height?", ["1", "3", "4", "12"], 'C', None, "V = (1/3)πr²h, jadi 12π = (1/3)π × 9 × h = 3πh, maka h = 4."),
 ("The function g is defined by g(x) = |x - 5|. For how many integer values of x is g(x) < 3?", None, '5', ['5.0'], "|x - 5| < 3 berarti 2 < x < 8. Bilangan bulatnya 3, 4, 5, 6, 7 = 5 buah."),
 ("A triangle has sides 7, 24, and 25. What is its area?", ["84", "168", "175", "300"], 'A', None, "7² + 24² = 625 = 25², jadi segitiga siku-siku dengan alas 7 dan tinggi 24. Luas = ½ × 7 × 24 = 84."),
 ("A rectangle's length is 3 more than twice its width. Its perimeter is 42. What is its width?", None, '6', ['6.0'], "Lebar w, panjang 2w + 3. Keliling 2(w + 2w + 3) = 42, jadi 6w + 6 = 42, w = 6."),
 ("In a bag of 40 marbles, the ratio of red to blue marbles is 3:5. How many marbles are red?", ["8", "15", "24", "25"], 'B', None, "Total bagian 3 + 5 = 8. Satu bagian = 40 / 8 = 5. Merah = 3 × 5 = 15."),
 ("If 2x - 3y = 12, what is the value of 4x - 6y?", ["6", "12", "24", "36"], 'C', None, "4x - 6y = 2 × (2x - 3y) = 2 × 12 = 24. Tidak perlu mencari x dan y."),
]
assert len(MATH) == 44, len(MATH)
for i, (prompt, opts, key, alt, why) in enumerate(MATH, start=1):
    code = f'SA1-M{i:02d}'
    u = 'SA1-M1' if i <= 22 else 'SA1-M2'
    if opts is not None:
        opts, key, why = balance(i, opts, key, why)
    if opts is None:
        qs.append(q(code, 'math', i, 'teks_isian', prompt + '\n(Isian: tulis jawabanmu sebagai angka.)', key, alt=alt, unit=u, word_limit=1, exam=E, source='SAT Math · student-produced response', why=why))
    else:
        qs.append(q(code, 'math', i, 'pilihan_tunggal', prompt, key, opts, unit=u, exam=E, source='SAT Math', why=why))

save('sat-set1.json', {
    'tryout': {'code': 'SAT-SET1', 'exam_type': E, 'title': 'SAT Digital · Set 1 (Full Test)', 'slug': 'sat-digital-set-1',
               'description': 'Simulasi lengkap SAT digital: Reading and Writing 54 soal dan Math 44 soal, skor estimasi 400-1600 dengan pembahasan bahasa Indonesia.',
               'instructions': 'Versi linear (modul 2 tidak menyesuaikan tingkat). Siapkan kalkulator dan kertas coretan.', 'ordering': 3},
    'sections': [
        {'skill': 'reading', 'duration_seconds': 64 * 60, 'question_count': 54, 'questions_per_unit': 1, 'units': [f'SA1-RW{i:02d}' for i in range(1, 55)],
         'instructions': '2 modul x 27 soal. Setiap soal punya teks pendeknya sendiri.'},
        {'skill': 'math', 'duration_seconds': 70 * 60, 'question_count': 44, 'questions_per_unit': 22, 'units': ['SA1-M1', 'SA1-M2'],
         'instructions': '2 modul x 22 soal. Rumus ada di Reference sheet. Soal isian: tulis angka saja.'},
    ],
    'units': units, 'questions': qs, 'media': {'units': {}, 'questions': {}},
})
