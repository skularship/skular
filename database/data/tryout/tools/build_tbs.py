"""Tes Bakat Skolastik Set 1 (gaya seleksi LPDP / beasiswa pemerintah; original content by the Skular team).

Verbal 30 (sinonim, antonim, analogi, pemahaman bacaan), Kuantitatif 30 (deret, aritmetika, soal cerita, perbandingan
kuantitatif), Penalaran 30 (logika, analitis, figural bergambar, sebab-akibat). Skor 0-100 per subtes, total 0-300
(TbsScoringStrategy). Format dan bobot seleksi asli berubah tiap tahun: cek panduan seleksi terbaru.
"""
import math, os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import q, unit, save, balance, MEDIA
from PIL import Image, ImageDraw, ImageFont

E = 'tbs'
units, qs, media = [], [], {'units': {}, 'questions': {}}


def Q(*a, **k):
    k.setdefault('exam', E)
    return q(*a, **k)


def add(items, skill, unit_code, source, start, shuffle=True):
    for i, (prompt, opts, key, why) in enumerate(items):
        n = start + i
        if shuffle:
            opts, key, why = balance(n + 2, opts, key, why)
        qs.append(Q(f'TB1-{skill[0].upper()}{n:02d}', skill, n, 'pilihan_tunggal', prompt, key, opts, unit=unit_code, source=source, why=why))
    return start + len(items)


# ---------------------------------------------------------------- VERBAL
units += [unit('TB1-V1', 'verbal', 'Sinonim', E), unit('TB1-V2', 'verbal', 'Antonim', E), unit('TB1-V3', 'verbal', 'Analogi', E)]
SINONIM = [
 ('EKSPLISIT', ['tersirat', 'tegas dan terang-terangan', 'rumit', 'terbatas', 'sementara'], 'B', 'Eksplisit = dinyatakan secara jelas/terang-terangan. Lawannya implisit (tersirat), jadi A adalah jebakan antonim.'),
 ('KONKLUSI', ['pendahuluan', 'kesimpulan', 'pertanyaan', 'perbandingan', 'gagasan'], 'B', 'Konklusi = kesimpulan (dari bahasa Inggris conclusion).'),
 ('AMBIGU', ['bermakna ganda', 'sangat jelas', 'bersemangat', 'berlebihan', 'tidak sopan'], 'A', 'Ambigu = dapat ditafsirkan lebih dari satu makna.'),
 ('PROAKTIF', ['menunggu perintah', 'mengambil inisiatif lebih dulu', 'bereaksi setelah ada masalah', 'tidak peduli', 'bekerja sendirian'], 'B', 'Proaktif = bertindak lebih dulu sebelum diminta atau sebelum masalah muncul. C adalah makna reaktif.'),
 ('KREDIBEL', ['mahal', 'dapat dipercaya', 'terkenal', 'berpengalaman', 'berpendidikan'], 'B', 'Kredibel = dapat dipercaya. Terkenal atau berpengalaman belum tentu kredibel.'),
 ('ESENSIAL', ['tambahan', 'mendasar', 'mewah', 'umum', 'opsional'], 'B', 'Esensial = sangat penting, mendasar (hakiki). Tambahan dan opsional adalah lawannya.'),
]
ANTONIM = [
 ('OPTIMIS', ['yakin', 'pesimis', 'realistis', 'semangat', 'gigih'], 'B', 'Optimis = berpandangan baik terhadap masa depan; lawannya pesimis.'),
 ('KONVERGEN', ['memusat', 'divergen (menyebar)', 'sejajar', 'tetap', 'searah'], 'B', 'Konvergen = menuju satu titik (memusat); lawannya divergen = menyebar. A adalah sinonim (jebakan).'),
 ('ABSTRAK', ['konkret', 'rumit', 'samar', 'teoretis', 'umum'], 'A', 'Abstrak = tidak berwujud; lawannya konkret = nyata, berwujud.'),
 ('DEFISIT', ['kerugian', 'surplus', 'utang', 'anggaran', 'impas'], 'B', 'Defisit = kekurangan (pengeluaran > pemasukan); lawannya surplus = kelebihan. Impas berarti seimbang, bukan lawan.'),
 ('STATIS', ['diam', 'dinamis', 'stabil', 'lambat', 'kaku'], 'B', 'Statis = tidak bergerak/tetap; lawannya dinamis = terus bergerak/berubah.'),
 ('TEMPORER', ['permanen', 'singkat', 'darurat', 'baru', 'cepat'], 'A', 'Temporer = sementara; lawannya permanen = tetap.'),
]
ANALOGI = [
 ('DOKTER : STETOSKOP = ...', ['pelukis : kuas', 'guru : murid', 'petani : sawah', 'penulis : buku', 'pilot : bandara'], 'A', 'Hubungan: profesi dan alat kerjanya. Dokter memakai stetoskop, pelukis memakai kuas. "Penulis : buku" adalah profesi dan hasil karya, bukan alat.'),
 ('AIR : HAUS = ...', ['api : panas', 'makanan : lapar', 'obat : dokter', 'tidur : malam', 'lampu : terang'], 'B', 'Hubungan: sesuatu yang menghilangkan suatu keadaan. Air menghilangkan haus, makanan menghilangkan lapar.'),
 ('KEPOMPONG : KUPU-KUPU = ...', ['telur : sarang', 'kecebong : katak', 'bunga : buah', 'ulat : daun', 'anak : sekolah'], 'B', 'Hubungan: tahap perkembangan dan bentuk dewasanya (metamorfosis). Kecebong berkembang menjadi katak.'),
 ('PENA : MENULIS = ...', ['buku : membaca', 'gunting : memotong', 'kertas : melipat', 'meja : belajar', 'kamera : foto'], 'B', 'Hubungan: alat dan fungsinya (kata kerja). Gunting untuk memotong. "Kamera : foto" adalah alat dan hasil.'),
 ('GURU : SEKOLAH = ...', ['hakim : pengadilan', 'pasien : rumah sakit', 'polisi : pencuri', 'koki : makanan', 'sopir : mobil'], 'A', 'Hubungan: profesi dan tempat kerjanya. Hakim bekerja di pengadilan. Pasien bukan profesi.'),
 ('DETIK : MENIT = ...', ['jam : hari', 'menit : jam', 'hari : tahun', 'minggu : bulan', 'tahun : abad'], 'B', 'Hubungan: 60 satuan kecil = 1 satuan besar. 60 detik = 1 menit, 60 menit = 1 jam. Pilihan lain tidak berkelipatan 60.'),
 ('BUKU : PERPUSTAKAAN = ...', ['lukisan : galeri', 'guru : kelas', 'uang : dompet kosong', 'pohon : daun', 'surat : pena'], 'A', 'Hubungan: benda dan tempat koleksinya. Lukisan dikoleksi di galeri.'),
 ('RAJIN : PANDAI = ...', ['hemat : kaya', 'malas : rajin', 'tinggi : besar', 'sakit : dokter', 'cepat : lari'], 'A', 'Hubungan: sebab-akibat. Rajin menyebabkan pandai, hemat menyebabkan kaya. "Malas : rajin" adalah lawan kata.'),
]
n = 1
n = add([(f'Sinonim kata {w} adalah ...', o, k, y) for w, o, k, y in SINONIM], 'verbal', 'TB1-V1', 'Sinonim', n)
n = add([(f'Lawan kata (antonim) {w} adalah ...', o, k, y) for w, o, k, y in ANTONIM], 'verbal', 'TB1-V2', 'Antonim', n)
n = add([(f'Pilih pasangan kata yang hubungannya sama:\n{w}', o, k, y) for w, o, k, y in ANALOGI], 'verbal', 'TB1-V3', 'Analogi', n)

BACAAN1 = """# Bonus demografi: berkah atau beban?

Indonesia diperkirakan mengalami puncak bonus demografi pada dekade 2030-an, yaitu saat jumlah penduduk usia produktif (15-64 tahun) jauh lebih besar daripada penduduk usia tidak produktif. Kondisi ini dapat mempercepat pertumbuhan ekonomi karena lebih banyak orang bekerja dan membayar pajak, sementara **beban tanggungan** relatif kecil.

Namun, bonus demografi bukan jaminan kemakmuran. Jika penduduk usia produktif tidak memiliki keterampilan yang dibutuhkan pasar kerja, yang muncul justru pengangguran dalam jumlah besar. Karena itu, banyak ahli menekankan pentingnya investasi pada pendidikan, kesehatan, dan pelatihan vokasi sejak sekarang.

Pengalaman beberapa negara Asia Timur menunjukkan bahwa bonus demografi menjadi berkah bila disertai kebijakan yang tepat. Sebaliknya, beberapa negara lain melewatkan kesempatan ini dan kini menghadapi penduduk yang menua sebelum sempat menjadi sejahtera."""
BACAAN2 = """# Mikroplastik di sekitar kita

Mikroplastik adalah partikel plastik berukuran kurang dari lima milimeter. Partikel ini berasal dari pecahan sampah plastik besar, serat pakaian sintetis yang terlepas saat dicuci, dan butiran kecil dalam beberapa produk kosmetik.

Karena ukurannya sangat kecil, mikroplastik sulit disaring oleh instalasi pengolahan air dan akhirnya masuk ke sungai serta laut. Penelitian telah menemukan mikroplastik di dalam ikan, garam dapur, bahkan air minum kemasan.

Dampaknya bagi kesehatan manusia masih terus diteliti, tetapi para ilmuwan khawatir partikel ini dapat membawa zat kimia berbahaya ke dalam tubuh. Beberapa negara telah melarang butiran mikro dalam kosmetik. Langkah lain yang disarankan antara lain memasang filter pada mesin cuci dan mengurangi penggunaan plastik sekali pakai."""
units += [unit('TB1-V4', 'verbal', 'Bacaan 1 · Bonus demografi', E, passage=BACAAN1), unit('TB1-V5', 'verbal', 'Bacaan 2 · Mikroplastik', E, passage=BACAAN2)]
n = add([
 ('Gagasan utama bacaan tersebut adalah ...', ['Indonesia pasti makmur pada 2030-an.', 'Bonus demografi bermanfaat hanya bila disiapkan dengan kebijakan yang tepat.', 'Negara Asia Timur lebih maju dari Indonesia.', 'Penduduk usia produktif membayar pajak lebih banyak.', 'Pengangguran tidak bisa dihindari.'], 'B', 'Paragraf 2 dan 3 menegaskan bonus demografi bukan jaminan dan menjadi berkah bila ada kebijakan yang tepat. A bertentangan dengan teks.'),
 ('Makna "beban tanggungan" dalam bacaan adalah ...', ['utang negara', 'penduduk usia tidak produktif yang ditanggung penduduk usia produktif', 'pajak yang dibayar pekerja', 'biaya pendidikan', 'jumlah pengangguran'], 'B', 'Konteks kalimat membandingkan usia produktif dan tidak produktif. Beban tanggungan = penduduk tidak produktif (anak dan lansia) yang dibiayai penduduk produktif.'),
 ('Menurut bacaan, apa risiko bila penduduk usia produktif tidak punya keterampilan yang dibutuhkan?', ['Pajak naik', 'Pengangguran dalam jumlah besar', 'Penduduk menua lebih cepat', 'Investasi asing meningkat', 'Jumlah penduduk berkurang'], 'B', 'Paragraf 2: "yang muncul justru pengangguran dalam jumlah besar."'),
 ('Pernyataan yang SESUAI dengan bacaan adalah ...', ['Semua negara Asia Timur gagal memanfaatkan bonus demografi.', 'Investasi pendidikan dan kesehatan perlu dimulai sejak sekarang.', 'Bonus demografi Indonesia sudah berakhir.', 'Pelatihan vokasi tidak penting.', 'Penduduk usia 65 tahun ke atas termasuk usia produktif.'], 'B', 'Paragraf 2: ahli menekankan investasi pendidikan, kesehatan, dan vokasi "sejak sekarang". E salah karena usia produktif 15-64.'),
 ('Sikap penulis terhadap bonus demografi adalah ...', ['menolak sepenuhnya', 'optimis tetapi mengingatkan perlunya persiapan', 'tidak peduli', 'yakin pasti berhasil', 'menyalahkan pemerintah'], 'B', 'Penulis menyebut potensi positif (paragraf 1) sekaligus syarat dan risikonya (paragraf 2-3): optimis yang berhati-hati.'),
], 'verbal', 'TB1-V4', 'Pemahaman bacaan', n)
n = add([
 ('Menurut bacaan, mikroplastik adalah ...', ['plastik yang bisa terurai', 'partikel plastik berukuran kurang dari lima milimeter', 'bahan kosmetik alami', 'sampah plastik besar di laut', 'serat kapas'], 'B', 'Kalimat pertama memberi definisinya.'),
 ('Yang TIDAK disebut sebagai sumber mikroplastik adalah ...', ['pecahan sampah plastik besar', 'serat pakaian sintetis', 'butiran dalam kosmetik', 'ban kendaraan yang aus', 'serat yang terlepas saat mencuci'], 'D', 'Teks hanya menyebut sampah plastik besar, serat pakaian sintetis (lepas saat dicuci), dan butiran kosmetik. Ban tidak disebut.'),
 ('Mengapa mikroplastik dapat masuk ke sungai dan laut?', ['Sengaja dibuang ke laut', 'Ukurannya terlalu kecil untuk disaring instalasi pengolahan air', 'Terbawa angin dari pabrik', 'Dimakan ikan di darat', 'Larut dalam air'], 'B', 'Paragraf 2: "Karena ukurannya sangat kecil, mikroplastik sulit disaring ...".'),
 ('Pernyataan yang sesuai dengan bacaan adalah ...', ['Mikroplastik terbukti menyebabkan kanker.', 'Dampak mikroplastik bagi kesehatan manusia masih diteliti.', 'Semua negara melarang kosmetik.', 'Air minum kemasan bebas mikroplastik.', 'Mikroplastik hanya ada di laut.'], 'B', 'Paragraf 3: "Dampaknya bagi kesehatan manusia masih terus diteliti". A terlalu pasti, D dan E bertentangan.'),
 ('Judul lain yang paling tepat untuk bacaan tersebut adalah ...', ['Cara Membuat Kosmetik Alami', 'Mikroplastik: Asal, Penyebaran, dan Upaya Mengatasinya', 'Sejarah Plastik di Dunia', 'Manfaat Ikan bagi Kesehatan', 'Teknologi Mesin Cuci Modern'], 'B', 'Teks membahas asal (paragraf 1), penyebaran (paragraf 2), dan upaya mengurangi (paragraf 3).'),
], 'verbal', 'TB1-V5', 'Pemahaman bacaan', n)

# ---------------------------------------------------------------- KUANTITATIF
K_DIR = '# Petunjuk Kuantitatif\n\nPilih satu jawaban yang paling tepat. Boleh memakai kertas coretan; kalkulator tidak tersedia di seleksi asli.'
units += [unit('TB1-K1', 'quantitative', 'Deret angka · Petunjuk', E, passage=K_DIR), unit('TB1-K2', 'quantitative', 'Aritmetika dan aljabar · Petunjuk', E, passage=K_DIR),
          unit('TB1-K3', 'quantitative', 'Soal cerita · Petunjuk', E, passage=K_DIR),
          unit('TB1-K4', 'quantitative', 'Perbandingan kuantitatif · Petunjuk', E, passage=K_DIR + '\n\nBandingkan P dan Q, lalu pilih:\n\n- **A** P lebih besar dari Q\n- **B** P lebih kecil dari Q\n- **C** P sama dengan Q\n- **D** hubungan P dan Q tidak dapat ditentukan')]
DERET = [
 ('2, 5, 10, 17, 26, ...', ['35', '37', '39', '36', '41'], 'B', 'Selisihnya +3, +5, +7, +9 (bilangan ganjil naik). Berikutnya +11: 26 + 11 = 37.'),
 ('3, 6, 12, 24, ...', ['36', '48', '30', '42', '72'], 'B', 'Setiap suku dikali 2: 24 × 2 = 48.'),
 ('1, 1, 2, 3, 5, 8, ...', ['11', '12', '13', '14', '16'], 'C', 'Deret Fibonacci: suku = jumlah dua suku sebelumnya. 5 + 8 = 13.'),
 ('100, 95, 85, 70, ...', ['55', '50', '45', '60', '40'], 'B', 'Selisihnya -5, -10, -15, lalu -20: 70 - 20 = 50.'),
 ('2, 3, 5, 7, 11, 13, ...', ['15', '17', '19', '16', '14'], 'B', 'Deret bilangan prima. Setelah 13, prima berikutnya 17 (15 bukan prima: 3 × 5).'),
 ('4, 9, 16, 25, ...', ['30', '34', '36', '49', '32'], 'C', 'Bilangan kuadrat: 2², 3², 4², 5², lalu 6² = 36.'),
 ('5, 7, 11, 19, 35, ...', ['51', '67', '70', '63', '53'], 'B', 'Selisihnya +2, +4, +8, +16 (dikali 2), lalu +32: 35 + 32 = 67.'),
 ('1, 4, 2, 8, 4, 16, ...', ['8', '32', '12', '20', '6'], 'A', 'Pola bergantian ×4 lalu ÷2: 1×4=4, 4÷2=2, 2×4=8, 8÷2=4, 4×4=16, 16÷2=8.'),
]
ARIT = [
 ('25% dari 480 adalah ...', ['100', '120', '140', '96', '125'], 'B', '25% = 1/4. 480 ÷ 4 = 120.'),
 ('0,75 × 64 = ...', ['42', '46', '48', '52', '56'], 'C', '0,75 = 3/4. 64 ÷ 4 × 3 = 48.'),
 ('Jika 3x - 7 = 2x + 5, maka x = ...', ['2', '10', '12', '-2', '6'], 'C', 'Pindahkan: 3x - 2x = 5 + 7, jadi x = 12.'),
 ('√144 + 3² = ...', ['18', '21', '24', '15', '27'], 'B', '√144 = 12 dan 3² = 9. 12 + 9 = 21.'),
 ('2/5 + 3/10 = ...', ['5/15', '7/10', '1/2', '6/10', '5/10'], 'B', 'Samakan penyebut: 4/10 + 3/10 = 7/10. Jangan menjumlahkan penyebut (5/15 salah).'),
 ('Jika a = 3 dan b = -2, nilai a² - 2ab + b² = ...', ['1', '5', '13', '25', '-11'], 'D', 'a² - 2ab + b² = (a - b)² = (3 - (-2))² = 5² = 25.'),
 ('Rata-rata 5 bilangan adalah 14. Setelah ditambah satu bilangan, rata-ratanya menjadi 15. Bilangan yang ditambahkan adalah ...', ['15', '16', '18', '20', '21'], 'D', 'Jumlah awal 5 × 14 = 70. Jumlah baru 6 × 15 = 90. Bilangan baru = 90 - 70 = 20.'),
 ('15% dari x adalah 45. Nilai x = ...', ['250', '300', '350', '450', '675'], 'B', 'x = 45 ÷ 0,15 = 300.'),
 ('(2⁵ × 2³) ÷ 2⁶ = ...', ['2', '4', '8', '16', '1'], 'B', 'Pangkat dijumlah saat dikali (5 + 3 = 8) dan dikurangi saat dibagi (8 - 6 = 2). 2² = 4.'),
 ('1,2 jam sama dengan ...', ['1 jam 20 menit', '72 menit', '62 menit', '80 menit', '102 menit'], 'B', '1,2 × 60 = 72 menit. Jebakan umum: 1,2 jam dibaca 1 jam 20 menit (salah, itu 1,33 jam).'),
]
CERITA = [
 ('Harga baju Rp200.000 mendapat diskon 20%, lalu diskon lagi 10% dari harga setelah diskon pertama. Harga akhirnya ...', ['Rp140.000', 'Rp144.000', 'Rp150.000', 'Rp160.000', 'Rp136.000'], 'B', '200.000 × 0,8 = 160.000, lalu × 0,9 = 144.000. Diskon bertingkat tidak sama dengan diskon 30% (Rp140.000).'),
 ('Mobil melaju 60 km/jam. Waktu untuk menempuh 150 km adalah ...', ['2 jam', '2 jam 15 menit', '2 jam 30 menit', '2 jam 50 menit', '3 jam'], 'C', 'Waktu = jarak ÷ kecepatan = 150 ÷ 60 = 2,5 jam = 2 jam 30 menit.'),
 ('Sebuah pekerjaan selesai dalam 10 hari oleh 6 orang. Jika dikerjakan 4 orang dengan kecepatan yang sama, pekerjaan selesai dalam ...', ['12 hari', '15 hari', '18 hari', '8 hari', '20 hari'], 'B', 'Perbandingan berbalik nilai: 6 × 10 = 60 hari-orang. 60 ÷ 4 = 15 hari.'),
 ('Uang A dan B berbanding 3 : 5 dengan jumlah Rp640.000. Uang B adalah ...', ['Rp240.000', 'Rp320.000', 'Rp380.000', 'Rp400.000', 'Rp420.000'], 'D', 'Total bagian 3 + 5 = 8. Satu bagian = 640.000 ÷ 8 = 80.000. Uang B = 5 × 80.000 = 400.000.'),
 ('Umur ayah sekarang 3 kali umur anaknya. Sepuluh tahun lagi, umur ayah 2 kali umur anaknya. Umur anak sekarang adalah ...', ['8 tahun', '10 tahun', '12 tahun', '15 tahun', '20 tahun'], 'B', 'Misal anak = a, ayah = 3a. 3a + 10 = 2(a + 10), jadi 3a + 10 = 2a + 20, a = 10.'),
 ('Kolam berukuran 12 m × 5 m × 1,5 m diisi penuh air. Volume airnya ... liter.', ['9.000', '90.000', '900', '900.000', '75.000'], 'B', 'Volume = 12 × 5 × 1,5 = 90 m³. 1 m³ = 1.000 liter, jadi 90.000 liter.'),
 ('Tabungan Rp2.000.000 mendapat bunga tunggal 6% per tahun. Setelah 2 tahun, jumlah tabungan menjadi ...', ['Rp2.120.000', 'Rp2.240.000', 'Rp2.247.200', 'Rp2.360.000', 'Rp2.200.000'], 'B', 'Bunga tunggal per tahun = 6% × 2.000.000 = 120.000. Dua tahun = 240.000. Total 2.240.000. (2.247.200 adalah bunga majemuk.)'),
 ('Dari 40 siswa, 24 menyukai matematika, 18 menyukai fisika, dan 8 menyukai keduanya. Banyak siswa yang tidak menyukai keduanya adalah ...', ['4', '6', '8', '10', '14'], 'B', 'Yang menyukai minimal satu = 24 + 18 - 8 = 34. Tidak menyukai keduanya = 40 - 34 = 6.'),
]
PERBANDINGAN = ['P lebih besar dari Q', 'P lebih kecil dari Q', 'P sama dengan Q', 'Hubungan P dan Q tidak dapat ditentukan']
PK = [
 ('P = 30% dari 50\nQ = 50% dari 30', 'C', 'P = 15 dan Q = 15. Ingat: a% dari b selalu sama dengan b% dari a.'),
 ('x > 0\nP = x²\nQ = x', 'D', 'Bila x = 2, P > Q. Bila x = 0,5, P < Q. Bila x = 1, sama. Karena bisa berubah, tidak dapat ditentukan.'),
 ('P = 2/3\nQ = 0,67', 'B', '2/3 = 0,666... yang sedikit lebih kecil dari 0,67.'),
 ('P = jumlah sudut dalam segitiga\nQ = 2 × 90°', 'C', 'Jumlah sudut segitiga 180°, dan 2 × 90° = 180°.'),
]
n = 1
n = add([(f'Bilangan berikutnya dari deret: {p}', o, k, y) for p, o, k, y in DERET], 'quantitative', 'TB1-K1', 'Deret angka', n)
n = add(ARIT, 'quantitative', 'TB1-K2', 'Aritmetika dan aljabar', n)
n = add(CERITA, 'quantitative', 'TB1-K3', 'Soal cerita', n)
n = add([(p, PERBANDINGAN, k, y) for p, k, y in PK], 'quantitative', 'TB1-K4', 'Perbandingan kuantitatif', n, shuffle=False)

# ---------------------------------------------------------------- PENALARAN
P_DIR = '# Petunjuk Penalaran\n\nPilih satu jawaban yang paling tepat. Pada soal logika, kerjakan hanya berdasarkan pernyataan yang diberikan, bukan pengetahuan umummu.'
units += [unit('TB1-P1', 'reasoning', 'Penalaran logis · Petunjuk', E, passage=P_DIR)]
LOGIKA = [
 ('Semua dokter adalah lulusan universitas.\nSebagian lulusan universitas bekerja di luar negeri.\nKesimpulan yang tepat adalah ...', ['Semua dokter bekerja di luar negeri.', 'Sebagian dokter bekerja di luar negeri.', 'Tidak ada dokter yang bekerja di luar negeri.', 'Tidak dapat dipastikan apakah ada dokter yang bekerja di luar negeri.', 'Semua lulusan universitas adalah dokter.'], 'D', 'Lulusan yang bekerja di luar negeri bisa saja bukan dokter. Jadi tidak ada kesimpulan pasti tentang dokter. B adalah jebakan paling umum.'),
 ('Semua penerima beasiswa wajib menulis laporan semester.\nRina adalah penerima beasiswa.\nKesimpulan yang tepat adalah ...', ['Rina wajib menulis laporan semester.', 'Rina mungkin menulis laporan semester.', 'Rina tidak wajib menulis laporan.', 'Semua yang menulis laporan adalah penerima beasiswa.', 'Rina sudah menulis laporan.'], 'A', 'Silogisme langsung: semua A wajib B, Rina adalah A, maka Rina wajib B. E tidak bisa dipastikan (wajib belum tentu sudah).'),
 ('Jika hujan turun, jalan menjadi basah.\nJalan tidak basah.\nKesimpulan yang tepat adalah ...', ['Hujan turun.', 'Hujan tidak turun.', 'Jalan kering karena panas.', 'Mungkin hujan turun.', 'Tidak dapat disimpulkan.'], 'B', 'Modus tollens: jika p maka q; bukan q; maka bukan p.'),
 ('Jika Andi belajar dengan rajin, ia lulus seleksi.\nAndi tidak lulus seleksi.\nKesimpulan yang tepat adalah ...', ['Andi belajar dengan rajin.', 'Andi tidak belajar dengan rajin.', 'Andi akan mendaftar lagi.', 'Seleksinya terlalu sulit.', 'Tidak dapat disimpulkan.'], 'B', 'Modus tollens lagi: akibatnya tidak terjadi, jadi sebabnya juga tidak terjadi.'),
 ('Jika Sinta rajin berlatih, ia menang lomba.\nSinta menang lomba.\nKesimpulan yang tepat adalah ...', ['Sinta rajin berlatih.', 'Sinta tidak rajin berlatih.', 'Belum tentu Sinta rajin berlatih.', 'Sinta akan berhenti berlatih.', 'Semua pemenang rajin berlatih.'], 'C', 'Ini jebakan "membenarkan akibat". Sinta bisa menang karena sebab lain, jadi tidak bisa dipastikan ia rajin berlatih.'),
 ('Semua A adalah B.\nTidak ada B yang C.\nKesimpulan yang tepat adalah ...', ['Semua C adalah A.', 'Sebagian A adalah C.', 'Tidak ada A yang C.', 'Semua B adalah A.', 'Sebagian C adalah B.'], 'C', 'A seluruhnya di dalam B, dan B sama sekali tidak beririsan dengan C. Maka A juga tidak beririsan dengan C.'),
 ('Ingkaran (negasi) dari "Semua peserta hadir tepat waktu" adalah ...', ['Semua peserta tidak hadir tepat waktu.', 'Ada peserta yang tidak hadir tepat waktu.', 'Tidak ada peserta yang hadir.', 'Sebagian peserta hadir tepat waktu.', 'Semua peserta terlambat.'], 'B', 'Negasi "semua" adalah "ada/beberapa ... tidak". Cukup satu peserta yang tidak tepat waktu untuk membantah pernyataan.'),
 ('Ingkaran dari "Jika ia lulus, maka ia mendapat beasiswa" adalah ...', ['Jika ia tidak lulus, ia tidak mendapat beasiswa.', 'Ia lulus dan tidak mendapat beasiswa.', 'Ia tidak lulus atau mendapat beasiswa.', 'Jika ia mendapat beasiswa, ia lulus.', 'Ia tidak lulus dan mendapat beasiswa.'], 'B', 'Negasi dari "jika p maka q" adalah "p dan bukan q".'),
 ('Pernyataan yang setara dengan "Jika belajar, maka nilainya baik" adalah ...', ['Jika nilainya baik, maka ia belajar.', 'Jika tidak belajar, maka nilainya tidak baik.', 'Jika nilainya tidak baik, maka ia tidak belajar.', 'Ia belajar dan nilainya baik.', 'Ia tidak belajar atau nilainya tidak baik.'], 'C', 'Kontraposisi (bukan q maka bukan p) selalu setara dengan pernyataan asal. A dan B tidak setara.'),
 ('Sebagian peserta tes adalah guru.\nSemua guru gemar membaca.\nKesimpulan yang tepat adalah ...', ['Semua peserta tes gemar membaca.', 'Sebagian peserta tes gemar membaca.', 'Tidak ada peserta tes yang gemar membaca.', 'Semua yang gemar membaca adalah guru.', 'Sebagian guru bukan peserta tes.'], 'B', 'Peserta yang guru pasti gemar membaca, jadi minimal sebagian peserta gemar membaca.'),
]
n = 1
n = add(LOGIKA, 'reasoning', 'TB1-P1', 'Penalaran logis', n)

ANALITIS1 = """# Penalaran analitis · Urutan wawancara

Lima peserta seleksi, yaitu **P, Q, R, S, dan T**, diwawancarai satu per satu secara berurutan. Aturannya:

1. R diwawancarai sebelum P.
2. S diwawancarai tepat setelah Q.
3. T bukan yang pertama dan bukan yang terakhir.
4. P bukan yang terakhir."""
ANALITIS2 = """# Penalaran analitis · Peringkat nilai

Empat sahabat, yaitu **Ani, Budi, Citra, dan Dedi**, membandingkan nilai tes mereka (tidak ada nilai yang sama):

- Nilai Citra lebih tinggi daripada Ani.
- Nilai Budi lebih rendah daripada Ani.
- Nilai Dedi lebih tinggi daripada Citra."""
units += [unit('TB1-P2', 'reasoning', 'Penalaran analitis · Urutan wawancara', E, passage=ANALITIS1),
          unit('TB1-P3', 'reasoning', 'Penalaran analitis · Peringkat nilai', E, passage=ANALITIS2)]
n = add([
 ('Siapa yang diwawancarai terakhir?', ['P', 'Q', 'R', 'S', 'T'], 'D', 'Terakhir bukan P (aturan 4), bukan T (aturan 3), bukan Q (karena S harus setelah Q), bukan R (R harus sebelum P). Maka S.'),
 ('Siapa yang diwawancarai pertama?', ['P', 'Q', 'R', 'S', 'T'], 'C', 'S terakhir, Q keempat. Urutan 1-3 diisi P, R, T. T bukan pertama dan R sebelum P, jadi R pertama.'),
 ('Q diwawancarai pada urutan ke ...', ['1', '2', '3', '4', '5'], 'D', 'S terakhir (urutan 5) dan S tepat setelah Q, jadi Q urutan 4.'),
 ('Jika T diwawancarai tepat sebelum Q, siapa yang diwawancarai pada urutan kedua?', ['P', 'Q', 'R', 'S', 'T'], 'A', 'T tepat sebelum Q berarti T urutan 3. Urutannya R, P, T, Q, S. Urutan kedua adalah P.'),
], 'reasoning', 'TB1-P2', 'Penalaran analitis', n, shuffle=False)
n = add([
 ('Siapa yang nilainya paling tinggi?', ['Ani', 'Budi', 'Citra', 'Dedi', 'Tidak dapat ditentukan'], 'D', 'Urutkan: Dedi > Citra > Ani > Budi. Dedi tertinggi.'),
 ('Siapa yang nilainya paling rendah?', ['Ani', 'Budi', 'Citra', 'Dedi', 'Tidak dapat ditentukan'], 'B', 'Budi lebih rendah dari Ani, dan Ani paling rendah di antara yang lain. Budi terendah.'),
 ('Pernyataan yang PASTI benar adalah ...', ['Ani lebih tinggi dari Citra.', 'Citra lebih tinggi dari Budi.', 'Budi lebih tinggi dari Dedi.', 'Ani tertinggi kedua.', 'Citra terendah.'], 'B', 'Citra > Ani > Budi, jadi Citra pasti lebih tinggi dari Budi.'),
 ('Jika Eka ikut membandingkan dan nilainya di antara Ani dan Citra, Eka berada di peringkat ke berapa dari atas?', ['1', '2', '3', '4', '5'], 'C', 'Urutan baru: Dedi, Citra, Eka, Ani, Budi. Eka peringkat 3.'),
], 'reasoning', 'TB1-P3', 'Penalaran analitis', n, shuffle=False)

# ---- Figural (images)
try:
    FONT = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', 26)
except OSError:
    FONT = ImageFont.load_default()
INK, SOFT = (30, 41, 59), (14, 116, 144)


def canvas(width=1000):
    im = Image.new('RGB', (width, 430), (255, 255, 255))
    d = ImageDraw.Draw(im)
    d.text((24, 14), 'Pola:', font=FONT, fill=INK)
    d.text((24, 232), 'Pilihan:', font=FONT, fill=INK)
    return im, d


def box(d, x, y, label=None):
    d.rounded_rectangle([x, y, x + 150, y + 150], radius=14, outline=(203, 213, 225), width=3)
    if label:
        d.text((x + 66, y + 156), label, font=FONT, fill=SOFT)


def arrow(d, cx, cy, deg):
    r = math.radians(deg)
    tip = (cx + 52 * math.sin(r), cy - 52 * math.cos(r))
    tail = (cx - 46 * math.sin(r), cy + 46 * math.cos(r))
    d.line([tail, tip], fill=INK, width=8)
    for side in (-1, 1):
        a = r + math.pi + side * 0.5
        d.line([tip, (tip[0] + 26 * math.sin(a), tip[1] - 26 * math.cos(a))], fill=INK, width=8)


def dots(d, cx, cy, count):
    pos = [(-35, -35), (35, -35), (0, 0), (-35, 35), (35, 35), (0, -45), (0, 45)]
    for dx, dy in pos[:count]:
        d.ellipse([cx + dx - 11, cy + dy - 11, cx + dx + 11, cy + dy + 11], fill=INK)


def polygon(d, cx, cy, sides):
    if sides == 0:
        d.ellipse([cx - 50, cy - 50, cx + 50, cy + 50], outline=INK, width=6)
        return
    pts = [(cx + 52 * math.sin(2 * math.pi * i / sides), cy - 52 * math.cos(2 * math.pi * i / sides)) for i in range(sides)]
    d.polygon(pts, outline=INK, width=6)


def quadrant(d, cx, cy, q_index):
    d.rectangle([cx - 50, cy - 50, cx + 50, cy + 50], outline=INK, width=5)
    d.line([cx, cy - 50, cx, cy + 50], fill=INK, width=4)
    d.line([cx - 50, cy, cx + 50, cy], fill=INK, width=4)
    ox, oy = [(-50, -50), (0, -50), (0, 0), (-50, 0)][q_index]
    d.rectangle([cx + ox + 3, cy + oy + 3, cx + ox + 48, cy + oy + 48], fill=SOFT)


def ell(d, cx, cy, rot, mirror=False):
    pts = [(-30, -50), (-10, -50), (-10, 30), (35, 30), (35, 50), (-30, 50)]
    if mirror:
        pts = [(-x, y) for x, y in pts]
    r = math.radians(rot)
    out = [(cx + x * math.cos(r) - y * math.sin(r), cy + x * math.sin(r) + y * math.cos(r)) for x, y in pts]
    d.polygon(out, fill=INK)


def circle(d, cx, cy, size):
    rad = {1: 18, 2: 32, 3: 48}[size]
    d.ellipse([cx - rad, cy - rad, cx + rad, cy + rad], fill=SOFT)


def figure(name, drawer, series, options, odd_one_out=False):
    im, d = canvas(max(1000, 150 + (len(series) + 1) * 175 + 40))
    if odd_one_out:
        d.rectangle([0, 0, 1000, 60], fill=(255, 255, 255))
        d.text((24, 14), 'Gambar mana yang berbeda?', font=FONT, fill=INK)
        d.rectangle([0, 225, 1000, 270], fill=(255, 255, 255))
        for i, opt in enumerate(options):
            x = 120 + i * 200
            box(d, x, 90, 'ABCD'[i])
            drawer(d, x + 75, 165, opt)
    else:
        for i, item in enumerate(series + ['?']):
            x = 150 + i * 175
            box(d, x, 52)
            if item == '?':
                d.text((x + 64, 108), '?', font=FONT, fill=SOFT)
            else:
                drawer(d, x + 75, 127, item)
        for i, opt in enumerate(options):
            x = 150 + i * 200
            box(d, x, 262 - 30, None)
            drawer(d, x + 75, 307 - 30, opt)
            d.text((x + 160, 290), 'ABCD'[i], font=FONT, fill=SOFT)
    os.makedirs(MEDIA, exist_ok=True)
    im.save(os.path.join(MEDIA, name), optimize=True)


FIGURAL = [
 ('tbs1-fig-1.png', arrow, [0, 45, 90, 135], [225, 180, 90, 0], 'B', 'Panah berputar 45° searah jarum jam setiap langkah: atas, kanan atas, kanan, kanan bawah, lalu bawah (180°).', 'Gambar berikutnya dalam pola adalah ...'),
 ('tbs1-fig-2.png', dots, [1, 2, 3, 4], [6, 4, 5, 7], 'C', 'Jumlah titik bertambah satu setiap langkah: 1, 2, 3, 4, lalu 5.', 'Gambar berikutnya dalam pola adalah ...'),
 ('tbs1-fig-3.png', polygon, [3, 4, 5, 6], [0, 8, 3, 7], 'D', 'Jumlah sisi bertambah satu: segitiga, segi empat, segi lima, segi enam, lalu segi tujuh.', 'Gambar berikutnya dalam pola adalah ...'),
 ('tbs1-fig-4.png', quadrant, [0, 1, 2, 3], [0, 2, 1, 3], 'A', 'Kotak berwarna berpindah searah jarum jam: kiri atas, kanan atas, kanan bawah, kiri bawah, lalu kembali ke kiri atas.', 'Gambar berikutnya dalam pola adalah ...'),
 ('tbs1-fig-5.png', lambda d, x, y, o: ell(d, x, y, o[0], o[1]), None, [(0, False), (90, False), (180, True), (270, False)], 'C', 'Tiga gambar adalah huruf L yang diputar. Gambar C adalah cerminan (dibalik), bukan putaran, sehingga tidak bisa didapat hanya dengan memutar.', 'Gambar mana yang berbeda dari yang lain?'),
 ('tbs1-fig-6.png', circle, [1, 2, 3, 1, 2], [2, 1, 3, 1], 'C', 'Ukuran lingkaran berulang kecil, sedang, besar. Setelah kecil, sedang, berikutnya besar.', 'Gambar berikutnya dalam pola adalah ...'),
]
for i, (name, drawer, series, options, key, why, prompt) in enumerate(FIGURAL, start=1):
    code = f'TB1-F{i}'
    figure(name, drawer, series or [], options, odd_one_out=series is None)
    units.append(unit(code, 'reasoning', f'Penalaran figural {i}', E))
    media['units'][code] = {'image': name}
    qs.append(Q(f'TB1-R{n:02d}', 'reasoning', n, 'pilihan_tunggal', prompt, key, ['Gambar A', 'Gambar B', 'Gambar C', 'Gambar D'], unit=code, source='Penalaran figural', why=why))
    n += 1

units.append(unit('TB1-P4', 'reasoning', 'Penalaran kritis · Petunjuk', E, passage=P_DIR))
n = add([
 ('Pemerintah kota menaikkan tarif parkir di pusat kota. Sebulan kemudian, jumlah penumpang bus kota naik 15%, sementara rute dan tarif bus tidak berubah.\nKesimpulan yang paling mungkin adalah ...', ['Bus kota menjadi lebih murah.', 'Kenaikan tarif parkir mendorong sebagian pengendara beralih ke bus.', 'Jumlah penduduk kota naik 15%.', 'Pusat kota menjadi sepi.', 'Tarif parkir tidak berpengaruh apa pun.'], 'B', 'Faktor lain (rute, tarif bus) tetap, jadi perubahan yang paling masuk akal adalah efek tarif parkir.'),
 ('Peserta kelas persiapan lulus seleksi 70%, sedangkan yang tidak ikut kelas lulus 40%. Klaim: "Kelas persiapan meningkatkan peluang lulus."\nPernyataan yang paling MEMPERLEMAH klaim tersebut adalah ...', ['Kelas persiapan berlangsung tiga bulan.', 'Peserta kelas persiapan memang sudah punya nilai akademik lebih tinggi sebelum ikut kelas.', 'Kelas persiapan diadakan secara online.', 'Biaya kelas persiapan cukup mahal.', 'Tingkat kelulusan tahun lalu lebih rendah.'], 'B', 'Bila pesertanya memang sudah lebih pintar sejak awal, perbedaan kelulusan bisa karena itu, bukan karena kelasnya.'),
 ('"Karena perpustakaan kampus kini buka 24 jam, minat baca mahasiswa pasti meningkat."\nAsumsi yang mendasari pernyataan tersebut adalah ...', ['Mahasiswa tidak suka membaca.', 'Selama ini mahasiswa kurang membaca karena jam buka perpustakaan terbatas.', 'Perpustakaan memiliki banyak buku baru.', 'Mahasiswa lebih suka belajar malam hari di rumah.', 'Biaya perpustakaan gratis.'], 'B', 'Argumen hanya masuk akal bila jam buka adalah penghambat utama minat baca.'),
 ('Jika hari ini Rabu, 100 hari lagi adalah hari ...', ['Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Senin'], 'B', '100 ÷ 7 = 14 minggu sisa 2 hari. Rabu + 2 hari = Jumat.'),
 ('Besar sudut terkecil antara jarum jam dan jarum menit pada pukul 03.30 adalah ...', ['60°', '75°', '90°', '105°', '45°'], 'B', 'Jarum menit di angka 6 (180°). Jarum jam bergerak 0,5° per menit: 90° + 15° = 105°. Selisih 180° - 105° = 75°.'),
 ('Jika BUKU ditulis CVLV, maka PENA ditulis ...', ['QFOB', 'OFMB', 'QDOZ', 'PFNB', 'QFNB'], 'A', 'Setiap huruf digeser satu ke depan: B→C, U→V, K→L, U→V. Jadi P→Q, E→F, N→O, A→B: QFOB.'),
], 'reasoning', 'TB1-P4', 'Penalaran kritis', n)

for skill, count in [('verbal', 30), ('quantitative', 30), ('reasoning', 30)]:
    got = len([x for x in qs if x['subtes'] == skill])
    assert got == count, (skill, got)

save('tbs-set1.json', {
    'tryout': {'code': 'TBS-SET1', 'exam_type': E, 'title': 'Tes Bakat Skolastik · Set 1 (gaya seleksi LPDP)', 'slug': 'tes-bakat-skolastik-set-1',
               'description': 'Simulasi Tes Bakat Skolastik: Verbal, Kuantitatif, dan Penalaran (masing-masing 30 soal) dengan pembahasan langkah demi langkah. Skor latihan 0-100 per subtes.',
               'instructions': 'Format mengikuti pola umum seleksi beasiswa pemerintah. Format dan ambang lolos asli ditetapkan penyelenggara tiap tahun, jadi cek panduan seleksi terbaru.', 'ordering': 5},
    'sections': [
        {'skill': 'verbal', 'duration_seconds': 25 * 60, 'question_count': 30, 'questions_per_unit': 8, 'units': ['TB1-V1', 'TB1-V2', 'TB1-V3', 'TB1-V4', 'TB1-V5'],
         'instructions': 'Sinonim, antonim, analogi, dan pemahaman bacaan.'},
        {'skill': 'quantitative', 'duration_seconds': 35 * 60, 'question_count': 30, 'questions_per_unit': 10, 'units': ['TB1-K1', 'TB1-K2', 'TB1-K3', 'TB1-K4'],
         'instructions': 'Deret angka, aritmetika, soal cerita, dan perbandingan kuantitatif. Siapkan kertas coretan.'},
        {'skill': 'reasoning', 'duration_seconds': 30 * 60, 'question_count': 30, 'questions_per_unit': 10,
         'units': ['TB1-P1', 'TB1-P2', 'TB1-P3', 'TB1-F1', 'TB1-F2', 'TB1-F3', 'TB1-F4', 'TB1-F5', 'TB1-F6', 'TB1-P4'],
         'instructions': 'Logika, penalaran analitis, figural (gambar), dan penalaran kritis.'},
    ],
    'units': units, 'questions': qs, 'media': media,
})
