"""IELTS Academic · Pro 1 (lebih sulit dari rata-rata ujian; original content by the Skular team).

Pro = teks bacaan sekitar 550-600 kata (hampir dua kali Set 1; ujian asli 800-900), kosakata akademik, TRUE/FALSE/NOT GIVEN yang tipis,
audio dengan banyak koreksi dan pengecoh. Paket Pro: requires_pro. Audio: docs/listening-audio-brief.md.
Run: python3 database/data/tryout/tools/build_ielts_pro.py
"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from ielts_tiers import build

L1 = """NARRATOR: Part 1. You will hear a man calling a letting agency about renting a flat. First, you have some time to look at questions 1 to 10. Now listen carefully and answer questions 1 to 10.
WOMAN: Good morning, Keystone Lettings, Priya speaking.
MAN: Hi, I'm calling about the two-bedroom flat on Albany Crescent that's advertised on your website.
WOMAN: Ah yes, number forty-two. Well, actually, I should say the website's wrong there, it's number twenty-four. Sorry about that.
MAN: No problem. Is it still available?
WOMAN: It is. Can I take a few details first? Your name?
MAN: It's Tomasz Wierzbicki. That's T, O, M, A, S, Z for the first name.
WOMAN: And the surname?
MAN: W, I, E, R, Z, B, I, C, K, I.
WOMAN: Thank you. And what do you do, Tomasz?
MAN: I'm a lab technician at the university. Well, I start there next month; at the moment I'm still at the hospital.
WOMAN: So the university's your new employer. Fine. The rent is nine hundred and fifty pounds a month.
MAN: The ad said nine hundred and twenty.
WOMAN: That was last month's price, I'm afraid. The landlord raised it when the new boiler was put in.
MAN: I see. And does that include bills?
WOMAN: Water is included, but not electricity or internet.
MAN: OK. What about the deposit?
WOMAN: It's five weeks' rent, which comes to just over a thousand pounds. You'd pay that before you move in.
MAN: And is the flat furnished?
WOMAN: Partly. There's a sofa and beds, but no desk, which is something people often ask about.
MAN: Right, I'd need to buy one, then. Is there parking?
WOMAN: There's no private parking, but residents can apply for a permit from the council. It's free for the first car.
MAN: Good. When could I see it?
WOMAN: Thursday at five is possible, or Saturday morning.
MAN: Saturday doesn't work for me. Thursday, please.
WOMAN: Great. Please bring photo identification, a passport is best, and a reference from your current landlord.
MAN: Will do. Thanks.
NARRATOR: That is the end of Part 1."""

L2 = """NARRATOR: Part 2. You will hear the manager of a community energy project talking to a group of volunteers. First, look at questions 11 to 20.
WOMAN: Thanks for coming, everyone. I'm Grace, and I manage the Brookfield Community Energy site. Before you start, a little background.
WOMAN: People sometimes assume the project was funded by the council. In fact, the council only gave us the land on a long lease. The money came from residents, who bought shares, and they now receive a small return each year.
WOMAN: The site produces enough electricity for about four hundred homes. That's less than we originally planned, because one field turned out to flood too often to be safe for panels, so we use it for sheep instead. They keep the grass short, which saves us mowing costs.
WOMAN: What I'd really like volunteers to help with is our school visits. Maintenance needs qualified engineers, and the admin is mostly done online, but guiding groups of children around the site is where we're always short of people.
WOMAN: As for health and safety, the main risk on site isn't electricity, as most people think. It's actually the uneven ground, so boots are essential.
WOMAN: Right, if you look at the plan, we're standing in the car park, at the bottom, by the main gate. The visitor centre is the building straight ahead of you, about halfway up the main track.
WOMAN: The tool store is on your left as you enter, just inside the gate.
WOMAN: Follow the track past the visitor centre and you reach the river. Just before the bridge, on the right, is the battery building, which stores energy for the evening.
WOMAN: The sheep field I mentioned is on the far side of the river, in the top left-hand corner.
WOMAN: The main solar field takes up most of the right-hand side of the site, east of the track.
WOMAN: And the bird hide is on the riverbank, to the left of the bridge, where you can watch the herons.
NARRATOR: That is the end of Part 2."""

L3 = """NARRATOR: Part 3. You will hear two postgraduate students, Hannah and Kofi, discussing their research project with their supervisor, Dr. Mills. First, look at questions 21 to 30.
DR MILLS: So, you're looking at microplastics in the river. Where have you got to?
HANNAH: We've collected samples from six sites. We'd planned eight, but two sites were inaccessible after the flooding.
DR MILLS: Six should be enough if they're well spread out. What surprised you so far?
KOFI: We assumed most of the particles would be fragments from bottles and bags. But the majority are actually fibres.
HANNAH: Probably from washing clothes. Synthetic fabrics shed fibres in washing machines.
DR MILLS: That's consistent with recent studies. How are you identifying the particles?
KOFI: At the moment, by looking at them under the microscope. But it's slow, and we're not always sure.
DR MILLS: You should use the spectrometer in the chemistry department for a sample of them. It'll confirm whether your visual identification is reliable.
HANNAH: Is it difficult to book?
DR MILLS: Not if you go through the technician rather than the online system, which is always full.
KOFI: Another thing: we're not sure how to present the results. Hannah wants a map.
HANNAH: Because it shows where concentrations are highest at a glance.
KOFI: But I think a table is more precise.
DR MILLS: Why not both? Use the map in the main text and put the full table in an appendix.
HANNAH: That works.
DR MILLS: Now, about dividing the work for the next stage. Who's doing what?
KOFI: I'll take the spectrometer work, since I've used one before.
HANNAH: And I'll write the literature review. I've already read most of the papers.
DR MILLS: What about the statistical analysis?
KOFI: We thought we'd do that together, so we both understand it.
DR MILLS: Sensible. And contacting the water company for their data?
HANNAH: I can do that. My cousin works there, which might help.
DR MILLS: Hmm, better to go through the official channel, but yes, you handle it. And the map?
KOFI: That's mine. I've done mapping software courses.
NARRATOR: That is the end of Part 3."""

L4 = """NARRATOR: Part 4. You will hear part of a lecture about urban soundscapes. First, look at questions 31 to 40.
MAN: Today I want to talk about the way cities sound, and why urban planners are beginning to treat sound as something to be designed rather than merely reduced.
MAN: Traditionally, noise policy focused on a single measurement: decibels. The aim was simply to make places quieter. But researchers studying what they call soundscapes argue that loudness alone tells us surprisingly little about how people experience a place. A busy market can be loud and yet feel lively and pleasant, while a quiet underpass can feel threatening.
MAN: What seems to matter more is the source of the sound. In surveys across several European cities, natural sounds such as birdsong and running water were consistently rated as restorative, even when they were fairly loud. Traffic noise, by contrast, was rated negatively at almost any level.
MAN: This has practical consequences. In one project in Sheffield, planners installed a series of water features along a busy road. The traffic was no quieter, but residents reported significantly less annoyance, because the water partly masked the engine noise.
MAN: Another key factor is control. People tolerate noise they have chosen far better than noise imposed on them. This is why the sound of a neighbour's music is often more irritating than the same volume from your own speakers.
MAN: Health research adds urgency. Long-term exposure to traffic noise has been linked to raised blood pressure and disturbed sleep. The effect on sleep appears to be strongest for intermittent sounds, such as passing motorbikes, rather than a constant hum.
MAN: So what can planners do? First, they can map soundscapes as carefully as they map traffic flows. Second, they can create what some call quiet areas, not silent spaces, but places where natural sounds dominate. And third, they can involve residents directly, for instance by asking them to record the sounds they value.
MAN: The broader lesson is that a city's acoustic environment is a resource, not just a problem to be minimised.
NARRATOR: That is the end of Part 4."""

PLAN = ('Brookfield Community Energy · Site plan', [
    ('River', (40, 250, 860, 300), 'water'), ('', (430, 120, 470, 560), 'path'), ('CAR PARK / MAIN GATE', (390, 570, 510, 610), 'door'),
], {'A': (410, 400), 'B': (310, 480), 'C': (500, 320), 'D': (80, 90), 'E': (660, 420), 'F': (320, 210), 'G': (660, 110), 'H': (120, 420)})

R1 = """# The shrinking of the Aral Sea

Until the 1960s, the Aral Sea, which lies on the border between Kazakhstan and Uzbekistan, was the fourth-largest lake in the world. Covering some 68,000 square kilometres, it supported a fishing industry that employed tens of thousands of people and supplied a significant proportion of the fish eaten across the Soviet Union. Its surface was dotted with more than a thousand islands, which gave the lake its name, since "aral" means "island" in the Turkic languages of the region. Steamers carried passengers and cargo between its ports, and the town of Muynak, on the southern shore, was home to a large cannery. Today, the lake has shrunk to a fraction of its former size, and its story has become one of the most frequently cited examples of environmental mismanagement.

The cause of the decline is not in dispute. The Aral Sea has no outlet to the ocean; its level depends on the balance between water flowing in from two great rivers, the Amu Darya and the Syr Darya, and water lost through evaporation. In the early 1960s, Soviet planners decided to divert much of the rivers' flow to irrigate vast cotton plantations in the surrounding desert. The plan was, in narrow economic terms, a success: cotton production rose sharply, and the region became one of the world's leading exporters. Engineers at the time were well aware that the lake would shrink; some even regarded this as an acceptable price, arguing that the water was worth more on the fields than in a lake from which it would simply evaporate. The longest of the new waterways, the Karakum Canal, carried water hundreds of kilometres west into Turkmenistan. But the irrigation canals were poorly built, and a large share of the water they carried seeped into the sand or evaporated before reaching the fields.

With its inflow reduced to a trickle, the sea began to retreat. By the late 1980s, it had split into two separate bodies of water, a small northern lake and a much larger southern one. The southern lake later divided again. As the water became shallower, it also became saltier, eventually reaching concentrations that most native fish species could not survive. The fishing industry collapsed, and former port towns found themselves tens of kilometres from the shore, their abandoned boats rusting on what had become desert. Between 1960 and the late 1980s, the surface level fell by more than fourteen metres. For a time, the authorities tried to keep the canneries working by bringing in frozen fish by rail from distant seas, a costly measure that could not disguise the scale of the loss.

The consequences extended beyond the economy. The exposed seabed, contaminated with salt and with agricultural chemicals that had washed into the lake for decades, became a source of toxic dust storms. Researchers have linked these storms to elevated rates of respiratory illness in the surrounding population, although the precise contribution of the dust, as opposed to other factors such as poor water quality, remains difficult to establish. The local climate also changed: without the moderating influence of a large body of water, summers became hotter and winters colder. The growing season shortened, and farmers further downstream found that salt blown onto their fields reduced crop yields, forcing them to use still more water to wash the soil, which in turn left even less for the lake.

For many years, the Aral Sea was regarded as beyond rescue. In the northern part, however, a partial recovery has taken place. In 2005, with funding from the World Bank, Kazakhstan completed a dam that separates the northern lake from the southern basin and prevents water from the Syr Darya from flowing on into the south, where it would quickly evaporate. The structure, known as the Kok-Aral dam, is around thirteen kilometres long and was modest by the standards of the original irrigation schemes. Within a few years, the water level in the north had risen by several metres, salinity had fallen, and fish stocks had begun to return. Some fishing communities have reopened processing plants. Species that had been absent for decades are once again being caught, and part of the catch is exported to neighbouring countries.

The southern lake has fared far worse. Uzbekistan, through which the Amu Darya flows, remains heavily dependent on cotton, and the economic and political obstacles to reducing irrigation are considerable. Some observers argue that the southern basin should now be treated as a lost cause and that resources would be better spent on adapting to its absence, for example by planting salt-tolerant vegetation on the dry seabed to reduce dust. Since 2018, millions of such shrubs have been planted. The shrubs, typically varieties of saxaul, can stabilise loose sand within a few years, although they establish themselves far more slowly on the saltiest ground. Meanwhile, in some recent summers, parts of the remaining southern lake have dried out almost entirely.

The Aral Sea is often presented as a warning about the dangers of large-scale engineering pursued without regard for its environmental costs. International agencies have since pointed to it when discussing other large lakes that have shrunk dramatically in recent decades, such as Lake Urmia in Iran and Lake Chad in Africa. Yet the partial revival of the northern lake suggests a more nuanced lesson: damage on this scale is not always irreversible, provided that the necessary investment is made and that the competing demands for water are confronted honestly."""

R2 = """# The puzzle of the placebo

**A** In medical research, a placebo is a treatment with no active ingredient, such as a sugar pill, given to a control group so that researchers can measure the true effect of a new drug. For much of the twentieth century, the improvement that patients often reported after taking a placebo was treated as a nuisance: a statistical background noise to be subtracted from the real results. More recently, however, scientists have begun to study the placebo effect as a phenomenon in its own right. The word itself comes from Latin and means "I shall please", reflecting an older view that such remedies were given mainly to reassure anxious patients rather than to cure them. Researchers now also take care to separate the placebo effect from other reasons why patients improve, such as the natural course of an illness, since some of the improvement seen in control groups would have occurred anyway.

**B** Brain-imaging studies have shown that placebo effects are not simply imagined. When patients who expect pain relief receive a placebo, regions of the brain associated with pain show reduced activity, and the brain releases its own natural painkillers. In one experiment, the effect of a placebo was largely cancelled when participants were given a drug that blocks these natural painkillers, strong evidence that a genuine biological process was involved. Similar results have been obtained in research on Parkinson's disease, in which patients given a placebo released dopamine, the chemical messenger whose shortage causes many of the condition's symptoms. In some individuals, the amount released was comparable to that produced by an active drug.

**C** The strength of the effect depends heavily on context. Two placebo pills tend to work better than one; injections tend to work better than pills; and, remarkably, placebos described as expensive have been found to relieve symptoms more than identical placebos described as cheap. The colour of a pill can matter too: in some studies, blue pills were more effective as sedatives and red ones as stimulants, although these associations vary between cultures. Even the manner of the practitioner plays a part: in one study, patients who received a placebo from a warm, attentive doctor improved considerably more than those given the same treatment by a brisk and distant one. Branded packaging has produced similar effects, with placebos carrying a familiar brand name outperforming plain ones.

**D** Perhaps the most surprising finding is that placebos can work even when patients know they are taking one. In so-called open-label trials, patients with conditions such as irritable bowel syndrome were told plainly that their pills contained no medicine but that placebos had helped others. Many still reported significant improvement. Researchers suggest that the ritual of taking a pill, combined with a positive relationship with the doctor, may be enough to trigger the body's response. Because no deception is involved, open-label placebos also avoid one of the main ethical objections to giving placebos in ordinary clinical practice, and similar trials have since been carried out with patients suffering from chronic back pain.

**E** There are important limits, however. Placebos appear to influence symptoms that the brain can modulate, such as pain, nausea and fatigue, far more than underlying disease. A placebo may help a cancer patient feel less tired, but there is no reliable evidence that it shrinks a tumour. Asthma research offers a striking illustration. In one trial, patients given a placebo inhaler reported feeling almost as much better as those given the real drug, yet objective measurements of their lung function showed that only the real drug had improved their breathing. Feeling better and being better, in other words, are not always the same thing. Critics warn that enthusiasm for placebo research could encourage the use of ineffective treatments in place of those that work.

**F** The placebo effect also has a darker twin, the nocebo effect. When patients are warned about possible side effects, a proportion of them report experiencing those side effects even when they have been given an inactive substance. In some trials, more than a quarter of the participants receiving a placebo withdrew because of side effects they attributed to the treatment. This presents doctors with an ethical dilemma: patients have a right to be informed, yet the information itself may cause harm. Nor are nocebo responses confined to clinical trials. When the formula of a widely used thyroid medicine was changed in one country and the change received extensive media coverage, reports of side effects rose sharply, even though the active ingredient was unchanged.

**G** Some researchers believe the solution lies not in hiding information but in how it is framed. Telling patients that most people experience no side effects, rather than that a certain percentage do, conveys the same facts but appears to reduce nocebo responses. Others suggest that doctors could ask patients whether they wish to hear about minor side effects in detail, while always disclosing serious risks. As our understanding grows, the placebo may come to be seen less as an obstacle to medical research and more as a window into the powerful connection between expectation and the body."""

R3 = """# Beyond GDP: measuring what matters

For more than seventy years, gross domestic product, or GDP, has been the dominant measure of a nation's economic performance. Governments set targets for it, newspapers report its quarterly movements as if they were sporting results, and international comparisons of national success rarely look beyond it. Politicians who preside over strong growth claim credit for it, and those who oversee a recession are rarely forgiven, whatever else may have happened to their citizens' lives in the meantime. Yet a growing number of economists argue that this reliance on a single figure is not merely inadequate but actively misleading.

It is worth remembering what GDP was designed to do. Developed in the 1930s and refined during the Second World War, it measured the total value of goods and services produced in an economy, information that governments urgently needed to plan wartime production. Simon Kuznets, one of its architects, warned at the time that the welfare of a nation could scarcely be inferred from a measure of national income. That warning has been widely quoted since; it has been less widely heeded. After the war, the new system of national accounts spread rapidly, encouraged by international institutions that needed comparable figures for their lending decisions, and by the 1950s most countries were producing GDP estimates in a standard format. What had begun as a wartime planning tool thus became, almost by accident, the principal yardstick of national success.

The most familiar criticism is that GDP counts activity without asking whether that activity improves lives. A car accident that requires hospital treatment and vehicle repairs increases GDP; so does the clean-up after an oil spill. Meanwhile, much that clearly contributes to well-being goes unrecorded. Unpaid care for children and elderly relatives, which in many countries is provided disproportionately by women, does not appear in the figures at all, nor does the value of leisure time or of a clean environment. Similarly, a city in which commuters spend two hours a day in traffic will tend to record higher fuel sales, and therefore higher output, than one in which people can walk to work, although few would argue that the first city offers the better life.

A second problem concerns distribution. GDP per person can rise steadily while the incomes of most households stagnate, provided that the gains are concentrated among the wealthiest. An average, after all, conceals as much as it reveals: a single figure that divides total output by the size of the population says nothing about whether a typical family can afford housing, or whether its children are likely to be better off than their parents. In several advanced economies over recent decades, precisely this has occurred, which may help to explain why official announcements of economic growth have so often been met with public scepticism.

The third and perhaps most serious objection is that GDP treats the depletion of natural resources as income. A country that cuts down its forests and exhausts its fisheries will, in the short term, record impressive growth, even though it is running down the very assets on which its future prosperity depends. This is roughly equivalent to a family celebrating a rise in its spending while failing to notice that it is selling off the furniture. The same logic applies to the atmosphere. Emissions that will impose heavy costs on future generations carry no price in the national accounts, so an economy can appear to be thriving while it accumulates environmental debts that someone will eventually have to pay.

In response, a range of alternative measures has been proposed. Some, such as the Genuine Progress Indicator, adjust GDP by subtracting costs such as pollution and crime and adding the value of unpaid work. Others abandon a single number altogether in favour of a dashboard of indicators covering health, education, environmental quality and life satisfaction. Bhutan has long promoted the idea of "Gross National Happiness", and several European statistical offices now publish annual reports on quality of life alongside their economic data. New Zealand has gone further than most, requiring its government since 2019 to assess budget decisions against a broad set of well-being measures.

I am sympathetic to these efforts, but I do not believe that GDP should simply be discarded. It remains an excellent measure of what it was designed to capture, and short-term changes in output matter enormously for employment and public finances. The difficulty arises when a useful tool is mistaken for a complete picture. There is also a practical point: GDP is calculated according to internationally agreed rules, which makes it comparable across countries and over time in a way that newer measures, often based on surveys of how people feel, cannot yet match. Dashboards, meanwhile, carry their own risk: with dozens of indicators, governments may be tempted to highlight whichever happen to be improving.

What is needed, in my view, is not a replacement for GDP but a change in its status. It should be one important measure among several, published alongside indicators of inequality and environmental sustainability, and given no greater prominence than they are. Measurement shapes priorities: what governments choose to count, they are likely to pursue. None of this requires new statistical techniques, since most of the necessary data already exist. What it requires is political will, and a willingness among journalists to report a broader set of figures with the same enthusiasm they currently reserve for quarterly growth. If we want policies that improve lives rather than merely increase output, we must begin by measuring the things we actually value."""

HEADINGS = ['i  Expectations that harm rather than heal', 'ii  Proof that the effect has a physical basis', 'iii  From statistical nuisance to subject of study',
            'iv  Why placebos are more effective in children', 'v  Benefits even without deception', 'vi  Communicating risk more carefully',
            'vii  Factors that change how well a placebo works', 'viii  What placebos cannot do', 'ix  The rising cost of clinical trials']

SPEC = {
    'file': 'ielts-pro1.json', 'code': 'IELTS-PRO1', 'prefix': 'IEP', 'media_prefix': 'ielts-pro1', 'salt': 4, 'difficulty': 'pro', 'ordering': 12, 'requires_pro': True,
    'slug': 'ielts-academic-pro-1', 'title': 'IELTS Academic · Pro 1',
    'description': 'IELTS Academic level Pro: teks bacaan sepanjang ujian asli (sekitar 900 kata), TRUE/FALSE/NOT GIVEN yang tipis, dan audio penuh koreksi. Buat yang ngejar band 7.5+.',
    'listening': [
        {'title': 'Part 1 · Keystone Lettings', 'context': 'Percakapan telepon tentang sewa flat.', 'transcript': L1, 'questions': [
            ('gap', 'Address: ________ Albany Crescent (NUMBER)', '24', ['twenty-four'], 1, 'Agen mengoreksi: website menulis 42, yang benar "it\'s number twenty-four". Angka yang dikoreksi pembicara adalah jawabannya.'),
            ('gap', 'Surname: Tomasz ________', 'Wierzbicki', [], 1, 'Dieja huruf per huruf: W-I-E-R-Z-B-I-C-K-I. Ejaan harus persis.'),
            ('gap', 'New employer: the ________', 'university', [], 1, 'Sekarang ia di rumah sakit, tetapi "I start there next month" di universitas. Soal menanyakan employer baru.'),
            ('gap', 'Monthly rent: £ ________', '950', ['nine hundred and fifty'], 1, 'Iklan menulis 920, tetapi "That was last month\'s price". Harga sekarang 950.'),
            ('gap', 'Bills included: ________ only', 'water', [], 1, '"Water is included, but not electricity or internet."'),
            ('gap', 'Deposit: ________ weeks\' rent (NUMBER)', '5', ['five'], 1, '"It\'s five weeks\' rent". "Just over a thousand pounds" adalah jumlah uangnya, bukan jawaban yang diminta.'),
            ('gap', 'Furniture not provided: a ________', 'desk', [], 1, '"There\'s a sofa and beds, but no desk".'),
            ('gap', 'Parking: apply to the ________ for a permit', 'council', [], 1, '"residents can apply for a permit from the council".'),
            ('gap', 'Viewing: ________ at 5 p.m.', 'Thursday', [], 1, 'Sabtu ditawarkan tetapi "Saturday doesn\'t work for me. Thursday, please."'),
            ('gap', 'Bring: photo ID and a reference from current ________', 'landlord', [], 1, '"a reference from your current landlord". Paspor adalah contoh photo ID.'),
        ]},
        {'title': 'Part 2 · Brookfield Community Energy', 'context': 'Manajer proyek berbicara kepada relawan baru.', 'transcript': L2, 'plan': PLAN, 'questions': [
            ('mc', 'The project was mainly funded by', ['the local council.', 'residents who bought shares.', 'an energy company.'], 'B', '"People sometimes assume... council. In fact... The money came from residents, who bought shares." Dewan hanya menyewakan lahan.'),
            ('mc', 'Why does the site produce less electricity than planned?', ['Some panels were damaged by sheep.', 'One field floods too often for panels.', 'The council reduced the size of the lease.'], 'B', '"one field turned out to flood too often to be safe for panels".'),
            ('mc', 'Volunteers are most needed for', ['maintenance work.', 'office administration.', 'guiding school groups.'], 'C', 'Maintenance butuh insinyur, admin online, "guiding groups of children... is where we\'re always short of people."'),
            ('mc', 'According to Grace, the main safety risk on site is', ['electricity.', 'uneven ground.', 'the river.'], 'B', '"the main risk on site isn\'t electricity, as most people think. It\'s actually the uneven ground".'),
            ('map', 'Visitor centre', 'A', '"straight ahead of you, about halfway up the main track" = A, di tengah jalur antara gerbang dan sungai.'),
            ('map', 'Tool store', 'B', '"on your left as you enter, just inside the gate" = B.'),
            ('map', 'Battery building', 'C', '"Just before the bridge, on the right" = C, di kanan jalur tepat sebelum sungai.'),
            ('map', 'Sheep field', 'D', '"on the far side of the river, in the top left-hand corner" = D.'),
            ('map', 'Main solar field', 'E', '"most of the right-hand side of the site, east of the track" = E (bawah kanan, sisi sungai yang sama dengan gerbang).'),
            ('map', 'Bird hide', 'F', '"on the riverbank, to the left of the bridge" = F.'),
        ]},
        {'title': 'Part 3 · Microplastics research project', 'context': 'Dua mahasiswa pascasarjana dan pembimbingnya.', 'transcript': L3, 'questions': [
            ('mc', 'How many sites have the students collected samples from?', ['four', 'six', 'eight'], 'B', '"We\'ve collected samples from six sites. We\'d planned eight".'),
            ('mc', 'What surprised the students about the particles?', ['Most were fragments of bottles.', 'Most were fibres.', 'There were fewer than expected.'], 'B', '"We assumed most... fragments... But the majority are actually fibres."'),
            ('mc', 'Why does Dr. Mills recommend using the spectrometer?', ['to check whether visual identification is reliable', 'to count the particles faster', 'to replace the microscope completely'], 'A', '"It\'ll confirm whether your visual identification is reliable." Ia menyarankan untuk sampel saja, bukan mengganti mikroskop.'),
            ('mc', 'What is the best way to book the spectrometer?', ['through the online system', 'through the technician', 'through Dr. Mills'], 'B', '"Not if you go through the technician rather than the online system, which is always full."'),
            ('mc', 'How will the results be presented?', ['as a map only', 'as a table only', 'a map in the main text and a table in an appendix'], 'C', 'Dr. Mills: "Use the map in the main text and put the full table in an appendix."'),
            ('match', 'Who will do the spectrometer work?', 'B', {'A': 'Hannah', 'B': 'Kofi', 'C': 'both Hannah and Kofi'}, 'Kofi: "I\'ll take the spectrometer work".'),
            ('match', 'Who will write the literature review?', 'A', {'A': 'Hannah', 'B': 'Kofi', 'C': 'both Hannah and Kofi'}, 'Hannah: "I\'ll write the literature review."'),
            ('match', 'Who will do the statistical analysis?', 'C', {'A': 'Hannah', 'B': 'Kofi', 'C': 'both Hannah and Kofi'}, '"We thought we\'d do that together".'),
            ('match', 'Who will contact the water company?', 'A', {'A': 'Hannah', 'B': 'Kofi', 'C': 'both Hannah and Kofi'}, 'Dr. Mills minta lewat jalur resmi, "but yes, you handle it" (Hannah).'),
            ('match', 'Who will produce the map?', 'B', {'A': 'Hannah', 'B': 'Kofi', 'C': 'both Hannah and Kofi'}, 'Kofi: "That\'s mine." Ingat: Hannah yang mengusulkan peta, tetapi Kofi yang membuatnya.'),
        ]},
        {'title': 'Part 4 · Lecture: urban soundscapes', 'context': 'Kuliah tentang suara di kota.', 'transcript': L4, 'questions': [
            ('gap', 'Traditional noise policy relied on one measurement: ________.', 'decibels', ['decibel'], 1, '"Traditionally, noise policy focused on a single measurement: decibels."'),
            ('gap', 'A quiet ________ can feel threatening.', 'underpass', [], 1, '"a quiet underpass can feel threatening".'),
            ('gap', 'The ________ of a sound matters more than its loudness.', 'source', [], 1, '"What seems to matter more is the source of the sound."'),
            ('gap', 'Birdsong and running water were rated as ________.', 'restorative', [], 1, '"were consistently rated as restorative".'),
            ('gap', 'In Sheffield, ________ features were installed along a busy road.', 'water', [], 1, '"planners installed a series of water features along a busy road".'),
            ('gap', 'Residents reported less ________, although traffic was no quieter.', 'annoyance', [], 1, '"residents reported significantly less annoyance".'),
            ('gap', 'People tolerate noise better when they have ________ over it.', 'control', [], 1, '"Another key factor is control."'),
            ('gap', 'Long-term traffic noise is linked to raised blood ________.', 'pressure', [], 1, '"linked to raised blood pressure and disturbed sleep".'),
            ('gap', 'Sleep is most affected by ________ sounds, such as passing motorbikes.', 'intermittent', [], 1, '"strongest for intermittent sounds... rather than a constant hum".'),
            ('gap', 'The lecturer describes a city\'s acoustic environment as a ________.', 'resource', [], 1, '"a city\'s acoustic environment is a resource, not just a problem".'),
        ]},
    ],
    'reading': [
        {'title': 'Passage 1 · The shrinking of the Aral Sea', 'text': R1, 'questions': [
            ('tf', 'Before the 1960s, the Aral Sea was the largest lake in Central Asia.', 'NOT GIVEN', 'Teks hanya menyebut "the fourth-largest lake in the world". Tidak ada perbandingan dengan danau lain di Asia Tengah.'),
            ('tf', 'Experts disagree about why the Aral Sea shrank.', 'FALSE', '"The cause of the decline is not in dispute."'),
            ('tf', 'The Aral Sea loses water only through evaporation.', 'TRUE', '"The Aral Sea has no outlet to the ocean; its level depends on... water flowing in... and water lost through evaporation." Tanpa saluran keluar, satu-satunya kehilangan adalah penguapan.'),
            ('tf', 'The diversion of the rivers failed to increase cotton production.', 'FALSE', '"cotton production rose sharply".'),
            ('tf', 'Much of the irrigation water never reached the cotton fields.', 'TRUE', '"a large share of the water they carried seeped into the sand or evaporated before reaching the fields."'),
            ('tf', 'Scientists have proved that dust storms are the main cause of respiratory illness in the region.', 'FALSE', 'Teks: "the precise contribution of the dust... remains difficult to establish." Jadi belum terbukti sebagai penyebab utama.'),
            ('tf', 'The dam completed in 2005 was paid for entirely by Kazakhstan.', 'FALSE', '"with funding from the World Bank". Jadi bukan sepenuhnya Kazakhstan.'),
            ('gap', 'By the late 1980s, the sea had split into a northern and a southern ________.', 'lake', ['body'], 1, '"a small northern lake and a much larger southern one".'),
            ('gap', 'As the water became shallower, its ________ increased.', 'salinity', ['salt'], 1, '"As the water became shallower, it also became saltier". Kata yang dipakai paragraf 5 untuk hal yang sama: salinity.'),
            ('gap', 'Without the lake, local summers became hotter and winters became ________.', 'colder', [], 1, '"summers became hotter and winters colder."'),
            ('gap', 'In the north, some communities have reopened fish ________ plants.', 'processing', [], 1, '"Some fishing communities have reopened processing plants."'),
            ('gap', 'Uzbekistan still depends heavily on ________.', 'cotton', [], 1, '"Uzbekistan... remains heavily dependent on cotton".'),
            ('gap', 'Since 2018, salt-tolerant ________ have been planted on the dry seabed.', 'shrubs', [], 1, '"Since 2018, millions of such shrubs have been planted."'),
        ]},
        {'title': 'Passage 2 · The puzzle of the placebo', 'text': R2, 'headings': HEADINGS, 'questions': [
            ('heading', 'A', 'C', 'Paragraf A: placebo dulu dianggap gangguan statistik, kini dipelajari sendiri. Heading iii.'),
            ('heading', 'B', 'B', 'Paragraf B: pencitraan otak dan obat penghambat membuktikan proses biologis nyata. Heading ii.'),
            ('heading', 'C', 'G', 'Paragraf C: jumlah pil, bentuk, harga, dan warna mengubah kekuatan efek. Heading vii.'),
            ('heading', 'D', 'E', 'Paragraf D: open-label, pasien tahu itu placebo tetapi tetap membaik. Heading v.'),
            ('heading', 'E', 'H', 'Paragraf E: placebo tidak mengobati penyakit dasarnya (tumor). Heading viii.'),
            ('heading', 'F', 'A', 'Paragraf F: efek nocebo, harapan yang merugikan. Heading i.'),
            ('heading', 'G', 'F', 'Paragraf G: cara menyampaikan informasi efek samping (framing). Heading vi. Heading iv dan ix tidak dipakai.'),
            ('mc', 'What did the experiment with a drug that blocks natural painkillers show?', ['Placebos work only in some patients.', 'The placebo effect involves a real biological process.', 'Natural painkillers are stronger than drugs.', 'Patients imagine the effect of placebos.'], 'B', 'Paragraf B: efek placebo hilang saat penghilang nyeri alami diblokir, "strong evidence that a genuine biological process was involved."'),
            ('mc', 'According to paragraph C, the effect of pill colour', ['is the same in every culture.', 'may differ from one culture to another.', 'is stronger than the effect of price.', 'has never been studied.'], 'B', '"although these associations vary between cultures."'),
            ('mc', 'What concern do critics raise in paragraph E?', ['Placebo research is too expensive.', 'Patients may be given ineffective treatments instead of effective ones.', 'Placebos cause serious side effects.', 'Doctors refuse to use placebos.'], 'B', '"could encourage the use of ineffective treatments in place of those that work."'),
            ('gap', 'Summary: In open-label trials, patients with irritable ________ syndrome improved even though they knew their pills were inactive. (ONE WORD)', 'bowel', [], 1, 'Paragraf D: "patients with conditions such as irritable bowel syndrome".'),
            ('gap', 'Summary: In some trials, over a ________ of placebo patients withdrew because of side effects. (ONE WORD)', 'quarter', [], 1, 'Paragraf F: "more than a quarter of the participants receiving a placebo withdrew".'),
            ('gap', 'Summary: Saying that most people have no side effects, rather than giving a ________, seems to reduce nocebo responses. (ONE WORD)', 'percentage', [], 1, 'Paragraf G: "rather than that a certain percentage do".'),
        ]},
        {'title': 'Passage 3 · Beyond GDP: measuring what matters', 'text': R3, 'questions': [
            ('yn', 'Relying only on GDP gives a false impression of a nation\'s progress.', 'YES', 'Paragraf 1: ekonom berpendapat ketergantungan pada GDP "actively misleading", dan penulis mendukung kritik itu di paragraf berikutnya.'),
            ('yn', 'Kuznets\'s warning about GDP has had a strong influence on government policy.', 'NO', '"That warning has been widely quoted since; it has been less widely heeded." Peringatannya sering dikutip tetapi jarang diikuti.'),
            ('yn', 'Unpaid care work should be paid for by governments.', 'NOT GIVEN', 'Penulis hanya menyebut kerja perawatan tak dibayar tidak tercatat di GDP. Ia tidak membahas apakah pemerintah harus membayarnya.'),
            ('yn', 'GDP should be abandoned completely.', 'NO', '"I do not believe that GDP should simply be discarded."'),
            ('yn', 'Dashboards of indicators can be used selectively by governments.', 'YES', '"governments may be tempted to highlight whichever happen to be improving."'),
            ('mc', 'Why does the writer mention a car accident and an oil spill?', ['to show that GDP can rise because of harmful events', 'to criticise the car and oil industries', 'to explain how GDP was first calculated', 'to argue that accidents are increasing'], 'A', 'Paragraf 3: kedua contoh menaikkan GDP padahal merugikan, menggambarkan bahwa GDP "counts activity without asking whether that activity improves lives".'),
            ('mc', 'According to paragraph 4, public scepticism about economic growth may be explained by', ['inaccurate GDP calculations.', 'gains being concentrated among the wealthiest.', 'falling GDP per person.', 'the cost of collecting statistics.'], 'B', 'GDP per orang bisa naik sementara mayoritas stagnan bila keuntungan terkonsentrasi di yang terkaya, "which may help to explain... public scepticism".'),
            ('mc', 'The comparison with a family selling its furniture illustrates', ['the cost of household goods.', 'how depleting natural resources can look like income.', 'why families should save money.', 'the difficulty of measuring inflation.'], 'B', 'Paragraf 5: GDP menganggap pengurasan sumber daya sebagai pendapatan, seperti keluarga yang senang belanjanya naik padahal menjual perabot.'),
            ('mc', 'What has New Zealand done since 2019?', ['replaced GDP with the Genuine Progress Indicator', 'assessed budget decisions against well-being measures', 'stopped publishing GDP figures', 'reduced spending on education'], 'B', '"requiring its government since 2019 to assess budget decisions against a broad set of well-being measures."'),
            ('mc', 'What is the writer\'s main recommendation?', ['GDP should be replaced by a single better number.', 'GDP should be one of several equally prominent measures.', 'Governments should stop measuring economic output.', 'Only environmental indicators should be published.'], 'B', 'Paragraf terakhir: "It should be one important measure among several... given no greater prominence than they are."'),
            ('match', 'Complete the sentence: GDP was originally developed to ...', 'D', {'A': 'subtracts costs such as pollution and crime.', 'B': 'appears nowhere in the official figures.', 'C': 'tend to be pursued by governments.', 'D': 'help governments plan wartime production.', 'E': 'is always a sign of a healthy society.', 'F': 'can produce impressive short-term growth.'}, 'Paragraf 2: informasi yang dibutuhkan pemerintah "to plan wartime production".'),
            ('match', 'Complete the sentence: The Genuine Progress Indicator ...', 'A', {'A': 'subtracts costs such as pollution and crime.', 'B': 'appears nowhere in the official figures.', 'C': 'tend to be pursued by governments.', 'D': 'help governments plan wartime production.', 'E': 'is always a sign of a healthy society.', 'F': 'can produce impressive short-term growth.'}, 'Paragraf 6: "adjust GDP by subtracting costs such as pollution and crime".'),
            ('match', 'Complete the sentence: Exhausting forests and fisheries ...', 'F', {'A': 'subtracts costs such as pollution and crime.', 'B': 'appears nowhere in the official figures.', 'C': 'tend to be pursued by governments.', 'D': 'help governments plan wartime production.', 'E': 'is always a sign of a healthy society.', 'F': 'can produce impressive short-term growth.'}, 'Paragraf 5: negara itu "will, in the short term, record impressive growth".'),
            ('match', 'Complete the sentence: Things that are measured ...', 'C', {'A': 'subtracts costs such as pollution and crime.', 'B': 'appears nowhere in the official figures.', 'C': 'tend to be pursued by governments.', 'D': 'help governments plan wartime production.', 'E': 'is always a sign of a healthy society.', 'F': 'can produce impressive short-term growth.'}, '"what governments choose to count, they are likely to pursue." Pilihan E bertentangan dengan seluruh teks.'),
        ]},
    ],
    'writing': [
        {'prompt': 'You should spend about 20 minutes on this task.\nThe line graph shows the share of electricity generated from coal, gas and renewable sources in one country between 2000 and 2025.\nSummarise the information by selecting and reporting the main features, and make comparisons where relevant.\nWrite at least 150 words.',
         'chart': ('Electricity generation by source (%), 2000-2025', ['2000', '2005', '2010', '2015', '2020', '2025'], {'Coal': [58, 55, 46, 30, 15, 8], 'Gas': [30, 33, 38, 42, 38, 32], 'Renewables': [5, 6, 10, 22, 40, 55]}, 'line'),
         'table': {'columns': ['Year', 'Coal (%)', 'Gas (%)', 'Renewables (%)'], 'rows': [['2000', '58', '30', '5'], ['2005', '55', '33', '6'], ['2010', '46', '38', '10'], ['2015', '30', '42', '22'], ['2020', '15', '38', '40'], ['2025', '8', '32', '55']]},
         'frame': ['Overview: batu bara dari dominan menjadi terkecil, energi terbarukan dari terkecil menjadi dominan; gas naik lalu turun.', 'Batu bara: 58% (2000) turun perlahan, lalu anjlok setelah 2010 sampai 8% (2025).', 'Terbarukan: hampir datar sampai 2010, lalu melonjak ke 55%; melewati gas sekitar 2020 dan melewati batu bara sekitar 2015.', 'Gas: puncak 42% (2015), lalu turun ke 32%.', 'Sebut titik silang (crossover) dengan tepat, tanpa opini.'],
         'why': 'Band 7+ di Task 1 butuh overview tajam, pengelompokan data yang cerdas (bukan tahun per tahun), titik silang, dan kosakata tren yang bervariasi: "plummeted", "overtook", "peaked at", "a fourfold increase".'},
        {'prompt': 'You should spend about 40 minutes on this task.\nSome people argue that governments should invest in public transport rather than building new roads, while others believe that more roads are essential for economic growth.\nTo what extent do you agree or disagree that investment in public transport should be the priority?\nGive reasons for your answer and include any relevant examples from your own knowledge or experience.\nWrite at least 250 words.',
         'frame': ['Intro: parafrase + posisi yang jelas dan bernuansa (misalnya: setuju sebagian besar, dengan pengecualian daerah terpencil).', 'Body 1: alasan utama (kapasitas, emisi, induced demand: jalan baru cepat macet lagi) + contoh kota nyata.', 'Body 2: akui sisi lain (logistik dan daerah pedesaan butuh jalan) lalu tunjukkan batasnya.', 'Kesimpulan: tegaskan posisi dan syaratnya.'],
         'why': 'Soal "to what extent" butuh posisi yang konsisten dari intro sampai kesimpulan. Band 7+ menuntut argumen yang dikembangkan dengan contoh spesifik dan pengakuan sisi lain yang dijawab, bukan sekadar disebut.'},
    ],
    'speaking': [
        {'prompt': 'Part 1 · Let\'s talk about news and reading.', 'questions': ['How do you usually find out about the news?', 'Do you prefer reading on paper or on a screen? Why?', 'Has the way you read changed in recent years?', 'Is there a book you would like to read again?'],
         'why': 'Di level band 7+, Part 1 tetap singkat tetapi penilai mencari kosakata alami dan variasi tense. Hindari jawaban hafalan.'},
        {'prompt': 'Part 2 · Describe a time when you changed your opinion about something important.', 'questions': ['what your original opinion was', 'what made you change it', 'how long it took', 'and explain how you feel about the change now'],
         'why': 'Topik abstrak seperti ini menuntut cerita yang terstruktur: situasi, pemicu, proses, refleksi. Pakai tense lampau yang tepat dan kalimat kompleks.'},
        {'prompt': 'Part 3 · Let\'s discuss opinions and persuasion.', 'questions': ['Why do some people find it difficult to change their minds?', 'Do social media make people more open to other opinions or less?', 'Should schools teach students how to evaluate information? How?'],
         'why': 'Part 3 band 7+: kembangkan jawaban dengan sebab-akibat, contoh, dan perbandingan; pakai bahasa hedging seperti "to some extent", "it largely depends on".'},
    ],
}

if __name__ == '__main__':
    build(SPEC)
