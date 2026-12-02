<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Epoint;
use App\Support\Telegram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * Paying by card.
 *
 * Three ways in. The customer asks to pay and is sent to the bank's page;
 * the bank sends him back to one of two addresses when he is done; and the
 * gateway itself, separately and server to server, tells us what happened.
 * Only that last one is believed — a customer can open a "success" address
 * by hand, but he cannot sign a message with our private key.
 */
class EpointController extends Controller
{
    /** The customer asks to pay his own order by card. */
    public function start(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless(Epoint::enabled(), 404);

        if (! $order->awaitsPayment()) {
            return redirect(lroute('orders.index'));
        }

        // One payment at a time: the bank's answer about the last one may
        // still be on its way, and a second page would be a second charge.
        if ($order->paymentInFlight()) {
            return redirect(lroute('orders.pay', $order));
        }

        $url = Epoint::start(
            $order,
            /* Signed and good for a day: the bank's own page, a 3-D Secure
               step and a hunt for the card can take him well out of the
               session he started in. */
            URL::temporarySignedRoute('epoint.done', now()->addDay(), ['order' => $order->id]),
            URL::temporarySignedRoute('epoint.failed', now()->addDay(), ['order' => $order->id]),
        );

        if (! $url) {
            return redirect(lroute('orders.pay', $order))
                ->with('error', __('Kartla ödəniş indi işləmir. Bir az sonra yenidən yoxlayın və ya köçürmə ilə ödəyin.'));
        }

        return redirect()->away($url);
    }

    /**
     * "I did not pay" — the wait ends and the buttons come back.
     *
     * Only the stamp is removed. If the bank's answer turns up afterwards it
     * still settles the order, because the callback finds it by order_id and
     * not by anything written here.
     */
    public function stopWaiting(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->mayStopWaiting()) {
            $order->forceFill(['payment_started_at' => null])->save();
        }

        return redirect(lroute('orders.pay', $order));
    }

    /**
     * The same payment, inside the shop: an address for the wallet widget.
     *
     * Answered as JSON because the page opens it in an iframe rather than
     * leaving for it. Nothing here confirms anything — the signed callback
     * still does that, and until it arrives the order shows as waiting.
     */
    public function wallet(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless(Epoint::walletOffered(), 404);

        if (! $order->awaitsPayment() || $order->paymentInFlight()) {
            return response()->json(['error' => __('Bu sifariş üçün ödəniş artıq başlayıb.')], 409);
        }

        $url = Epoint::wallet($order);

        if (! $url) {
            return response()->json([
                'error' => __('Google Pay indi işləmir. Kartla ödəyin və ya bir az sonra yoxlayın.'),
            ], 502);
        }

        return response()->json(['url' => $url]);
    }

    /**
     * What the gateway tells us, signed. This is the only word that moves an
     * order, and it may arrive more than once for the same payment.
     */
    public function result(Request $request): Response
    {
        $data = (string) $request->input('data');

        if (! Epoint::verify($data, $request->input('signature'))) {
            Log::warning('epoint: callback with a signature that is not ours');

            return response('bad signature', 400);
        }

        $body = Epoint::decode($data);

        return $this->settle($body);
    }

    /**
     * The bank's word about a payment, already known to be genuine: from the
     * signed callback above, or from asking ePoint ourselves (CardPayments).
     *
     * @param  array<string, mixed>  $body
     */
    public function settle(array $body): Response
    {
        /* Money owed over a change made after the order was paid for settles
           on its own row, not on the order.

           Which row is read out of the reference — <order>-d<adjustment>- —
           and not by matching the stored reference. The stored one is
           rewritten on every retry, so the bank's answer about an earlier
           attempt matched nothing and the money landed on the order instead
           of on the extra. The reference has always carried the id. */
        $reference = (string) ($body['order_id'] ?? '');
        $adjustment = \App\Models\OrderAdjustment::find(Epoint::adjustmentIdFrom($reference))
            ?? \App\Models\OrderAdjustment::where('epoint_ref', $reference)->first();
        if ($adjustment) {
            return $this->adjustmentResult($adjustment, $body);
        }

        $order = Order::find(Epoint::orderIdFrom($body['order_id'] ?? null));

        if (! $order) {
            Log::warning('epoint: callback for an order that is not here', ['order_id' => $body['order_id'] ?? null]);

            return response('unknown order', 200);      // nothing to retry: do not ask again
        }

        $paid = ($body['status'] ?? null) === Epoint::SUCCESS;
        $amount = (float) ($body['amount'] ?? 0);
        $transaction = $body['transaction'] ?? null;
        $seen = $order->epoint_transaction;

        // What was asked of the bank when the customer left for it, not a
        // total worked out again now: the owner may have edited the order in
        // the meantime, and that must not turn a good payment into a wrong one.
        $expected = (float) ($order->payment_asked_for ?? $order->total());

        if ($paid && abs($amount - $expected) > 0.01) {
            Log::error('epoint: paid amount does not match the order', [
                'order' => $order->id, 'paid' => $amount, 'expected' => $expected,
            ]);
            // Money has been taken. Nobody reads a log file, so the owner is told.
            defer(fn () => Telegram::paymentProblem($order,
                'Ödənilən məbləğ uyğun gəlmir: ' . $amount . ' AZN, gözlənilən ' . $expected . ' AZN. Bank pulu götürüb.'));

            return response('amount mismatch', 200);
        }

        if (! $paid) {
            /* But not over an order that is already paid for. A customer
               whose first card is refused tries a second, and the gateway
               can repeat — or simply be late with — the refusal for the
               first. Writing that attempt's id over the one that actually
               paid left the order pointing at the wrong transaction, and
               the guard below then read the next repeat of the GOOD
               callback as a second charge and told the owner to refund a
               customer who had paid exactly once. */
            if ($order->payment_confirmed_at) {
                Log::info('epoint: a late failure for an order already paid', [
                    'order' => $order->id, 'attempt' => $transaction, 'paid with' => $seen,
                ]);

                return response('ok', 200);
            }

            $order->forceFill([
                'payment_method' => 'card',
                'epoint_transaction' => $transaction ?: $seen,
                // The attempt is over: he may try again without waiting.
                'payment_started_at' => null,
            ])->save();

            Log::info('epoint: payment not completed', [
                'order' => $order->id, 'status' => $body['status'] ?? null, 'message' => $body['message'] ?? null,
            ]);

            return response('ok', 200);
        }

        // Already settled. The gateway does repeat itself, and that is fine —
        // but a DIFFERENT transaction id on a paid order is a second charge,
        // and the shop is the only one who can see it happen.
        if ($order->payment_confirmed_at) {
            if ($transaction && $seen && $transaction !== $seen) {
                Log::error('epoint: a second payment for an order already paid', [
                    'order' => $order->id, 'first' => $seen, 'second' => $transaction,
                ]);
                defer(fn () => Telegram::paymentProblem($order,
                    'Sifariş ikinci dəfə ödənilib. Əvvəlki əməliyyat: ' . $seen . ', yenisi: ' . $transaction
                    . '. Müştəriyə pulu qaytarmaq lazımdır.'));
            }

            return response('ok', 200);
        }

        $order->forceFill([
            'payment_method' => 'card',
            'epoint_transaction' => $transaction ?: $seen,
            'status' => 'confirmed',
            'payment_confirmed_at' => now(),
            'payment_started_at' => null,
        ])->save();
        // The order itself goes to Telegram from Order::booted(), now that
        // the money is in — the same message for every way of confirming it.

        return response('ok', 200);
    }

    /**
     * The same reading of the bank's word, for money owed over a change.
     *
     * It is deliberately a copy of the order's own path rather than a shared
     * one: the order's is the path that takes the shop's money every day, and
     * it is not worth bending it to also mean something else.
     */
    private function adjustmentResult(\App\Models\OrderAdjustment $adjustment, array $body): Response
    {
        $paid = ($body['status'] ?? null) === Epoint::SUCCESS;
        $amount = (float) ($body['amount'] ?? 0);
        $transaction = $body['transaction'] ?? null;
        $seen = $adjustment->epoint_transaction;
        $expected = (float) ($adjustment->payment_asked_for ?? $adjustment->amount);

        if ($paid && abs($amount - $expected) > 0.01) {
            Log::error('epoint: paid amount does not match the surcharge', [
                'order' => $adjustment->order_id, 'adjustment' => $adjustment->id,
                'paid' => $amount, 'expected' => $expected,
            ]);
            defer(fn () => Telegram::paymentProblem($adjustment->order,
                'Əlavə ödənişin məbləği uyğun gəlmir: ' . $amount . ' AZN, gözlənilən ' . $expected
                . ' AZN. Bank pulu götürüb.'));

            return response('amount mismatch', 200);
        }

        if (! $paid) {
            $adjustment->forceFill([
                'payment_method' => 'card',
                'epoint_transaction' => $transaction ?: $seen,
                'payment_started_at' => null,
            ])->save();

            return response('ok', 200);
        }

        if ($adjustment->payment_confirmed_at) {
            if ($transaction && $seen && $transaction !== $seen) {
                Log::error('epoint: a second payment for a surcharge already paid', [
                    'order' => $adjustment->order_id, 'adjustment' => $adjustment->id,
                    'first' => $seen, 'second' => $transaction,
                ]);
                defer(fn () => Telegram::paymentProblem($adjustment->order,
                    'Əlavə ödəniş ikinci dəfə edilib. Əvvəlki əməliyyat: ' . $seen . ', yenisi: ' . $transaction
                    . '. Müştəriyə pulu qaytarmaq lazımdır.'));
            }

            return response('ok', 200);
        }

        $adjustment->forceFill([
            'payment_method' => 'card',
            'epoint_transaction' => $transaction ?: $seen,
            'status' => \App\Models\OrderAdjustment::PAID,
            'payment_confirmed_at' => now(),
            'payment_started_at' => null,
        ])->save();

        defer(fn () => Telegram::adjustmentPaid($adjustment));

        return response('ok', 200);
    }

    /** Where the bank sends the customer back. Neither of these decides anything. */
    public function done(Request $request, Order $order): RedirectResponse
    {
        self::letHimIn($request, $order);

        /* The callback may be late, or not come at all (it went to a dead
           address for weeks), so the bank is asked directly as well. */
        if (! $order->payment_confirmed_at) {
            \App\Support\CardPayments::confirm($order);
            $order->refresh();
        }
        // These two addresses carry no language of their own; the order remembers his.
        app()->setLocale(\App\Support\CustomerNotice::locale($order));

        return redirect(lroute('orders.index'))->with('status', $order->payment_confirmed_at
            ? __('Ödəniş qəbul edildi, sifarişiniz təsdiqləndi.')
            : __('Ödəniş qəbul edildi. Bankdan təsdiq gələn kimi sifariş təsdiqlənəcək.'));
    }

    public function failed(Request $request, Order $order): RedirectResponse
    {
        self::letHimIn($request, $order);
        app()->setLocale(\App\Support\CustomerNotice::locale($order));

        /* He cancelled at the bank, so the shop is not waiting for anything.
           The mark stayed on, and the page then said both "we are waiting for
           the bank" and "you may try again" with nothing at all to tap — the
           way out only appeared two minutes later. Nothing is lost by
           clearing it: only the signed callback ever confirms a payment, and
           it finds the order by its own reference. */
        if ($order->payment_confirmed_at === null) {
            $order->forceFill(['payment_started_at' => null])->saveQuietly();
        }

        return redirect(lroute('orders.pay', $order))
            ->with('error', __('Ödəniş baş tutmadı. Yenidən cəhd edə bilərsiniz.'));
    }

    /**
     * The customer coming back from the bank, on his own order.
     *
     * The address was signed when the payment started, so arriving here at
     * all is proof the shop sent him; the session he left with may well be
     * gone, since a 3-D Secure step can land him in a different browser.
     */
    private static function letHimIn(Request $request, Order $order): void
    {
        $customer = $order->user;
        abort_unless($customer !== null, 404);

        if ($request->user()?->id !== $customer->id) {
            Auth::login($customer);
            $request->session()->regenerate();
        }
    }
}
