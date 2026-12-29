<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Several orders come off the table together and are marked ready together. */
class ReadyTogetherTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_orders_being_made_become_ready(): void
    {
        Mail::fake();
        $customer = User::factory()->create();
        $orders = collect(['confirmed', 'pending', 'awaiting_payment', 'payment_check', 'completed', 'cancelled'])
            ->map(fn (string $status) => Order::create(['user_id' => $customer->id, 'status' => $status]));

        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));
        Livewire::test(ListOrders::class)
            ->callTableBulkAction('mark_ready', $orders);

        $this->assertSame(
            ['ready', 'ready', 'awaiting_payment', 'payment_check', 'completed', 'cancelled'],
            $orders->map(fn (Order $o) => $o->refresh()->status)->all(),
        );
    }

    public function test_old_orders_are_closed_without_a_word_to_the_customer(): void
    {
        Mail::fake();
        Setting::put(Setting::NOTIFY_EMAIL, '1');
        $customer = User::factory()->create(['email' => 'musteri@nefis.az']);
        $orders = collect(['confirmed', 'ready', 'awaiting_payment', 'refunded'])
            ->map(fn (string $status) => Order::create(['user_id' => $customer->id, 'status' => $status]));

        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));
        Livewire::test(ListOrders::class)
            ->callTableBulkAction('status_together', $orders, ['status' => 'completed', 'tell' => false])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame(
            ['completed', 'completed', 'awaiting_payment', 'refunded'],
            $orders->map(fn (Order $o) => $o->refresh()->status)->all(),
        );
        Mail::assertNothingSent();
        $this->assertNotNull($orders[0]->thanked_at, 'nor the thank-you that leaves a day later');
    }
}
