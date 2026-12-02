<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Support\CardPayments;
use App\Support\Epoint;
use Illuminate\Console\Command;

/**
 * Card payments whose callback never came: ePoint is asked about each one,
 * and an order it says was paid is confirmed the same way the callback would.
 */
class CheckCardPayments extends Command
{
    protected $signature = 'orders:check-card-payments {--days=3 : how far back to look}';

    protected $description = 'Ask ePoint about card payments that are still waiting for its callback';

    public function handle(): int
    {
        if (! Epoint::enabled()) {
            $this->line('ePoint is off.');

            return self::SUCCESS;
        }

        $waiting = Order::whereIn('status', ['awaiting_payment', 'payment_check'])
            ->whereNull('payment_confirmed_at')
            ->whereNotNull('epoint_transaction')
            ->where('created_at', '>=', now()->subDays(max(1, (int) $this->option('days'))))
            ->get();

        $paid = $waiting->filter(fn (Order $order) => CardPayments::confirm($order));

        $this->line($paid->isEmpty()
            ? 'Checked ' . $waiting->count() . ' card payment(s), none newly paid.'
            : 'Confirmed by asking ePoint: #' . $paid->pluck('id')->implode(', #'));

        return self::SUCCESS;
    }
}
