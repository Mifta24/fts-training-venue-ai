<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\RoomInventory;
use App\Models\Venue;
use App\Services\CurrencyConverter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocaleCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private Venue $venue;

    private string $startDate;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.fx.feed' => 'https://fx.test/latest']);
        Http::fake(['fx.test/*' => Http::response(['base' => 'IDR', 'rates' => ['JPY' => 0.0092, 'USD' => 0.00006, 'THB' => 0.0019, 'TWD' => 0.0018]])]);

        $this->venue = Venue::create([
            'name' => 'Demo', 'slug' => 'demo', 'public_status' => 'published', 'currency' => 'IDR', 'timezone' => 'Asia/Makassar', 'default_locale' => 'id',
        ]);
        $room = $this->venue->rooms()->create([
            'name' => 'Classroom Studio', 'slug' => 'classroom-studio', 'room_type' => 'classroom', 'base_price' => 4000000, 'capacity' => 30,
            'is_active' => true, 'sort_order' => 0,
        ]);
        $today = CarbonImmutable::now('Asia/Makassar')->startOfDay();
        $this->startDate = $today->addDays(10)->toDateString();
        RoomInventory::create(['room_id' => $room->id, 'event_date' => $this->startDate, 'total_rooms' => 1, 'booked_rooms' => 0, 'price' => 4000000]);
    }

    private function program(string $locale, array $extra = []): array
    {
        return ['room_slug' => 'classroom-studio', 'start_date' => $this->startDate, 'end_date' => $this->startDate, 'participants' => 20, 'rooms' => 1, 'locale' => $locale, ...$extra];
    }

    public function test_each_language_shows_prices_in_its_own_currency(): void
    {
        $this->get('/demo/rooms?lang=ja')->assertOk()->assertSee('¥37,000', false);
        $this->get('/demo/rooms?lang=en')->assertOk()->assertSee('$240', false);
        $this->get('/demo/rooms?lang=th')->assertOk()->assertSee('฿7,600', false);
        $this->get('/demo/rooms?lang=zh')->assertOk()->assertSee('NT$7,200', false);
        $this->get('/demo/rooms?lang=id')->assertOk()->assertSee("Rp\u{00A0}4.000.000", false);
    }

    public function test_the_quote_is_priced_and_rounded_in_the_language_currency(): void
    {
        $this->postJson('/demo/reservation/quote', $this->program('th'))->assertOk()->assertJson(['currency' => 'THB', 'grand_total' => 7600]);
        $this->postJson('/demo/reservation/quote', $this->program('zh'))->assertOk()->assertJson(['currency' => 'TWD', 'grand_total' => 7200]);
        $this->postJson('/demo/reservation/quote', $this->program('en'))->assertOk()->assertJson(['currency' => 'USD', 'grand_total' => 240]);
        $this->postJson('/demo/reservation/quote', $this->program('id'))->assertOk()->assertJson(['currency' => 'IDR', 'grand_total' => 4000000]);
    }

    public function test_a_booking_is_billed_in_the_currency_it_was_quoted_in(): void
    {
        $this->postJson('/demo/reservation', $this->program('th', [
            'guest_name' => 'Somchai', 'contact_type' => 'email', 'contact_value' => 'somchai@example.test',
        ]))->assertCreated();

        $booking = Booking::firstOrFail();
        $this->assertSame('THB', $booking->currency);
        $this->assertEquals(7600, $booking->total_price);
        $this->assertSame('THB', $booking->billedCurrency());
    }

    public function test_the_venue_currency_is_used_when_no_rate_is_available(): void
    {
        Cache::flush();
        config(['services.fx.feed' => 'https://down.test/latest']);
        Http::fake(['down.test/*' => Http::response('down', 500)]);

        $this->postJson('/demo/reservation/quote', $this->program('zh'))->assertOk()->assertJson(['currency' => 'IDR', 'grand_total' => 4000000]);
    }

    public function test_formatting_follows_each_currency(): void
    {
        $fx = new CurrencyConverter;

        $this->assertSame('Rp 1.500.000', $fx->format(1500000, 'IDR'));
        $this->assertSame('¥1,500,000', $fx->format(1500000, 'JPY'));
        $this->assertSame('$1,500', $fx->format(1500, 'USD'));
        $this->assertSame('฿1,500', $fx->format(1500, 'THB'));
        $this->assertSame('NT$1,500', $fx->format(1500, 'TWD'));
    }
}
