<?php

namespace Tests\Feature;

use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\User;
use App\Support\CustomerNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The customer comes for the box himself, and is told where and whom to ring. */
class PickupPointTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_two_numbers_are_read_as_google_gives_them(): void
    {
        $this->assertSame([40.37767, 49.89201], DeliveryMethod::point('40.37767, 49.89201'));
        $this->assertSame([40.37767, 49.89201], DeliveryMethod::point(' (40.37767,49.89201) '));
        $this->assertNull(DeliveryMethod::point('49.89201, 40.37767'), 'swapped');
        $this->assertNull(DeliveryMethod::point('28 May'));
    }

    public function test_it_is_off_until_filled_and_the_ready_message_carries_it(): void
    {
        $place = DeliveryMethod::where('type', DeliveryMethod::PICKUP)->firstOrFail();
        $this->assertFalse($place->is_active);
        $this->assertFalse($place->pickupIsSet());

        $place->update(['options' => ['address' => 'Nizami 1', 'point' => '40.37767, 49.89201', 'phone' => '+994 50 111 22 33']]);
        $this->assertTrue($place->pickupIsSet());

        $order = Order::create(['user_id' => User::factory()->create()->id, 'status' => 'ready', 'delivery_type' => 'pickup',
            'delivery_address' => 'Nizami 1', 'delivery_lat' => 40.37767, 'delivery_lng' => 49.89201]);
        $text = CustomerNotice::text($order);

        $this->assertStringContainsString('təhvil məntəqəsindən', $text);
        $this->assertStringContainsString('Nizami 1', $text);
        $this->assertStringContainsString('+994 50 111 22 33', $text);
        $this->assertStringContainsString('query=40.37767,49.89201', $text);
    }
}
