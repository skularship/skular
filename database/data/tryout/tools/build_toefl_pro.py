"""TOEFL iBT (format 2026) · Pro 1 (lebih sulit dari rata-rata ujian; original content by the Skular team).

Pro = kosakata akademik, kalimat panjang, soal inferensi/tujuan/sikap pembicara, pengecoh dekat. Paket Pro: requires_pro.
Audio: docs/listening-audio-brief.md. Run: python3 database/data/tryout/tools/build_toefl_pro.py
"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from toefl_tiers import build

CW = """# Complete the Words

Coral reefs occupy a tiny fraction of the ocean floor, yet they sup(1)____ roughly a quarter of all marine species. This rema(2)______ diversity depends on a partnership between corals and microscopic algae that li(3)__ inside their tissues. The algae prov(4)___ the coral with sugars produced through photosynthesis, while the coral off(5)___ the algae shelter and nutrients. When water temperatures rise even sli(6)_____ above normal, this relationship can bre(7)__ down. The stressed corals exp(8)__ the algae and turn white, a process known as bleaching. Although bleached corals are not imme(9)_______ dead, they become far more vul(10)_______ to disease and starvation."""

DL1 = """# Read in Daily Life · Email

**From:** Office of Graduate Admissions
**To:** Applicants, Environmental Policy MA
**Subject:** Revised funding timeline

Dear applicant,

Owing to a delay in the approval of next year's departmental budget, decisions on **teaching assistantships** will be released on **30 April** rather than 15 April, as previously announced. Admission decisions themselves are **not affected** and will be sent on schedule.

Applicants who receive an offer of admission but have not yet heard about funding may request an **extension of the acceptance deadline** (normally 15 April) by replying to this message no later than **10 April**. Extensions will be granted for up to two weeks.

Please note that external scholarships held by applicants do not need to be reported until after enrollment.

Office of Graduate Admissions"""

DL2 = """# Read in Daily Life · Policy notice

**RESEARCH LAB · EQUIPMENT BOOKING POLICY (effective 1 September)**

- Bookings for the confocal microscope must be made **at least 48 hours** in advance through the online system.
- Each user may hold **no more than two** future bookings at a time. Additional bookings will be cancelled automatically.
- A booking not used within **15 minutes** of its start time will be released to the waiting list.
- Users who miss **three** bookings in one semester will lose booking privileges for the rest of that semester.
- Training is required before a first booking; sessions are held every Monday."""

AP = """# Read an Academic Passage · The puzzle of animal migration

Each autumn, the Arctic tern leaves its breeding grounds near the North Pole and flies to Antarctica, a round trip that can exceed 70,000 kilometers. How such animals navigate across featureless oceans has long puzzled biologists. Early researchers assumed that migratory birds relied primarily on visual landmarks, but this explanation could not account for birds that cross open water or fly at night.

Later experiments revealed that many species draw on several sources of information. Some birds orient themselves by the position of the sun, compensating for its movement across the sky with an internal clock. Others navigate by the stars; in a classic planetarium study, young buntings raised under an artificial sky learned to treat whatever point the stars rotated around as north. Most intriguingly, a number of species appear to sense Earth's magnetic field. Although the precise mechanism remains contested, one leading hypothesis proposes that light-sensitive proteins in the birds' eyes are affected by magnetism, allowing the birds to "see" the field as a pattern overlaid on their vision.

The redundancy of these systems is likely no accident. Cloud cover can obscure both sun and stars, and local magnetic anomalies can distort compass readings. By cross-checking one cue against another, migrating animals reduce the risk of catastrophic errors. Nevertheless, these systems are not infallible: young birds on their first migration are far more likely to go astray than experienced adults, suggesting that learning refines what instinct provides."""

SPEC = {
    'file': 'toefl-pro1.json', 'code': 'TOEFL-PRO1', 'prefix': 'TFP', 'media_prefix': 'toefl-pro1', 'salt': 5, 'difficulty': 'pro', 'ordering': 22, 'requires_pro': True,
    'slug': 'toefl-ibt-pro-1', 'title': 'TOEFL iBT (format 2026) · Pro 1',
    'description': 'TOEFL iBT format 2026 level Pro: kosakata akademik, inferensi, sikap pembicara, dan pengecoh yang dekat. Buat yang ngejar band 5-6.',
    'email_min': 100,
    'cw_passage': CW,
    'cw_words': [
        ('sup____', 'support', '"they support roughly a quarter of all marine species": subjek jamak "they", jadi support.'),
        ('rema______', 'remarkable', '"This remarkable diversity": kata sifat sebelum kata benda.'),
        ('li__', 'live', '"algae that live inside": algae jamak, jadi live.'),
        ('prov___', 'provide', '"provide the coral with sugars": pola provide somebody with something.'),
        ('off___', 'offers', '"the coral offers": subjek tunggal "the coral", jadi -s.'),
        ('sli_____', 'slightly', 'Menerangkan "above normal", jadi adverb: slightly (sedikit).'),
        ('bre__', 'break', '"break down" = rusak/runtuh. Setelah modal "can" pakai bentuk dasar.'),
        ('exp__', 'expel', '"expel the algae" = mengeluarkan alga. Huruf yang hilang hanya 2.'),
        ('imme_______', 'immediately', '"not immediately dead" = tidak langsung mati.'),
        ('vul_______', 'vulnerable', '"far more vulnerable to disease" = jauh lebih rentan.'),
    ],
    'dl1_title': 'Read in Daily Life · Email', 'dl1': DL1,
    'dl1_q': [
        ('What is the main purpose of the email?', ['To announce that admission decisions will be late', 'To inform applicants of a delay in funding decisions and a related option', 'To ask applicants to report their external scholarships', 'To explain why the budget was not approved'], 'B',
         'Inti email: keputusan teaching assistantship mundur ke 30 April, plus opsi perpanjangan batas penerimaan. Keputusan admisi justru "not affected".'),
        ('What can be inferred about an applicant who is admitted and wants to wait for the funding decision?', ['The applicant must accept the offer by 15 April.', 'The applicant should request an extension by 10 April.', 'The applicant will automatically receive an extension.', 'The applicant should report external scholarships immediately.'], 'B',
         'Keputusan dana keluar 30 April, lewat dari batas penerimaan normal 15 April. Jadi pelamar perlu minta perpanjangan sebelum 10 April. Perpanjangan tidak otomatis.'),
        ('The word "owing" in the first paragraph is closest in meaning to', ['despite', 'due', 'prior', 'contrary'], 'B', '"Owing to a delay" = karena ada penundaan. Sinonim: due to.'),
    ],
    'dl2_title': 'Read in Daily Life · Policy notice', 'dl2': DL2,
    'dl2_q': [
        ('A user has two future bookings and tries to make a third. What will happen?', ['The third booking will be placed on the waiting list.', 'The third booking will be cancelled automatically.', 'The user will lose booking privileges.', 'The user must attend another training session.'], 'B',
         '"no more than two future bookings... Additional bookings will be cancelled automatically." Waiting list hanya untuk slot yang tidak dipakai.'),
        ('A user arrives 20 minutes after the start of a booking. According to the policy, what is most likely true?', ['The user can still use the full booking.', 'The booking may have been released to someone on the waiting list.', 'The user will immediately lose privileges for the semester.', 'The user must rebook at least 15 minutes in advance.'], 'B',
         'Lewat 15 menit, slot dilepas ke waiting list. Kehilangan hak hanya setelah tiga kali tidak hadir dalam satu semester.'),
        ('Which user is NOT allowed to make a booking under the policy?', ['A trained user booking 3 days ahead', 'A trained user with one future booking', 'A new user who has not attended training', 'A trained user who missed one booking this semester'], 'C',
         '"Training is required before a first booking." Pengguna yang belum ikut pelatihan tidak boleh memesan.'),
    ],
    'ap': AP,
    'ap_q': [
        ('Why does the author mention birds that "cross open water or fly at night" in paragraph 1?', ['To show that migration is dangerous', 'To explain why the landmark explanation was insufficient', 'To argue that birds prefer to migrate at night', 'To describe the route of the Arctic tern'], 'B',
         'Contoh ini menunjukkan kelemahan teori landmark: di laut terbuka dan malam hari tidak ada landmark yang terlihat.'),
        ('What does the planetarium study suggest about young buntings?', ['They are born knowing the exact position of the North Star.', 'They learn to identify north from the point around which the stars rotate.', 'They cannot navigate without seeing the sun.', 'They prefer artificial skies to natural ones.'], 'B',
         '"learned to treat whatever point the stars rotated around as north": arah utara dipelajari dari pusat rotasi bintang, bukan bawaan.'),
        ('The word "contested" in paragraph 2 is closest in meaning to', ['disputed', 'confirmed', 'ignored', 'measured'], 'A', '"the precise mechanism remains contested" = masih diperdebatkan (disputed).'),
        ('According to paragraph 3, why do migrating animals use several navigation systems?', ['Because each system works only during certain seasons', 'To reduce the chance of serious errors when one cue is unreliable', 'Because young birds cannot sense magnetic fields', 'To travel faster than they could with one system'], 'B',
         '"By cross-checking one cue against another, migrating animals reduce the risk of catastrophic errors."'),
        ('What can be inferred from the final sentence of the passage?', ['Instinct alone fully explains successful migration.', 'Experience improves birds\' navigation abilities.', 'Adult birds no longer use magnetic cues.', 'Young birds migrate along different routes on purpose.'], 'B',
         '"learning refines what instinct provides": burung muda lebih sering tersesat, jadi pengalaman memperbaiki kemampuan navigasi. Pilihan A bertentangan dengan kalimat itu.'),
    ],
    'build': [
        ('A: Have you decided on your thesis topic?\nB: ________ (yet / not / I / decided / haven\'t / but / narrowed it down / I\'ve)', ['Not yet, but I\'ve narrowed it down.', 'Yet not, but I\'ve narrowed it down.', 'Not yet, but narrowed it down I\'ve.', 'I\'ve not yet, but narrowed it down.'], 'A', '"Not yet" adalah jawaban singkat yang wajar, lalu klausa present perfect: I\'ve narrowed it down.'),
        ('A: Why didn\'t the experiment work?\nB: ________ (had / if / we / the samples / stored / properly)...', ['If we had stored the samples properly, it would have worked.', 'If we stored had the samples properly, it would have worked.', 'If had we stored the samples properly, it would have worked.', 'If we had the samples stored properly, it would worked.'], 'A', 'Conditional tipe 3: If + had + V3, would have + V3.'),
        ('A: Could you tell me what the professor said about the exam?\nB: ________ (said / she / would / that / it / be / postponed)', ['She said that it would be postponed.', 'She said that would it be postponed.', 'She said it that would be postponed.', 'She that said it would be postponed.'], 'A', 'Reported speech: said that + subjek + would + be + V3 (pasif).'),
        ('A: Is the new policy popular?\nB: ________ (hardly / anyone / it / supports)', ['Anyone hardly supports it.', 'Hardly anyone supports it.', 'It hardly anyone supports.', 'Hardly supports anyone it.'], 'B', '"Hardly anyone" = hampir tidak ada orang, diikuti kata kerja tunggal: supports it.'),
        ('A: What surprised you most about the results?\nB: ________ (was / what / how / surprised me / small / the effect / was)', ['What surprised me was how small the effect was.', 'What surprised me was how was the effect small.', 'What was surprised me how small the effect was.', 'How small surprised me what the effect was.'], 'A', 'Kalimat cleft: What surprised me + was + klausa. Di dalam klausa "how" urutannya pernyataan: how small the effect was.'),
    ],
    'transcripts': [
        """NARRATOR: Listen and Choose a Response. You will hear a short question or statement. Choose the best response. Number 1.
MAN: You haven't seen my lab notebook anywhere, have you?
NARRATOR: Number 2.
WOMAN: I was hoping to get some feedback on my draft before Friday, if that's not too much trouble.
NARRATOR: Number 3.
MAN: Isn't the seminar supposed to start at two?
NARRATOR: Number 4.
WOMAN: I'm thinking of dropping statistics. It's taking up all my time.
NARRATOR: Number 5.
MAN: The committee still hasn't made up its mind about the funding.""",
        """NARRATOR: Listen to a conversation between a student and a professor.
WOMAN: Professor Adeyemi, do you have a minute? It's about my research proposal.
MAN: Of course, Lina. I read it last night. The question is interesting, but I'm a little worried about the scope.
WOMAN: You think it's too broad?
MAN: Well, you're proposing to survey water use in every district of the city. With one semester and no assistants, that's ambitious, to say the least.
WOMAN: I wanted the data to be representative.
MAN: That's a good instinct. But a smaller, well-designed sample can be just as representative as a huge one, if you choose it carefully. What if you focused on three districts with very different income levels?
WOMAN: Then I could compare them, which would actually make the analysis more interesting.
MAN: Exactly. And you'd have time to interview residents, not just collect numbers. Your proposal mentions interviews, but there's no time for them in your current plan.
WOMAN: That's true. I suppose I'd assumed I could squeeze them in at the end.
MAN: People always do. Revise the timeline and send it to me by next Wednesday.""",
        """NARRATOR: Listen to an announcement at the beginning of a lecture.
WOMAN: Before we begin, a few changes to the course. First, the midterm will no longer be held in this room; it's moving to the Hall of Sciences, room 300, because we need more space. The date and time are unchanged. Second, several of you asked whether the practice problems count toward your grade. They don't, but the questions on the midterm will be closely modeled on them, so I'd strongly encourage you to work through them. Finally, my office hours this week are cancelled, as I'll be at a conference, but my teaching assistant will hold extra hours on Thursday afternoon instead.""",
        """NARRATOR: Listen to part of a lecture in an economics class.
MAN: Let's turn to something that puzzled economists for a long time: why do some people refuse free money? There's a well-known experiment called the ultimatum game. Two players are given, say, one hundred dollars to split. The first player proposes a division, and the second player can either accept it, in which case both get paid, or reject it, in which case neither gets anything.
MAN: Now, if people were purely rational in the narrow economic sense, the second player should accept any offer above zero. Even one dollar is better than nothing, right? But that's not what happens. In study after study, offers below about twenty or thirty percent are frequently rejected.
MAN: So why would someone give up money? The most common explanation is fairness. People are willing to pay a cost to punish behavior they see as unfair. And interestingly, the first players seem to anticipate this; most of them offer something close to an even split.
MAN: Now, I don't want to overstate the case. The size of the offers people accept varies quite a bit across cultures, and when the stakes are very high, people become more willing to accept low offers. So fairness matters, but it's weighed against other things.""",
    ],
    'lc_q': [
        (None, ['Yes, I finished it last night.', 'Did you check the shelf by the window?', 'No, I\'ve never been to the lab.', 'I prefer writing on my laptop.'], 'B', 'Pertanyaan bentuk tag ("haven\'t... have you?") artinya mencari barang. Respons membantu: menyarankan tempat untuk dicek.'),
        (None, ['Sure, send it to me by Wednesday and I\'ll take a look.', 'Friday is the deadline for everyone.', 'I didn\'t have any trouble with it.', 'Yes, I got your feedback.'], 'A', 'Permintaan sopan untuk masukan sebelum Jumat. Respons yang tepat menyanggupi dengan syarat waktu.'),
        (None, ['It was moved to three, didn\'t you get the email?', 'Yes, I\'m supposed to.', 'Two seminars, I think.', 'It started on time last week.'], 'A', '"Isn\'t ... supposed to" menunjukkan pembicara mengira jadwalnya jam dua. Respons yang wajar menjelaskan perubahan jadwal.'),
        (None, ['Have you thought about getting a tutor first?', 'Statistics is my favorite subject.', 'I dropped my phone yesterday.', 'It takes about an hour to get there.'], 'A', 'Pembicara ragu ingin berhenti karena berat. Respons wajar memberi alternatif sebelum memutuskan.'),
        (None, ['So we still don\'t know if the project can go ahead.', 'Yes, they made it last week.', 'The committee has five members.', 'I\'ll make up my mind tomorrow.'], 'A', '"Hasn\'t made up its mind" = belum memutuskan. Implikasinya proyek belum pasti. Pilihan B bertentangan.'),
    ],
    'conv_q': [
        ('What is the professor\'s main concern about the proposal?', ['The research question is not interesting.', 'The project is too large for the time available.', 'The student has chosen the wrong districts.', 'The student does not want to conduct interviews.'], 'B',
         '"I\'m a little worried about the scope... that\'s ambitious, to say the least."'),
        ('What does the professor imply about sample size?', ['Larger samples are always more representative.', 'A carefully chosen small sample can be representative.', 'Samples should include every district.', 'Sample size is not important in research.'], 'B',
         '"a smaller, well-designed sample can be just as representative as a huge one, if you choose it carefully."'),
        ('Why does the student think focusing on three districts is a good idea?', ['It would allow her to compare districts with different income levels.', 'It would let her finish before the semester ends.', 'It would mean she no longer needs interviews.', 'It was what she had planned originally.'], 'A',
         '"Then I could compare them, which would actually make the analysis more interesting."'),
        ('What does the professor mean when he says, "People always do"?', ['Many students assume they can fit extra tasks in at the end.', 'Most students forget to include interviews.', 'Students usually send their work late.', 'People always prefer numbers to interviews.'], 'A',
         'Ia menanggapi "I\'d assumed I could squeeze them in at the end". Artinya banyak orang mengira bisa menyelipkan pekerjaan di akhir, dan itu kesalahan umum.'),
    ],
    'ann_q': [
        ('What change is announced about the midterm?', ['Its date', 'Its location', 'Its length', 'Its format'], 'B', '"it\'s moving to the Hall of Sciences, room 300... The date and time are unchanged."'),
        ('Why does the instructor encourage students to do the practice problems?', ['They count toward the final grade.', 'The midterm questions will be similar to them.', 'They will be collected on Thursday.', 'They replace the office hours.'], 'B',
         '"They don\'t [count]... but the questions on the midterm will be closely modeled on them."'),
        ('What will happen on Thursday afternoon?', ['The midterm will take place.', 'The instructor will attend a conference.', 'The teaching assistant will hold extra office hours.', 'Students will submit practice problems.'], 'C', '"my teaching assistant will hold extra hours on Thursday afternoon instead."'),
    ],
    'talk_q': [
        ('What is the lecture mainly about?', ['How to win the ultimatum game', 'Why people sometimes reject offers that would benefit them', 'How cultures differ in the way they share money', 'Why economists prefer rational models'], 'B',
         'Pembukaannya: "why do some people refuse free money?" Seluruh kuliah membahas alasan menolak tawaran.'),
        ('According to the professor, what would a purely rational second player do?', ['Reject any offer below fifty percent', 'Accept any offer greater than zero', 'Offer an even split', 'Refuse to play the game'], 'B',
         '"the second player should accept any offer above zero. Even one dollar is better than nothing."'),
        ('What does the professor suggest about the first players?', ['They usually make very low offers.', 'They seem to expect that unfair offers will be rejected.', 'They do not understand the rules.', 'They are not affected by fairness.'], 'B',
         '"the first players seem to anticipate this; most of them offer something close to an even split."'),
        ('What is the professor\'s attitude toward the fairness explanation?', ['He rejects it completely.', 'He accepts it but notes that other factors also matter.', 'He believes it applies only to high stakes.', 'He thinks it explains all economic behavior.'], 'B',
         '"I don\'t want to overstate the case... So fairness matters, but it\'s weighed against other things." Sikap: menerima dengan batasan.'),
    ],
    'writing': [
        ('Write an Email (about 7 minutes)\n\nYou are a member of a student research group. The group leader, Dr. Haddad, has asked everyone to present their findings at a conference next month. However, your data collection was delayed because the lab equipment you needed was broken for two weeks.\n\nWrite an email to Dr. Haddad. In your email:\n- explain what happened and how it affected your work\n- describe what you have completed so far\n- propose a realistic plan for the presentation',
         ['Salam formal: "Dear Dr. Haddad,"', 'Jelaskan penyebab (alat rusak dua minggu) dan dampaknya secara spesifik.', 'Sebut yang sudah selesai (misalnya 60% data, analisis awal).', 'Usul rencana konkret: presentasi hasil awal + metode, atau jadwal pengumpulan data yang baru.', 'Penutup sopan yang menawarkan diskusi lanjutan.'],
         'Level Pro: penilai mencari ketepatan nada formal, rincian spesifik (angka, tanggal), dan usulan yang realistis, bukan sekadar permintaan maaf. Targetkan 130-170 kata.'),
        ('Write for an Academic Discussion (about 10 minutes)\n\nProfessor: Some economists argue that cities should charge drivers a fee to enter the city center during busy hours, as London and Singapore have done. Supporters say this reduces traffic and pollution. Critics say it is unfair to people with lower incomes. Should more cities adopt congestion charges? Why or why not?\n\nAisha: I support it. The money can be used to improve public transport, which helps everyone, including people with lower incomes.\n\nMarco: I\'m not convinced. Many workers have no choice but to drive, because public transport doesn\'t reach where they live. A fee would hit them hardest.\n\nWrite a response that contributes to the discussion. Write at least 100 words.',
         ['Posisi bernuansa di kalimat pertama (setuju dengan syarat, atau menolak dengan alasan).', 'Tanggapi argumen paling kuat lawan: "Marco raises a valid concern, but ..."', 'Ide baru yang belum disebut: misalnya tarif berbeda sesuai pendapatan, atau masa transisi sambil memperluas transportasi umum.', 'Contoh nyata atau logika sebab-akibat yang jelas.', 'Kalimat penutup yang menegaskan posisimu.'],
         'Nilai tertinggi untuk respons yang menambah sudut baru, menanggapi kedua teman secara adil, dan memakai kosakata akademik secara tepat.'),
    ],
    'speaking': [
        ['Registration for next semester opens on Monday morning.', 'Laboratory safety glasses must be worn at all times.', 'The deadline for the scholarship application has been extended by one week.', 'Students who wish to change their schedule should consult their academic advisor first.', 'The results of the survey suggest that most participants preferred the online version of the course.', 'Although the experiment was repeated several times, the researchers were unable to reproduce the original findings.'],
        ['Describe a decision you made that turned out differently than you expected. What did you learn from it?', 'Some people think universities should focus on preparing students for jobs. Others think they should focus on general knowledge. What is your view?', 'How has technology changed the way people in your country communicate? Is this change mostly positive?', 'If you could study any problem in the world for one year, what would you choose and why?'],
    ],
    'interview_why': 'Level Pro: jawab langsung, beri alasan yang berlapis (karena... selain itu...), contoh spesifik, lalu akui sisi lain sebelum menutup. Kelancaran dan variasi struktur kalimat menentukan band 5-6.',
}

if __name__ == '__main__':
    build(SPEC)
