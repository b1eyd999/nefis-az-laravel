<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two things Search Console showed. «Ulduz xəritəsi» is searched for and
 * clicked, and only an article about three kinds of design answered it. And
 * the teacher's page, the second most visited from a search, went on greeting
 * people with «5 Oktyabr» in December.
 *
 * Words are changed only while they are still the ones the shop shipped with;
 * anything rewritten in the admin is left as it is.
 */
return new class extends Migration
{
    /** Slug => column => [what it says now, what it should say]. */
    private const WORDS = [
        'muellime' => [
            'title' => ['Müəllimə hədiyyə, 5 Oktyabr üçün fərdi şokolad', 'Müəllimə hədiyyə: sinfin şəkli və təşəkkürü ilə şokolad qutusu'],
            'eyebrow' => ['Müəllimlər günü', 'Müəllim üçün hədiyyə'],
            'intro' => [
                '5 Oktyabr və ya dərs ilinin sonu, müəlliminizə təşəkkür sözlərinizlə hazırlanmış şokolad qutusu həm zərif, həm də yadda qalan hədiyyədir.',
                'Yeni il, 8 Mart, Müəllimlər günü və ya dərs ilinin sonu: müəlliminizə təşəkkür sözlərinizlə hazırlanmış şokolad qutusu həm zərif, həm də yadda qalan hədiyyədir.',
            ],
        ],
        'uchitelyu' => [
            'meta_title' => ['Подарок учителю, шоколад с фото на День учителя | Nefis', 'Подарок учителю, коробка шоколада с фото класса | Nefis'],
            'meta_description' => [
                'Подарок учителю на 5 октября и конец учебного года: коробка шоколада с фотографией класса и словами благодарности. Доставка по Баку.',
                'Подарок учителю на Новый год, 8 Марта, День учителя и конец учебного года: коробка шоколада с фото класса и словами благодарности. Доставка по Баку.',
            ],
            'eyebrow' => ['День учителя', 'Подарок учителю'],
            'intro' => [
                '5 октября или конец учебного года, коробка шоколада со словами благодарности от класса выглядит и скромно, и по-настоящему тепло.',
                'Новый год, 8 Марта, День учителя или конец учебного года: коробка шоколада со словами благодарности от класса выглядит и скромно, и по-настоящему тепло.',
            ],
        ],
        'teachers-day-gift' => [
            'title' => ['Gift for a teacher, for 5 October and the last bell', 'Gift for a teacher: chocolate with the class photo'],
        ],
    ];

    /** Article => [the heading its line goes before, the link, the line]. */
    private const ARTICLES = [
        'ulduz-xeritesi-ve-lokasiya' => [
            '## Lokasiya: bir ünvanın küçələri', '/hediyye/ulduz-xeritesi',
            'Dizaynlar və sifariş qaydası [ulduz xəritəsi](/hediyye/ulduz-xeritesi) səhifəsindədir.',
        ],
        'karta-zvyozd-i-lokaciya' => [
            '## Локация: улицы вокруг адреса', '/ru/podarki/karta-zvyozdnogo-neba',
            'Дизайны и порядок заказа собраны на странице [карта звёздного неба](/ru/podarki/karta-zvyozdnogo-neba).',
        ],
        'star-map-and-location' => [
            '## Location: the streets around an address', '/en/gifts/star-map-gift',
            'The designs and how to order them are on the [star map gift](/en/gifts/star-map-gift) page.',
        ],
    ];

    private const STARS = ['burc-astronimiya', 'burc-astronimiya-stars'];

    public function up(): void
    {
        foreach (self::WORDS as $slug => $columns) {
            foreach ($columns as $column => [$old, $new]) {
                DB::table('gift_pages')->where('slug', $slug)->where($column, $old)
                    ->update([$column => $new, 'updated_at' => now()]);
            }
        }

        $products = DB::table('products')->where('is_active', true)->pluck('id', 'slug');

        $this->starMap($products);
        $this->articles($products);

        // An anniversary and Valentine's Day are the dates people ask a sky for.
        foreach (['ildonumu', '14-fevral'] as $slug) {
            $page = DB::table('gift_pages')->where('slug', $slug)->value('id');
            // A page with no list of its own shows every design; one row would shrink it.
            if ($page && DB::table('gift_page_product')->where('gift_page_id', $page)->exists()) {
                foreach (self::STARS as $design) {
                    if (isset($products[$design])) {
                        DB::table('gift_page_product')->insertOrIgnore(['gift_page_id' => $page, 'product_id' => $products[$design]]);
                    }
                }
            }
        }
    }

    private function starMap($products): void
    {
        $sort = (int) DB::table('gift_pages')->max('sort_order');

        foreach (require database_path('data/gift-page-star-map.php') as $page) {
            if (DB::table('gift_pages')->where('slug', $page['slug'])->exists()) {
                continue;
            }

            $sort++;
            $id = $this->insert($page, 'az', $sort, null);

            foreach ($page['products'] as $design) {
                if (isset($products[$design])) {
                    DB::table('gift_page_product')->insertOrIgnore(['gift_page_id' => $id, 'product_id' => $products[$design]]);
                }
            }

            foreach (['ru', 'en'] as $locale) {
                if (! DB::table('gift_pages')->where('slug', $page[$locale]['slug'])->exists()) {
                    $this->insert($page[$locale] + ['emoji' => $page['emoji']], $locale, $sort, $id);
                }
            }
        }
    }

    /** The article showed only the map of streets among its designs. */
    private function articles($products): void
    {
        foreach (self::ARTICLES as $slug => [$before, $link, $line]) {
            $post = DB::table('posts')->where('slug', $slug)->first();
            if (! $post) {
                continue;
            }

            $at = strpos((string) $post->body, $before);
            if ($at !== false && ! str_contains($post->body, $link)) {
                DB::table('posts')->where('id', $post->id)->update([
                    'body' => substr($post->body, 0, $at) . $line . "\n\n" . substr($post->body, $at),
                    'updated_at' => now(),
                ]);
            }

            if (DB::table('post_product')->where('post_id', $post->id)->exists()) {
                foreach (self::STARS as $design) {
                    if (isset($products[$design])) {
                        DB::table('post_product')->insertOrIgnore(['post_id' => $post->id, 'product_id' => $products[$design]]);
                    }
                }
            }
        }
    }

    private function insert(array $page, string $locale, int $sort, ?int $twin): int
    {
        return DB::table('gift_pages')->insertGetId([
            'slug' => $page['slug'],
            'locale' => $locale,
            'alt_of' => $twin,
            'menu_label' => $page['menu_label'],
            'link_text' => $page['link_text'],
            'emoji' => $page['emoji'],
            'title' => $page['title'],
            'meta_title' => $page['meta_title'],
            'meta_description' => $page['meta_description'],
            'eyebrow' => $page['eyebrow'],
            'intro' => $page['intro'],
            'body' => $page['body'],
            'faq' => json_encode($page['faq'], JSON_UNESCAPED_UNICODE),
            'is_active' => true,
            'sort_order' => $sort,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Content, not structure: the owner may have edited it since.
    }
};
