<?php

namespace App\Support;

use App\Http\Controllers\EpointController;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Asking ePoint ourselves whether a card payment went through.
 *
 * An order is meant to be confirmed by ePoint's own signed callback to
 * /epoint/result. That callback goes to the "result" address written in the
 * merchant cabinet at epoint.az, and for weeks it pointed at a server that no
 * longer existed: customers paid, orders stayed "waiting", nothing reached
 * Telegram, and after a day the unpaid-order sweep cancelled orders that had
 * in fact been paid.
 *
 * So the shop also asks, through ePoint's get-status, signed like every other
 * request. A "success" answer is then settled by the very same code the
 * callback uses, so both roads end in one place and a repeat is harmless.
 */
class CardPayments
{
    public const STATUS_API = 'https://epoint.az/api/1/get-status';

    /** True when the order is paid for after asking (or already was). */
    public static function confirm(Order $order): bool
    {
        if ($order->payment_confirmed_at) {
            return true;
        }

        $transaction = trim((string) $order->epoint_transaction);
        if ($transaction === '' || ! Epoint::enabled()) {
            return false;
        }

        try {
            $answer = Epoint::post([
                'public_key' => Epoint::publicKey(),
                'transaction' => $transaction,
            ], self::STATUS_API);

            if (($answer['status'] ?? null) !== Epoint::SUCCESS) {
                return false;
            }

            // A wrong amount is reported to the owner once, not every minute.
            $expected = (float) ($order->payment_asked_for ?? $order->total());
            if (abs((float) ($answer['amount'] ?? 0) - $expected) > 0.01
                && ! Cache::add('epoint-mismatch-' . $order->id . '-' . $transaction, 1, now()->addDays(7))) {
                return false;
            }

            Log::warning('epoint: payment confirmed by asking, the callback did not come', [
                'order' => $order->id, 'transaction' => $transaction,
            ]);

            app(EpointController::class)->settle(array_merge($answer, [
                'order_id' => $order->epoint_ref ?: (string) $order->id,
                'status' => Epoint::SUCCESS,
                'transaction' => $answer['transaction'] ?? $transaction,
            ]));

            return (bool) $order->fresh()?->payment_confirmed_at;
        } catch (Throwable $e) {
            Log::error('epoint: asking for the status failed', ['order' => $order->id, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
