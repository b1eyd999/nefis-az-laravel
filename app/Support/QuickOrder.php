<?php

namespace App\Support;

use App\Models\Chocolate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Wrapping;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The short order page the shop sends in WhatsApp when it is too busy to take
 * orders by hand: three boxes, one photograph, the words, the paper.
 *
 * Which three is the owner's choice in the admin; whatever he leaves empty is
 * filled with what is selling best. The order arrives as «pending»: nothing is
 * paid on the site, so it is never chased for money or expired.
 */
class QuickOrder
{
    public const BOXES = 3;

    /** @return array{enabled: bool, boxes: array<int, int>, chocolate_id: ?int} */
    public static function settings(): array
    {
        $kept = (array) json_decode((string) Setting::get(Setting::QUICK_ORDER), true);

        return [
            'enabled' => (bool) ($kept['enabled'] ?? true),
            'boxes' => array_values(array_map('intval', (array) ($kept['boxes'] ?? []))),
            'chocolate_id' => empty($kept['chocolate_id']) ? null : (int) $kept['chocolate_id'],
        ];
    }

    public static function save(array $data): void
    {
        Setting::put(Setting::QUICK_ORDER, json_encode([
            'enabled' => (bool) ($data['enabled'] ?? false),
            'boxes' => array_slice(array_values(array_map('intval', (array) ($data['boxes'] ?? []))), 0, self::BOXES),
            'chocolate_id' => empty($data['chocolate_id']) ? null : (int) $data['chocolate_id'],
        ]));
    }

    /**
     * Can this box be ordered from the short page? It has to be on sale, sold
     * singly, and ask for photographs and words only: a star map, a street map
     * and a cut-out face need the full page.
     */
    public static function fits(Product $box): bool
    {
        $windows = $box->photoSlots;

        return $box->openTo(null) && (float) $box->price > 0 && Cart::least($box) === 1
            && $windows->isNotEmpty()
            && $windows->every(fn ($slot) => $slot->needsUpload() && ! $slot->cutout)
            && $box->isCustomizable();
    }

    /** Every box that could stand on the page. */
    public static function candidates(): Collection
    {
        return Product::onTheShelf()->where('price', '>', 0)->with(['photoSlots', 'textSlots'])
            ->orderBy('name')->get()->filter(fn (Product $box) => self::fits($box))->values();
    }

    /** The boxes on the page: the owner's own first, the best sellers after. */
    public static function boxes(): Collection
    {
        $ids = array_values(array_unique([...self::settings()['boxes'], ...self::selling()]));
        $found = Product::with(['photoSlots', 'textSlots'])->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $found->get($id))->filter()
            ->filter(fn (Product $box) => self::fits($box))
            ->take(self::BOXES)->values();
    }

    /** What sells, best first: a longer list than the flame's, as some of it will not fit here. */
    private static function selling(): array
    {
        return Cache::remember('quick-order-selling', now()->addMinutes(30), fn () => OrderItem::query()
            ->selectRaw('product_id, SUM(quantity) as sold')
            ->whereNotNull('product_id')
            ->whereHas('order', fn ($q) => $q
                ->where('status', '!=', 'cancelled')
                ->where('created_at', '>=', now()->subDays(BestSellers::DAYS)))
            ->groupBy('product_id')->orderByDesc('sold')->limit(40)
            ->pluck('product_id')->map(fn ($id) => (int) $id)->all());
    }

    /** The bar that goes in: the owner's choice, or the cheapest there is. */
    public static function chocolateFor(Product $box): ?Chocolate
    {
        if (! $box->needsChocolate()) {
            return null;
        }
        $bars = Chocolate::shown()->get();

        return $bars->firstWhere('id', self::settings()['chocolate_id'])
            ?? $bars->sortBy(fn (Chocolate $bar) => $bar->price())->first();
    }

    /** What the box costs with its bar, before any paper. */
    public static function price(Product $box): float
    {
        return round((float) $box->price + (float) self::chocolateFor($box)?->price(), 2);
    }

    /**
     * @param  array{name: string, phone: string, note?: ?string, texts: array<int, string>,
     *     photos: array<int, string>, frames: array<int, ?array>}  $data
     */
    public static function place(Product $box, ?Wrapping $wrap, array $data): Order
    {
        $customer = PhoneOrder::customer($data['name'], $data['phone']);
        $bar = self::chocolateFor($box);

        $order = DB::transaction(function () use ($box, $wrap, $bar, $data, $customer) {
            $order = Order::create([
                'user_id' => $customer->id,
                'source' => Order::FROM_WHATSAPP_LINK,
                'status' => 'pending',
                'contact_phone' => Contact::az($data['phone']) ?? Contact::clean($data['phone']),
                // As typed here: the number may already belong to an account under another name.
                'recipient_name' => $data['name'],
                'note' => trim('WhatsApp linki ilə sifariş. '.($data['note'] ?? '')),
                'locale' => Locale::current(),
            ]);

            $order->items()->create([
                'product_id' => $box->id,
                'product_name' => $box->name,
                'customer_photos' => $data['photos'],
                'custom_texts' => $data['texts'],
                'photo_labels' => OrderItem::photoLabelsFor($box),
                'text_labels' => OrderItem::textLabelsFor($box),
                'photo_frames' => array_filter($data['frames']) ? $data['frames'] : null,
                'quantity' => 1,
                'price' => $box->price,
                'chocolate_id' => $bar?->id,
                'chocolate_name' => $bar ? trim($bar->name.($bar->weightLabel() ? ' ('.$bar->weightLabel().')' : '')) : null,
                'chocolate_price' => $bar?->price(),
                'chocolate_cost' => $bar?->shopPrice(),
                'wrapping_id' => $wrap?->id,
                'wrapping_name' => $wrap?->name,
                'wrapping_price' => $wrap?->price,
            ]);

            return $order;
        });

        Accounting::consume($order);
        defer(fn () => Telegram::order($order->fresh()));
        defer(fn () => Gonderish::placed($order->fresh()));

        return $order;
    }
}
