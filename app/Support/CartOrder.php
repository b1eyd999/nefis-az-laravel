<?php

namespace App\Support;

use App\Models\LivePhoto;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentAccount;
use App\Models\Product;
use App\Models\SavedCart;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * A registered customer's basket, ordered by the owner from the panel.
 *
 * The customer wrote on WhatsApp, was asked to sign up and fill the basket on
 * the site — and then paid the owner directly, or would rather be sent a
 * link. The owner turns that basket into an ordinary order: the same lines
 * the checkout writes, the same stock taken off, the same card in Telegram
 * once it is paid. The basket is emptied, so it cannot be ordered twice.
 */
class CartOrder
{
    /** Lines already ordered from the panel, per customer: a session holding them must drop them. */
    public const ORDERED = 'cart-ordered-';

    /**
     * The lines of the basket that can still be ordered: a design taken off
     * the shelf since is left out, as the checkout leaves it out.
     */
    public static function orderable(User $customer): array
    {
        return array_values(array_filter(
            $customer->savedCart?->lines() ?? [],
            fn (array $item) => Cart::isExtra($item)
                || (isset($item['product_id']) && Product::whereKey($item['product_id'])->exists()),
        ));
    }

    /** What the orderable lines come to, priced as the basket prices them. */
    public static function goods(array $items): float
    {
        $sum = 0.0;
        foreach ($items as $item) {
            $product = isset($item['product_id']) ? Product::find($item['product_id']) : null;
            $sum += Cart::unitPrice($item, $product) * max(1, (int) ($item['quantity'] ?? 1));
        }

        return $sum;
    }

    /**
     * @param  array{status: string, delivery_address?: ?string, recipient_name?: ?string,
     *     delivery_date?: ?string, delivery_slot?: ?string, delivery_price?: mixed, note?: ?string}  $data
     */
    public static function create(User $customer, array $data): ?Order
    {
        $items = self::orderable($customer);
        if ($items === []) {
            return null;
        }

        $paid = ($data['status'] ?? 'confirmed') === 'confirmed';
        $fee = isset($data['delivery_price']) && $data['delivery_price'] !== '' && $data['delivery_price'] !== null
            ? max(0, (float) $data['delivery_price']) : null;
        $lives = [];

        $order = DB::transaction(function () use ($customer, $data, $items, $paid, $fee, &$lives) {
            $order = Order::create([
                'user_id' => $customer->id,
                'status' => $paid ? 'confirmed' : 'awaiting_payment',
                'contact_phone' => $customer->phone,
                'recipient_name' => filled($data['recipient_name'] ?? null) ? trim($data['recipient_name']) : null,
                'delivery_address' => filled($data['delivery_address'] ?? null) ? trim($data['delivery_address']) : null,
                'delivery_name' => $fee !== null ? 'Kuryer' : null,
                'delivery_price' => $fee,
                'delivery_date' => $data['delivery_date'] ?? null,
                'delivery_slot' => $data['delivery_slot'] ?? null,
                'note' => trim('WhatsApp ilə sifariş (müştərinin səbətindən). '.($data['note'] ?? '')),
                'locale' => Locale::DEFAULT,
                'payment_confirmed_at' => $paid ? now() : null,
                'payment_account_id' => $paid ? null : PaymentAccount::pick()?->id,
            ]);

            $lives = self::lines($order, $items);

            return $order;
        });

        // The basket is spent: emptied where it is kept, and every session
        // still carrying these lines is told to let them go (Cart::fillOnce).
        $ids = array_values(array_filter(array_column($items, 'id')));
        Cache::put(self::ORDERED.$customer->id,
            array_values(array_unique(array_merge(Cache::get(self::ORDERED.$customer->id, []), $ids))),
            now()->addDays(60));
        $saved = SavedCart::where('user_id', $customer->id)->first();
        if ($saved) {
            $saved->items = array_values(array_filter($saved->lines(),
                fn (array $line) => ! in_array($line['id'] ?? null, $ids, true)));
            $saved->rush = false;
            $saved->save();
        }

        if ($lives) {
            defer(function () use ($lives) {
                @set_time_limit(600);
                foreach ($lives as $live) {
                    if (filled($live->video_path)) {
                        $live->pushVideo();
                    }
                }
            });
        }

        Accounting::consume($order);

        // An order created already paid never passes the hook that sends the
        // card (it fires when a payment is confirmed on an existing order).
        if ($paid) {
            defer(fn () => Telegram::order($order->fresh()));
        }

        return $order;
    }

    /**
     * The basket's lines, written onto the order exactly as the checkout
     * writes them. Returns the live photos made, for their videos to travel.
     *
     * @return array<int, LivePhoto>
     */
    public static function lines(Order $order, array $items): array
    {
        $lives = [];

        foreach ($items as $item) {
            $quantity = max(1, (int) ($item['quantity'] ?? 1));

            if (Cart::isLive($item)) {
                $line = $order->items()->create([
                    'product_id' => null,
                    'product_name' => 'Canlı şəkil',
                    'customer_photos' => [],
                    'custom_texts' => [],
                    'quantity' => 1,
                    'ar_price' => $item['ar']['price'] ?? 0,
                ]);
                $lives[] = LivePhoto::makeFor($line, $item['ar'] ?? []);

                continue;
            }

            if (Cart::isLetter($item)) {
                $order->items()->create([
                    'product_id' => null,
                    'product_name' => 'Polaroid məktub',
                    'customer_photos' => [],
                    'custom_texts' => [],
                    'quantity' => $quantity,
                    'letter_text' => $item['letter']['text'] ?? null,
                    'letter_photo' => $item['letter']['photo'] ?? null,
                    'letter_price' => $item['letter']['price'] ?? 0,
                ]);

                continue;
            }

            $product = Product::find($item['product_id']);

            $line = $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'bundle_id' => $item['bundle']['id'] ?? null,
                'bundle_name' => $item['bundle']['name'] ?? null,
                'bundle_price' => $item['bundle']['price'] ?? null,
                'customer_photos' => $item['photo_paths'] ?? [],
                'custom_texts' => $item['custom_texts'] ?? [],
                'photo_labels' => $item['photo_labels'] ?? OrderItem::photoLabelsFor($product),
                'text_labels' => $item['text_labels'] ?? OrderItem::textLabelsFor($product),
                'photo_frames' => array_filter($item['photo_frames'] ?? []) ? $item['photo_frames'] : null,
                'star_map' => $item['star'] ?? null,
                'street_map' => $item['spot'] ?? null,
                'spotify_uri' => $item['spotify'] ?? null,
                'quantity' => $quantity,
                'price' => $product->price,
                'chocolate_id' => $item['chocolate']['id'] ?? null,
                'chocolate_name' => $item['chocolate']['name'] ?? null,
                'chocolate_price' => $item['chocolate']['price'] ?? null,
                'chocolate_cost' => $item['chocolate']['cost'] ?? null,
                'wrapping_id' => $item['wrapping']['id'] ?? null,
                'wrapping_name' => $item['wrapping']['name'] ?? null,
                'wrapping_price' => $item['wrapping']['price'] ?? null,
                'letter_text' => $item['letter']['text'] ?? null,
                'letter_photo' => $item['letter']['photo'] ?? null,
                'letter_price' => isset($item['letter']) ? ($item['letter']['price'] ?? 0) : null,
                'ar_price' => isset($item['ar']) ? ($item['ar']['price'] ?? 0) : null,
            ]);
            if (! empty($item['ar'])) {
                $lives[] = LivePhoto::makeFor($line, $item['ar']);
            }
        }

        return $lives;
    }
}
