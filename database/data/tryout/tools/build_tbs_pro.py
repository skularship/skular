"""Tes Bakat Skolastik · Pro 1 (lebih sulit dari rata-rata seleksi; original content by the Skular team).

Same structure as Set 1 (Medium): Verbal 30, Kuantitatif 30, Penalaran 30. Pro = kosakata akademik, bacaan
inferensial, hitungan beberapa langkah (laju kerja, peluang, campuran), logika berkuantor ganda, penalaran analitis
dengan beberapa kemungkinan (dicek brute force di bawah), dan pola gambar dua atribut.
Run: python3 database/data/tryout/tools/build_tbs_pro.py
"""
import os, sys
from fractions import Fraction as F
from itertools import permutations, product
from math import comb, sqrt
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from tbs_tiers import build

# ---- Sanity checks for the keys (a typo in a key fails the build).
assert [n * (n + 1) for n in range(1, 7)][-1] == 42 and 33 * 2 - 1 == 65 and 5 ** 3 == 125 and 13.5 * 1.5 == 20.25
assert 120 * 6 == 720 and 28 - 2 == 26 and 31 + 25 == 56 and 14 - 3 == 11
assert 2 ** 4 * 3 == 48 and 0.25 ** -0.5 == 2 and 5 ** 2 - 2 == 23 and sqrt(50) + sqrt(18) - sqrt(8) - 6 * sqrt(2) < 1e-9
assert F(8, 12) == F(2, 3) and F(12, 15) == F(4, 5) and (20 * 72 - 4 * 60) / 16 == 75
assert sum(F(1, k * (k + 1)) for k in range(1, 10)) == F(9, 10) and abs(1.2 * 0.8 - 0.96) < 1e-9
assert (4 * 4, (9 - 4) / 2) == (16, 2.5) and 4 * 2.5 == 10 and 1023 % 11 == 0 and all(1023 % k for k in (7, 13, 17, 19))
assert F(1, 6) + F(1, 3) - F(1, 4) == F(1, 4) and 2 * 60 * 40 / 100 == 48 and F(comb(4, 2), comb(10, 2)) == F(2, 15)
assert comb(5, 2) * 4 == 40 and (30 + 60) / (300 + 60) == 0.25 and (150000 + 30 * 13000 - 40 * 12500) / (40 * 12500) == 0.08
assert 13 + 37 == 50 and 37 - 5 == 4 * (13 - 5) and 4 * (F(1, 12) + F(1, 18)) + 8 * F(1, 18) == 1
assert 0.001 * 3000 == 3 == 0.03 * 100 and (sqrt(5) + sqrt(3)) > sqrt(8) and 1000 % 7 == 6
assert abs((7 * 30 + 20 * 0.5) - 20 * 6) == 100

ORDER = []
for perm in permutations(range(1, 7)):
    s = dict(zip('JKLMNO', perm))
    if s['K'] < s['L'] and s['K'] < s['M'] and s['N'] == s['L'] + 1 and s['J'] in (1, 6) and abs(s['O'] - s['N']) != 1 and s['M'] % 2 == 0:
        ORDER.append(''.join(sorted(s, key=s.get)))
assert len(ORDER) == 6 and {o[0] for o in ORDER if o[5] == 'J'} == {'K'} and all(o.index('N') != 3 for o in ORDER)
assert {o[2] for o in ORDER if o[4] == 'O'} == {'N'}

PICK = []
for a in product('XYZ', repeat=5):
    s = dict(zip(['Ana', 'Bima', 'Cakra', 'Dewi', 'Eko'], a))
    if set(a) == set('XYZ') and s['Ana'] == s['Bima'] and s['Cakra'] != s['Ana'] and s['Dewi'] == 'Z' and a.count('Y') == 1 and s['Eko'] != 'X':
        PICK.append(s)
assert len(PICK) == 3 and all(s['Bima'] != 'Y' for s in PICK) and {s['Cakra'] for s in PICK if s['Ana'] == 'Z'} == {'X'}
assert [sorted(k for k, v in s.items() if v == 'Z') for s in PICK if s['Cakra'] == 'Y'] == [['Dewi', 'Eko']]
assert {k for s in PICK for k, v in s.items() if v == 'Y'} == {'Cakra', 'Eko'}

BACAAN_A = """# Efisiensi yang menambah konsumsi

Pada 1865, ekonom Inggris William Stanley Jevons mengamati hal yang tampak janggal. Mesin uap generasi baru memakai batu bara jauh lebih efisien daripada mesin lama, tetapi konsumsi batu bara Inggris justru melonjak. Menurut Jevons, efisiensi menurunkan biaya memakai batu bara, sehingga semakin banyak pabrik mampu memakai mesin uap dan semakin banyak kegiatan beralih ke tenaga uap.

Gejala ini kini dikenal sebagai paradoks Jevons atau, dalam bentuk yang lebih lunak, efek pantulan (*rebound effect*). Contohnya mudah ditemukan: pemilik mobil yang lebih hemat bahan bakar cenderung bepergian lebih jauh karena biaya per kilometer turun. Besarnya pantulan berbeda-beda. Sebagian penghematan biasanya tetap tersisa; hanya pada kasus tertentu konsumsi total benar-benar naik melebihi keadaan semula.

Karena itu, banyak ekonom berpendapat bahwa kebijakan efisiensi energi sebaiknya tidak berdiri sendiri. Tanpa instrumen lain, misalnya pajak karbon atau batas emisi, sebagian manfaat efisiensi dapat termakan oleh konsumsi yang bertambah."""

BACAAN_B = """# Ruang gema

Algoritma media sosial dirancang menampilkan konten yang paling mungkin membuat pengguna bertahan lebih lama. Karena orang cenderung berinteraksi dengan konten yang sejalan dengan pandangannya, algoritma lama-kelamaan menyajikan lebih banyak konten serupa. Akibatnya, sebagian pengguna terkurung dalam ruang gema: lingkungan informasi tempat pendapat yang sama terus dipantulkan dan pendapat berbeda jarang terdengar.

Namun, sejumlah penelitian menemukan bahwa gambaran ini terlalu disederhanakan. Banyak pengguna justru terpapar sudut pandang yang lebih beragam di media sosial dibandingkan dari lingkaran pertemanan di dunia nyata. Masalahnya bukan semata-mata kurangnya paparan, melainkan cara orang menanggapi informasi yang bertentangan: bukti yang berlawanan sering dianggap serangan, sehingga keyakinan semula malah semakin kuat.

Jika temuan ini benar, menambah konten dari "pihak seberang" saja tidak cukup. Yang lebih penting adalah membangun kebiasaan menilai bukti, misalnya memeriksa sumber dan membedakan fakta dari opini."""

ANALITIS_A = """# Jadwal presentasi

Enam presentasi, yaitu **J, K, L, M, N, dan O**, dijadwalkan pada slot 1 sampai 6 (satu presentasi per slot). Aturannya:

1. K lebih awal daripada L dan juga lebih awal daripada M.
2. N tepat setelah L.
3. J berada di slot 1 atau slot 6.
4. O tidak bersebelahan dengan N.
5. M berada di slot bernomor genap."""

ANALITIS_B = """# Pilihan beasiswa

Lima mahasiswa, yaitu **Ana, Bima, Cakra, Dewi, dan Eko**, masing-masing memilih tepat satu dari tiga beasiswa: **X, Y, atau Z**.

1. Setiap beasiswa dipilih paling sedikit satu orang.
2. Ana dan Bima memilih beasiswa yang sama.
3. Cakra tidak memilih beasiswa yang sama dengan Ana.
4. Dewi memilih Z.
5. Hanya satu orang yang memilih Y.
6. Eko tidak memilih X."""

SPEC = {
    'file': 'tbs-pro1.json', 'code': 'TBS-PRO1', 'prefix': 'TBP', 'figure_prefix': 'tbsp', 'salt': 5,
    'difficulty': 'pro', 'requires_pro': True, 'ordering': 52, 'slug': 'tes-bakat-skolastik-pro-1',
    'title': 'Tes Bakat Skolastik · Pro 1',
    'description': 'Tes Bakat Skolastik tingkat Pro: kosakata akademik, bacaan inferensial, soal cerita beberapa langkah, logika berlapis, dan pola gambar dua atribut. Lebih sulit dari rata-rata seleksi, cocok untuk mengejar skor aman.',
    'sinonim': [
        ('NIRLABA', ['tanpa mencari keuntungan', 'merugi', 'bebas pajak', 'milik negara', 'sukarela'], 'A', 'Nirlaba = tidak bertujuan mencari laba. Sukarela berkaitan dengan kemauan/tenaga, bukan tujuan usaha.'),
        ('PRAGMATIS', ['idealis', 'mengutamakan kegunaan praktis', 'berpikir lambat', 'teoretis', 'emosional'], 'B', 'Pragmatis = mementingkan hasil dan kegunaan praktis. Idealis dan teoretis adalah pengecoh berlawanan.'),
        ('KOHESIF', ['terpecah', 'padu', 'rumit', 'longgar', 'kaku'], 'B', 'Kohesif = saling melekat, padu (kelompok kohesif = kompak). Terpecah dan longgar adalah lawannya.'),
        ('PARADOKS', ['pernyataan yang tampak bertentangan tetapi bisa benar', 'perumpamaan', 'pengulangan kata', 'kesimpulan umum', 'kebiasaan lama'], 'A', 'Paradoks = pernyataan yang seolah-olah bertentangan dengan logika, tetapi mengandung kebenaran.'),
        ('MITIGASI', ['penyebab bencana', 'upaya mengurangi risiko dan dampak', 'pemulihan setelah bencana', 'pemberitahuan resmi', 'pengungsian'], 'B', 'Mitigasi = upaya mengurangi risiko dan dampak ancaman. Pemulihan setelah bencana disebut rehabilitasi (pengecoh).'),
        ('SPORADIS', ['terus-menerus', 'jarang dan tidak teratur', 'merata', 'sangat cepat', 'serentak'], 'B', 'Sporadis = kadang-kadang, tidak teratur, tidak merata. Terus-menerus dan serentak adalah lawannya.'),
    ],
    'antonim': [
        ('EKSKLUSIF', ['mahal', 'inklusif', 'terbatas', 'istimewa', 'tertutup'], 'B', 'Eksklusif = terbatas untuk kalangan tertentu; lawannya inklusif = terbuka untuk semua. Tiga pilihan lain searah maknanya.'),
        ('AMATIR', ['pemula', 'profesional', 'sukarelawan', 'penggemar', 'pelajar'], 'B', 'Amatir = bukan profesional (melakukan sebagai hobi); lawannya profesional.'),
        ('SKEPTIS', ['ragu', 'percaya', 'kritis', 'curiga', 'sinis'], 'B', 'Skeptis = ragu, kurang percaya; lawannya percaya/yakin. Kritis, curiga, dan sinis searah.'),
        ('PROGRESIF', ['maju', 'konservatif', 'modern', 'agresif', 'cepat'], 'B', 'Progresif = mendorong perubahan dan kemajuan; lawannya konservatif = mempertahankan yang lama.'),
        ('EFEMERAL', ['sesaat', 'abadi', 'indah', 'rapuh', 'ringan'], 'B', 'Efemeral = berlangsung sangat singkat; lawannya abadi/kekal. Sesaat adalah sinonimnya (jebakan).'),
        ('HETEROGEN', ['beragam', 'homogen', 'campuran', 'luas', 'kompleks'], 'B', 'Heterogen = terdiri atas berbagai unsur; lawannya homogen = sejenis.'),
    ],
    'analogi': [
        ('KAYU : ARANG = ...', ['kapas : benang', 'tanah liat : batu bata', 'susu : keju', 'besi : karat', 'beras : padi'], 'B', 'Hubungan: bahan yang diolah dengan dibakar menjadi produk baru. Kapas dipintal, susu difermentasi, besi berkarat secara alami, dan "beras : padi" urutannya terbalik.'),
        ('PERAHU : DAYUNG = ...', ['mobil : roda', 'sepeda : pedal', 'pesawat : pilot', 'kereta : rel', 'kapal : pelabuhan'], 'B', 'Hubungan: kendaraan dan bagian yang digerakkan tenaga manusia untuk menjalankannya. Roda mobil bergerak oleh mesin, bukan tenaga manusia.'),
        ('ARSITEK : GEDUNG = ...', ['penulis : novel', 'tukang : palu', 'dokter : rumah sakit', 'guru : murid', 'penjahit : jarum'], 'A', 'Hubungan: profesi dan karya yang dirancang/diciptakannya. "Tukang : palu" adalah profesi dan alat, "dokter : rumah sakit" profesi dan tempat.'),
        ('EDITOR : NASKAH = ...', ['wasit : pertandingan', 'kurator : pameran', 'sopir : bus', 'penonton : film', 'pembaca : buku'], 'B', 'Hubungan: orang yang memilih dan menyunting isi sebelum disajikan ke publik. Kurator memilih karya untuk pameran. Wasit mengatur jalannya pertandingan, bukan menyunting isinya.'),
        ('BISIK : TERIAK = ...', ['marah : benci', 'senyum : tertawa terbahak', 'duduk : berdiri', 'mata : telinga', 'pagi : siang'], 'B', 'Hubungan: ekspresi yang sama dengan intensitas rendah dan tinggi. Senyum dan tertawa terbahak sama-sama ekspresi senang.'),
        ('KONDUKTOR : ORKESTRA = ...', ['pemain : biola', 'sutradara : film', 'penonton : konser', 'tiket : gedung', 'lagu : penyanyi'], 'B', 'Hubungan: orang yang memimpin dan mengarahkan sebuah karya kelompok. Sutradara mengarahkan pembuatan film.'),
        ('PRASASTI : SEJARAWAN = ...', ['batu : tukang', 'fosil : paleontolog', 'candi : turis', 'koin : pedagang', 'museum : penjaga'], 'B', 'Hubungan: sumber kajian dan ahli yang menelitinya. Paleontolog meneliti fosil.'),
        ('API : ABU = ...', ['hujan : banjir', 'perang : reruntuhan', 'kayu : meja', 'angin : layang-layang', 'sungai : laut'], 'B', 'Hubungan: peristiwa yang merusak dan sisa yang ditinggalkannya. Banjir adalah akibat hujan, bukan sisa yang tertinggal setelah hujan habis.'),
    ],
    'bacaan': [
        ('Paradoks Jevons', BACAAN_A, [
            ('Gagasan utama bacaan tersebut adalah ...', ['Mesin uap merugikan ekonomi Inggris.', 'Efisiensi tidak selalu menurunkan konsumsi total, sehingga perlu kebijakan pendukung.', 'Pajak karbon lebih penting daripada efisiensi.', 'Mobil hemat bahan bakar meningkatkan polusi.', 'Jevons menolak teknologi baru.'], 'B', 'Paragraf 1-2 menjelaskan paradoksnya, paragraf 3 menarik kesimpulan perlunya instrumen pendukung. C terlalu jauh: penulis tidak membandingkan mana yang lebih penting.'),
            ('Menurut Jevons, mengapa konsumsi batu bara justru naik?', ['Harga batu bara naik.', 'Biaya memakai batu bara turun sehingga pemakaiannya meluas.', 'Mesin lama tidak lagi dipakai.', 'Pemerintah mewajibkan tenaga uap.', 'Pasokan batu bara berkurang.'], 'B', 'Paragraf 1: efisiensi menurunkan biaya sehingga lebih banyak pabrik dan kegiatan beralih ke tenaga uap.'),
            ('Pernyataan yang SESUAI dengan bacaan adalah ...', ['Efek pantulan selalu menghapus seluruh penghematan.', 'Efek pantulan biasanya hanya menghapus sebagian penghematan.', 'Paradoks Jevons hanya berlaku pada batu bara.', 'Konsumsi total selalu naik setelah efisiensi meningkat.', 'Pajak karbon menghilangkan efisiensi.'], 'B', 'Paragraf 2: "Sebagian penghematan biasanya tetap tersisa." Pilihan "selalu" bertentangan dengan teks.'),
            ('Contoh yang paling menggambarkan efek pantulan adalah ...', ['Pabrik menutup mesin lama yang boros.', 'Setelah memasang lampu LED hemat listrik, sebuah keluarga membiarkan lampu taman menyala semalaman.', 'Pemerintah menaikkan harga listrik.', 'Warga beralih dari mobil ke sepeda.', 'Kantor mematikan AC di akhir pekan.'], 'B', 'Efek pantulan = efisiensi membuat pemakaian bertambah karena biayanya terasa murah. Pilihan lain justru mengurangi pemakaian.'),
            ('Frasa "dalam bentuk yang lebih lunak" pada paragraf kedua berarti ...', ['lebih mudah dipahami', 'versi yang tidak seekstrem paradoks Jevons', 'lebih menguntungkan', 'lebih baru', 'tidak terbukti'], 'B', 'Efek pantulan tidak harus membuat konsumsi melebihi semula (seperti paradoks Jevons); ia versi yang lebih ringan.'),
        ]),
        ('Ruang gema', BACAAN_B, [
            ('Fungsi paragraf kedua terhadap paragraf pertama adalah ...', ['Memberi contoh tambahan.', 'Menunjukkan bahwa penjelasan di paragraf pertama terlalu sederhana.', 'Mengulang gagasan dengan kata lain.', 'Menyimpulkan seluruh bacaan.', 'Menjelaskan cara kerja algoritma.'], 'B', 'Paragraf 2 dibuka dengan "Namun ... gambaran ini terlalu disederhanakan", jadi ia mengoreksi paragraf 1.'),
            ('Menurut penelitian dalam bacaan, masalah utamanya adalah ...', ['pengguna tidak pernah melihat pendapat berbeda', 'cara orang menanggapi informasi yang bertentangan dengan keyakinannya', 'algoritma terlalu lambat', 'pertemanan di dunia nyata terlalu beragam', 'media sosial dilarang'], 'B', 'Paragraf 2: "Masalahnya bukan semata-mata kurangnya paparan, melainkan cara orang menanggapi informasi yang bertentangan".'),
            ('Simpulan penulis adalah ...', ['Algoritma media sosial harus dihapus.', 'Kebiasaan menilai bukti lebih penting daripada sekadar menambah paparan pandangan berbeda.', 'Menambah konten pihak seberang sudah cukup.', 'Pertemanan dunia nyata lebih berbahaya.', 'Ruang gema tidak pernah ada.'], 'B', 'Paragraf 3 menyatakan menambah konten saja tidak cukup; yang lebih penting kebiasaan menilai bukti. E terlalu ekstrem.'),
            ('Pernyataan yang TIDAK sesuai dengan bacaan adalah ...', ['Algoritma cenderung menyajikan konten serupa.', 'Algoritma dirancang terutama untuk menampilkan pandangan yang beragam.', 'Bukti yang berlawanan dapat memperkuat keyakinan semula.', 'Sebagian pengguna terpapar sudut pandang beragam di media sosial.', 'Memeriksa sumber termasuk kebiasaan menilai bukti.'], 'B', 'Paragraf 1: algoritma dirancang agar pengguna bertahan lama, bukan untuk menampilkan pandangan beragam.'),
            ('Kata "dipantulkan" dalam paragraf pertama menggambarkan pendapat yang ...', ['dibantah terus-menerus', 'terus diulang dan saling menguatkan', 'disembunyikan algoritma', 'dihapus pengguna', 'diterjemahkan ke bahasa lain'], 'B', 'Seperti gema, pendapat yang sama terus kembali dan terdengar makin kuat.'),
        ]),
    ],
    'deret': [
        ('2, 6, 12, 20, 30, ...', ['40', '42', '44', '36', '56'], 'B', 'Polanya n × (n + 1): 1×2, 2×3, 3×4, 4×5, 5×6, lalu 6×7 = 42. Bisa juga dilihat dari selisih +4, +6, +8, +10, +12.'),
        ('3, 5, 9, 17, 33, ...', ['64', '65', '66', '49', '63'], 'B', 'Setiap suku dikali 2 lalu dikurangi 1: 33 × 2 - 1 = 65. (Selisihnya juga berlipat: 2, 4, 8, 16, 32.)'),
        ('1, 8, 27, 64, ...', ['100', '125', '81', '216', '128'], 'B', 'Bilangan pangkat tiga: 1³, 2³, 3³, 4³, lalu 5³ = 125.'),
        ('4, 6, 9, 13,5, ...', ['18', '20,25', '19,5', '22,5', '17'], 'B', 'Setiap suku dikali 1,5: 13,5 × 1,5 = 20,25. Selisihnya tidak tetap, jadi cek rasio.'),
        ('1, 2, 6, 24, 120, ...', ['600', '720', '240', '840', '144'], 'B', 'Pengalinya naik: ×2, ×3, ×4, ×5, lalu ×6: 120 × 6 = 720 (faktorial).'),
        ('5, 10, 8, 16, 14, 28, ...', ['56', '26', '30', '24', '42'], 'B', 'Pola bergantian ×2 lalu -2: 5→10→8→16→14→28→26.'),
        ('1, 1, 2, 6, 15, 31, ...', ['47', '56', '62', '48', '63'], 'B', 'Selisihnya 0, 1, 4, 9, 16 (bilangan kuadrat), berikutnya +25: 31 + 25 = 56.'),
        ('3, 20, 6, 17, 12, 14, 24, ...', ['48', '11', '21', '13', '27'], 'B', 'Dua deret berselang-seling. Posisi ganjil 3, 6, 12, 24 (dikali 2). Posisi genap 20, 17, 14 (dikurangi 3), jadi berikutnya 11.'),
    ],
    'aritmetika': [
        ('Jika 2^(x+1) + 2^x = 48, maka x = ...', ['3', '4', '5', '6', '8'], 'B', 'Keluarkan 2^x: 2^x (2 + 1) = 48, jadi 2^x = 16 dan x = 4.'),
        ('(0,25)^(-1/2) = ...', ['0,5', '2', '4', '16', '-2'], 'B', '0,25 = 1/4. Pangkat negatif membalik: (1/4)^(-1/2) = 4^(1/2) = 2.'),
        ('Jika x + 1/x = 5, nilai x² + 1/x² = ...', ['25', '23', '27', '21', '24'], 'B', 'Kuadratkan: (x + 1/x)² = x² + 2 + 1/x² = 25, jadi x² + 1/x² = 23. Jebakan: langsung menjawab 25.'),
        ('√50 + √18 - √8 = ...', ['√60', '6√2', '8√2', '4√2', '10√2'], 'B', '√50 = 5√2, √18 = 3√2, √8 = 2√2. Jadi 5√2 + 3√2 - 2√2 = 6√2. Akar tidak boleh dijumlah langsung (√60 salah).'),
        ('Jika a : b = 2 : 3 dan b : c = 4 : 5, maka a : c = ...', ['2 : 5', '8 : 15', '6 : 5', '4 : 5', '8 : 12'], 'B', 'Samakan nilai b (KPK 3 dan 4 = 12): a : b = 8 : 12 dan b : c = 12 : 15. Jadi a : c = 8 : 15.'),
        ('Rata-rata nilai 20 siswa adalah 72. Jika 4 siswa dengan rata-rata 60 dikeluarkan, rata-rata siswa yang tersisa adalah ...', ['74', '75', '76', '78', '72'], 'B', 'Total awal 20 × 72 = 1.440. Yang keluar 4 × 60 = 240. Sisa 1.200 untuk 16 siswa: 1.200 ÷ 16 = 75.'),
        ('1/(1×2) + 1/(2×3) + 1/(3×4) + ... + 1/(9×10) = ...', ['1/10', '9/10', '1', '10/11', '11/10'], 'B', 'Setiap suku 1/(n(n+1)) = 1/n - 1/(n+1). Hampir semua suku saling menghapus (teleskopik), sisa 1 - 1/10 = 9/10.'),
        ('Harga barang naik 20%, lalu turun 20%. Dibandingkan harga awal, harga akhirnya ...', ['sama', 'turun 4%', 'naik 4%', 'turun 2%', 'naik 2%'], 'B', '1,2 × 0,8 = 0,96, jadi turun 4%. Turunnya dihitung dari harga yang sudah naik, sehingga tidak kembali ke awal.'),
        ('Jika 3x - 2y = 7 dan x + 2y = 9, maka nilai x · y = ...', ['8', '10', '12', '9', '6'], 'B', 'Jumlahkan kedua persamaan: 4x = 16, x = 4. Lalu 2y = 9 - 4 = 5, y = 2,5. Jadi x · y = 10.'),
        ('Bilangan 2¹⁰ - 1 habis dibagi ...', ['7', '11', '13', '17', '19'], 'B', '2¹⁰ - 1 = 1.023 = 3 × 11 × 31. Jadi habis dibagi 11. Cara cepat tanpa kalkulator: 1.023 ÷ 11 = 93.'),
    ],
    'cerita': [
        ('Keran A mengisi bak dalam 6 jam dan keran B dalam 3 jam, sedangkan lubang di dasar bak mengosongkannya dalam 4 jam. Jika ketiganya terbuka bersamaan pada bak kosong, bak penuh dalam ...', ['3 jam', '4 jam', '5 jam', '2 jam', '6 jam'], 'B', 'Per jam: 1/6 + 1/3 - 1/4 = 2/12 + 4/12 - 3/12 = 3/12 = 1/4 bak. Penuh dalam 4 jam.'),
        ('Rudi pergi ke kota dengan kecepatan 60 km/jam dan pulang lewat jalan yang sama dengan kecepatan 40 km/jam. Kecepatan rata-rata pergi-pulang adalah ...', ['50 km/jam', '48 km/jam', '45 km/jam', '52 km/jam', '44 km/jam'], 'B', 'Bukan rata-rata biasa. Misal jarak 120 km: pergi 2 jam, pulang 3 jam. Total 240 km dalam 5 jam = 48 km/jam.'),
        ('Sebuah kotak berisi 4 bola merah dan 6 bola biru. Dua bola diambil sekaligus secara acak. Peluang keduanya merah adalah ...', ['4/25', '2/15', '1/5', '2/5', '4/15'], 'B', 'Cara memilih 2 merah = C(4,2) = 6. Semua cara = C(10,2) = 45. Peluang 6/45 = 2/15. (4/25 salah karena menganggap bola dikembalikan.)'),
        ('Dari 5 pria dan 4 wanita akan dipilih panitia 3 orang yang terdiri atas 2 pria dan 1 wanita. Banyak cara memilihnya adalah ...', ['20', '40', '60', '84', '36'], 'B', 'C(5,2) × C(4,1) = 10 × 4 = 40. 84 adalah C(9,3), semua panitia tanpa syarat.'),
        ('Larutan gula 300 gram berkadar 10%. Agar kadarnya menjadi 25%, gula murni yang harus ditambahkan adalah ...', ['45 gram', '60 gram', '75 gram', '50 gram', '40 gram'], 'B', 'Gula awal 30 gram. (30 + x) ÷ (300 + x) = 0,25, jadi 30 + x = 75 + 0,25x, 0,75x = 45, x = 60. Ingat: total larutan ikut bertambah.'),
        ('Pedagang membeli 40 kg beras seharga Rp12.500/kg. Sebanyak 10 kg dijual Rp15.000/kg dan sisanya Rp13.000/kg. Persentase keuntungannya adalah ...', ['6%', '8%', '10%', '12%', '4%'], 'B', 'Modal 500.000. Penjualan 150.000 + 30 × 13.000 = 540.000. Untung 40.000 ÷ 500.000 = 8%.'),
        ('Jumlah umur ayah dan anak sekarang 50 tahun. Lima tahun lalu, umur ayah 4 kali umur anak. Umur anak sekarang adalah ...', ['11 tahun', '13 tahun', '15 tahun', '12 tahun', '10 tahun'], 'B', 'Anak a, ayah 50 - a. Lima tahun lalu: 45 - a = 4(a - 5), jadi 45 - a = 4a - 20, 5a = 65, a = 13.'),
        ('Andi dapat menyelesaikan suatu pekerjaan dalam 12 hari, Budi dalam 18 hari. Mereka bekerja bersama selama 4 hari, lalu Andi berhenti. Sisa pekerjaan diselesaikan Budi dalam ...', ['6 hari', '8 hari', '10 hari', '9 hari', '7 hari'], 'B', 'Bersama per hari 1/12 + 1/18 = 5/36. Dalam 4 hari: 20/36 = 5/9. Sisa 4/9 ÷ (1/18) = 8 hari.'),
    ],
    'pk': [
        ('P = 0,1% dari 3.000\nQ = 3% dari 100', 'C', 'P = 0,001 × 3.000 = 3 dan Q = 0,03 × 100 = 3.'),
        ('x² = 16\nP = x\nQ = 3', 'D', 'x bisa 4 (P > Q) atau -4 (P < Q). Banyak yang lupa akar negatif.'),
        ('P = √5 + √3\nQ = √8', 'A', 'Kuadratkan: P² = 8 + 2√15 dan Q² = 8. Karena 2√15 > 0, P > Q. (√a + √b selalu lebih besar dari √(a + b).)'),
        ('0 < x < 1\nP = x³\nQ = x²', 'B', 'Untuk bilangan di antara 0 dan 1, pangkat yang lebih tinggi menghasilkan nilai lebih kecil. Contoh x = 0,5: P = 0,125, Q = 0,25.'),
    ],
    'logika': [
        ('Semua peneliti adalah orang teliti.\nSebagian orang teliti adalah pemalu.\nTidak ada pemalu yang menjadi juru bicara.\nKesimpulan yang PASTI benar adalah ...', ['Sebagian peneliti pemalu.', 'Tidak ada peneliti yang menjadi juru bicara.', 'Sebagian orang teliti bukan juru bicara.', 'Semua juru bicara adalah peneliti.', 'Tidak dapat disimpulkan apa pun.'], 'C', 'Orang teliti yang pemalu pasti bukan juru bicara, jadi sebagian orang teliti bukan juru bicara. Peneliti belum tentu termasuk yang pemalu, jadi A dan B tidak pasti.'),
        ('Jika ia lolos administrasi, ia mengikuti tes.\nJika ia mengikuti tes, ia diwawancarai.\nIa tidak diwawancarai.\nKesimpulan yang tepat adalah ...', ['Ia lolos administrasi tetapi tidak tes.', 'Ia tidak lolos administrasi.', 'Ia mengikuti tes.', 'Ia mungkin lolos administrasi.', 'Tidak dapat disimpulkan.'], 'B', 'Rantai: lolos → tes → wawancara. Wawancara tidak terjadi, jadi tes tidak terjadi, jadi lolos administrasi juga tidak terjadi (modus tollens dua kali).'),
        ('Ali atau Beni berangkat (paling sedikit satu).\nJika Ali berangkat, Cici tidak berangkat.\nCici berangkat.\nKesimpulan yang tepat adalah ...', ['Ali berangkat.', 'Beni berangkat.', 'Ali dan Beni berangkat.', 'Beni tidak berangkat.', 'Tidak dapat disimpulkan.'], 'B', 'Cici berangkat, jadi Ali tidak berangkat (modus tollens). Karena paling sedikit satu dari Ali atau Beni berangkat, Beni pasti berangkat (silogisme disjungtif).'),
        ('Ingkaran dari "Semua mahasiswa lulus dan sebagian mendapat beasiswa" adalah ...', ['Semua mahasiswa tidak lulus dan tidak mendapat beasiswa.', 'Ada mahasiswa yang tidak lulus atau tidak ada mahasiswa yang mendapat beasiswa.', 'Ada mahasiswa yang tidak lulus dan tidak ada yang mendapat beasiswa.', 'Sebagian mahasiswa lulus atau semua mendapat beasiswa.', 'Semua mahasiswa lulus tetapi tidak ada yang mendapat beasiswa.'], 'B', 'Negasi "p dan q" adalah "bukan p atau bukan q". Bukan "semua lulus" = ada yang tidak lulus; bukan "sebagian mendapat beasiswa" = tidak ada yang mendapat beasiswa.'),
        ('Hanya peserta yang lolos seleksi berkas yang boleh mengikuti wawancara.\nDina mengikuti wawancara.\nKesimpulan yang tepat adalah ...', ['Semua yang lolos berkas mengikuti wawancara.', 'Dina lolos seleksi berkas.', 'Dina belum tentu lolos seleksi berkas.', 'Dina akan lolos beasiswa.', 'Tidak dapat disimpulkan.'], 'B', '"Hanya A yang boleh B" berarti "jika B maka A". Dina mengikuti wawancara, jadi Dina pasti lolos berkas. A adalah kebalikan yang tidak dijamin.'),
        ('Pernyataan yang setara dengan "Jika tidak hujan, maka kami bermain di luar" adalah ...', ['Jika hujan, kami tidak bermain di luar.', 'Jika kami tidak bermain di luar, maka hujan.', 'Jika kami bermain di luar, maka tidak hujan.', 'Hujan dan kami bermain di luar.', 'Tidak hujan dan kami tidak bermain di luar.'], 'B', 'Kontraposisi: "jika bukan q maka bukan p". Bukan (bermain di luar) → bukan (tidak hujan) = hujan. A adalah invers dan tidak setara.'),
        ('Tidak semua pelamar memiliki sertifikat bahasa.\nSemua penerima beasiswa memiliki sertifikat bahasa.\nKesimpulan yang PASTI benar adalah ...', ['Semua pelamar tidak menerima beasiswa.', 'Ada pelamar yang tidak menjadi penerima beasiswa.', 'Semua yang bersertifikat menerima beasiswa.', 'Tidak ada pelamar yang menerima beasiswa.', 'Sebagian penerima beasiswa tidak bersertifikat.'], 'B', 'Ada pelamar tanpa sertifikat. Penerima beasiswa pasti bersertifikat, jadi pelamar tanpa sertifikat itu pasti bukan penerima.'),
        ('Jika Mira datang, rapat dimulai tepat waktu.\nJika hujan, rapat tidak dimulai tepat waktu.\nHari ini hujan.\nKesimpulan yang tepat adalah ...', ['Mira datang.', 'Mira tidak datang.', 'Rapat dimulai tepat waktu.', 'Mira datang terlambat.', 'Tidak dapat disimpulkan.'], 'B', 'Hujan → rapat tidak tepat waktu. Rapat tidak tepat waktu → Mira tidak datang (modus tollens dari premis pertama).'),
        ('Tidak ada A yang merupakan B.\nSemua C adalah B.\nKesimpulan yang tepat adalah ...', ['Semua C adalah A.', 'Tidak ada C yang merupakan A.', 'Sebagian A adalah C.', 'Semua B adalah C.', 'Sebagian C bukan B.'], 'B', 'C seluruhnya berada di dalam B, sedangkan A sama sekali di luar B. Maka C dan A tidak beririsan.'),
        ('Manakah argumen yang SAH (valid)?', ['Jika sakit, Lia tidak masuk. Lia tidak masuk. Jadi Lia sakit.', 'Jika sakit, Lia tidak masuk. Lia sakit. Jadi Lia tidak masuk.', 'Jika sakit, Lia tidak masuk. Lia tidak sakit. Jadi Lia masuk.', 'Semua dokter sibuk. Lia sibuk. Jadi Lia dokter.', 'Sebagian siswa pintar. Lia siswa. Jadi Lia pintar.'], 'B', 'Hanya B yang modus ponens. A membenarkan akibat, C mengingkari sebab, D dan E menarik kesimpulan yang tidak dijamin premisnya.'),
    ],
    'analitis': [
        ('Jadwal presentasi', ANALITIS_A, [
            ('Jika J berada di slot 6, presentasi di slot 1 adalah ...', ['K', 'L', 'M', 'N', 'O'], 'A', 'L, M, dan N tidak bisa di slot 1 karena ketiganya harus setelah K. Coba O di slot 1: K di slot 2, M harus di slot 4 (slot 6 milik J), lalu pasangan L-N butuh dua slot berurutan dari slot 3 dan 5 yang tersisa, tidak bisa. Jadi slot 1 = K.'),
            ('Pernyataan yang PASTI benar adalah ...', ['K berada di slot 2.', 'N tidak berada di slot 4.', 'O berada di slot 3.', 'L lebih awal daripada M.', 'J berada di slot 1.'], 'B', 'Bila N di slot 4, L di slot 3 dan K di slot 1 atau 2. M (genap) di slot 2 atau 6, J di ujung yang lain, sehingga O terpaksa di slot 5, bersebelahan dengan N. Jadi N tidak mungkin di slot 4. Pilihan lain hanya benar di sebagian susunan.'),
            ('Jika O berada di slot 5, presentasi di slot 3 adalah ...', ['K', 'L', 'M', 'N', 'J'], 'D', 'O di slot 5 berarti J di slot 6 (slot 1 harus K agar K mendahului L dan M). Urutannya K, L, N, M, O, J. Slot 3 = N.'),
            ('Ada berapa urutan berbeda yang memenuhi semua aturan?', ['4', '5', '6', '7', '8'], 'C', 'Enam urutan: JKOLNM, JKOMLN, JOKLNM, JOKMLN, KLNMOJ, KMOLNJ. Kuncinya: J di ujung, pasangan L-N selalu menempel, dan M di slot genap.'),
        ]),
        ('Pilihan beasiswa', ANALITIS_B, [
            ('Pernyataan yang PASTI benar adalah ...', ['Eko memilih Y.', 'Bima tidak memilih Y.', 'Cakra memilih X.', 'Ana memilih X.', 'Tepat dua orang memilih Z.'], 'B', 'Hanya satu orang memilih Y. Bila Bima memilih Y, Ana juga memilih Y (aturan 2), jadi ada dua orang. Maka Bima (dan Ana) tidak mungkin memilih Y.'),
            ('Jika Cakra memilih Y, siapa saja yang memilih Z?', ['Dewi saja', 'Dewi dan Eko', 'Ana dan Dewi', 'Bima, Dewi, dan Eko', 'Cakra dan Dewi'], 'B', 'Cakra Y, maka Eko bukan Y dan bukan X (aturan 6), jadi Eko Z. X harus dipilih seseorang: Ana dan Bima memilih X. Yang memilih Z: Dewi dan Eko.'),
            ('Jika Ana memilih Z, beasiswa yang dipilih Cakra adalah ...', ['X', 'Y', 'Z', 'X atau Y', 'Tidak dapat ditentukan'], 'A', 'Ana dan Bima Z, Dewi Z. X dan Y harus terisi oleh Cakra dan Eko. Eko tidak memilih X, jadi Eko Y dan Cakra X.'),
            ('Siapa saja yang MUNGKIN memilih Y?', ['Ana atau Bima', 'Cakra atau Eko', 'Hanya Eko', 'Hanya Cakra', 'Dewi atau Eko'], 'B', 'Ana-Bima tidak mungkin (pilihan pertama), Dewi pasti Z. Ada susunan sah dengan Cakra memilih Y dan ada yang dengan Eko memilih Y.'),
        ]),
    ],
    'figural': [
        ('arrow_dots', [(0, 1), (90, 2), (180, 3), (270, 4)], [(90, 5), (0, 4), (0, 5), (270, 5)], 'C', 'Dua hal berubah sekaligus: panah berputar 90° searah jarum jam dan jumlah titik bertambah satu. Berikutnya panah kembali ke atas dengan 5 titik.', 'Gambar berikutnya dalam pola adalah ...'),
        ('grid', [[0, 4], [1], [2, 4], [5]], [[8], [8, 4], [7, 4], [6, 4]], 'B', 'Sel di tepi berpindah searah jarum jam satu langkah (kiri atas → tengah atas → kanan atas → kanan tengah → kanan bawah), sedangkan sel tengah muncul dan hilang bergantian. Berikutnya: kanan bawah + tengah.', 'Gambar berikutnya dalam pola adalah ...'),
        ('poly_fill', [(3, False), (4, True), (5, False)], [(6, False), (7, True), (4, True), (6, True)], 'D', 'Jumlah sisi bertambah satu (3, 4, 5, lalu 6) dan isi bergantian kosong-penuh. Berikutnya segi enam berwarna penuh.', 'Gambar berikutnya dalam pola adalah ...'),
        ('arrow', [0, 45, 135, 270], [90, 0, 180, 315], 'A', 'Putarannya makin besar: +45°, +90°, +135°, lalu +180°. 270° + 180° = 450° = 90°, panah menunjuk ke kanan.', 'Gambar berikutnya dalam pola adalah ...'),
        ('grid', None, [[0, 3, 6, 7], [0, 1, 2, 3], [2, 5, 7, 8], [5, 6, 7, 8]], 'C', 'Tiga gambar adalah bentuk L yang sama diputar 90°, 180°, atau 270°. Gambar C adalah cerminannya, sehingga tidak bisa didapat hanya dengan memutar.', 'Gambar mana yang berbeda dari yang lain?'),
        ('arrow_dots', [(0, 5), (315, 4), (270, 3), (225, 2)], [(135, 1), (180, 1), (180, 2), (0, 1)], 'B', 'Panah berputar 45° berlawanan arah jarum jam dan titik berkurang satu. Berikutnya panah menunjuk ke bawah (180°) dengan 1 titik.', 'Gambar berikutnya dalam pola adalah ...'),
    ],
    'kritis': [
        ('Kota X memasang 500 kamera tilang elektronik. Setahun kemudian, jumlah kecelakaan turun 20%. Wali kota menyimpulkan bahwa kamera itulah penyebabnya.\nPernyataan yang paling MELEMAHKAN kesimpulan tersebut adalah ...', ['Kamera dipasang di jalan-jalan utama.', 'Pada tahun yang sama, kota-kota tetangga tanpa kamera tilang juga mengalami penurunan kecelakaan sekitar 20%.', 'Warga mendukung pemasangan kamera.', 'Biaya kamera cukup mahal.', 'Kecelakaan paling banyak terjadi malam hari.'], 'B', 'Bila kota tanpa kamera mengalami penurunan yang sama, kemungkinan ada faktor lain (cuaca, kebijakan nasional) yang menyebabkannya.'),
        ('"Universitas A lebih bermutu daripada Universitas B karena gaji awal lulusan A lebih tinggi."\nAsumsi yang mendasari argumen tersebut adalah ...', ['Universitas A lebih tua.', 'Gaji awal lulusan terutama ditentukan oleh mutu pendidikan universitasnya, bukan faktor lain seperti jurusan atau latar belakang mahasiswa.', 'Lulusan B tidak bekerja.', 'Semua lulusan A bekerja di kota besar.', 'Biaya kuliah A lebih mahal.'], 'B', 'Argumen hanya masuk akal bila perbedaan gaji disebabkan mutu universitas. Bila jurusan atau latar belakang berbeda, kesimpulannya runtuh.'),
        ('Data seleksi: 80% pelamar yang lolos memiliki skor IELTS minimal 7, sedangkan hanya 30% dari seluruh pelamar memiliki skor itu.\nKesimpulan yang paling didukung data adalah ...', ['Skor IELTS minimal 7 menjamin lolos.', '80% pelamar dengan skor minimal 7 lolos.', 'Pelamar dengan skor minimal 7 berpeluang lolos lebih besar daripada rata-rata pelamar.', 'Pelamar dengan skor di bawah 7 tidak mungkin lolos.', 'Skor IELTS tidak berpengaruh.'], 'C', 'Kelompok skor ≥ 7 hanya 30% pelamar tetapi menyumbang 80% yang lolos, jadi peluang lolosnya di atas rata-rata. B membalik arah persentase (jebakan), A dan D terlalu mutlak.'),
        ('Peneliti menyimpulkan bahwa membaca fiksi meningkatkan empati, karena pembaca fiksi memiliki skor empati lebih tinggi daripada yang bukan pembaca.\nPernyataan yang paling MEMPERKUAT kesimpulan tersebut adalah ...', ['Pembaca fiksi lebih banyak perempuan.', 'Dalam eksperimen acak, kelompok yang ditugasi membaca fiksi selama sebulan mengalami kenaikan skor empati, sedangkan kelompok kontrol tidak.', 'Orang yang berempati tinggi lebih suka membaca fiksi.', 'Buku fiksi semakin murah.', 'Banyak penulis fiksi berempati tinggi.'], 'B', 'Eksperimen acak menyingkirkan kemungkinan sebab terbalik. C justru melemahkan karena menunjukkan empati yang menyebabkan membaca, bukan sebaliknya.'),
        ('Jika hari ini Sabtu, 1.000 hari lagi adalah hari ...', ['Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Senin'], 'B', '1.000 ÷ 7 = 142 minggu sisa 6 hari (7 × 142 = 994). Sabtu + 6 hari = Jumat.'),
        ('Sudut terkecil antara jarum jam dan jarum menit pada pukul 07.20 adalah ...', ['90°', '100°', '110°', '120°', '80°'], 'B', 'Jarum menit di angka 4 = 120°. Jarum jam bergerak 0,5° per menit: 7 × 30° + 20 × 0,5° = 220°. Selisih 220° - 120° = 100°.'),
    ],
}

if __name__ == '__main__':
    build(SPEC)
