<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The New Year gift page was written before the shop had New Year designs,
 * so it offered Netflix and Spotify boxes and not one with snow on it. The
 * designs are attached on the Azerbaijani page and the translations borrow
 * them; a short paragraph about them goes into each language's text.
 *
 * Only added to: the owner's own picks stay, and a text he has rewritten
 * (no heading left to put the paragraph before) is left alone.
 */
return new class extends Migration
{
    private const DESIGNS = [
        'yeni-il' => ['kinder-yeni-il', 'alyonka-yn', 'alyonka-qar-qiz'],
        // A company needs a line for the name, which the Alyonka ones lack.
        'korporativ-yeni-il' => ['kinder-yeni-il'],
    ];

    public function up(): void
    {
        $products = DB::table('products')->where('is_active', true)->pluck('id', 'slug');

        foreach (self::DESIGNS as $slug => $prefixes) {
            $page = DB::table('gift_pages')->where('slug', $slug)->value('id');
            if (! $page) {
                continue;
            }

            foreach ($products as $design => $id) {
                foreach ($prefixes as $prefix) {
                    if (str_starts_with((string) $design, $prefix)) {
                        DB::table('gift_page_product')->insertOrIgnore(['gift_page_id' => $page, 'product_id' => $id]);
                    }
                }
            }
        }

        foreach ($this->texts() as $slug => [$before, $link, $text]) {
            $body = (string) DB::table('gift_pages')->where('slug', $slug)->value('body');
            $at = strpos($body, $before);
            if ($at === false || str_contains($body, $link)) {
                continue;
            }

            DB::table('gift_pages')->where('slug', $slug)->update([
                'body' => substr($body, 0, $at) . $text . "\n\n" . substr($body, $at),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Content, not structure: the owner may have edited it since.
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> slug => heading it goes before, its link, the text */
    private function texts(): array
    {
        return [
            'yeni-il' => ['## Kimə?', '/bloq/yeni-il-dizaynlari', <<<'MD'
## Yeni il dizaynları

- **Kinder Yeni il**: qar, Şaxta baba papağı və Yeni il çələngi. Şəklinizdən başqa bir sətir öz sözünüz üçün yer var.
- **Alyonka Yeni il**: üz şəkliniz qırmızı-yaşıl kəlağayının içində, ətrafında qar və küknar. Portret şəkil seçin.

Hansı dizaynın kimə uyğun olduğunu və qutuya nə yazmağı [Yeni il dizaynları](/bloq/yeni-il-dizaynlari) yazısında izah etmişik.
MD],
            'na-novyy-god' => ['## Кому', '/ru/blog/novogodnie-dizayny', <<<'MD'
## Новогодние дизайны

- **Kinder новогодний**: снег, шапка Деда Мороза и праздничный венок. Кроме фото есть строка для ваших слов.
- **«Алёнка» новогодняя**: ваш портрет в красно-зелёном платке, вокруг снег и еловые ветки. Лучше брать портретное фото.

Какой дизайн кому подойдёт и что написать на коробке, рассказали в статье [«Новогодние дизайны»](/ru/blog/novogodnie-dizayny).
MD],
            'new-year-gift' => ['## Who it suits', '/en/blog/new-year-designs', <<<'MD'
## New Year designs

- **Kinder New Year**: snow, a Santa hat and a holiday garland. Besides the photo there is a line for your own words.
- **Alyonka New Year**: your portrait in a red and green headscarf, with snow and fir branches around it. A portrait photo works best.

Which design suits whom, and what to write on the box, is in [New Year designs](/en/blog/new-year-designs).
MD],
        ];
    }
};
