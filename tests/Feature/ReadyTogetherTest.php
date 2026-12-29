<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Order;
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
}
