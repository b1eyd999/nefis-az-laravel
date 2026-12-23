<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Search Console showed what people type before they see this shop: «yeni il
 * hədiyyə qutusu», «новогодние подарки», «müəllim üçün hədiyyə», «alyonka
 * şokolad». The pages answered the first three in other words and the last
 * one not at all.
 *
 * A title or description is changed only while it is still the one the shop
 * shipped with; anything rewritten in the admin is left as it is.
 */
return new class extends Migration
{
    /** Slug => column => [what it says now, what it should say]. */
    private const WORDS = [
        'yeni-il' => [
            'meta_title' => ['Yeni il hədiyyəsi, fərdi şokolad qutusu | Nefis', 'Yeni il hədiyyə qutusu, şəklinizlə şokolad | Nefis'],
            'meta_description' => [
                'Yeni il üçün fərdi hədiyyə: ailəyə, dostlara və iş yoldaşlarına şəkil və təbriklə şokolad qutusu. Onlayn sifariş, Bakıda və bölgələrə çatdırılma.',
                'Yeni il hədiyyə qutusu: Kinder və Alyonka üslubunda, üstündə sizin şəkliniz. Necə görünəcəyini sifarişdən əvvəl görün. Bakıda və bölgələrə çatdırılma.',
            ],
        ],
        'na-novyy-god' => [
            'meta_title' => ['Подарок на Новый год, шоколад с фотографией | Nefis', 'Новогодние подарки в Баку, шоколад с вашим фото | Nefis'],
        ],
        'new-year-gift' => [
            'meta_title' => ['New Year gift in Baku, personalised chocolate box | Nefis', 'New Year gift box in Baku, chocolate with your photo | Nefis'],
        ],
        'muellime' => [
            'meta_title' => ['Müəllimə hədiyyə, Müəllimlər günü üçün şokolad | Nefis', 'Müəllimə hədiyyə, müəllim üçün şokolad qutusu | Nefis'],
            'meta_description' => [
                'Müəllimlər günü və il sonu üçün hədiyyə: təşəkkür sözləri və şəkillə fərdi şokolad qutusu. Sinif üçün bir neçə ədəd. Bakıda çatdırılma.',
                'Müəllim üçün hədiyyə: Yeni il, Müəllimlər günü və dərs ilinin sonu üçün təşəkkür sözləri və şəkillə şokolad qutusu. Bakıda və bölgələrə çatdırılma.',
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::WORDS as $slug => $columns) {
            foreach ($columns as $column => [$old, $new]) {
                DB::table('gift_pages')->where('slug', $slug)->where($column, $old)
                    ->update([$column => $new, 'updated_at' => now()]);
            }
        }

        $this->teachersAtNewYear();
        $this->alyonka();
    }

    private function teachersAtNewYear(): void
    {
        $body = (string) DB::table('gift_pages')->where('slug', 'muellime')->value('body');
        $link = '/hediyye/yeni-il';

        if ($body === '' || str_contains($body, $link)) {
            return;
        }

        $text = <<<'MD'
## Müəllimə Yeni il hədiyyəsi

Yeni il üçün sinfin birgə şəkli və bir cümləlik təşəkkür kifayətdir. Yazı yeri olan qış dizaynı seçin, məsələn, Kinder Yeni il: şəkil yuxarıda, sizin sözünüz aşağıda olur. Bütün qış dizaynları [Yeni il hədiyyəsi](/hediyye/yeni-il) səhifəsindədir.
MD;

        DB::table('gift_pages')->where('slug', 'muellime')->update([
            'body' => rtrim($body) . "\n\n" . $text,
            'updated_at' => now(),
        ]);
    }

    private function alyonka(): void
    {
        $products = DB::table('products')->where('is_active', true)->pluck('id', 'slug');
        $sort = (int) DB::table('gift_pages')->max('sort_order');

        foreach (require database_path('data/gift-page-alyonka.php') as $page) {
            if (DB::table('gift_pages')->where('slug', $page['slug'])->exists()) {
                continue;
            }

            $sort++;
            $id = $this->insert($page, 'az', $sort, null);

            $rows = collect($page['products'])
                ->map(fn (string $slug) => $products[$slug] ?? null)
                ->filter()->unique()
                ->map(fn (int $productId) => ['gift_page_id' => $id, 'product_id' => $productId]);
            if ($rows->isNotEmpty()) {
                DB::table('gift_page_product')->insert($rows->values()->all());
            }

            foreach (['ru', 'en'] as $locale) {
                if (DB::table('gift_pages')->where('slug', $page[$locale]['slug'])->exists()) {
                    continue;
                }
                $this->insert($page[$locale] + ['emoji' => $page['emoji']], $locale, $sort, $id);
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
