<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PhotoSlot;
use App\Models\Product;
use App\Models\Wrapping;
use App\Support\QuickOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The short order page the shop sends in WhatsApp. */
class QuickOrderTest extends TestCase
{
    use RefreshDatabase;

    private function box(): Product
    {
        $box = Product::create(['name' => 'Kinder', 'slug' => 'kinder-'.uniqid(), 'is_active' => true, 'price' => 12, 'needs_chocolate' => false]);
        $box->photoSlots()->create(['label' => 'Üz', 'fill' => PhotoSlot::PHOTO]);
        $box->textSlots()->create(['label' => 'Ad', 'default_value' => 'Hürü', 'max_length' => 20]);
        QuickOrder::save(['enabled' => true, 'boxes' => [$box->id]]);

        return $box->fresh();
    }

    private function sent(Product $box, array $more = []): array
    {
        return $more + ['key' => str_repeat('a', 32), 'product_id' => $box->id, 'total' => 12, 'name' => 'Aydan', 'surname' => 'Əliyeva',
            'phone' => '050 123 45 67', 'texts' => ['Aydan'], 'photos' => [UploadedFile::fake()->image('a.jpg')]];
    }

    public function test_the_page_shows_the_owners_box(): void
    {
        $this->box();
        $this->get('/tez-sifaris')->assertOk()->assertSee('Kinder')->assertSee('noindex');
        $this->get('/ru/tez-sifaris')->assertOk()->assertSee('Какую коробку хотите?');
    }

    public function test_the_order_waits_for_the_chat_and_is_written_once(): void
    {
        Storage::fake('public');
        $box = $this->box();
        $paper = Wrapping::create(['name' => 'Qırmızı', 'price' => 3, 'is_active' => true]);
        $sent = $this->sent($box, ['wrapping_id' => $paper->id, 'total' => 15]);

        $to = $this->postJson('/tez-sifaris', $sent)->assertOk()->json('to');
        $this->postJson('/tez-sifaris', $sent)->assertOk();

        $order = Order::with('items')->sole();
        $this->assertSame('pending', $order->status);
        $this->assertSame(Order::FROM_WHATSAPP_LINK, $order->source);
        $this->assertSame('Aydan Əliyeva', $order->recipient_name);
        $this->assertSame(15.0, $order->total());
        $this->assertSame(['Aydan'], $order->items->first()->custom_texts);
        $this->get($to)->assertOk()->assertSee('№'.$order->id);
        $this->get('/tez-sifaris/hazir/'.$order->id)->assertForbidden();
    }

    public function test_a_price_that_moved_or_a_missing_photo_is_refused(): void
    {
        $box = $this->box();
        $this->postJson('/tez-sifaris', $this->sent($box, ['total' => 1]))->assertJsonValidationErrors('total');
        $this->postJson('/tez-sifaris', $this->sent($box, ['photos' => []]))->assertJsonValidationErrors('photos.0');
        $this->assertSame(0, Order::count());
    }
}
