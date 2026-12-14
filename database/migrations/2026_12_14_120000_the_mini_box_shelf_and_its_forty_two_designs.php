<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The mini box shelf and its first forty-two designs.
 *
 * A mini box is a small chocolate in a printed box whose picture and words
 * are already drawn — «Bir öpüş borclusan!», «Telefonu qoy, görüşək!». The
 * customer types nothing and picks no bar: he chooses a picture and how
 * many. The owner's price is 1.50 ₼ each, from a single one.
 *
 * The full pictures are the print files, under public/images/mini-box/; the
 * smaller copies under s/ are what the catalogue card shows, so a page of
 * forty-two does not fetch twenty megabytes.
 *
 * Rerun-safe: a slug already there is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('product_categories')->where('slug', 'mini-box')->exists()) {
            DB::table('product_categories')->insert([
                'slug' => 'mini-box',
                'name' => 'Mini box',
                'is_active' => true,
                'sort_order' => 95,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($this->designs() as $i => [$slug, $name, $w, $h]) {
            $slug = 'mini-' . $slug;
            if (DB::table('products')->where('slug', $slug)->exists()) {
                continue;
            }

            $file = substr($slug, 5) . '.jpg';
            DB::table('products')->insert([
                'name' => $name,
                'slug' => $slug,
                'description' => 'Hazır şəkilli mini şokolad',
                'i18n' => json_encode([
                    'ru' => ['description' => 'Мини-шоколадка с готовым рисунком'],
                    'en' => ['description' => 'Mini chocolate with a ready-made picture'],
                ], JSON_UNESCAPED_UNICODE),
                'price' => 1.5,
                'min_quantity' => 1,
                'max_quantity' => 300,
                'needs_chocolate' => false,
                'category' => 'mini-box',
                'template_image' => 'images/mini-box/' . $file,
                'preview_image' => 'images/mini-box/s/' . $file,
                'template_width' => $w,
                'template_height' => $h,
                'allow_text' => false,
                'is_active' => true,
                // After the shop's own boxes in the catalogue, not ahead of them.
                'sort_order' => 500 + $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $slugs = array_map(fn ($d) => 'mini-' . $d[0], $this->designs());
        DB::table('products')->whereIn('slug', $slugs)->delete();
        DB::table('product_categories')->where('slug', 'mini-box')->delete();
    }

    /** @return array<int, array{0: string, 1: string, 2: int, 3: int}> */
    private function designs(): array
    {
        return [
            ['bu-axsam-bossan', 'Bu axşam boşsan?', 914, 1721],
            ['bir-opus-borclusan', 'Bir öpüş borclusan!', 923, 1704],
            ['dostlugumuz-basqa-yere-gedir', 'Dostluğumuz başqa yerə gedir', 914, 1721],
            ['gel-dostlugu-pozaq', 'Gəl, dostluğu pozaq', 923, 1704],
            ['dostlugumuz-basqa-yere-gedir-2', 'Dostluğumuz başqa yerə gedir (maşın)', 923, 1704],
            ['evlenek', 'Evlənək?', 914, 1721],
            ['mence-anan-meni-beyener', 'Məncə, anan məni bəyənər', 923, 1704],
            ['plan-qurma-planin-menem', 'Plan qurma, planın mənəm', 923, 1704],
            ['kusmusen-yoxsa-acsan', 'Küsmüsən, yoxsa acsan?', 923, 1704],
            ['mence-bizden-olar', 'Məncə, bizdən olar', 914, 1721],
            ['meni-blokdan-cixart', 'Məni blokdan çıxart!', 923, 1704],
            ['ne-vaxta-qeder-baxisacagiq', 'Nə vaxta qədər baxışacağıq?', 923, 1704],
            ['adini-ne-qoyaq', 'Adını nə qoyaq?', 923, 1704],
            ['qardas-deme-lazim-olar', 'Qardaş demə, lazım olar', 923, 1704],
            ['isare-gozleyirdin', 'İşarə gözləyirdin?', 914, 1721],
            ['mene-bax-basqasina-yox', 'Mənə bax, başqasına yox!', 923, 1704],
            ['men-gunahkaram', 'Mən günahkaram', 923, 1704],
            ['bir-gorusden-hec-ne-olmaz', 'Bir görüşdən heç nə olmaz', 923, 1704],
            ['date-e-cixaq', 'Date-ə çıxaq?', 923, 1704],
            ['sen-de-meni-isteyirsen', 'Sən də məni istəyirsən', 914, 1721],
            ['rusvet-deyil-konul-almaqdir', 'Rüşvət deyil, könül almaqdır', 914, 1721],
            ['tripin-bitsin-artiq', 'Tripin bitsin artıq!', 923, 1704],
            ['vurma-sokolad-getirmisem', 'Vurma, şokolad gətirmişəm!', 923, 1704],
            ['sen-haqlisan', 'Sən haqlısan!', 923, 1704],
            ['zavod-ayarlarim-beledir', 'Zavod ayarlarım belədir', 923, 1704],
            ['ureyin-bosdursa-kocum', 'Ürəyin boşdursa, köçüm', 923, 1704],
            ['ureyine-cv-gondermisem', 'Ürəyinə CV göndərmişəm', 923, 1704],
            ['sehv-elemisem-amma-sirinem', 'Səhv eləmişəm, amma şirinəm', 923, 1704],
            ['sokolad-behanedir', 'Şokolad bəhanədir, məqsəd sənsən', 923, 1704],
            ['sen-menim-zovqumsen', 'Sən mənim zövqümsən', 923, 1704],
            ['sulh-muqavilesi-imzalayaq', 'Sülh müqaviləsi imzalayaq', 923, 1704],
            ['eseblerini-ye-meni-yox', 'Əsəblərini ye, məni yox!', 923, 1704],
            ['gel-bir-az-itek', 'Gəl, bir az itək', 923, 1704],
            ['sen-bir-az-menliksen', 'Sən bir az mənliksən', 923, 1704],
            ['cox-naz-eleme-sokolad-eriyir', 'Çox naz eləmə, şokolad əriyir', 915, 1719],
            ['isare-gozleyirdin-buyur', 'İşarə gözləyirdin? Buyur!', 923, 1704],
            ['senden-xosum-gelir', 'Səndən xoşum gəlir', 923, 1704],
            ['bir-jest-ele', 'Bir jest elə!', 923, 1704],
            ['telefonu-qoy-gorusek', 'Telefonu qoy, görüşək!', 923, 1704],
            ['bir-cay-icek', 'Bir çay içək, taleyimizi danışaq', 923, 1704],
            ['meni-al-sokolad-hediyye', 'Məni al, şokolad hədiyyə!', 923, 1704],
            ['bir-sans-ver-de', 'Bir şans ver də!', 914, 1721],
        ];
    }
};
