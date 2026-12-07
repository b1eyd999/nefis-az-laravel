<?php

namespace App\Support;

use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The last few boxes that were actually ordered, for the small notice that
 * slides in at the corner of the shop.
 *
 * It is real proof, so it comes from real orders - but a customer never
 * agreed to have their name on the front page, so only the first name and
 * one initial are shown, and nothing else about them travels with it.
 */
class RecentSales
{
    /** How many notices the page cycles through. */
    public const KEEP = 8;

    /** How old a sale may be and still be worth showing. */
    public const DAYS = 21;

    public static function all(): array
    {
        $locale = Locale::current();

        return Cache::remember("recent-sales.$locale", now()->addMinutes(5), function () use ($locale) {
            return OrderItem::query()
                ->with(['order:id,user_id,recipient_name,created_at,status', 'order.user:id,name,role', 'product'])
                ->whereNotNull('product_id')
                // Orders that were really taken on — paid, or at least confirmed —
                // and not the shop's own people trying the site out. Nor anyone
                // who has since closed his account: his name is exactly what he
                // asked the shop to stop showing.
                ->whereHas('order', fn ($q) => $q
                    ->whereIn('status', ['confirmed', 'ready', 'completed'])
                    ->where('created_at', '>=', now()->subDays(self::DAYS))
                    ->whereDoesntHave('user', fn ($u) => $u->where(fn ($w) => $w
                        ->whereIn('role', [User::ADMIN, User::MANAGER])
                        ->orWhereNotNull('scrubbed_at'))))
                ->latest('id')
                ->limit(self::KEEP)
                ->get()
                ->map(fn (OrderItem $item) => [
                    // The buyer's own name where there is one; a parcel sent to
                    // someone else falls back to the name on the parcel.
                    'who' => self::shortName($item->order?->user?->name)
                        ?? self::shortName($item->order?->recipient_name)
                        ?? __('Müştəri'),
                    // The design's name in the reader's language when the design
                    // is still here; the name frozen on the order otherwise.
                    'what' => $item->product?->tr('name') ?: $item->product_name,
                    'qty' => max(1, (int) $item->quantity),
                    'ago' => $item->order?->created_at?->locale($locale)->diffForHumans(),
                ])
                ->filter(fn (array $sale) => filled($sale['what']))
                ->values()
                ->all();
        });
    }

    /** Where an order came from, written by the owner in place of a name. */
    private const CHANNELS = '/^(whats?app?|wh?ats?app?|vats?app?|wp|в[ао]тс?ап|insta(gram)?|tik-?tok)$/iu';

    /**
     * "İlkin Kazımlı" -> "İlkin K." — enough to feel real, not enough to name someone.
     *
     * An order the owner writes down himself often has a number or "WhatsApp"
     * where the name goes. Neither is a name, and a telephone number has no
     * business on the front page, so those words are passed over; null when
     * nothing is left.
     */
    public static function shortName(?string $name): ?string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $parts = array_values(array_filter($parts, fn (string $word) => preg_match('/^\P{N}*\p{L}\P{N}*$/u', $word)
            && ! preg_match(self::CHANNELS, trim($word, '.,:;-()'))));

        if ($parts === []) {
            return null;
        }

        $first = $parts[0];

        return count($parts) > 1
            ? $first . ' ' . Str::upper(Str::substr($parts[1], 0, 1)) . '.'
            : $first;
    }
}
