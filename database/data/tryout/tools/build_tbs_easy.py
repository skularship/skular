"""Tes Bakat Skolastik · Easy 1 (pemanasan; original content by the Skular team).

Same structure as Set 1 (Medium): Verbal 30, Kuantitatif 30, Penalaran 30. Easy = kosakata sehari-hari, hitungan satu
langkah, logika dasar, pola gambar satu atribut. Run: python3 database/data/tryout/tools/build_tbs_easy.py
"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from tbs_tiers import build

# Arithmetic sanity checks for the keys below (so a typo in a key fails the build).
assert 0.10 * 250 == 25 and 48 / 6 + 4 * 3 == 20 and 80 * 3 / 4 == 60 and (17 - 5) / 2 == 6 and 5 ** 2 - 4 ** 2 == 9
assert (6 + 8 + 10 + 12) / 4 == 9 and 125 * 8 == 1000 and 0.2 * 150 == 30 and 50000 - 3 * 12000 == 14000
assert 30 / 2 == 15 and 100000 * 0.75 == 75000 and 40 * 3 / 5 == 24 and 2 * (8 + 5) == 26 and 12 / 30 == 0.4
assert 24000 / 12 * 5 == 10000 and 0.2 * 60 == 12 and 2 ** 3 < 3 ** 2 and 10 % 7 == 3

BACAAN_A = """# Bank sampah di sekolah

Sejak awal tahun, sebuah SMA di Bandung membuka bank sampah. Setiap Jumat, siswa membawa sampah plastik dan kertas yang sudah dipilah dari rumah. Sampah itu ditimbang, lalu nilainya dicatat di buku tabungan masing-masing siswa.

Dalam tiga bulan, sekolah berhasil mengumpulkan lebih dari 400 kilogram sampah. Uang hasil penjualannya dipakai untuk membeli tempat sampah baru dan bibit pohon untuk taman sekolah.

Menurut kepala sekolah, manfaat terbesar bank sampah bukan uangnya, melainkan kebiasaan baru siswa. Banyak siswa kini membawa botol minum sendiri agar tidak menambah sampah plastik."""

BACAAN_B = """# Tidur cukup, belajar lebih efektif

Remaja disarankan tidur sekitar delapan sampai sepuluh jam setiap malam. Saat tidur, otak menyimpan dan merapikan informasi yang dipelajari pada siang hari. Karena itu, begadang sebelum ujian sering justru membuat hasil belajar kurang maksimal.

Kurang tidur juga membuat seseorang lebih mudah mengantuk, sulit berkonsentrasi, dan cepat marah. Salah satu penyebab remaja tidur larut adalah penggunaan ponsel di tempat tidur. Cahaya layar dapat membuat otak tetap terjaga.

Para ahli menyarankan untuk berhenti memakai ponsel setidaknya 30 menit sebelum tidur dan tidur pada jam yang sama setiap hari."""

ANALITIS_A = """# Tinggi badan

Empat teman, yaitu **Andi, Beni, Cici, dan Dodi**, membandingkan tinggi badan mereka (tidak ada yang sama tinggi):

- Andi lebih tinggi daripada Beni.
- Cici lebih pendek daripada Beni.
- Dodi adalah yang paling tinggi."""

ANALITIS_B = """# Antrean loket

Empat orang, yaitu **K, L, M, dan N**, berdiri dalam satu antrean loket:

1. K berada paling depan.
2. M berdiri tepat di belakang K.
3. N bukan yang paling belakang."""

SPEC = {
    'file': 'tbs-easy1.json', 'code': 'TBS-EASY1', 'prefix': 'TBE', 'figure_prefix': 'tbse', 'salt': 3,
    'difficulty': 'easy', 'ordering': 50, 'slug': 'tes-bakat-skolastik-easy-1',
    'title': 'Tes Bakat Skolastik · Easy 1',
    'description': 'Pemanasan Tes Bakat Skolastik: Verbal, Kuantitatif, dan Penalaran (masing-masing 30 soal) dengan soal yang lebih ramah. Cocok untuk mengenal format sebelum paket Medium dan Pro.',
    'sinonim': [
        ('PANDAI', ['bodoh', 'cerdas', 'rajin', 'sopan', 'kuat'], 'B', 'Pandai = cerdas, pintar. Bodoh adalah lawannya (jebakan antonim).'),
        ('MAHIR', ['pemula', 'ahli', 'malas', 'cepat', 'teliti'], 'B', 'Mahir = sangat terampil, ahli. Pemula justru lawannya.'),
        ('HEMAT', ['boros', 'irit', 'miskin', 'kikir', 'kaya'], 'B', 'Hemat = irit, tidak boros. Kikir (pelit) bermakna negatif dan berbeda: hemat itu bijak memakai uang.'),
        ('AWAL', ['akhir', 'permulaan', 'tengah', 'sebab', 'tujuan'], 'B', 'Awal = permulaan. Akhir adalah lawannya.'),
        ('RIANG', ['sedih', 'gembira', 'tenang', 'ramai', 'lelah'], 'B', 'Riang = gembira, senang hati.'),
        ('JUJUR', ['pemberani', 'lurus hati', 'pemalu', 'pendiam', 'pekerja keras'], 'B', 'Jujur = lurus hati, tidak berbohong.'),
    ],
    'antonim': [
        ('TINGGI', ['besar', 'rendah', 'panjang', 'jauh', 'atas'], 'B', 'Tinggi lawannya rendah.'),
        ('MURAH', ['gratis', 'mahal', 'diskon', 'sedikit', 'langka'], 'B', 'Murah lawannya mahal. Gratis bukan lawan, melainkan harga nol.'),
        ('RAJIN', ['tekun', 'malas', 'lambat', 'pintar', 'santai'], 'B', 'Rajin lawannya malas. Tekun justru sinonim (jebakan).'),
        ('MAJU', ['berhenti', 'mundur', 'naik', 'cepat', 'menang'], 'B', 'Maju lawannya mundur. Berhenti hanya tidak bergerak.'),
        ('SEMPIT', ['kecil', 'luas', 'pendek', 'padat', 'dangkal'], 'B', 'Sempit lawannya luas (lapang).'),
        ('PERMANEN', ['tetap', 'sementara', 'kuat', 'lama', 'abadi'], 'B', 'Permanen = tetap; lawannya sementara (temporer). Tetap dan abadi adalah sinonim.'),
    ],
    'analogi': [
        ('IKAN : AIR = ...', ['kucing : susu', 'burung : udara', 'sapi : rumput', 'ayam : telur', 'kuda : pelana'], 'B', 'Hubungan: makhluk dan tempat ia bergerak/hidup. Ikan berenang di air, burung terbang di udara.'),
        ('PISAU : MEMOTONG = ...', ['meja : kayu', 'sapu : menyapu', 'buku : perpustakaan', 'sendok : piring', 'pensil : kertas'], 'B', 'Hubungan: alat dan fungsinya. Sapu untuk menyapu.'),
        ('PANAS : DINGIN = ...', ['merah : warna', 'besar : kecil', 'air : es', 'hujan : basah', 'siang : matahari'], 'B', 'Hubungan: lawan kata. Besar lawannya kecil. "Air : es" adalah perubahan wujud, bukan lawan.'),
        ('GURU : MENGAJAR = ...', ['pasien : sakit', 'dokter : mengobati', 'sekolah : murid', 'polisi : penjara', 'petani : padi'], 'B', 'Hubungan: profesi dan pekerjaannya. Dokter mengobati.'),
        ('ROTI : TEPUNG = ...', ['air : gelas', 'meja : kayu', 'nasi : piring', 'baju : lemari', 'sepatu : kaki'], 'B', 'Hubungan: benda dan bahan bakunya. Roti dibuat dari tepung, meja dari kayu.'),
        ('TELINGA : MENDENGAR = ...', ['kaki : sepatu', 'mata : melihat', 'tangan : jari', 'hidung : wajah', 'mulut : gigi'], 'B', 'Hubungan: organ tubuh dan fungsinya. Mata untuk melihat.'),
        ('KAKI : SEPATU = ...', ['leher : kepala', 'tangan : sarung tangan', 'jari : kuku', 'mata : alis', 'badan : kaki'], 'B', 'Hubungan: bagian tubuh dan benda yang dipakai untuk melindunginya.'),
        ('LAPAR : MAKAN = ...', ['sakit : rumah sakit', 'haus : minum', 'lelah : bekerja', 'kenyang : piring', 'mengantuk : bangun'], 'B', 'Hubungan: keadaan dan tindakan untuk mengatasinya. Haus diatasi dengan minum.'),
    ],
    'bacaan': [
        ('Bank sampah di sekolah', BACAAN_A, [
            ('Gagasan utama bacaan tersebut adalah ...', ['Harga sampah plastik naik.', 'Bank sampah sekolah menumbuhkan kebiasaan peduli lingkungan.', 'Siswa wajib membeli botol minum.', 'Sekolah menjual pohon.', 'Sampah kertas lebih mahal daripada plastik.'], 'B', 'Paragraf terakhir menegaskan manfaat terbesarnya adalah kebiasaan baru siswa. Pilihan lain hanya detail atau tidak disebut.'),
            ('Kapan siswa menyetor sampah ke bank sampah?', ['Setiap Senin', 'Setiap Jumat', 'Setiap hari', 'Akhir bulan', 'Saat ujian'], 'B', 'Paragraf 1: "Setiap Jumat, siswa membawa sampah ...".'),
            ('Uang hasil penjualan sampah dipakai untuk ...', ['membayar guru', 'membeli tempat sampah dan bibit pohon', 'hadiah siswa terbaik', 'membangun kantin', 'membeli botol minum'], 'B', 'Paragraf 2 menyebut tempat sampah baru dan bibit pohon.'),
            ('Berapa sampah yang terkumpul dalam tiga bulan?', ['Kurang dari 100 kg', 'Sekitar 200 kg', 'Lebih dari 400 kg', 'Tepat 300 kg', 'Satu ton'], 'C', 'Paragraf 2: "lebih dari 400 kilogram".'),
            ('Pernyataan yang SESUAI dengan bacaan adalah ...', ['Sampah tidak perlu dipilah.', 'Nilai sampah dicatat di buku tabungan siswa.', 'Bank sampah dibuka sejak lima tahun lalu.', 'Kepala sekolah menganggap uang adalah manfaat terbesar.', 'Siswa dilarang membawa botol plastik.'], 'B', 'Paragraf 1: nilai sampah "dicatat di buku tabungan masing-masing siswa". D bertentangan dengan paragraf 3.'),
        ]),
        ('Tidur cukup', BACAAN_B, [
            ('Berapa lama remaja disarankan tidur setiap malam?', ['5-6 jam', '6-7 jam', '8-10 jam', '11-12 jam', 'Tidak disebutkan'], 'C', 'Kalimat pertama: "sekitar delapan sampai sepuluh jam".'),
            ('Menurut bacaan, mengapa begadang sebelum ujian kurang baik?', ['Membuat lapar', 'Otak tidak sempat menyimpan dan merapikan informasi', 'Membuang listrik', 'Membuat ponsel rusak', 'Menambah PR'], 'B', 'Paragraf 1: saat tidur otak menyimpan dan merapikan informasi.'),
            ('Yang TIDAK disebut sebagai akibat kurang tidur adalah ...', ['mudah mengantuk', 'sulit berkonsentrasi', 'cepat marah', 'berat badan turun', 'sulit fokus belajar'], 'D', 'Paragraf 2 menyebut mengantuk, sulit konsentrasi, dan cepat marah. Berat badan tidak disebut.'),
            ('Saran para ahli dalam bacaan adalah ...', ['tidur siang setiap hari', 'berhenti memakai ponsel 30 menit sebelum tidur', 'minum kopi sebelum belajar', 'belajar sampai larut malam', 'tidur di jam yang berbeda-beda'], 'B', 'Paragraf 3 menyebut berhenti memakai ponsel 30 menit sebelum tidur dan tidur di jam yang sama.'),
            ('Kata "terjaga" dalam bacaan paling dekat maknanya dengan ...', ['tertidur', 'tetap bangun', 'terlindungi', 'terjatuh', 'tenang'], 'B', 'Cahaya layar membuat otak tetap bangun (tidak mengantuk). "Terlindungi" adalah makna lain dari "terjaga" yang tidak cocok dengan konteks.'),
        ]),
    ],
    'deret': [
        ('2, 4, 6, 8, ...', ['9', '10', '12', '11', '14'], 'B', 'Setiap suku ditambah 2: 8 + 2 = 10.'),
        ('1, 3, 9, 27, ...', ['54', '81', '36', '72', '90'], 'B', 'Setiap suku dikali 3: 27 × 3 = 81.'),
        ('50, 45, 40, 35, ...', ['25', '30', '32', '28', '20'], 'B', 'Setiap suku dikurangi 5: 35 - 5 = 30.'),
        ('1, 4, 9, 16, ...', ['20', '25', '24', '36', '32'], 'B', 'Bilangan kuadrat: 1², 2², 3², 4², lalu 5² = 25.'),
        ('3, 7, 11, 15, ...', ['18', '19', '20', '21', '17'], 'B', 'Setiap suku ditambah 4: 15 + 4 = 19.'),
        ('2, 4, 8, 16, ...', ['24', '32', '30', '20', '64'], 'B', 'Setiap suku dikali 2: 16 × 2 = 32.'),
        ('10, 20, 15, 25, 20, ...', ['25', '30', '35', '15', '40'], 'B', 'Pola bergantian +10 lalu -5: 10, 20, 15, 25, 20, lalu 20 + 10 = 30.'),
        ('1, 2, 4, 7, 11, ...', ['14', '15', '16', '17', '18'], 'C', 'Selisihnya +1, +2, +3, +4, lalu +5: 11 + 5 = 16.'),
    ],
    'aritmetika': [
        ('10% dari 250 adalah ...', ['20', '25', '30', '2,5', '50'], 'B', '10% = 1/10. 250 ÷ 10 = 25.'),
        ('48 ÷ 6 + 4 × 3 = ...', ['36', '20', '24', '28', '18'], 'B', 'Kali dan bagi dulu: 48 ÷ 6 = 8 dan 4 × 3 = 12. Lalu 8 + 12 = 20.'),
        ('3/4 dari 80 = ...', ['40', '60', '70', '64', '75'], 'B', '80 ÷ 4 = 20, lalu 20 × 3 = 60.'),
        ('Jika 2x + 5 = 17, maka x = ...', ['5', '6', '7', '11', '8'], 'B', '2x = 17 - 5 = 12, jadi x = 6.'),
        ('0,5 + 0,25 = ...', ['0,30', '0,75', '0,55', '0,7', '1,25'], 'B', 'Sejajarkan koma: 0,50 + 0,25 = 0,75.'),
        ('5² - 4² = ...', ['1', '9', '3', '41', '81'], 'B', '25 - 16 = 9. Bukan (5 - 4)² = 1.'),
        ('Rata-rata dari 6, 8, 10, dan 12 adalah ...', ['8', '9', '10', '11', '12'], 'B', 'Jumlah 6 + 8 + 10 + 12 = 36, dibagi 4 = 9.'),
        ('1/2 + 1/4 = ...', ['2/6', '3/4', '1/6', '2/4', '1'], 'B', 'Samakan penyebut: 2/4 + 1/4 = 3/4. Jangan menjumlahkan penyebut (2/6 salah).'),
        ('125 × 8 = ...', ['900', '1.000', '1.025', '1.250', '800'], 'B', '125 × 8 = 1.000. Hafalkan: 125 = 1.000 ÷ 8.'),
        ('20% dari 150 adalah ...', ['15', '30', '35', '25', '45'], 'B', '10% dari 150 = 15, jadi 20% = 30.'),
    ],
    'cerita': [
        ('Rina membeli 3 buku seharga Rp12.000 per buku dan membayar dengan uang Rp50.000. Uang kembaliannya ...', ['Rp12.000', 'Rp14.000', 'Rp16.000', 'Rp36.000', 'Rp24.000'], 'B', 'Harga 3 buku = 36.000. Kembalian = 50.000 - 36.000 = 14.000.'),
        ('Sepeda menempuh 30 km dalam 2 jam. Kecepatan rata-ratanya ...', ['10 km/jam', '15 km/jam', '20 km/jam', '60 km/jam', '32 km/jam'], 'B', 'Kecepatan = jarak ÷ waktu = 30 ÷ 2 = 15 km/jam.'),
        ('Harga tas Rp100.000 mendapat diskon 25%. Harga setelah diskon ...', ['Rp25.000', 'Rp75.000', 'Rp80.000', 'Rp125.000', 'Rp70.000'], 'B', 'Diskon = 25.000, jadi harga = 100.000 - 25.000 = 75.000. Rp25.000 adalah besar diskonnya, bukan harganya.'),
        ('Perbandingan siswa laki-laki dan perempuan di kelas 2 : 3. Jika jumlah siswa 40, banyak siswa perempuan ...', ['16', '24', '20', '30', '15'], 'B', 'Total bagian 5. Satu bagian = 40 ÷ 5 = 8. Perempuan = 3 × 8 = 24.'),
        ('Sebuah persegi panjang berukuran 8 cm × 5 cm. Kelilingnya ...', ['13 cm', '26 cm', '40 cm', '21 cm', '30 cm'], 'B', 'Keliling = 2 × (8 + 5) = 26 cm. 40 adalah luasnya (cm²).'),
        ('Ani lahir pada Januari 2004. Pada Desember 2026, umurnya ...', ['21 tahun', '22 tahun', '23 tahun', '20 tahun', '24 tahun'], 'B', '2026 - 2004 = 22, dan ulang tahunnya (Januari) sudah lewat.'),
        ('Kelas berisi 30 siswa dan 12 siswa membawa bekal. Persentase siswa yang membawa bekal ...', ['12%', '40%', '30%', '36%', '45%'], 'B', '12 ÷ 30 = 0,4 = 40%.'),
        ('Satu lusin pensil harganya Rp24.000. Harga 5 pensil ...', ['Rp8.000', 'Rp10.000', 'Rp12.000', 'Rp5.000', 'Rp9.600'], 'B', '1 lusin = 12 pensil. Satu pensil = 2.000, jadi 5 pensil = 10.000.'),
    ],
    'pk': [
        ('P = 20% dari 60\nQ = 12', 'C', '20% dari 60 = 12, jadi P = Q.'),
        ('P = 3/5\nQ = 0,5', 'A', '3/5 = 0,6 yang lebih besar dari 0,5.'),
        ('P = 2³\nQ = 3²', 'B', '2³ = 8 dan 3² = 9, jadi P lebih kecil.'),
        ('x adalah bilangan bulat\nP = 2x\nQ = x', 'D', 'Bila x = 3, P = 6 > Q = 3. Bila x = -3, P = -6 < Q = -3. Bila x = 0, sama. Hubungannya berubah-ubah.'),
    ],
    'logika': [
        ('Semua siswa kelas A memakai seragam putih.\nDita adalah siswa kelas A.\nKesimpulan yang tepat adalah ...', ['Dita tidak memakai seragam putih.', 'Dita memakai seragam putih.', 'Semua yang berseragam putih siswa kelas A.', 'Dita mungkin siswa kelas B.', 'Tidak dapat disimpulkan.'], 'B', 'Semua A berseragam putih, Dita termasuk A, maka Dita berseragam putih.'),
        ('Semua kucing adalah hewan.\nSemua hewan membutuhkan makan.\nKesimpulan yang tepat adalah ...', ['Semua hewan adalah kucing.', 'Semua kucing membutuhkan makan.', 'Sebagian kucing tidak makan.', 'Hanya kucing yang makan.', 'Tidak dapat disimpulkan.'], 'B', 'Kucing termasuk hewan, dan semua hewan butuh makan, maka semua kucing butuh makan.'),
        ('Jika lampu menyala, ruangan menjadi terang.\nLampu menyala.\nKesimpulan yang tepat adalah ...', ['Ruangan gelap.', 'Ruangan menjadi terang.', 'Lampu rusak.', 'Mungkin ruangan terang.', 'Tidak dapat disimpulkan.'], 'B', 'Modus ponens: jika p maka q; p terjadi; maka q.'),
        ('Jika hari libur, Budi bermain bola.\nHari ini Budi tidak bermain bola.\nKesimpulan yang tepat adalah ...', ['Hari ini hari libur.', 'Hari ini bukan hari libur.', 'Budi sedang sakit.', 'Besok hari libur.', 'Tidak dapat disimpulkan.'], 'B', 'Modus tollens: akibatnya (bermain bola) tidak terjadi, jadi sebabnya (hari libur) juga tidak terjadi.'),
        ('Tidak ada siswa yang terlambat hari ini.\nRudi adalah siswa.\nKesimpulan yang tepat adalah ...', ['Rudi terlambat hari ini.', 'Rudi tidak terlambat hari ini.', 'Rudi tidak masuk sekolah.', 'Sebagian siswa terlambat.', 'Tidak dapat disimpulkan.'], 'B', 'Tidak ada siswa yang terlambat, Rudi siswa, maka Rudi tidak terlambat.'),
        ('Semua peserta lomba mendapat sertifikat.\nSari tidak mendapat sertifikat.\nKesimpulan yang tepat adalah ...', ['Sari peserta lomba.', 'Sari bukan peserta lomba.', 'Sertifikat Sari hilang.', 'Sari akan mendapat sertifikat.', 'Tidak dapat disimpulkan.'], 'B', 'Kalau Sari peserta, ia pasti dapat sertifikat. Karena tidak dapat, Sari bukan peserta.'),
        ('Ingkaran (negasi) dari "Hari ini hujan" adalah ...', ['Hari ini cerah sekali.', 'Hari ini tidak hujan.', 'Kemarin hujan.', 'Besok hujan.', 'Hari ini hujan deras.'], 'B', 'Negasi cukup menambahkan "tidak". "Cerah sekali" terlalu spesifik.'),
        ('Ingkaran dari "Semua siswa membawa buku" adalah ...', ['Semua siswa tidak membawa buku.', 'Ada siswa yang tidak membawa buku.', 'Tidak ada buku.', 'Sebagian siswa membawa buku.', 'Semua siswa membawa tas.'], 'B', 'Negasi "semua" adalah "ada ... yang tidak". Satu siswa tanpa buku sudah membantah pernyataan.'),
        ('Jika rajin menabung, uangnya bertambah.\nJika uangnya bertambah, ia bisa membeli sepeda.\nKesimpulan yang tepat adalah ...', ['Jika bisa membeli sepeda, ia rajin menabung.', 'Jika rajin menabung, ia bisa membeli sepeda.', 'Ia tidak rajin menabung.', 'Uangnya pasti berkurang.', 'Tidak dapat disimpulkan.'], 'B', 'Silogisme: p maka q, q maka r, jadi p maka r. A adalah kebalikannya dan tidak pasti benar.'),
        ('Sebagian buah rasanya manis.\nMangga adalah buah.\nKesimpulan yang tepat adalah ...', ['Mangga pasti manis.', 'Belum tentu mangga manis.', 'Mangga pasti tidak manis.', 'Semua buah manis.', 'Mangga bukan buah.'], 'B', '"Sebagian" tidak menjamin buah tertentu termasuk yang manis. Jadi belum tentu.'),
    ],
    'analitis': [
        ('Tinggi badan', ANALITIS_A, [
            ('Siapa yang paling tinggi?', ['Andi', 'Beni', 'Cici', 'Dodi', 'Tidak dapat ditentukan'], 'D', 'Aturan ketiga langsung menyebut Dodi paling tinggi.'),
            ('Siapa yang paling pendek?', ['Andi', 'Beni', 'Cici', 'Dodi', 'Tidak dapat ditentukan'], 'C', 'Urutan: Dodi > Andi > Beni > Cici. Cici paling pendek.'),
            ('Siapa yang tertinggi kedua?', ['Andi', 'Beni', 'Cici', 'Dodi', 'Tidak dapat ditentukan'], 'A', 'Setelah Dodi, Andi (lebih tinggi dari Beni, dan Beni lebih tinggi dari Cici).'),
            ('Pernyataan yang PASTI benar adalah ...', ['Beni lebih tinggi dari Andi.', 'Andi lebih tinggi dari Cici.', 'Cici lebih tinggi dari Dodi.', 'Beni paling tinggi.', 'Andi paling pendek.'], 'B', 'Andi > Beni > Cici, jadi Andi pasti lebih tinggi dari Cici.'),
        ]),
        ('Antrean loket', ANALITIS_B, [
            ('Siapa yang berdiri paling belakang?', ['K', 'L', 'M', 'N', 'Tidak dapat ditentukan'], 'B', 'K ke-1, M ke-2. Tersisa posisi 3 dan 4 untuk L dan N. N bukan paling belakang, jadi L ke-4.'),
            ('Siapa yang berada di urutan ketiga?', ['K', 'L', 'M', 'N', 'Tidak dapat ditentukan'], 'D', 'Urutannya K, M, N, L. Urutan ketiga N.'),
            ('Siapa yang berdiri tepat di belakang M?', ['K', 'L', 'M', 'N', 'Tidak ada'], 'D', 'Urutan K, M, N, L: tepat di belakang M adalah N.'),
            ('Berapa orang yang berdiri di depan L?', ['0', '1', '2', '3', '4'], 'D', 'L paling belakang, jadi ada 3 orang di depannya (K, M, N).'),
        ]),
    ],
    'figural': [
        ('arrow', [0, 90, 180, 270], [0, 45, 180, 90], 'A', 'Panah berputar 90° searah jarum jam: atas, kanan, bawah, kiri, lalu kembali ke atas.', 'Gambar berikutnya dalam pola adalah ...'),
        ('dots', [1, 2, 3, 4], [4, 5, 6, 3], 'B', 'Jumlah titik bertambah satu: 1, 2, 3, 4, lalu 5.', 'Gambar berikutnya dalam pola adalah ...'),
        ('polygon', [3, 4, 5], [7, 3, 6, 0], 'C', 'Jumlah sisi bertambah satu: segitiga, segi empat, segi lima, lalu segi enam.', 'Gambar berikutnya dalam pola adalah ...'),
        ('circle', [3, 2, 1, 3, 2], [2, 3, 1, 3], 'C', 'Ukuran lingkaran berulang besar, sedang, kecil. Setelah besar dan sedang, berikutnya kecil.', 'Gambar berikutnya dalam pola adalah ...'),
        ('quadrant', [0, 3, 2, 1], [1, 2, 3, 0], 'D', 'Kotak berwarna berpindah berlawanan arah jarum jam: kiri atas, kiri bawah, kanan bawah, kanan atas, lalu kembali ke kiri atas.', 'Gambar berikutnya dalam pola adalah ...'),
        ('poly_fill', None, [(4, True), (4, True), (4, False), (4, True)], 'C', 'Tiga gambar berwarna penuh. Gambar C hanya garis tepi tanpa isi.', 'Gambar mana yang berbeda dari yang lain?'),
    ],
    'kritis': [
        ('Setelah kantin sekolah mulai menjual buah potong, penjualan gorengan turun. Harga gorengan tidak berubah.\nKesimpulan yang paling mungkin adalah ...', ['Gorengan menjadi lebih mahal.', 'Sebagian siswa beralih membeli buah potong.', 'Jumlah siswa berkurang setengah.', 'Kantin berhenti menjual gorengan.', 'Buah potong tidak laku.'], 'B', 'Harga gorengan tetap, dan yang berubah hanya adanya buah potong. Penjelasan paling masuk akal: siswa beralih.'),
        ('Klaim: "Olahraga pagi membuat siswa lebih fokus di kelas."\nPernyataan yang paling MEMPERKUAT klaim tersebut adalah ...', ['Banyak siswa suka olahraga sore.', 'Siswa yang rutin olahraga pagi lebih fokus daripada yang tidak, padahal kondisi lainnya sama.', 'Olahraga pagi membutuhkan sepatu khusus.', 'Lapangan sekolah sangat luas.', 'Guru olahraga sangat tegas.'], 'B', 'Perbandingan dua kelompok yang kondisi lainnya sama adalah bukti terkuat bahwa olahraga paginya yang berpengaruh.'),
        ('Jika hari ini Senin, 10 hari lagi adalah hari ...', ['Rabu', 'Kamis', 'Jumat', 'Selasa', 'Sabtu'], 'B', '10 ÷ 7 = 1 minggu sisa 3 hari. Senin + 3 hari = Kamis.'),
        ('Jika MEJA ditulis NFKB, maka BUKU ditulis ...', ['CVLV', 'ATJT', 'CVKV', 'BVLV', 'DWMW'], 'A', 'Setiap huruf digeser satu ke depan: M→N, E→F, J→K, A→B. Jadi B→C, U→V, K→L, U→V: CVLV.'),
        ('Sudut terkecil antara jarum jam dan jarum menit pada pukul 09.00 adalah ...', ['60°', '90°', '120°', '180°', '45°'], 'B', 'Jarum menit di 12 dan jarum jam di 9. Selisih 3 angka × 30° = 90°.'),
        ('"Toko itu selalu ramai, pasti harganya murah."\nAsumsi yang mendasari pernyataan tersebut adalah ...', ['Toko itu buka 24 jam.', 'Orang ramai datang ke sebuah toko karena harganya murah.', 'Toko itu baru dibuka.', 'Semua toko ramai.', 'Pemiliknya terkenal.'], 'B', 'Kesimpulan "murah" hanya masuk akal bila keramaian dianggap disebabkan oleh harga murah.'),
    ],
}

if __name__ == '__main__':
    build(SPEC)
