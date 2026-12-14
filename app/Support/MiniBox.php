<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The mini box: a small printed chocolate with a ready-made picture and a
 * line on it — «Bir öpüş borclusan!», «Telefonu qoy, görüşək!» — bought as
 * it is, one at a time, for 1.50 ₼.
 *
 * Nothing is typed onto it and no bar is chosen for it; the customer picks a
 * picture and a quantity. Which designs stand on the page is decided by the
 * category they are filed under. The admin's own Mini box page holds the
 * rest: the page's wording, the five boxes in its banner, one price for the
 * lot, and new designs added from a picture.
 */
class MiniBox
{
    /** The shelf these designs are filed under. */
    public const CATEGORY = 'mini-box';

    /** How many boxes stand in the banner. */
    public const BANNER = 5;

    /** The banner as it stood when the page was first made. */
    public const BANNER_DEFAULT = [
        'mini-bir-opus-borclusan', 'mini-telefonu-qoy-gorusek', 'mini-bir-jest-ele',
        'mini-cox-naz-eleme-sokolad-eriyir', 'mini-bir-sans-ver-de',
    ];

    /**
     * The page as it reads until the owner changes a line. These are also
     * the keys of the Russian and English translations, so a line left as it
     * is reads in all three languages; one the owner rewrites reads as he
     * wrote it.
     */
    public const DEFAULTS = [
        'eyebrow' => 'Kiçik şokolad, böyük söz',
        'title' => 'Mini box',
        'lede' => 'Şəkli və yazısı hazır kiçik şokoladlar. Demək istədiyinizi deyən dizaynı seçin, qalanını biz edək.',
        'price_note' => 'bir ədəddən sifariş',
        'count_note' => 'hazır dizayn',
        'button' => 'Dizaynlara bax',
        'how_title' => 'Necə sifariş olunur',
        'how_1' => 'Bəyəndiyiniz dizaynı seçin.',
        'how_2' => 'Neçə ədəd lazım olduğunu yazın və səbətə əlavə edin.',
        'how_3' => 'Sifarişi verin; Bakıda ünvana çatdırırıq, bölgələrə poçtla göndəririk.',
    ];

    /** The designs on the shelf, in the owner's order. */
    public static function designs()
    {
        return Product::onTheShelf()
            ->where('category', self::CATEGORY)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    }

    /** Every design filed here, the hidden ones too — for the admin. */
    public static function all()
    {
        return Product::where('category', self::CATEGORY)->orderBy('sort_order')->orderByDesc('id');
    }

    /** There is a page worth showing only once a design is on it. */
    public static function ready(): bool
    {
        return Product::onTheShelf()->where('category', self::CATEGORY)->exists();
    }

    /** @return array<string, mixed> what the owner saved, as saved */
    private static function saved(): array
    {
        $saved = json_decode((string) Setting::get(Setting::MINI_BOX), true);

        return is_array($saved) ? $saved : [];
    }

    /** One line of the page, translated when it is still the shop's own. */
    public static function text(string $key): string
    {
        $value = trim((string) (self::saved()[$key] ?? ''));

        return $value !== '' ? $value : __(self::DEFAULTS[$key] ?? '');
    }

    /** The words as the admin form shows them: the owner's, else empty (the default shows as a hint). */
    public static function words(): array
    {
        $saved = self::saved();
        $out = [];
        foreach (self::DEFAULTS as $key => $_) {
            $out[$key] = $saved[$key] ?? null;
        }
        $out['banner'] = self::bannerSlugs();

        return $out;
    }

    /** @return list<string> the slugs the owner chose for the banner, in his order */
    public static function bannerSlugs(): array
    {
        $chosen = self::saved()['banner'] ?? null;

        return is_array($chosen) && $chosen ? array_values($chosen) : self::BANNER_DEFAULT;
    }

    /**
     * The boxes in the banner: the owner's choice where those designs are on
     * the shelf, topped up from the rest so there are always five.
     */
    public static function banner($designs)
    {
        $pick = self::bannerSlugs();
        $show = $designs->whereIn('slug', $pick)->sortBy(fn ($d) => array_search($d->slug, $pick))->values();

        return $show->count() < self::BANNER
            ? $show->concat($designs->whereNotIn('slug', $pick))->take(self::BANNER)->values()
            : $show->take(self::BANNER)->values();
    }

    public static function save(array $words): void
    {
        $keep = [];
        foreach (self::DEFAULTS as $key => $default) {
            $value = trim((string) ($words[$key] ?? ''));
            // Typing the default back in is the same as leaving it: it keeps its translations.
            if ($value !== '' && $value !== $default) {
                $keep[$key] = $value;
            }
        }

        $banner = array_values(array_filter((array) ($words['banner'] ?? [])));
        if ($banner && $banner !== self::BANNER_DEFAULT) {
            $keep['banner'] = array_slice($banner, 0, self::BANNER);
        }

        Setting::put(Setting::MINI_BOX, json_encode($keep, JSON_UNESCAPED_UNICODE));
    }

    /**
     * A new design from a picture uploaded in the admin: on the shelf at
     * once, first in the row, at the price the others sell for.
     */
    public static function add(string $name, string $path, float $price, int $min): Product
    {
        $base = 'mini-' . (Str::slug(Str::ascii($name)) ?: Str::lower(Str::random(6)));
        $slug = $base;
        for ($n = 2; Product::where('slug', $slug)->exists(); $n++) {
            $slug = $base . '-' . $n;
        }

        $size = @getimagesize(Storage::disk('public')->path($path)) ?: [923, 1704];
        $first = (int) (Product::where('category', self::CATEGORY)->min('sort_order') ?? 501);

        return Product::create([
            'name' => $name,
            'slug' => $slug,
            'description' => 'Hazır şəkilli mini şokolad',
            'i18n' => [
                'ru' => ['description' => 'Мини-шоколадка с готовым рисунком'],
                'en' => ['description' => 'Mini chocolate with a ready-made picture'],
            ],
            'category' => self::CATEGORY,
            'price' => $price,
            'min_quantity' => $min,
            'max_quantity' => 300,
            'template_image' => $path,
            'preview_image' => $path,
            'template_width' => $size[0],
            'template_height' => $size[1],
            'is_active' => true,
            'sort_order' => $first - 1,
        ]);
    }
}
