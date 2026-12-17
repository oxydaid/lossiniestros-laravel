<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Member;
use App\Models\Rank;
use Illuminate\Database\Seeder;

/**
 * Divisions, ranks and members of the faction. Each table is only filled when it is empty.
 */
class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $data = $this->data();

        foreach ([Division::class => $data['divisions'], Rank::class => $data['ranks'], Member::class => $data['members']] as $model => $rows) {
            if ($model::query()->exists()) {
                continue;
            }
            foreach ($rows as $row) {
                $model::query()->create($row);
            }
        }
    }

    /**
     * @return array{divisions: list<array<string, mixed>>, ranks: list<array<string, mixed>>, members: list<array<string, mixed>>}
     */
    private function data(): array
    {
        return [
            'divisions' => [
                [
                    'name' => 'High Command',
                    'description' => 'Pimpinan puncak pengambil keputusan strategis organisasi.',
                    'display_order' => 1,
                ],
                [
                    'name' => 'Finance & Logistics',
                    'description' => 'Pengelolaan modal, properti, ekspor-impor, dan jalur logistik.',
                    'display_order' => 2,
                ],
                [
                    'name' => 'Tactical Operations',
                    'description' => 'Operasi lapangan, konvoi, dan pengawalan komoditas.',
                    'display_order' => 3,
                ],
                [
                    'name' => 'Recruitment & Intelligence',
                    'description' => 'Perekrutan anggota baru serta pengumpulan intelijen kota.',
                    'display_order' => 4,
                ],
                [
                    'name' => 'Middle Command',
                    'description' => 'Penghubung komando petinggi serta pengawas eksekusi lapangan.',
                    'display_order' => 5,
                ],
                [
                    'name' => 'Field Operations',
                    'description' => 'Pelaksanaan tugas harian, aktivitas jalanan, dan operasional dasar.',
                    'display_order' => 6,
                ],
                [
                    'name' => 'Supply & Production',
                    'description' => 'Pengolahan bahan mentah, produksi barang, dan suplai jaringan kota.',
                    'display_order' => 9,
                ],
                [
                    'name' => 'Territory & Distribution',
                    'description' => 'Penguasaan wilayah edar, kontrol titik pasokan, dan distribusi kota.',
                    'display_order' => 10,
                ],
                [
                    'name' => 'Arms Dealer',
                    'description' => 'Pengadaan persenjataan, distribusi amunisi, dan suplai taktis.',
                    'display_order' => 11,
                ],
                [
                    'name' => 'Sicario',
                    'description' => 'Eksekutor khusus eliminasi ancaman dan pengganggu stabilitas bisnis.',
                    'display_order' => 8,
                ],
                [
                    'name' => 'Finance Officer',
                    'description' => 'Pengatur sirkulasi dana, pencucian aset, dan laporan keuangan.',
                    'display_order' => 7,
                ],
                [
                    'name' => 'Execution & Security',
                    'description' => 'Pengamanan area markas, eliminasi ancaman, dan ketertiban internal.',
                    'display_order' => 12,
                ],
            ],

            'ranks' => [
                [
                    'name' => 'El Patrón (Kingpin)',
                    'hierarchy_level' => 1,
                    'description' => 'Pemimpin Faksi',
                ],
                [
                    'name' => 'El Contador (Boss)',
                    'hierarchy_level' => 2,
                    'description' => 'Penjaga imperium finansial dan logistik.',
                ],
                [
                    'name' => 'El Capitán (Chief of War)',
                    'hierarchy_level' => 3,
                    'description' => 'Komandan taktis lapangan dan disiplin internal.',
                ],
                [
                    'name' => 'El Reclutador (Human Resource)',
                    'hierarchy_level' => 4,
                    'description' => 'Penjaga gerbang rekrutmen dan intelijen.',
                ],
                [
                    'name' => 'Outsider',
                    'hierarchy_level' => 15,
                    'description' => 'Kandidat anggota dalam masa pembinaan dan evaluasi.',
                ],
                [
                    'name' => 'Capataz (Supervisor)',
                    'hierarchy_level' => 5,
                    'description' => 'Pengawas operasional divisi dan stabilitas distribusi wilayah.',
                ],
                [
                    'name' => 'Capataz (Lieutenant)',
                    'hierarchy_level' => 6,
                    'description' => 'Pemimpin regu lapangan dan eksekutor misi harian.',
                ],
                [
                    'name' => 'EL AKUNTAN (FINANCE OFFICER)',
                    'hierarchy_level' => 8,
                    'description' => 'Pengatur sirkulasi dana, pencucian aset, dan laporan keuangan.',
                ],
                [
                    'name' => 'Insider',
                    'hierarchy_level' => 10,
                    'description' => 'Anggota resmi pelaksana operasional dan jalur distribusi.',
                ],
                [
                    'name' => 'Capataz (General)',
                    'hierarchy_level' => 7,
                    'description' => 'Koordinator lini tengah dan pengendali eksekusi lapangan.',
                ],
            ],

            'members' => [
                [
                    'ic_name' => 'Tommy Syududu',
                    'avatar_url' => '/images/members/tommy-syududu.webp',
                    'division' => 'High Command',
                    'rank' => 'El Patrón (Kingpin)',
                    'bio' => '> *Kekerasan konyol di jalanan hanyalah kebodohan yang merusak margin keuntungan.*

## Akar Sindikat & Arsitek Bisnis
Berbeda dari figur jalanan yang tumbuh dari kemiskinan, **Tommy** dibentuk oleh dinginnya persaingan sindikat elit di pedalaman Sonora, Meksiko. Sebagai salah satu pilar utama **High Command** The Brandall\'s 94th yang selalu tampil rapi berbalut jas berkelas, ia mengutamakan kendali dan efisiensi di atas bentrokan fisik:

- **Filosofi Dingin:** Mengandalkan kejeniusan finansial, diplomasi berkelas, dan perhitungan matang sebagai senjata utama.
- **Arsitek Kedok Legal:** Memutar modal bawah tanah ke dalam bisnis logistik, investasi properti, serta jaringan impor-ekspor.

## Relokasi Taktis ke Vice Side
Ketika situasi politik memanas dan perang antar-faksi pecah di Sonora, Tommy bersama pimpinan puncak merancang relokasi taktis secara matang. Membawa sisa aset besar, modal finansial siap putar, serta armada operasional, ia memimpin ekspansi **The Brandall\'s 94th** menuju **Vice Side** dan mengakuisisi sebuah mansion suburban terisolasi yang dekat dengan akses tol utama.

## Dua Wajah di Balik Mansion
Dari balik pintu mansion megah tersebut, Tommy menjalankan peran ganda dengan presisi:

- **Di Permukaan:** Tampil sebagai pengusaha properti dan logistik yang terpandang, tenang, dan kooperatif dengan otoritas lokal.
- **Di Balik Layar:** Membangun fondasi jaringan *Main Supplier* skala besar, merekrut personel lokal bermutu tinggi, mengamankan jalur pasokan ilegal, serta mengeliminasi setiap pengganggu stabilitas bisnis tanpa suara, tanpa jejak, dan tanpa kompromi.',
                    'is_high_command' => true,
                    'display_order' => 1,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Alex Mukidi',
                    'avatar_url' => '/images/members/alex-mukidi.jpeg',
                    'division' => 'Finance & Logistics',
                    'rank' => 'El Contador (Boss)',
                    'bio' => '> *Sistem yang korup tidak bisa diperbaiki dari dalam—ia harus dikendalikan dari balik bayangan.*

## Latar Belakang & Rekam Jejak
Tumbuh di tengah keluarga terpelajar dengan lingkungan yang serba terfasilitasi membentuk **Alex Mukidi** menjadi sosok *multi-talent* sejak usia muda. Jauh sebelum melangkah ke dunia bawah tanah, kehidupannya diisi oleh deretan pencapaian akademis maupun non-akademis:

- **Seni & Olahraga:** Memiliki bakat kuat di bidang seni serta fisik yang terlatih sebagai mantan atlet sepak bola semasa sekolah menengah.
- **Latar Belakang Teknik:** Menyelesaikan pendidikan tinggi dari salah satu universitas ternama di bidang Teknik dengan kemampuan analisis yang tajam.
- **Tim Siber Pemerintah:** Sempat dipercaya bekerja di sebuah lembaga pemerintahan sebagai bagian dari tim *cyber*.

## Pengkhianatan Sistem & Pengasingan
Keahlian teknis yang dimilikinya justru menjadi bumerang. Upaya Alex meretas jaringan internal demi membongkar kebusukan di tubuh pemerintahan berakhir fatal. Alih-alih mendapat keadilan, ia dijebloskan ke penjara, diusir oleh keluarganya sendiri, dan terpaksa meninggalkan rumah tanpa arah tujuan.

## Babak Baru di Vice City
Di tengah kebingungan pasca-bebas, kabar kejatuhan Alex sampai ke telinga **Tommy**, sahabat masa kecilnya yang kemudian menawarinya tinggal bersama di sebuah mansion milik Tommy di **Vice City**. Alex sempat terkejut saat mengetahui teman lamanya itu ternyata berkecimpung di dunia kriminal.

Namun, alih-alih mundur, bimbingan Tommy mengenai keras sekaligus menggiurkannya dunia bawah tanah justru memicu ketertarikan baru dalam dirinya. Memadukan kecerdasan teknis dengan insting bisnis, Alex dan Tommy mulai merintis operasi ilegal bersama hingga tumbuh menjadi kartel yang disegani.

## Ciri Khas
Meski kini berkecimpung di lingkaran elit dunia kriminal, Alex tetap menjaga kebugaran dan masih aktif di dunia olahraga. Komitmen tersebut membuatnya memilih untuk tidak menato maupun menindik tubuhnya—sebuah penampilan bersih yang justru menjadi ciri khas ikoniknya sebagai satu-satunya anggota kartel yang tidak bertato.',
                    'is_high_command' => true,
                    'display_order' => 2,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Jack Guns',
                    'avatar_url' => '/images/members/jack-guns.webp',
                    'division' => 'Tactical Operations',
                    'rank' => 'El Capitán (Chief of War)',
                    'bio' => '> *Lahir dari kerasnya jalanan, dibesarkan oleh dunia bawah tanah.*

## Akar Jalanan & Karakter
Tumbuh di sebuah wilayah yang dikenal sebagai pusat kejahatan dan kekuasaan dunia bawah, **Jack** menjalani masa kecil yang jauh dari kata damai. Lingkungan tempatnya dibesarkan bukanlah tempat bagi mereka yang lemah—setiap sudut jalan menyimpan cerita tentang persaingan antarkelompok dan perebutan kekuasaan, tempat nama seseorang bisa jauh lebih berharga daripada apa pun.

Seiring bertambahnya usia, pembawaan dirinya mulai menarik perhatian sejumlah kelompok berpengaruh di wilayah tersebut berkat karakter yang terbentuk dari kerasnya lingkungan:

- **Paham Hukum Rimba:** Sejak dini sudah terbiasa melihat bagaimana kekuasaan, uang, dan pengaruh menjadi tolok ukur utama penghormatan di sekitarnya.
- **Pendiam & Observatif:** Bukan tipe orang yang banyak bicara, melainkan selalu jeli memperhatikan setiap pergerakan dan kejadian di sekelilingnya.
- **Cerdas & Waspada:** Tumbuh menjadi pribadi yang tajam dalam membaca situasi serta tidak mudah menaruh kepercayaan kepada orang lain.

## Awal Mula Nama Guns
Kesempatan besar untuk membuktikan diri akhirnya datang saat Jack dipercaya membantu sebuah kelompok dalam urusan pengiriman persenjataan. Saat itu, operasi mereka sedang berada di ujung tanduk karena mendapat tekanan ketat dari aparat.

Mengandalkan keberanian dan kecerdikannya, Jack berhasil membawa kelompok tersebut keluar dari situasi sulit. Berkat aksinya, pengiriman senjata itu tetap berada di tangan kelompok tersebut dan tidak sampai jatuh ke pihak yang berwenang.

## Pengakuan & Simbol Kepercayaan
Kabar keberhasilan Jack sampai ke telinga pemimpin tertinggi kelompok tersebut, yang lantas memanggilnya untuk menghadap. Di hadapan seluruh orang kepercayaannya, sang pemimpin berkata:

> *"Mulai hari ini, namamu bukan lagi sekadar Jack. Kau telah membuktikan bahwa dirimu pantas membawa nama yang lebih besar. Mulai sekarang, kau akan dikenal sebagai **JACK GUNS**."*

Sejak saat itu, nama **Jack Guns** mulai dikenal luas di lingkungan dunia bawah tanah. Nama belakang *Guns* bukan sekadar nama pemberian, melainkan simbol kepercayaan dan pengakuan langsung dari sosok yang memiliki pengaruh besar.',
                    'is_high_command' => true,
                    'display_order' => 3,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Zyann Montana',
                    'avatar_url' => '/images/members/zyann-montana.webp',
                    'division' => 'Recruitment & Intelligence',
                    'rank' => 'El Reclutador (Human Resource)',
                    'bio' => '> *"Suatu hari nanti, aku tidak akan lagi menjadi orang yang diinjak-injak. Aku akan berdiri di tempat tertinggi, dan dunia akan tahu siapa diriku."*

## Akar Kemiskinan & Masa Kelam
Terlahir dari keluarga miskin di sebuah kawasan kumuh, **Zynn Montana** menjalani masa kecil yang jauh dari kata layak. Ia tumbuh tanpa kemewahan, tanpa perlindungan, maupun kasih sayang yang cukup—memaksanya berjuang seorang diri setiap hari sekadar untuk menyambung nyawa.

Saat anak-anak lain menikmati masa muda mereka, Zynn justru ditempa oleh kerasnya kenyataan pahit:

- **Bertahan di Jalanan:** Terbiasa tidur di jalanan dan menahan kelaparan selama berhari-hari tanpa ada yang peduli.
- **Cemoohan & Penolakan:** Kerap dihina karena pakaiannya yang lusuh dan dipandang rendah oleh orang-orang di sekitarnya.
- **Luka Pengkhianatan:** Dunia tidak pernah memberinya kesempatan—kemiskinan merenggut banyak hal dari hidupnya, sementara pengkhianatan membuatnya sulit menaruh kepercayaan kepada siapa pun.

## Sumpah & Sosok yang Sulit Ditebak
Di balik segala keterpurukan tersebut, Zynn memendam sebuah janji yang menjadi bahan bakar utama langkah hidupnya. Tahun demi tahun berlalu, kerasnya tempaan hidup mengubahnya menjelma menjadi sosok yang dingin, pendiam, dan sulit ditebak—bergerak senyap menuju puncak kekuasaan untuk membuktikan bahwa dirinya tidak akan pernah lagi diinjak-injak oleh siapa pun.',
                    'is_high_command' => true,
                    'display_order' => 4,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Alessio DeNero',
                    'avatar_url' => '/images/members/alessio-denero.webp',
                    'division' => 'Tactical Operations',
                    'rank' => 'Capataz (Supervisor)',
                    'bio' => '> *Di meja perundingan ia tersenyum tenang, sementara tangannya sudah menyiapkan eksekusi tanpa jejak.*

## Takhta di Balik Topeng Konglomerat
**Alessio DeNero** dibesarkan di jantung kegelapan salah satu klan Yakuza paling kejam dan ditakuti di Jepang. Di balik kekuasaan keluarganya, tersimpan dua sisi dunia yang sangat bertolak belakang:

- **Topeng Publik:** Tampil terhormat sebagai jaringan konglomerat yang menguasai sektor pelabuhan, properti, dan hiburan malam.
- **Realitas Bawah Tanah:** Di ruang-ruang tertutup, orangtuanya membangun takhta di atas darah, pemerasan, perdagangan gelap, serta penghilangan paksa bagi siapa pun yang berani menghalangi jalan mereka.

## Tempaan Tanpa Belas Kasih
Sejak kecil, masa kanak-kanak Alessio direnggut dan digantikan oleh pelajaran tentang kekuasaan yang brutal. Ia dipaksa menyaksikan langsung kerasnya hukum dunia bawah setiap harinya:

- **Harga Pengkhianatan:** Menyaksikan secara langsung bagaimana sebuah pengkhianatan dibayar lunas dengan nyawa.
- **Konsekuensi Kesalahan:** Melihat jari dipotong sebagai harga mutlak dari sebuah kesalahan.
- **Mata Uang Ketakutan:** Memahami sejak dini bahwa rasa takut adalah mata uang paling berharga untuk mempertahankan kendali.

## Sosok Berdarah Dingin
Tempaan tanpa belas kasih tersebut mematikan sisi empatinya sejak dini. Alessio tumbuh menjelma menjadi pribadi berdarah dingin dengan tatapan kosong yang mematikan—sosok yang mampu tersenyum tenang di meja perundingan, sementara tangannya sudah menyiapkan eksekusi tanpa jejak bagi siapa saja yang berani mengusik kehormatan keluarganya.
',
                    'is_high_command' => false,
                    'display_order' => 5,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Takur Montana',
                    'avatar_url' => '/images/members/takur-montana.webp',
                    'division' => 'High Command',
                    'rank' => 'Capataz (Lieutenant)',
                    'bio' => '> *Pengasingan bukanlah akhir dari segalanya, melainkan langkah awal untuk membalikkan keadaan dan menuntut balas.*

## Darah Elit & Tempaan Kekuasaan
**Takur Montana** lahir di tengah keluarga kalangan atas yang memiliki pengaruh besar di Jepang. Sejak usia dini, kehidupannya sudah dibentuk oleh kerasnya dinamika perebutan pengaruh:

- **Strategi & Kehormatan:** Dididik sejak kecil dalam seni merancang strategi, menjunjung tinggi harga diri, serta bertahan hidup di tengah pusaran konflik kekuasaan.
- **Target Musuh Bebuyutan:** Ketajaman insting dan besarnya pengaruh yang ia miliki justru mengundang banyak musuh berbahaya yang terus mengincar nyawanya.

## Pengkhianatan dari Dalam
Situasi memuncak ketika ancaman pembunuhan menjadi kian brutal dan diperparah oleh pengkhianatan dari lingkaran terdekat keluarganya sendiri. Demi menyelamatkan nyawa sekaligus menyusun ulang kekuatan dari balik bayang-bayang, Takur terpaksa meninggalkan seluruh kemewahan serta tanah kelahirannya.

## Kekuatan dari Balik Bayang-Bayang
Dalam pelarian yang penuh perhitungan, Takur tidak berdiam diri. Ia membangun jaringan sekutu rahasia dan mengasah insting tempurnya hingga menjelma menjadi sosok yang sulit dilacak maupun ditumbangkan. Baginya, pengasingan ini hanyalah pijakan awal untuk membalikkan keadaan dan menuntut balas atas kehormatan keluarganya yang telah diinjak-injak.',
                    'is_high_command' => false,
                    'display_order' => 100,
                    'status' => 'Inactive',
                ],
                [
                    'ic_name' => 'Joni Ganteng',
                    'avatar_url' => '/images/emblem.webp',
                    'division' => 'Finance Officer',
                    'rank' => 'Insider',
                    'bio' => 'Penjaga gerbang perimeter mansion suburban dan koordinator patroli malam. Loyal sejak era relokasi awal dari Meksiko.',
                    'is_high_command' => false,
                    'display_order' => 9,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Sam Idan',
                    'avatar_url' => '/images/members/sam-idan.webp',
                    'division' => 'Finance Officer',
                    'rank' => 'Insider',
                    'bio' => 'Mengumpulkan informasi pergerakan pasar gelap dan memantau aktivitas faksi rival di distrik pelabuhan Vice Side.',
                    'is_high_command' => false,
                    'display_order' => 8,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Lion Haigton',
                    'avatar_url' => '/images/members/lion-haigton.webp',
                    'division' => 'Middle Command',
                    'rank' => 'Capataz (General)',
                    'bio' => '> *Apa salahku sampai keluargaku sendiri membuangku?*

## Masa Kecil & Pengasingan
Terlahir dari keluarga sederhana sebagai anak yang ceria dan penuh harapan, masa kecil **Lion Haigton** tidak berjalan seindah anak-anak lainnya. Ia selalu dianggap sebagai beban dan kerap disalahkan atas berbagai masalah di rumah, hingga keluarganya mengambil keputusan kejam untuk membuang dan meninggalkannya sendirian tanpa kepastian.

## Kerasnya Jalanan & Lahirnya The Pink Devil
Sejak dibuang, Lion harus bertahan hidup seorang diri tanpa perlindungan, tanpa tempat pulang, dan tanpa siapa pun yang bisa dipercaya. Pertemuannya dengan orang-orang dari dunia gelap perlahan menyeretnya ke berbagai tindakan kriminal—awalnya sekadar untuk bertahan hidup, hingga akhirnya menjadi bagian tak terpisahkan dari dirinya.

Waktu mengubah anak yang dahulu penuh harapan itu menjadi pribadi yang dingin dan misterius dengan identitas jalanan yang kuat:

- **Julukan Jalanan:** Dikenal luas di dunia bawah dengan nama **The Pink Devil**.
- **Ciri Khas Ikonik:** Rambut berwarna *pink* mencolok yang membuat kehadirannya selalu mudah dikenali di mana pun ia berada.

## Ambisi & Luka yang Tersisa
Kini Lion melangkah dengan satu tujuan pasti: membangun kehidupannya sendiri, meraih kekuasaan, dan membuktikan bahwa anak yang dahulu dianggap tidak berharga mampu menjadi sosok yang diperhitungkan banyak orang. Namun, di balik citra penjahat kejam yang dikenal dunia, jauh di dalam lubuk hatinya masih tersimpan sosok anak kecil yang sesungguhnya hanya ingin diterima oleh keluarganya sendiri.',
                    'is_high_command' => false,
                    'display_order' => 7,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Young Hustle',
                    'avatar_url' => '/images/members/young-hustle.webp',
                    'division' => 'Middle Command',
                    'rank' => 'Capataz (Lieutenant)',
                    'bio' => '> *"Gue dateng ke Los Santos sendirian. Tapi gue nggak mau mati sendirian di sini."*

## Malam Pertama di Kota Impian
**Young** turun dari pesawat di **Bandara Los Santos International** tepat pukul 2 malam dengan bekal seadanya—hanya satu tas ransel lusuh berisi dua baju, satu celana, dompet berisi 50 dolar, serta secarik kertas lusuh. Tidak ada yang menjemput, tidak ada yang menunggu, dan tidak ada satu pun yang mengenalnya di kota ini.

Saat melangkah keluar dari bandara, ia berdiri mematung dalam kebingungan. Semua orang di sekelilingnya tampak sibuk dan memiliki arah tujuan, sementara dirinya hanya diam di pinggir jalan tanpa tahu harus melangkah ke mana. Kata orang, Los Santos adalah kota impian—tempat anak miskin bisa menjadi kaya, dan orang yang tidak punya apa-apa bisa berubah menjadi siapa-siapa. Namun begitu menginjakkan kaki di sana, hanya satu hal yang ia rasakan:

**Sepi.**

Malam pertamanya di Los Santos dihabiskan dengan tidur di sebuah halte bus. Dingin, lapar, dan penuh rasa takut.

## Kenyataan Pahit Jalanan Los Santos
Keesokan paginya, Young melakukan apa saja demi menyambung hidup hari itu—mulai dari membantu mengangkat barang di pasar hingga menjadi tukang parkir liar. Dari kerasnya jalanan kota, ia pun berhadapan langsung dengan satu kenyataan pahit:

**Di kota ini, kalau lo nggak punya keluarga, lo nggak punya apa-apa.**

Mereka yang memiliki geng ditakuti, dan mereka yang memiliki teman selalu dibantu. Sementara orang yang hidup sebatang kara seperti Young? Sangat mudah dirundung, mudah ditipu, dan mudah diinjak-injak oleh siapa saja.

## Sepotong Roti di Grove Street
Suatu malam, Young duduk lemas di pinggir jalan kawasan **Grove Street** sambil memegangi perutnya yang keroncongan—ia sudah dua hari penuh tidak makan. Di tengah keputusasaan itu, tiba-tiba seorang anak kecil menghampirinya dan menyodorkan setengah potong roti miliknya.

Anak jalanan berusia 10 tahun itu bernama **Raka** (*si A*), yang senasib tinggal di jalanan sepertinya. Sambil menyodorkan roti tersebut, Raka berkata:

> *"Bang, lo keliatan baru di sini ya? Lo laper ya? Nih makan bareng gue aja."*

Bagi Young yang sudah terbiasa hidup seorang diri, momen itu adalah kali pertama dalam hidupnya ada seseorang yang peduli dan mau berbagi makanan dengannya.

## Dari 50 Dolar Menjadi 35 Saudara
Dari pertemuan sederhana di pinggir jalan itulah, Young meneguhkan tekad bulat dalam hatinya:

> *"Gue dateng ke Los Santos sendirian. Tapi gue nggak mau mati sendirian di sini."*

Young yang dahulu menginjakkan kaki di Los Santos hanya bermodalkan 50 dolar dan satu tas ransel lusuh, kini tumbuh menjadi sosok yang memiliki 35 saudara. Bukan karena ia kaya raya, dan bukan pula karena ia paling kuat—melainkan karena ia pernah merasakan sendiri bagaimana rasanya **datang ke kota asing sendirian, tanpa ada satu pun yang peduli.**',
                    'is_high_command' => false,
                    'display_order' => 6,
                    'status' => 'Active',
                ],
                [
                    'ic_name' => 'Sukma Jaya',
                    'avatar_url' => '/images/members/sukma-jaya.webp',
                    'division' => 'Field Operations',
                    'rank' => 'Insider',
                    'bio' => '> *"Dari jalanan Palomino Creek menuju kerasnya Las Venturas—kehilangan mengajarkannya bahwa nasib tidak pernah menunggu mereka yang diam."*

## Akar Keluarga & Warna Mata Merah
Lahir di suatu pagi yang cerah di **Palomino Creek**, bagian utara Los Santos, **Sukma Jaya** merupakan anak dari pasangan lintas budaya: ibunya, **Intan Jaya**, adalah wanita asal Indonesia yang mewariskan warna mata merah mencolok kepadanya, sementara ayahnya, **Etan Winter**, adalah pria keturunan Amerika.

Tumbuh di keluarga sederhana dengan Etan yang bekerja sebagai sopir bus di Los Santos dan Intan sebagai ibu rumah tangga, Sukma kecil dikenal sebagai anak periang yang tak pernah mengeluh meski hidup serba terbatas. Namun, ketenangan itu mulai retak menginjak usia 15 tahun:

- **Perundungan & Pengucilan:** Warna mata merahnya membuat Sukma kerap dibeda-bedakan dan menjadi sasaran ejekan anak-anak di sekolah.
- **Pemberontakan Remaja:** Tak tahan dengan perlakuan tersebut, ia mulai sering membolos dan enggan berangkat ke sekolah, membuat kedua orang tuanya berulang kali dipanggil pihak sekolah.

## Tragedi Malam di Los Santos
Titik tergelap dalam hidup Sukma terjadi pada suatu malam ketika Etan pulang membawa uang tip dalam jumlah besar dari seorang usahawan kaya raya yang baru saja diantarnya. Dalam perjalanan pulang yang penuh kebahagiaan menuju rumah, Etan dihadang oleh sekumpulan kriminal bersenjata api yang mengendarai motor. Ia ditembak hingga tewas di tempat, sementara seluruh uang di dalam kendaraannya dirampas.

Keesokan paginya, kabar berita mengenai pembunuhan Etan menghancurkan hati Sukma dan ibunya—meninggalkan duka mendalam sekaligus kenyataan pahit yang sulit mereka percaya.

## Perantauan ke Las Venturas & Peran Saat Ini
Lima tahun setelah tragedi tersebut, keterbatasan biaya memaksa Sukma putus sekolah. Melihat kondisi hidupnya yang kian terpuruk, ia mengambil keputusan besar untuk berpamitan dengan sang ibu dan bertolak menggunakan kereta menuju **Las Venturas** demi mencari penghidupan baru. Satu setengah jam perjalanan itu menjadi awal babak barunya dalam menaklukkan kerasnya dunia jalanan—hingga kini ia dipercaya mengemban peran penting sebagai **Ajudan Alex Mukidi** di jajaran kartel.',
                    'is_high_command' => false,
                    'display_order' => 11,
                    'status' => 'Active',
                ],
            ],
        ];
    }
}
