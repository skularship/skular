<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/**
 * Testimonials from the "Knowledge Testimoni Mentee BU 2026" form (revisi 2026-12-06), in their "Versi rapi" wording.
 *
 * Nobody has given permission yet, so every row is stored with has_permission = false and is_active = false: the Toko
 * page shows none of them until the team collects permission and switches the row on in Filament (Testimoni). Names
 * are shortened (first name + initial) until the owner agrees on how to be named. Category B/C quotes describe the
 * process, never a pass. Category A is labelled "Mentee BU 2026" because no pass is verified yet (knowledge doc rule 4):
 * the team changes it to "Awardee BU 2026" in Filament once the proof of passing is in. A10 ("Be The Best") is left out
 * until a longer quote arrives. Safe to run again: rows are matched on their quote. Production gets the rows through
 * the migration 2026_12_10_130000_seed_knowledge_testimonials.
 */
class TestimonialKnowledgeSeeder extends Seeder
{
    /**
     * Insert the quotes that are not there yet.
     */
    public function run(): void
    {
        $rows = [
            ['A01', 'Tegar S.', 'Mentee BU 2026 · Politeknik Negeri Batam, D4', 'Terima kasih sebanyak-banyaknya untuk AU yang sudah jadi penuntun saya di seleksi BU 2026. Saya belajar dari nol, mencoba berkali-kali, dengan doa dan restu orang tua. Terima kasih Mas Farhan sudah membimbing saya dan ratusan mentee lainnya, juga para mentor keren. AU sudah jadi saksi perjalanan BU saya. GACOR!'],
            ['A02', 'Fariqa M.', 'Mentee BU 2026 · Universitas Pendidikan Indonesia (UPI), S1', 'Makasih banyak kakak-kakak mentor! Jujur aku termasuk yang kurang rajin, tapi kakak-kakak beneran bikinin langkah demi langkah supaya aku tetap on track. Yang kurang rajin kayak aku aja lolos, apalagi yang serius? Mantap pisan! Oh ya, aku ikut dari awal banget, bukan menjelang pendaftaran.'],
            ['A03', 'Muhammad A.', 'Mentee BU 2026 · Politeknik Elektronika Negeri Surabaya (PENS), D4', 'Sangat terbantu, terutama saat merancang motivation letter: kata apa yang boleh dipakai, bagaimana membuat hook, sampai alur seleksinya. Memang deg-degan, tapi saya jadi merasakan berjuang untuk sesuatu yang benar-benar saya inginkan. Terima kasih kakak-kakak pengajar.'],
            ['A04', 'Zahara Z.', 'Mentee BU 2026 · Universitas Hasanuddin, S1', 'Terbantu banget, apalagi aku yang benar-benar buta soal esai dan wawancara. Semuanya sudah bagus, dari mentornya sampai penjelasannya. Oke banget!'],
            ['A05', 'Putu A.', 'Mentee BU 2026 · Institut Agama Hindu Negeri Mpu Kuturan, S1', 'Jujur sangat terbantu dan benar-benar terharu, mulai dari belajar menulis esai sampai tahap wawancara. Terima kasih kakak-kakak.'],
            ['A06', 'Fauzal M.', 'Mentee BU 2026 · Universitas Pekalongan, S1', 'Terbantu. Saya dapat wawasan langsung dari awardee BU lewat Webinar Awardee Menginspirasi, jadi informasinya akurat. Saya juga membeli template esai dan prediksi pertanyaan wawancara.'],
            ['A07', 'Zafira A.', 'Mentee BU 2026 · IPB University, D4', 'Terbantu banget. Infonya selalu gercep, aku bahkan tahu pengumuman tahap 2 dari Akademi Unggulan.'],
            ['A08', 'Arika R.', 'Mentee BU 2026 · Universitas Malikussaleh, S1', 'Terbantu banget, makasih banyak atas masukannya selama ini.'],
            ['A09', 'Tina R.', 'Mentee BU 2026 · Universitas Syiah Kuala (FKH), S1', 'Aku merasa terbantu, makasih ya kak!'],
            ['B01', 'Muhammad K.', 'Pejuang BU 2026 · Universitas Gadjah Mada, D4', 'Selama di sini aku dapat banyak insight tanpa merasa digurui. Terima kasih Kak Farhan untuk kesan pertama yang sangat mengesankan, dari pengenalan Akademi Unggulan, para mentornya, sampai Kak Farhan sendiri. Semoga platform ini terus berkembang dan menebar manfaat.'],
            ['B02', 'M. I.', 'Pejuang BU 2026 · Universitas Indonesia, S1', 'Aku sangat dibantu Akademi Unggulan dalam menyusun esai dan sesi wawancara 1-on-1. Aku percaya pasti ada hikmahnya.'],
            ['B03', 'Haani K.', 'Pejuang BU 2026 · Universitas Negeri Padang, S1', 'Untuk esai aku terbantu banget, sampai bisa lolos tahap pertama, padahal ini pertama kalinya aku menulis esai seperti ini. Kekuranganku di wawancara: kurang latihan dan pikiran tiba-tiba kosong.'],
            ['B04', 'Lalu J.', 'Pejuang BU 2026 · Universitas Mataram, S1', 'Terbantu banget, apalagi sekarang Akademi Unggulan tidak hanya berbagi info Beasiswa Unggulan, tapi juga beasiswa dalam dan luar negeri. Saya jadi lebih mudah mencari beasiswa yang sesuai kriteria saya. Ditambah ada kesempatan bagi yang belum lolos untuk terus dibimbing. Keren banget, sukses selalu untuk timnya!'],
            ['B05', 'Aatiyatu N.', 'Pejuang BU 2026 · UIN Sunan Kalijaga Yogyakarta, S1', 'Alhamdulillah banyak terbantu, terutama menulis esai. Aku jadi tahu struktur, alur, dan poin penting yang harus masuk. Aku juga punya gambaran pertanyaan wawancara dari webinar, grup, dan reels Akademi Unggulan. Alhamdulillah sempat lolos sampai tahap wawancara.'],
            ['B06', 'Nur W.', 'Pejuang BU 2026 · Universitas Ahmad Dahlan, S1', 'Sangat terbantu. Dari free mentoring wawancara aku belajar banyak tentang situasi dan persiapan wawancara. Terima kasih ilmunya, aku akan terus berjuang di kesempatan berikutnya.'],
            ['B07', 'Siti M.', 'Pejuang BU 2026 · Universitas Indonesia, S1', 'Terbantu banget, apalagi Zoom H-1 yang menanyai kami satu per satu untuk simulasi wawancara. Makasih banyak!'],
            ['B08', 'Aurelliana E.', 'Pejuang BU 2026 · Universitas Pertamina, S1', 'Terbantu, terima kasih. Walaupun saya minta jadwal latihan wawancara mendadak karena jadwal resmi baru keluar, admin tetap fast respon dan siap menemani.'],
            ['B09', 'Faiz F.', 'Pejuang BU 2026 · Universitas Sumatera Utara, S1', 'Terbantu banget. Aku jadi tahu cara menyusun surat pernyataan dengan baik. Mentor juga sudah jujur mengingatkan ideku kurang kuat. Jadi pembelajaran untuk BU berikutnya.'],
            ['B10', 'Flavia C.', 'Pejuang BU 2026 · Universitas Gadjah Mada, S1', 'Sangat terbantu menyiapkan berkas. Semua hal penting yang harus disiapkan aku lihat di Akademi Unggulan, bahkan sampai belajar UKBI.'],
            ['B11', 'Ahmad A.', 'Pejuang BU 2026 · UIN Walisongo Semarang, S2', 'Terbantu banget, apalagi aplikasinya membantu dari UKBI, cara menyusun esai yang benar, sampai wawancara.'],
            ['B12', 'Esa S.', 'Pejuang BU 2026 · Universitas Sultan Ageng Tirtayasa, S1', 'Makasih kak dan tim! Bukan cuma dapat ilmu dan strategi daftar beasiswa yang daging semua, tapi juga support system dan teman seperjuangan yang saling dukung.'],
            ['B13', 'Nimas H.', 'Pejuang BU 2026 · Universitas Sebelas Maret, S1', 'Aku sering lihat konten kakak untuk memantapkan persiapan jauh-jauh hari. Setiap lewat, aku terinspirasi untuk memperjuangkan BU. Terima kasih sudah berbagi banyak hal untuk semua pejuang beasiswa. Semoga programnya terus ada.'],
            ['B14', 'Sri R.', 'Pejuang BU 2026 · Universitas Sultan Ageng Tirtayasa, S1', 'Jujur terbantu banget. Dari awal persiapan aku hanya bisa ikut program gratis Akademi Unggulan, dan aku sangat berterima kasih sudah ada forum ini.'],
            ['B15', 'Rajaa A.', 'Pejuang BU 2026 · Universitas Jenderal Soedirman, S1', 'Seru banget dan makasih ya! Di AU aku benar-benar paham alurnya dan bisa evaluasi untuk ke depannya.'],
            ['B16', 'Hanina Z.', 'Pejuang BU 2026 · IPB University, S1', 'Terbantu banget karena dibantu prepare. Ilmu yang diajarkan jadi bekal aku untuk coba lagi tahun depan. Terima kasih!'],
            ['B17', 'Raihan K.', 'Pejuang BU 2026 · Universitas Darussalam Gontor, S1', 'Alhamdulillah, di Akademi Unggulan aku dapat banyak ilmu esai yang bisa dipakai di mana pun. Terima kasih kakak-kakak mentor atas ilmunya.'],
            ['B18', 'Arnan A.', 'Pejuang BU 2026 · Institut Teknologi Sepuluh Nopember, S1', 'Terbantu, belajarku jadi terarah dan banyak insight baru.'],
            ['B19', 'Andi I.', 'Pejuang BU 2026 · Universitas Negeri Makassar, S1', 'Terbantu banget. Dari jauh hari aku sudah punya gambaran dan persiapan pemberkasan.'],
            ['B20', 'Muhammad F.', 'Pejuang BU 2026 · Universitas Padjadjaran, S1', 'Terbantu saat melewati tiap tahap beasiswa, dari administrasi sampai wawancara. Materinya mudah dipahami.'],
            ['B21', 'Addinul A.', 'Pejuang BU 2026 · Universitas Mataram, S1', 'Mantap, ada info yang tidak saya dapat di tempat lain.'],
            ['B22', 'Hanif F.', 'Pejuang BU 2026 · IPB University, S1', 'Alhamdulillah, aku bersyukur banget bisa belajar bareng Skular dan Kak Farhan.'],
            ['C01', 'Sofiya R.', 'Pejuang beasiswa · SMAN Tugumulyo, SMA', 'Terima kasih kakak-kakak Akademi Unggulan, terutama Kak Farhan, yang sering membagikan info beasiswa yang jarang kami tahu. Setelah lima kali ditolak beasiswa, saya mencari info di media sosial dan menemukan akun Kak Farhan. Terima kasih Kak Farhan dan Skular, info beasiswanya jadi pintu pembuka kesempatan bagi saya.'],
            ['C02', 'Indah W.', 'Pejuang beasiswa · SMA Negeri 2 Cilacap, SMA', 'Aku masih SMA, tapi sangat terbantu dari daftar pertanyaan dan video wawancara. Bakal aku catat terus untuk latihan. Terima kasih banyak!'],
            ['C03', 'Blandina Y.', 'Pejuang beasiswa · STIKes Panti Rapih Yogyakarta, S1', 'Terbantu karena Skular memberi banyak info dan tips efektif supaya berani mulai daftar beasiswa.'],
            ['C04', 'Alfiah K.', 'Pejuang beasiswa · Universitas Diponegoro, S1', 'Selama aku ikut Zoom gratis Akademi Unggulan, sangat membantu.'],
        ];

        foreach ($rows as $position => [$key, $name, $context, $quote]) {
            Testimonial::query()->firstOrCreate(
                ['quote' => $quote],
                [
                    'name' => $name,
                    'context' => $context,
                    'source' => 'Form testimoni BU 2026 ('.$key.')',
                    'has_permission' => false,
                    'is_active' => false,
                    'sort_order' => 100 + $position,
                ],
            );
        }
    }
}
