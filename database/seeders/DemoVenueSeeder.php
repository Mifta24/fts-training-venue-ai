<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomInventory;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueKnowledgeItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoVenueSeeder extends Seeder
{
    /** Programmes can run for weeks, so inventory has to reach far enough ahead to quote them. */
    private const INVENTORY_DAYS = 180;

    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@ftsvenue.test'],
            [
                'name' => 'Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $description = [
            'id' => 'Venue pelatihan di Kuningan, Jakarta Selatan, dengan 5 jenis ruangan: ruang kelas, lab workshop, ruang rapat, aula 120 kursi, dan studio kreatif. Proyektor, sound system, Wi-Fi fiber, dan tim teknisi sudah termasuk — Anda cukup membawa peserta dan materi. 6 menit jalan kaki ke halte TransJakarta Kuningan.',
            'en' => 'A training venue in Kuningan, South Jakarta, with five kinds of rooms: classrooms, a workshop lab, a boardroom, a 120-seat hall and a creative studio. Projectors, sound, fibre Wi-Fi and a technical crew are included — just bring your participants and materials. A 6-minute walk to Kuningan TransJakarta stop.',
            'ja' => '南ジャカルタ・クニンガンにある研修会場。教室、ワークショップラボ、会議室、120席のホール、クリエイティブスタジオの5タイプをご用意しています。プロジェクター、音響、光Wi-Fi、技術スタッフ付きで、参加者と資料をお持ちいただくだけ。TransJakartaクニンガン停留所まで徒歩6分。',
            'th' => 'สถานที่ฝึกอบรมในกูนิงัน จาการ์ตาใต้ มีห้อง 5 ประเภท ได้แก่ ห้องเรียน ห้องปฏิบัติการเวิร์กช็อป ห้องประชุมผู้บริหาร ฮอลล์ 120 ที่นั่ง และสตูดิโอสร้างสรรค์ โปรเจกเตอร์ ระบบเสียง Wi-Fi ไฟเบอร์ และทีมช่างเทคนิครวมอยู่ในราคาแล้ว เพียงนำผู้เข้าร่วมและเอกสารมา เดิน 6 นาทีจากป้าย TransJakarta กูนิงัน',
            'zh' => '位於南雅加達古寧安（Kuningan）的培訓場地，有五種教室：教室、工作坊實驗室、董事會議室、120 席大禮堂與創意工作室。投影機、音響、光纖 Wi-Fi 與技術團隊均已包含——只需帶上學員與教材。步行 6 分鐘即可到達古寧安 TransJakarta 公車站。',
        ];

        $venue = Venue::updateOrCreate(
            ['name' => 'FTS Training Venue AI'],
            [
                'slug' => Venue::where('name', 'FTS Training Venue AI')->value('slug') ?? Venue::generateUniqueSlug('FTS Training Venue AI'),
                'description' => $description['id'],
                'translations' => collect($description)->map(fn (string $text) => ['description' => $text])->all(),
                'address' => 'Jl. H.R. Rasuna Said Kav. 18, Kuningan',
                'city' => 'Jakarta Selatan',
                'country' => 'Indonesia',
                'latitude' => -6.2297,
                'longitude' => 106.8300,
                'phone' => '+62 21 5098 7700',
                'whatsapp' => '6281234567890',
                'email' => 'booking@ftsvenue.test',
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'default_locale' => 'id',
                'opening_time' => '08:00',
                'closing_time' => '17:00',
                'multiday_discount_percent' => 10,
                'intensive_discount_percent' => 20,
                'cover_path' => 'https://images.unsplash.com/photo-1604328698692-f76ea9498e76?auto=format&fit=crop&w=1920&q=80',
                'public_status' => 'published',
            ]
        );

        $venue->users()->syncWithoutDetaching([
            $owner->id => ['role' => 'owner', 'status' => 'active'],
        ]);

        $sort = 0;
        foreach ($this->roomDefinitions() as $definition) {
            $images = $definition['images'];
            $totalRooms = $definition['total_rooms'];
            $blockedEvery = $definition['blocked_every'] ?? null;
            unset($definition['images'], $definition['total_rooms'], $definition['blocked_every']);

            $room = $venue->rooms()->updateOrCreate(
                ['slug' => $definition['slug']],
                [...$definition, 'sort_order' => $sort++, 'is_active' => true]
            );

            $room->images()->delete();
            foreach ($images as $imageSort => $image) {
                $room->images()->create([
                    'image_url' => $image['url'],
                    'tags' => $image['tags'],
                    'alt_text' => $image['alt'],
                    'sort_order' => $imageSort,
                ]);
            }

            $this->seedInventory($room, $totalRooms, $blockedEvery);
        }

        $this->seedKnowledgeBase($venue);

        $this->command?->info('Demo login: owner@ftsvenue.test — password: password');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function roomDefinitions(): array
    {
        $photo = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=1200&q=80";

        return [
            [
                'slug' => 'classroom-studio',
                'name' => 'Classroom Studio',
                'description' => 'Ruang kelas terang dengan meja lipat yang mudah ditata ulang, layar besar, dan papan tulis di dua sisi — pilihan utama untuk pelatihan 15–30 peserta.',
                'translations' => [
                    'id' => ['name' => 'Classroom Studio', 'description' => 'Ruang kelas terang dengan meja lipat yang mudah ditata ulang, layar besar, dan papan tulis di dua sisi — pilihan utama untuk pelatihan 15–30 peserta.'],
                    'en' => ['name' => 'Classroom Studio', 'description' => 'A bright classroom with folding tables that reset in minutes, a large screen and whiteboards on two walls — the everyday choice for trainings of 15 to 30 people.'],
                    'ja' => ['name' => 'クラスルーム スタジオ', 'description' => '数分で配置を変えられる折りたたみ式デスク、大型スクリーン、2面のホワイトボードを備えた明るい教室。15〜30名の研修の定番です。'],
                    'th' => ['name' => 'คลาสรูม สตูดิโอ', 'description' => 'ห้องเรียนสว่างโปร่งพร้อมโต๊ะพับที่จัดใหม่ได้ในไม่กี่นาที จอขนาดใหญ่ และไวต์บอร์ดสองด้าน เหมาะเป็นตัวเลือกประจำสำหรับการอบรมขนาด 15–30 คน'],
                    'zh' => ['name' => '教室工作室', 'description' => '明亮的教室，配備幾分鐘就能重新排列的折疊桌、大型螢幕，以及兩面牆的白板，是 15 至 30 人培訓的日常首選。'],
                ],
                'room_type' => 'classroom',
                'size_sqm' => 60,
                'floor_label' => 'Lt. 2',
                'capacity' => 36,
                'seating_layouts' => [
                    ['type' => 'classroom', 'capacity' => 24],
                    ['type' => 'u_shape', 'capacity' => 18],
                    ['type' => 'theatre', 'capacity' => 36],
                    ['type' => 'cluster', 'capacity' => 24],
                ],
                'catering_included' => false,
                'catering_available' => true,
                'catering_price' => 185000,
                'base_price' => 2500000,
                'amenities' => ['projector', 'screen', 'whiteboard', 'flipchart', 'wifi', 'air_conditioning', 'power_outlets', 'natural_light'],
                'total_rooms' => 6,
                'images' => [
                    ['url' => $photo('1568992687947-868a62a9f521'), 'tags' => ['classroom'], 'alt' => 'Classroom Studio dengan meja peserta'],
                    ['url' => $photo('1524178232363-1fb2b075b655'), 'tags' => ['projector', 'screen'], 'alt' => 'Layar dan proyektor di Classroom Studio'],
                    ['url' => $photo('1591115765373-5207764f72e7'), 'tags' => ['classroom', 'cluster'], 'alt' => 'Sesi pelatihan dengan penataan klaster'],
                    ['url' => $photo('1522202176988-66273c2fd55f'), 'tags' => ['classroom'], 'alt' => 'Peserta mengerjakan latihan dengan laptop'],
                ],
            ],
            [
                'slug' => 'workshop-lab',
                'name' => 'Workshop Lab',
                'description' => 'Ruang hands-on dengan 24 stasiun kerja, stopkontak dan LAN di setiap meja, serta layar ganda untuk instruktur — untuk pelatihan IT, desain, dan analisis data.',
                'translations' => [
                    'id' => ['name' => 'Workshop Lab', 'description' => 'Ruang hands-on dengan 24 stasiun kerja, stopkontak dan LAN di setiap meja, serta layar ganda untuk instruktur — untuk pelatihan IT, desain, dan analisis data.'],
                    'en' => ['name' => 'Workshop Lab', 'description' => 'A hands-on room with 24 workstations, power and LAN at every desk and dual screens for the instructor — built for IT, design and data-analysis trainings.'],
                    'ja' => ['name' => 'ワークショップ ラボ', 'description' => '24台のワークステーション、全席に電源とLAN、講師用デュアルスクリーンを備えた実習ルーム。IT・デザイン・データ分析の研修向けです。'],
                    'th' => ['name' => 'เวิร์กช็อป แล็บ', 'description' => 'ห้องปฏิบัติการที่มี 24 เวิร์กสเตชัน มีปลั๊กไฟและสาย LAN ทุกโต๊ะ และจอคู่สำหรับวิทยากร ออกแบบมาสำหรับการอบรมด้านไอที การออกแบบ และการวิเคราะห์ข้อมูล'],
                    'zh' => ['name' => '工作坊實驗室', 'description' => '配備 24 個工作站的實作教室，每張桌子都有電源與網路線，講師另有雙螢幕，專為資訊科技、設計與資料分析培訓打造。'],
                ],
                'room_type' => 'workshop',
                'size_sqm' => 70,
                'floor_label' => 'Lt. 3',
                'capacity' => 24,
                'seating_layouts' => [
                    ['type' => 'classroom', 'capacity' => 24],
                    ['type' => 'cluster', 'capacity' => 20],
                ],
                'catering_included' => false,
                'catering_available' => true,
                'catering_price' => 185000,
                'base_price' => 3800000,
                'amenities' => ['projector', 'tv_display', 'laptop_rental', 'wifi', 'power_outlets', 'whiteboard', 'recording', 'air_conditioning'],
                'total_rooms' => 3,
                'images' => [
                    ['url' => $photo('1542744173-8e7e53415bb0'), 'tags' => ['workstation'], 'alt' => 'Stasiun kerja di Workshop Lab'],
                    ['url' => $photo('1519389950473-47ba0277781c'), 'tags' => ['laptop'], 'alt' => 'Peserta bekerja dengan laptop'],
                    ['url' => $photo('1552664730-d307ca884978'), 'tags' => ['whiteboard', 'sticky_wall'], 'alt' => 'Sesi workshop dengan catatan tempel'],
                    ['url' => $photo('1557804506-669a67965ba0'), 'tags' => ['whiteboard'], 'alt' => 'Papan tulis untuk sesi diskusi'],
                ],
            ],
            [
                'slug' => 'executive-boardroom',
                'name' => 'Executive Boardroom',
                'description' => 'Ruang rapat eksekutif dengan jendela setinggi plafon, meja oval 14 kursi, dan perangkat video conference — untuk coaching, strategic offsite, dan pelatihan kelompok kecil.',
                'translations' => [
                    'id' => ['name' => 'Executive Boardroom', 'description' => 'Ruang rapat eksekutif dengan jendela setinggi plafon, meja oval 14 kursi, dan perangkat video conference — untuk coaching, strategic offsite, dan pelatihan kelompok kecil.'],
                    'en' => ['name' => 'Executive Boardroom', 'description' => 'An executive boardroom with floor-to-ceiling windows, a 14-seat oval table and video-conferencing gear — for coaching, strategy offsites and small-group trainings.'],
                    'ja' => ['name' => 'エグゼクティブ ボードルーム', 'description' => '天井までの大きな窓、14席のオーバルテーブル、ビデオ会議機器を備えた役員会議室。コーチング、戦略合宿、少人数研修に。'],
                    'th' => ['name' => 'เอ็กเซกคิวทีฟ บอร์ดรูม', 'description' => 'ห้องประชุมผู้บริหารที่มีหน้าต่างกระจกจากพื้นจรดเพดาน โต๊ะวงรี 14 ที่นั่ง และอุปกรณ์ประชุมทางวิดีโอ เหมาะสำหรับการโค้ช การประชุมวางกลยุทธ์นอกสถานที่ และการอบรมกลุ่มเล็ก'],
                    'zh' => ['name' => '高階董事會議室', 'description' => '配有落地窗、14 席橢圓形會議桌與視訊會議設備的高階會議室，適合教練課程、策略會議與小組培訓。'],
                ],
                'room_type' => 'boardroom',
                'size_sqm' => 35,
                'floor_label' => 'Lt. 5',
                'capacity' => 14,
                'seating_layouts' => [
                    ['type' => 'boardroom', 'capacity' => 14],
                    ['type' => 'u_shape', 'capacity' => 12],
                ],
                'catering_included' => true,
                'catering_available' => false,
                'catering_price' => null,
                'base_price' => 3000000,
                'amenities' => ['tv_display', 'video_conference', 'whiteboard', 'wifi', 'pantry', 'natural_light', 'air_conditioning'],
                'total_rooms' => 2,
                'images' => [
                    ['url' => $photo('1431540015161-0bf868a2d407'), 'tags' => ['boardroom'], 'alt' => 'Executive Boardroom dengan jendela besar'],
                    ['url' => $photo('1497366811353-6870744d04b2'), 'tags' => ['boardroom'], 'alt' => 'Meja rapat panjang yang terang'],
                    ['url' => $photo('1517048676732-d65bc937f952'), 'tags' => ['meeting'], 'alt' => 'Diskusi tim di meja rapat'],
                ],
            ],
            [
                'slug' => 'grand-hall',
                'name' => 'Grand Hall',
                'description' => 'Aula 220 m² dengan panggung, lampu, dan sound system penuh — untuk seminar, town hall, dan kick-off perusahaan hingga 120 peserta. Bisa disekat menjadi dua ruang.',
                'translations' => [
                    'id' => ['name' => 'Grand Hall', 'description' => 'Aula 220 m² dengan panggung, lampu, dan sound system penuh — untuk seminar, town hall, dan kick-off perusahaan hingga 120 peserta. Bisa disekat menjadi dua ruang.'],
                    'en' => ['name' => 'Grand Hall', 'description' => 'A 220 m² hall with a stage, lighting and a full sound system — for seminars, town halls and company kick-offs of up to 120 participants. It can be split into two rooms.'],
                    'ja' => ['name' => 'グランド ホール', 'description' => 'ステージ、照明、フル音響を備えた220m²のホール。最大120名のセミナー、タウンホール、社内キックオフに。2室に分割することもできます。'],
                    'th' => ['name' => 'แกรนด์ฮอลล์', 'description' => 'ฮอลล์ขนาด 220 ตร.ม. พร้อมเวที ไฟ และระบบเสียงครบชุด เหมาะสำหรับสัมมนา ทาวน์ฮอลล์ และงานเปิดตัวภายในองค์กรสูงสุด 120 คน และแบ่งเป็นสองห้องได้'],
                    'zh' => ['name' => '大禮堂', 'description' => '220 m² 的大廳，配有舞台、燈光與完整音響系統，適合最多 120 位學員的研討會、全員大會與公司啟動會議，也可分隔成兩間教室。'],
                ],
                'room_type' => 'auditorium',
                'size_sqm' => 220,
                'floor_label' => 'Lt. 1',
                'capacity' => 120,
                'seating_layouts' => [
                    ['type' => 'theatre', 'capacity' => 120],
                    ['type' => 'classroom', 'capacity' => 70],
                    ['type' => 'banquet', 'capacity' => 80],
                    ['type' => 'u_shape', 'capacity' => 40],
                ],
                'catering_included' => false,
                'catering_available' => true,
                'catering_price' => 210000,
                'base_price' => 9500000,
                'amenities' => ['stage', 'lighting', 'sound_system', 'wireless_mic', 'projector', 'screen', 'podium', 'recording', 'partition', 'wifi', 'air_conditioning'],
                'total_rooms' => 1,
                'blocked_every' => 6,
                'images' => [
                    ['url' => $photo('1587825140708-dfaf72ae4b04'), 'tags' => ['theatre', 'stage'], 'alt' => 'Grand Hall dengan penataan theatre'],
                    ['url' => $photo('1519167758481-83f550bb49b3'), 'tags' => ['banquet'], 'alt' => 'Grand Hall dengan meja bundar'],
                    ['url' => $photo('1511578314322-379afb476865'), 'tags' => ['classroom', 'projector'], 'alt' => 'Grand Hall dengan layar ganda'],
                    ['url' => $photo('1560523160-754a9e25c68f'), 'tags' => ['stage', 'sound'], 'alt' => 'Pembicara di panggung Grand Hall'],
                ],
            ],
            [
                'slug' => 'creative-studio',
                'name' => 'Creative Studio',
                'description' => 'Ruang terbuka dengan furnitur yang bisa digeser, dinding ide, dan sudut santai — untuk design thinking, team building, dan sesi yang butuh banyak bergerak.',
                'translations' => [
                    'id' => ['name' => 'Creative Studio', 'description' => 'Ruang terbuka dengan furnitur yang bisa digeser, dinding ide, dan sudut santai — untuk design thinking, team building, dan sesi yang butuh banyak bergerak.'],
                    'en' => ['name' => 'Creative Studio', 'description' => 'An open room with movable furniture, an idea wall and relaxed corners — for design thinking, team building and sessions where people need to move.'],
                    'ja' => ['name' => 'クリエイティブ スタジオ', 'description' => '可動式の家具、アイデアウォール、くつろぎスペースを備えたオープンルーム。デザイン思考、チームビルディング、体を動かすセッションに。'],
                    'th' => ['name' => 'ครีเอทีฟ สตูดิโอ', 'description' => 'ห้องโล่งที่มีเฟอร์นิเจอร์เคลื่อนย้ายได้ ผนังไอเดีย และมุมพักผ่อน เหมาะสำหรับดีไซน์ธิงกิง การสร้างทีม และกิจกรรมที่ผู้เข้าร่วมต้องเคลื่อนไหว'],
                    'zh' => ['name' => '創意工作室', 'description' => '開放式教室，配有可移動的傢俱、想法牆與輕鬆的休憩角落，適合設計思考、團隊建立，以及需要大家動起來的課程。'],
                ],
                'room_type' => 'studio',
                'size_sqm' => 90,
                'floor_label' => 'Lt. 4',
                'capacity' => 40,
                'seating_layouts' => [
                    ['type' => 'cluster', 'capacity' => 32],
                    ['type' => 'theatre', 'capacity' => 40],
                    ['type' => 'u_shape', 'capacity' => 24],
                ],
                'catering_included' => false,
                'catering_available' => true,
                'catering_price' => 185000,
                'base_price' => 4500000,
                'amenities' => ['sticky_wall', 'whiteboard', 'flipchart', 'tv_display', 'breakout_area', 'pantry', 'natural_light', 'wifi', 'partition'],
                'total_rooms' => 2,
                'images' => [
                    ['url' => $photo('1604328698692-f76ea9498e76'), 'tags' => ['breakout'], 'alt' => 'Creative Studio yang terbuka dan terang'],
                    ['url' => $photo('1556761175-5973dc0f32e7'), 'tags' => ['cluster'], 'alt' => 'Sesi tim dengan layar dan sofa'],
                    ['url' => $photo('1558403194-611308249627'), 'tags' => ['breakout'], 'alt' => 'Sudut diskusi santai'],
                    ['url' => $photo('1515187029135-18ee286d815b'), 'tags' => ['team'], 'alt' => 'Tim berdiskusi dalam sesi workshop'],
                ],
            ],
        ];
    }

    private function seedInventory(Room $room, int $totalRooms, ?int $blockedEvery): void
    {
        $start = now()->startOfDay();

        for ($i = 0; $i < self::INVENTORY_DAYS; $i++) {
            $date = $start->copy()->addDays($i);

            // Companies book trainings on weekdays, so weekend days are the cheaper ones.
            $price = $date->isWeekend()
                ? (float) $room->base_price * 0.85
                : (float) $room->base_price;

            // Deterministic pseudo-occupancy so the demo shows realistic
            // partial availability instead of every date being wide open.
            // A room with a single hall is simply taken on some days.
            $booked = $blockedEvery !== null && ($i + $room->id) % $blockedEvery === 0
                ? $totalRooms
                : min(($i * 5 + $room->id * 3) % ($totalRooms + 1), $totalRooms - 1);

            // Match on the same value the date cast stores, so re-seeding
            // updates the existing day instead of colliding with it.
            RoomInventory::updateOrCreate(
                ['room_id' => $room->id, 'event_date' => $date],
                [
                    'total_rooms' => $totalRooms,
                    'booked_rooms' => $booked,
                    'price' => round($price, -3),
                ]
            );
        }
    }

    private function seedKnowledgeBase(Venue $venue): void
    {
        $photo = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=800&q=80";

        $items = [
            [
                'category' => VenueKnowledgeItem::CATEGORY_GENERAL,
                'title' => 'Tentang FTS Training Venue AI',
                'body' => 'FTS Training Venue AI adalah venue pelatihan di Kuningan, Jakarta Selatan, dengan 14 ruangan dalam 5 tipe: ruang kelas, lab workshop, ruang rapat, aula 120 kursi, dan studio kreatif. Setiap ruangan sudah dilengkapi proyektor atau layar, Wi-Fi fiber, dan didampingi teknisi, sehingga trainer cukup datang membawa materi.',
                'translations' => [
                    'en' => ['title' => 'About FTS Training Venue AI', 'body' => 'FTS Training Venue AI is a training venue in Kuningan, South Jakarta, with 14 rooms in 5 types: classrooms, a workshop lab, a boardroom, a 120-seat hall and a creative studio. Every room comes with a projector or screen and fibre Wi-Fi, and a technician is on hand, so trainers only need to bring their materials.'],
                    'ja' => ['title' => 'FTS Training Venue AI について', 'body' => 'FTS Training Venue AI は南ジャカルタ・クニンガンにある研修会場で、教室、ワークショップラボ、会議室、120席のホール、クリエイティブスタジオの5タイプ・計14室をご用意しています。全室にプロジェクターまたはスクリーン、光Wi-Fiが付き、技術スタッフが常駐しているので、講師は資料をお持ちいただくだけです。'],
                    'th' => ['title' => 'เกี่ยวกับ FTS Training Venue AI', 'body' => 'FTS Training Venue AI เป็นสถานที่ฝึกอบรมในกูนิงัน จาการ์ตาใต้ มี 14 ห้องใน 5 ประเภท ได้แก่ ห้องเรียน ห้องปฏิบัติการเวิร์กช็อป ห้องประชุมผู้บริหาร ฮอลล์ 120 ที่นั่ง และสตูดิโอสร้างสรรค์ ทุกห้องมีโปรเจกเตอร์หรือจอภาพและ Wi-Fi ไฟเบอร์ และมีช่างเทคนิคคอยดูแล วิทยากรจึงเพียงนำเอกสารมาเท่านั้น'],
                    'zh' => ['title' => '關於 FTS Training Venue AI', 'body' => 'FTS Training Venue AI 是位於南雅加達古寧安（Kuningan）的培訓場地，共有 5 種類型、14 間教室：教室、工作坊實驗室、董事會議室、120 席大禮堂與創意工作室。每間教室都配有投影機或螢幕與光纖 Wi-Fi，並有技術人員在場支援，講師只需帶上教材即可。'],
                ],
                'tags' => ['overview', 'introduction', 'training venue'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Jam sesi, set-up, dan pengembalian ruangan',
                'body' => 'Satu hari sewa berlangsung pukul 08:00–17:00. Set-up ruangan dan cek teknis dilakukan 30 menit sebelum pukul 08:00 tanpa biaya tambahan. Pemakaian di luar jam sesi (lembur) dikenakan Rp350.000 per jam per ruangan dan harus diajukan minimal sehari sebelumnya.',
                'translations' => [
                    'en' => ['title' => 'Session hours, set-up and hand-back', 'body' => 'A rental day runs from 8:00 AM to 5:00 PM. Room set-up and the technical check happen 30 minutes before 8:00 AM at no extra charge. Using a room outside session hours (overtime) costs IDR 350,000 per hour per room and must be requested at least a day ahead.'],
                    'ja' => ['title' => '研修時間・設営・原状回復', 'body' => '1日の利用は8:00〜17:00です。ルームの設営と技術チェックは8:00の30分前から無料で行えます。時間外利用（延長）は1室1時間あたり35万ルピアで、前日までにお申し込みください。'],
                    'th' => ['title' => 'เวลาฝึกอบรม การจัดห้อง และการคืนสภาพห้อง', 'body' => 'การเช่าหนึ่งวันเริ่มตั้งแต่ 8:00 ถึง 17:00 น. การจัดห้องและการตรวจระบบเทคนิคทำได้ก่อน 8:00 น. 30 นาทีโดยไม่คิดค่าใช้จ่ายเพิ่ม การใช้ห้องนอกเวลาฝึกอบรม (ล่วงเวลา) คิดชั่วโมงละ 350,000 รูเปียห์ต่อห้อง และต้องแจ้งล่วงหน้าอย่างน้อยหนึ่งวัน'],
                    'zh' => ['title' => '培訓時間、場地佈置與歸還', 'body' => '一天的租用時間為上午 8:00 至下午 5:00。教室佈置與技術檢查可在上午 8:00 前 30 分鐘免費進行。培訓時間以外使用教室（加時）每間每小時 350,000 印尼盾，須至少提前一天申請。'],
                ],
                'tags' => ['session hours', 'jam sesi', 'set-up', 'overtime', 'lembur', 'check-in'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Tarif program multi-hari dan intensif',
                'body' => 'Program 3 hari berturut-turut atau lebih otomatis mendapat diskon 10%, dan program 5 hari atau lebih (bootcamp) mendapat diskon 20% dari tarif harian. Untuk program di atas 30 hari atau kontrak tahunan perusahaan, tim sales akan membuatkan penawaran khusus.',
                'translations' => [
                    'en' => ['title' => 'Multi-day and intensive programme rates', 'body' => 'Programmes of 3 or more consecutive days automatically get 10% off the day rate, and programmes of 5 days or more (bootcamps) get 20% off. For programmes beyond 30 days or annual corporate contracts, our sales team prepares a tailored quote.'],
                    'ja' => ['title' => '複数日・集中プログラムの料金', 'body' => '連続3日以上のプログラムは1日料金から自動的に10%、5日以上（ブートキャンプ）は20%割引となります。30日を超えるプログラムや法人の年間契約は、営業チームが個別にお見積もりいたします。'],
                    'th' => ['title' => 'อัตราสำหรับโปรแกรมหลายวันและโปรแกรมเข้มข้น', 'body' => 'โปรแกรมต่อเนื่อง 3 วันขึ้นไปได้ส่วนลด 10% จากอัตรารายวันโดยอัตโนมัติ และโปรแกรมตั้งแต่ 5 วันขึ้นไป (บูทแคมป์) ได้ส่วนลด 20% สำหรับโปรแกรมที่เกิน 30 วันหรือสัญญาองค์กรรายปี ทีมขายจะจัดทำใบเสนอราคาให้โดยเฉพาะ'],
                    'zh' => ['title' => '多日與密集課程費用', 'body' => '連續 3 天以上的課程自動享有日租費 10% 折扣，5 天以上（訓練營）享 20% 折扣。超過 30 天的課程或企業年度合約，將由業務團隊另行報價。'],
                ],
                'tags' => ['multi-day', 'discount', 'diskon', 'bootcamp', 'corporate contract', 'program'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Kebijakan pembatalan dan perubahan jadwal',
                'body' => 'Pembatalan gratis hingga 7 hari sebelum hari pertama. Pembatalan 3–6 hari sebelumnya dikenakan biaya 50% dari sewa hari pertama, dan kurang dari 3 hari dikenakan 100% sewa hari pertama. Perubahan tanggal satu kali gratis bila diajukan minimal 7 hari sebelum hari pertama dan ruangan tersedia.',
                'translations' => [
                    'en' => ['title' => 'Cancellation and rescheduling', 'body' => 'Cancellation is free up to 7 days before the first day. Cancelling 3–6 days before costs 50% of the first day\'s rental, and less than 3 days before costs 100% of it. One date change is free when requested at least 7 days before the first day and the room is available.'],
                    'ja' => ['title' => 'キャンセル・日程変更', 'body' => '初日の7日前まではキャンセル無料です。3〜6日前は初日利用料の50%、3日前を過ぎると100%を頂戴します。日程変更は、初日の7日前までにご依頼いただき、ルームに空きがある場合に1回まで無料です。'],
                    'th' => ['title' => 'การยกเลิกและการเปลี่ยนวัน', 'body' => 'ยกเลิกได้ฟรีถึง 7 วันก่อนวันแรก หากยกเลิก 3–6 วันก่อน คิด 50% ของค่าเช่าวันแรก และน้อยกว่า 3 วันคิด 100% เปลี่ยนวันได้ฟรีหนึ่งครั้ง หากแจ้งล่วงหน้าอย่างน้อย 7 วันก่อนวันแรกและห้องยังว่าง'],
                    'zh' => ['title' => '取消與改期', 'body' => '第一天前 7 天以內取消免費。第一天前 3–6 天取消，收取第一天租金的 50%；不足 3 天則收取 100%。若在第一天前至少 7 天提出且教室仍有空檔，可免費更改日期一次。'],
                ],
                'tags' => ['cancellation', 'pembatalan', 'reschedule', 'refund'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Aturan venue',
                'body' => 'Dilarang merokok di dalam gedung; area merokok ada di lantai dasar. Makanan dan minuman dari luar boleh dibawa untuk coffee break, namun katering di ruangan kelas dan lab hanya boleh berupa makanan ringan tanpa kuah. Peserta dan trainer wajib mengisi daftar hadir di meja registrasi untuk akses lift. Dilarang menempel di dinding dan kaca selain pada dinding ide Creative Studio.',
                'translations' => [
                    'en' => ['title' => 'House rules', 'body' => 'No smoking inside the building; a smoking area is on the ground floor. Outside food and drinks may be brought in for coffee breaks, but catering in the classrooms and the lab is limited to dry snacks. Participants and trainers sign in at the registration desk to use the lifts. Nothing may be stuck on walls or glass except on the Creative Studio idea wall.'],
                    'ja' => ['title' => '会場ルール', 'body' => '館内は禁煙で、喫煙所は1階にあります。コーヒーブレイク用の飲食物の持ち込みは可能ですが、教室とラボでは汁気のない軽食のみとなります。参加者と講師は、エレベーター利用のため受付で署名してください。クリエイティブスタジオのアイデアウォール以外の壁・ガラスへの貼り付けはできません。'],
                    'th' => ['title' => 'กฎของสถานที่', 'body' => 'ห้ามสูบบุหรี่ภายในอาคาร มีพื้นที่สูบบุหรี่ที่ชั้นล่าง นำอาหารและเครื่องดื่มจากภายนอกเข้ามาสำหรับช่วงพักกาแฟได้ แต่ในห้องเรียนและห้องปฏิบัติการอนุญาตเฉพาะขนมแห้ง ผู้เข้าร่วมและวิทยากรต้องลงชื่อที่เคาน์เตอร์ลงทะเบียนเพื่อใช้ลิฟต์ ห้ามติดสิ่งใดบนผนังหรือกระจก ยกเว้นผนังไอเดียของครีเอทีฟ สตูดิโอ'],
                    'zh' => ['title' => '場地規定', 'body' => '館內禁止吸菸，吸菸區位於一樓。茶歇可自行攜帶外食與飲品，但教室與實驗室僅限乾點心。學員與講師須在報到櫃檯登記才能搭乘電梯。除創意工作室的想法牆外，不得在牆面或玻璃上張貼任何物品。'],
                ],
                'tags' => ['house rules', 'aturan', 'smoking', 'food', 'registration'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FACILITIES,
                'title' => 'Proyektor, layar, dan perangkat presentasi',
                'image_url' => $photo('1505373877841-8d25f7d46678'),
                'body' => 'Setiap ruangan dilengkapi proyektor HD atau layar besar dengan kabel HDMI, USB-C, dan adaptor nirkabel. Clicker presentasi dan kabel konverter tersedia di meja teknisi. Proyektor tambahan atau layar kedua bisa diminta dengan biaya Rp400.000 per hari.',
                'translations' => [
                    'en' => ['title' => 'Projectors, screens and presentation gear', 'body' => 'Every room has an HD projector or a large display with HDMI, USB-C and wireless casting. Presentation clickers and converter cables are available at the technician desk. An extra projector or a second screen can be requested for IDR 400,000 per day.'],
                    'ja' => ['title' => 'プロジェクター・スクリーン・プレゼン機器', 'body' => '全室にHDプロジェクターまたは大型ディスプレイがあり、HDMI、USB-C、ワイヤレス投影に対応しています。プレゼン用クリッカーと変換ケーブルは技術スタッフのデスクでお貸しします。追加のプロジェクターや2台目のスクリーンは1日40万ルピアで承ります。'],
                    'th' => ['title' => 'โปรเจกเตอร์ จอภาพ และอุปกรณ์นำเสนอ', 'body' => 'ทุกห้องมีโปรเจกเตอร์ HD หรือจอแสดงผลขนาดใหญ่ รองรับ HDMI, USB-C และการแคสต์ไร้สาย รีโมตนำเสนอและสายแปลงสัญญาณมีให้ยืมที่เคาน์เตอร์ช่างเทคนิค ขอโปรเจกเตอร์เพิ่มหรือจอที่สองได้ในราคา 400,000 รูเปียห์ต่อวัน'],
                    'zh' => ['title' => '投影機、螢幕與簡報設備', 'body' => '每間教室都有 HD 投影機或大型顯示器，支援 HDMI、USB-C 與無線投影。簡報遙控器與轉接線可向技術人員櫃檯借用。需要加裝投影機或第二面螢幕，每天 400,000 印尼盾。'],
                ],
                'tags' => ['projector', 'proyektor', 'screen', 'layar', 'hdmi', 'clicker'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FACILITIES,
                'title' => 'Sound system dan mikrofon',
                'image_url' => $photo('1516280440614-37939bbacd81'),
                'body' => 'Grand Hall memiliki sound system penuh dengan empat mikrofon nirkabel, mixer, dan lampu panggung yang dioperasikan teknisi. Ruangan lain memakai speaker aktif dan satu mikrofon nirkabel. Rekaman audio sesi tersedia dengan biaya Rp500.000 per hari.',
                'translations' => [
                    'en' => ['title' => 'Sound system and microphones', 'body' => 'The Grand Hall has a full sound system with four wireless microphones, a mixer and stage lighting run by a technician. The other rooms use active speakers and one wireless microphone. Audio recording of a session is available for IDR 500,000 per day.'],
                    'ja' => ['title' => '音響設備とマイク', 'body' => 'グランドホールには、ワイヤレスマイク4本、ミキサー、ステージ照明を備えたフル音響があり、技術スタッフが操作します。その他のルームはアクティブスピーカーとワイヤレスマイク1本です。セッションの音声録音は1日50万ルピアで承ります。'],
                    'th' => ['title' => 'ระบบเสียงและไมโครโฟน', 'body' => 'แกรนด์ฮอลล์มีระบบเสียงครบชุด พร้อมไมโครโฟนไร้สาย 4 ตัว มิกเซอร์ และไฟเวที ควบคุมโดยช่างเทคนิค ห้องอื่นใช้ลำโพงแบบมีแอมป์ในตัวและไมโครโฟนไร้สายหนึ่งตัว บริการบันทึกเสียงการอบรมมีในราคา 500,000 รูเปียห์ต่อวัน'],
                    'zh' => ['title' => '音響系統與麥克風', 'body' => '大禮堂配有完整音響系統，包含 4 支無線麥克風、混音器與舞台燈光，由技術人員操作。其他教室使用主動式喇叭與一支無線麥克風。課程錄音服務每天 500,000 印尼盾。'],
                ],
                'tags' => ['sound', 'audio', 'microphone', 'mikrofon', 'speaker', 'recording'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FACILITIES,
                'title' => 'Wi-Fi fiber dan jaringan',
                'image_url' => $photo('1519389950473-47ba0277781c'),
                'body' => 'Wi-Fi fiber 1 Gbps tersedia di seluruh gedung dan mampu melayani 120 perangkat sekaligus di Grand Hall. Workshop Lab memiliki LAN kabel dan stopkontak di setiap meja. Jaringan khusus dengan IP tetap untuk demo atau ujian online bisa diatur dengan pemberitahuan 3 hari sebelumnya.',
                'translations' => [
                    'en' => ['title' => 'Fibre Wi-Fi and network', 'body' => '1 Gbps fibre Wi-Fi covers the whole building and handles 120 devices at once in the Grand Hall. The Workshop Lab has wired LAN and a power outlet at every desk. A dedicated network with a fixed IP for demos or online exams can be arranged with 3 days\' notice.'],
                    'ja' => ['title' => '光Wi-Fiとネットワーク', 'body' => '1Gbpsの光Wi-Fiが館内全域で使え、グランドホールでは120台の同時接続に対応します。ワークショップラボは全席に有線LANと電源があります。デモやオンライン試験用の固定IP付き専用ネットワークは、3日前までのご連絡で設定できます。'],
                    'th' => ['title' => 'Wi-Fi ไฟเบอร์และเครือข่าย', 'body' => 'Wi-Fi ไฟเบอร์ 1 Gbps ครอบคลุมทั้งอาคาร และรองรับ 120 อุปกรณ์พร้อมกันในแกรนด์ฮอลล์ เวิร์กช็อป แล็บมี LAN แบบสายและปลั๊กไฟทุกโต๊ะ เครือข่ายเฉพาะที่มี IP คงที่สำหรับการสาธิตหรือการสอบออนไลน์จัดให้ได้ หากแจ้งล่วงหน้า 3 วัน'],
                    'zh' => ['title' => '光纖 Wi-Fi 與網路', 'body' => '1 Gbps 光纖 Wi-Fi 涵蓋整棟建築，大禮堂可同時支援 120 台裝置。工作坊實驗室每張桌子都有有線網路與電源插座。如需固定 IP 的專用網路進行展示或線上考試，請提前 3 天告知，即可安排。'],
                ],
                'tags' => ['wifi', 'internet', 'lan', 'bandwidth', 'network'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FACILITIES,
                'title' => 'Whiteboard, flipchart, dan alat tulis',
                'image_url' => $photo('1557804506-669a67965ba0'),
                'body' => 'Papan tulis, flipchart, spidol, dan kertas tempel sudah disediakan di setiap ruangan tanpa biaya. Set alat tulis peserta (buku catatan dan pulpen) bisa dipesan Rp25.000 per peserta.',
                'translations' => [
                    'en' => ['title' => 'Whiteboards, flipcharts and stationery', 'body' => 'Whiteboards, flipcharts, markers and sticky notes come with every room at no charge. Participant stationery sets (notebook and pen) can be ordered for IDR 25,000 per participant.'],
                    'ja' => ['title' => 'ホワイトボード・フリップチャート・文具', 'body' => 'ホワイトボード、フリップチャート、マーカー、付箋は全室に無料でご用意しています。参加者用の文具セット（ノートとペン）は1名2.5万ルピアで承ります。'],
                    'th' => ['title' => 'ไวต์บอร์ด ฟลิปชาร์ต และเครื่องเขียน', 'body' => 'ไวต์บอร์ด ฟลิปชาร์ต ปากกามาร์กเกอร์ และกระดาษโน้ตมีให้ทุกห้องโดยไม่คิดค่าใช้จ่าย ชุดเครื่องเขียนสำหรับผู้เข้าร่วม (สมุดและปากกา) สั่งได้ในราคา 25,000 รูเปียห์ต่อคน'],
                    'zh' => ['title' => '白板、活動掛圖與文具', 'body' => '每間教室皆免費提供白板、活動掛圖、麥克筆與便利貼。學員文具組（筆記本與筆）可加購，每位學員 25,000 印尼盾。'],
                ],
                'tags' => ['whiteboard', 'flipchart', 'stationery', 'atk', 'training kit'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FACILITIES,
                'title' => 'Teknisi dan tim acara di lokasi',
                'image_url' => $photo('1478737270239-2f02b77fc618'),
                'body' => 'Satu teknisi AV standby sepanjang jam sesi untuk membantu set-up, proyektor, dan mikrofon. Meja registrasi dan petugas acara tersedia untuk program di atas 40 peserta tanpa biaya tambahan; untuk program lebih kecil, petugas bisa dipesan Rp600.000 per hari.',
                'translations' => [
                    'en' => ['title' => 'On-site technician and event crew', 'body' => 'One AV technician is on standby throughout session hours for set-up, projectors and microphones. A registration desk and event crew are included for programmes above 40 participants; for smaller ones a crew member can be added for IDR 600,000 per day.'],
                    'ja' => ['title' => '常駐の技術スタッフとイベントクルー', 'body' => 'AV技術スタッフ1名が研修時間中ずっと待機し、設営、プロジェクター、マイクをサポートします。40名を超えるプログラムでは、受付デスクとイベントクルーが追加料金なしで付きます。それ以下の規模では、クルーを1日60万ルピアで追加できます。'],
                    'th' => ['title' => 'ช่างเทคนิคประจำสถานที่และทีมงานอีเวนต์', 'body' => 'ช่างเทคนิค AV หนึ่งคนประจำอยู่ตลอดเวลาฝึกอบรม คอยช่วยจัดห้อง โปรเจกเตอร์ และไมโครโฟน โปรแกรมที่มีผู้เข้าร่วมเกิน 40 คนจะมีเคาน์เตอร์ลงทะเบียนและทีมงานอีเวนต์โดยไม่คิดค่าใช้จ่ายเพิ่ม สำหรับโปรแกรมที่เล็กกว่านั้น เพิ่มทีมงานหนึ่งคนได้ในราคา 600,000 รูเปียห์ต่อวัน'],
                    'zh' => ['title' => '駐場技術人員與活動工作團隊', 'body' => '一位影音技術人員在培訓時間全程待命，協助佈置、投影機與麥克風。超過 40 位學員的課程另附報到櫃檯與活動工作團隊，不另收費；較小規模的課程可加派一名工作人員，每天 600,000 印尼盾。'],
                ],
                'tags' => ['technician', 'teknisi', 'support', 'event crew', 'registration', 'on-site'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_CATERING,
                'title' => 'Katering: makan siang dan coffee break',
                'image_url' => $photo('1555244162-803834f70033'),
                'body' => 'Paket katering Rp185.000 per peserta per hari (Rp210.000 untuk Grand Hall) sudah mencakup makan siang prasmanan, dua kali coffee break, dan air mineral. Menu halal dan vegetarian tersedia bila diminta 3 hari sebelumnya. Boardroom sudah termasuk coffee break dan makan siang di tarif sewanya.',
                'translations' => [
                    'en' => ['title' => 'Catering: lunch and coffee breaks', 'body' => 'The catering package costs IDR 185,000 per participant per day (IDR 210,000 for the Grand Hall) and covers a buffet lunch, two coffee breaks and mineral water. Halal and vegetarian menus are available when requested 3 days ahead. The Boardroom already includes coffee breaks and lunch in its rate.'],
                    'ja' => ['title' => 'ケータリング：昼食とコーヒーブレイク', 'body' => 'ケータリングパッケージは1名1日18.5万ルピア（グランドホールは21万ルピア）で、ビュッフェ昼食、コーヒーブレイク2回、ミネラルウォーターが含まれます。ハラール・ベジタリアン対応は3日前までのご依頼で承ります。ボードルームは利用料にコーヒーブレイクと昼食が含まれています。'],
                    'th' => ['title' => 'อาหารและเครื่องดื่ม: มื้อกลางวันและช่วงพักกาแฟ', 'body' => 'แพ็กเกจอาหารและเครื่องดื่มราคา 185,000 รูเปียห์ต่อคนต่อวัน (210,000 รูเปียห์สำหรับแกรนด์ฮอลล์) ประกอบด้วยบุฟเฟต์มื้อกลางวัน ช่วงพักกาแฟสองครั้ง และน้ำแร่ มีเมนูฮาลาลและมังสวิรัติ หากแจ้งล่วงหน้า 3 วัน บอร์ดรูมรวมช่วงพักกาแฟและมื้อกลางวันไว้ในอัตราค่าเช่าแล้ว'],
                    'zh' => ['title' => '餐飲：午餐與茶歇', 'body' => '餐飲方案每位學員每天 185,000 印尼盾（大禮堂為 210,000 印尼盾），包含自助午餐、兩次茶歇與礦泉水。若提前 3 天提出，可提供清真與素食菜單。董事會議室的租金已包含茶歇與午餐。'],
                ],
                'tags' => ['catering', 'katering', 'lunch', 'coffee break', 'halal', 'makan siang'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_CATERING,
                'title' => 'Penginapan untuk peserta dari luar kota',
                'image_url' => $photo('1551882547-ff40c63fe5fa'),
                'body' => 'Kami bekerja sama dengan hotel bintang 4 yang berjarak 4 menit berkendara dengan tarif korporat mulai Rp850.000 per kamar per malam termasuk sarapan, untuk minimal 10 kamar-malam. Antar-jemput hotel ke venue tersedia pada pukul 07:15 dan 17:30.',
                'translations' => [
                    'en' => ['title' => 'Accommodation for out-of-town participants', 'body' => 'We partner with a 4-star hotel 4 minutes\' drive away, with corporate rates from IDR 850,000 per room per night including breakfast, for a minimum of 10 room-nights. A hotel-to-venue shuttle runs at 7:15 AM and 5:30 PM.'],
                    'ja' => ['title' => '遠方からの参加者の宿泊', 'body' => '車で4分の4つ星ホテルと提携しており、朝食付きで1室1泊85万ルピアからの法人料金をご利用いただけます（10室泊以上）。ホテルと会場を結ぶシャトルが7:15と17:30に運行します。'],
                    'th' => ['title' => 'ที่พักสำหรับผู้เข้าร่วมที่มาจากต่างเมือง', 'body' => 'เราร่วมมือกับโรงแรม 4 ดาวที่อยู่ห่างออกไป 4 นาทีโดยรถยนต์ มีอัตราสำหรับองค์กรเริ่มต้น 850,000 รูเปียห์ต่อห้องต่อคืน รวมอาหารเช้า ขั้นต่ำ 10 ห้อง-คืน มีรถรับส่งระหว่างโรงแรมกับสถานที่เวลา 7:15 น. และ 17:30 น.'],
                    'zh' => ['title' => '外地學員住宿', 'body' => '我們與車程 4 分鐘的四星級飯店合作，企業優惠價每間每晚 850,000 印尼盾起，含早餐，最低 10 間夜。飯店與場地之間有接駁車，發車時間為上午 7:15 與下午 5:30。'],
                ],
                'tags' => ['hotel', 'accommodation', 'penginapan', 'menginap', 'shuttle'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_TRANSPORT,
                'title' => 'TransJakarta, MRT, dan parkir',
                'image_url' => $photo('1590674899484-d5640e854abe'),
                'body' => 'Halte TransJakarta Kuningan berjarak 6 menit jalan kaki, dan stasiun MRT Setiabudi Astra sekitar 10 menit berkendara. Parkir basement menampung 80 mobil dan 6 bus; 10 slot gratis untuk setiap hari sewa, slot tambahan Rp25.000 per mobil per hari. Bus peserta bisa menurunkan penumpang di drop-off depan.',
                'translations' => [
                    'en' => ['title' => 'TransJakarta, MRT and parking', 'body' => 'Kuningan TransJakarta stop is a 6-minute walk, and Setiabudi Astra MRT station is about 10 minutes by car. The basement car park holds 80 cars and 6 buses; 10 spaces are free for every rental day and extra spaces are IDR 25,000 per car per day. Participant buses can drop off at the front entrance.'],
                    'ja' => ['title' => 'TransJakarta・MRT・駐車場', 'body' => 'TransJakartaクニンガン停留所まで徒歩6分、MRTセティアブディ・アストラ駅まで車で約10分です。地下駐車場は乗用車80台・バス6台を収容し、利用日ごとに10台分が無料、追加は1台1日2.5万ルピアです。参加者のバスは正面の車寄せで降車できます。'],
                    'th' => ['title' => 'TransJakarta, MRT และที่จอดรถ', 'body' => 'ป้าย TransJakarta กูนิงันอยู่ห่างไป 6 นาทีเมื่อเดิน และสถานี MRT เซติอาบูดี อัสตรา อยู่ห่างไปราว 10 นาทีโดยรถยนต์ ที่จอดรถชั้นใต้ดินจุรถยนต์ได้ 80 คันและรถบัส 6 คัน จอดฟรี 10 ช่องในทุกวันที่เช่า ช่องที่เพิ่มคิดคันละ 25,000 รูเปียห์ต่อวัน รถบัสของผู้เข้าร่วมจอดส่งคนได้ที่ทางเข้าด้านหน้า'],
                    'zh' => ['title' => 'TransJakarta、捷運與停車', 'body' => '古寧安 TransJakarta 公車站步行 6 分鐘，Setiabudi Astra 捷運站車程約 10 分鐘。地下停車場可停 80 輛汽車與 6 輛巴士；每個租用日提供 10 個免費車位，額外車位每輛每天 25,000 印尼盾。學員的巴士可在正門前下客。'],
                ],
                'tags' => ['transjakarta', 'mrt', 'parking', 'parkir', 'bus', 'transit'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_TRANSPORT,
                'title' => 'Dari bandara ke venue',
                'image_url' => $photo('1436491865332-7a61a109cc05'),
                'body' => 'Dari Bandara Soekarno-Hatta ke venue sekitar 45–75 menit tergantung lalu lintas. Antar-jemput bandara untuk rombongan bisa dipesan dengan biaya Rp450.000 per mobil sekali jalan atau Rp1.800.000 per bus; pesan minimal 3 hari sebelumnya dengan jadwal penerbangan.',
                'translations' => [
                    'en' => ['title' => 'From the airport to the venue', 'body' => 'From Soekarno-Hatta Airport to the venue it is about 45–75 minutes depending on traffic. Group airport transfers can be booked for IDR 450,000 per car one way or IDR 1,800,000 per bus; please book at least 3 days ahead with the flight schedule.'],
                    'ja' => ['title' => '空港から会場へ', 'body' => 'スカルノ・ハッタ空港から会場までは交通状況により約45〜75分です。団体の空港送迎は、乗用車片道45万ルピア、バス180万ルピアで承ります。3日前までにフライトスケジュールとあわせてご予約ください。'],
                    'th' => ['title' => 'จากสนามบินถึงสถานที่', 'body' => 'จากสนามบินซูการ์โน-ฮัตตาถึงสถานที่ใช้เวลาประมาณ 45–75 นาทีขึ้นอยู่กับการจราจร จองรถรับส่งสนามบินสำหรับกลุ่มได้ในราคา 450,000 รูเปียห์ต่อคันเที่ยวเดียว หรือ 1,800,000 รูเปียห์ต่อรถบัส โปรดจองล่วงหน้าอย่างน้อย 3 วันพร้อมตารางเที่ยวบิน'],
                    'zh' => ['title' => '從機場到場地', 'body' => '從蘇卡諾-哈達（Soekarno-Hatta）機場到場地，視交通狀況約需 45–75 分鐘。團體機場接送可預約，汽車單程每輛 450,000 印尼盾，巴士每輛 1,800,000 印尼盾；請提供班機時刻，並至少提前 3 天預約。'],
                ],
                'tags' => ['airport transfer', 'soekarno-hatta', 'bandara', 'shuttle'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FAQ,
                'title' => 'Bisakah penataan kursi diubah di tengah program?',
                'body' => 'Bisa. Tim kami mengubah penataan kursi (misalnya dari classroom ke cluster) saat coffee break atau makan siang tanpa biaya, asalkan layout yang diminta termasuk dalam pilihan ruangan tersebut. Perubahan besar di tengah sesi dikenakan biaya Rp500.000 per perubahan.',
                'translations' => [
                    'en' => ['title' => 'Can the seating layout change during the programme?', 'body' => 'Yes. Our crew switches the seating (for example from classroom to cluster) during a coffee break or lunch at no charge, as long as the requested layout is one the room offers. A major change in the middle of a session costs IDR 500,000 per change.'],
                    'ja' => ['title' => 'プログラム中にレイアウトを変更できますか？', 'body' => 'はい。ルームが対応しているレイアウトであれば、コーヒーブレイクや昼食の間にスタッフが無料で切り替えます（例：スクールからアイランドへ）。セッション中の大幅な変更は1回50万ルピアです。'],
                    'th' => ['title' => 'เปลี่ยนรูปแบบการจัดที่นั่งระหว่างโปรแกรมได้หรือไม่', 'body' => 'ได้ค่ะ ทีมงานของเราเปลี่ยนการจัดที่นั่ง (เช่น จากแบบห้องเรียนเป็นแบบกลุ่ม) ในช่วงพักกาแฟหรือมื้อกลางวันโดยไม่คิดค่าใช้จ่าย ตราบใดที่รูปแบบที่ขอเป็นรูปแบบที่ห้องนั้นรองรับ การเปลี่ยนครั้งใหญ่ระหว่างเซสชันคิดครั้งละ 500,000 รูเปียห์'],
                    'zh' => ['title' => '課程進行中可以更換座位配置嗎？', 'body' => '可以。只要是教室提供的座位配置，我們的工作團隊會在茶歇或午餐時間免費為您更換（例如從教室式改為分組島型）。在課程進行中途大幅更換，每次收費 500,000 印尼盾。'],
                ],
                'tags' => ['layout', 'seating', 'penataan', 'faq'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FAQ,
                'title' => 'Apakah ada deposit dan bagaimana pembayarannya?',
                'body' => 'Booking dikonfirmasi setelah uang muka 30% dibayar maksimal 3 hari setelah konfirmasi tim kami. Pelunasan dilakukan paling lambat 3 hari sebelum hari pertama. Deposit kerusakan Rp2.000.000 per program dikembalikan dalam 7 hari kerja setelah hari terakhir bila tidak ada kerusakan. Pembayaran lewat transfer bank dengan faktur untuk perusahaan.',
                'translations' => [
                    'en' => ['title' => 'Is there a deposit, and how do I pay?', 'body' => 'A booking is confirmed once a 30% down payment is made within 3 days of our team\'s confirmation. The balance is due at least 3 days before the first day. A damage deposit of IDR 2,000,000 per programme is refunded within 7 working days after the last day if nothing is damaged. Payment is by bank transfer, with an invoice for companies.'],
                    'ja' => ['title' => 'デポジットと支払い方法は？', 'body' => 'スタッフの確認から3日以内に30%の手付金をお支払いいただくと、予約が確定します。残金は初日の3日前までにお支払いください。損傷デポジットはプログラムごとに200万ルピアで、破損がなければ最終日から7営業日以内に返金します。お支払いは銀行振込で、法人には請求書を発行します。'],
                    'th' => ['title' => 'มีเงินมัดจำหรือไม่ และชำระเงินอย่างไร', 'body' => 'การจองจะได้รับการยืนยันเมื่อชำระเงินมัดจำ 30% ภายใน 3 วันหลังทีมงานของเรายืนยัน ส่วนที่เหลือต้องชำระอย่างน้อย 3 วันก่อนวันแรก เงินประกันความเสียหาย 2,000,000 รูเปียห์ต่อโปรแกรม จะคืนภายใน 7 วันทำการหลังวันสุดท้าย หากไม่มีความเสียหาย ชำระเงินโดยโอนผ่านธนาคาร และออกใบแจ้งหนี้ให้แก่บริษัท'],
                    'zh' => ['title' => '需要訂金嗎？如何付款？', 'body' => '在我們的團隊確認後 3 天內支付 30% 訂金，預約即告確認。尾款須在第一天前至少 3 天付清。每項課程另收 2,000,000 印尼盾的損壞押金，若無損壞，將於最後一天後 7 個工作天內退還。付款方式為銀行轉帳，公司可開立請款單。'],
                ],
                'tags' => ['deposit', 'payment', 'pembayaran', 'dp', 'invoice', 'faq'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FAQ,
                'title' => 'Bisakah kami memakai katering dari luar?',
                'body' => 'Bisa untuk coffee break, dengan biaya layanan Rp15.000 per peserta per hari dan makanan harus tiba sebelum pukul 11:30. Untuk makan siang, kami mewajibkan katering venue agar kebersihan dan keamanan pangan terjaga, kecuali untuk program di atas 80 peserta yang bisa dibicarakan dengan tim sales.',
                'translations' => [
                    'en' => ['title' => 'Can we bring an outside caterer?', 'body' => 'For coffee breaks, yes, with a service fee of IDR 15,000 per participant per day, and the food must arrive before 11:30 AM. For lunch we require the venue\'s own catering to keep hygiene and food safety under control, except for programmes above 80 participants, which can be discussed with our sales team.'],
                    'ja' => ['title' => '外部のケータリングは利用できますか？', 'body' => 'コーヒーブレイクは可能で、1名1日1.5万ルピアのサービス料がかかり、11:30までに搬入が必要です。昼食は衛生管理のため会場のケータリングをご利用いただきます。80名を超えるプログラムは営業チームにご相談ください。'],
                    'th' => ['title' => 'นำผู้จัดเลี้ยงจากภายนอกมาได้หรือไม่', 'body' => 'สำหรับช่วงพักกาแฟได้ โดยมีค่าบริการ 15,000 รูเปียห์ต่อคนต่อวัน และอาหารต้องมาถึงก่อน 11:30 น. สำหรับมื้อกลางวัน เราขอให้ใช้บริการอาหารของสถานที่เพื่อควบคุมสุขอนามัยและความปลอดภัยของอาหาร ยกเว้นโปรแกรมที่มีผู้เข้าร่วมเกิน 80 คน ซึ่งสามารถหารือกับทีมขายของเราได้'],
                    'zh' => ['title' => '可以自備外燴嗎？', 'body' => '茶歇可以，每位學員每天收取 15,000 印尼盾服務費，且餐點須在上午 11:30 前送達。午餐為確保衛生與食品安全，須使用場地自有餐飲，但超過 80 位學員的課程除外，可與我們的業務團隊洽談。'],
                ],
                'tags' => ['outside catering', 'katering luar', 'faq', 'food'],
            ],
        ];

        $sort = 0;
        foreach ($items as $item) {
            $venue->knowledgeItems()->updateOrCreate(
                ['title' => $item['title']],
                [
                    'category' => $item['category'],
                    'body' => $item['body'],
                    'translations' => $item['translations'],
                    'tags' => $item['tags'],
                    'image_url' => $item['image_url'] ?? null,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ]
            );
        }
    }
}
