<?php

namespace Tests\Feature;

use App\Models\Venue;
use App\Services\Coordinator\ContentGuard;
use App\Services\CurrencyConverter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThaiAndTaiwanLocaleTest extends TestCase
{
    use RefreshDatabase;

    private Venue $venue;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.fx.feed' => 'https://fx.test/latest', 'services.fx.fallback_feed' => 'https://fx2.test/{base}']);
        Http::fake([
            'fx.test/*' => Http::response(['rates' => ['JPY' => 0.0092, 'USD' => 0.00006, 'THB' => 0.0019]]),
            'fx2.test/*' => Http::response(['rates' => ['TWD' => 0.0018, 'THB' => 9]]),
        ]);

        $this->venue = Venue::create(['name' => 'Demo', 'slug' => 'demo', 'public_status' => 'published', 'currency' => 'IDR', 'default_locale' => 'id']);
        $room = $this->venue->rooms()->create([
            'name' => 'Classroom Studio', 'slug' => 'classroom-studio', 'room_type' => 'classroom', 'base_price' => 40000000, 'capacity' => 30,
            'is_active' => true, 'sort_order' => 0,
            'translations' => ['th' => ['name' => 'คลาสรูม สตูดิโอ'], 'zh' => ['name' => '教室工作室']],
        ]);
        $room->images()->create(['image_url' => 'https://img.test/a.jpg?w=800', 'alt_text' => 'x', 'sort_order' => 0]);
        $this->venue->knowledgeItems()->create(['category' => 'facilities', 'title' => 'Projector', 'body' => 'HD.', 'is_active' => true]);
    }

    public function test_every_page_renders_in_thai_and_taiwan_chinese_with_their_own_currency(): void
    {
        foreach (['/demo', '/demo/rooms', '/demo/rooms/classroom-studio', '/demo/facilities', '/demo/info', '/demo/team', '/demo/reservation'] as $path) {
            $this->get("{$path}?lang=th")->assertOk()->assertSee('<html lang="th">', false);
            $this->get("{$path}?lang=zh")->assertOk()->assertSee('<html lang="zh-TW">', false);
        }

        $this->get('/demo/rooms?lang=th')->assertSee('฿76,000', false)->assertSee('คลาสรูม สตูดิโอ');
        $this->get('/demo/rooms?lang=zh')->assertSee('NT$72,000', false)->assertSee('教室工作室');
    }

    public function test_the_training_wording_is_used_not_the_wedding_one(): void
    {
        $thai = $this->get('/demo/rooms?lang=th')->assertOk()->getContent();
        $chinese = $this->get('/demo/rooms?lang=zh')->assertOk()->getContent();

        $this->assertStringContainsString('ห้องฝึกอบรม', $thai);
        $this->assertStringContainsString('培訓教室', $chinese);
        foreach (['แต่งงาน', 'เจ้าสาว', '婚禮', '新娘', '宴會'] as $weddingWord) {
            $this->assertStringNotContainsString($weddingWord, $thai.$chinese);
        }
    }

    public function test_the_language_switcher_lists_all_five_languages(): void
    {
        $this->get('/demo/rooms?lang=en')->assertOk()
            ->assertSee('?lang=th', false)->assertSee('?lang=zh', false)
            ->assertSee('ภาษาไทย')->assertSee('繁體中文');
    }

    public function test_the_ai_replies_in_the_language_the_guest_writes_in(): void
    {
        $guard = new ContentGuard;

        $this->assertSame('th', $guard->detectLocale('อยากดูห้องอบรมค่ะ', 'en'));
        $this->assertSame('zh', $guard->detectLocale('我想看看培訓教室', 'en'));
        $this->assertSame('zh', $guard->detectLocale('請問有哪些選擇？請告訴我名稱。', 'en'), 'Taiwanese text ending in 。 is not Japanese.');
        $this->assertSame('ja', $guard->detectLocale('部屋はありますか。', 'en'));
        $this->assertSame('ja', $guard->detectLocale('ルームを見たいです', 'en'));
        $this->assertNotSame($guard->refusal('en'), $guard->refusal('th'));
        $this->assertNotSame($guard->refusal('en'), $guard->refusal('zh'));
    }

    public function test_thai_and_taiwan_dollar_rates_come_from_the_feeds(): void
    {
        $fx = new CurrencyConverter;

        $this->assertSame('THB', $fx->currencyFor($this->venue, 'th'));
        $this->assertSame('TWD', $fx->currencyFor($this->venue, 'zh'));
        $this->assertSame('฿76,000', $fx->display(40000000, $this->venue, 'THB'));
        $this->assertSame('NT$72,000', $fx->display(40000000, $this->venue, 'TWD'));
    }

    public function test_the_stage_copy_of_every_language_has_the_same_keys(): void
    {
        $thai = require app_path('Support/StageLang/th.php');
        $chinese = require app_path('Support/StageLang/zh.php');

        $keys = fn (array $array, string $prefix = '') => collect($array)->flatMap(
            fn ($value, $key) => is_array($value) ? $this->flatten($value, $prefix.$key.'.') : [$prefix.$key]
        )->sort()->values()->all();

        $this->assertSame($keys($thai), $keys($chinese));
        $this->assertNotEmpty($keys($thai));
    }

    /** @return list<string> */
    private function flatten(array $array, string $prefix): array
    {
        $out = [];
        foreach ($array as $key => $value) {
            is_array($value) ? array_push($out, ...$this->flatten($value, $prefix.$key.'.')) : $out[] = $prefix.$key;
        }

        return $out;
    }

    public function test_thai_validation_still_rejects_a_past_date(): void
    {
        $this->postJson('/demo/reservation/quote', [
            'room_slug' => 'classroom-studio', 'start_date' => '2000-01-01', 'end_date' => '2000-01-02',
            'participants' => 10, 'rooms' => 1, 'locale' => 'th',
        ])->assertUnprocessable();
    }
}
