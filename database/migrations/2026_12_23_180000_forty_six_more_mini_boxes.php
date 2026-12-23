<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Forty-six more mini boxes, sold exactly as the first forty-two: picture and
 * words already drawn, 1.50 ₼, from a single one. They stand ahead of the
 * older ones, as a design added in the admin does.
 *
 * Four of the sayings were drawn twice; the second drawing says in brackets
 * which one it is.
 *
 * Rerun-safe: a slug already there is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $designs = $this->designs();
        $first = (int) (DB::table('products')->where('category', 'mini-box')->min('sort_order') ?? 500) - count($designs);

        foreach ($designs as $i => [$file, $name, $w, $h]) {
            $slug = 'mini-' . $file;
            if (DB::table('products')->where('slug', $slug)->exists()) {
                continue;
            }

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
                'template_image' => 'images/mini-box/' . $file . '.jpg',
                'preview_image' => 'images/mini-box/s/' . $file . '.jpg',
                'template_width' => $w,
                'template_height' => $h,
                'allow_text' => false,
                'is_active' => true,
                'sort_order' => $first + $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('products')->whereIn('slug', array_map(fn ($d) => 'mini-' . $d[0], $this->designs()))->delete();
    }

    /** @return array<int, array{0: string, 1: string, 2: int, 3: int}> */
    private function designs(): array
    {
        return [
            ['pehrize-sabah-baslayarsan', 'Pəhrizə sabah başlayarsan', 923, 1704],
            ['sevgi-lotereyasi-udusun-menem', 'Sevgi lotereyası: uduşun mənəm!', 1004, 1890],
            ['sen-menim-en-ugurlu-sehvimsen', 'Sən mənim ən uğurlu səhvimsən', 914, 1721],
            ['bagisla-beynim-mezuniyyetde-idi', 'Bağışla, beynim məzuniyyətdə idi', 923, 1704],
            ['sirin-barisiq', 'Şirin barışıq', 923, 1704],
            ['sokoladi-ye-meni-dusun', 'Şokoladı ye, məni düşün', 914, 1720],
            ['pul-xosbextlik-getirmir-mene-gonder', 'Pul xoşbəxtlik gətirmir, mənə göndər', 914, 1721],
            ['en-sevdiyim-problemimsen', 'Ən sevdiyim problemimsən', 923, 1704],
            ['allah-bize-agil-versin-xususile-sene', 'Allah bizə ağıl versin, xüsusilə sənə', 923, 1704],
            ['borcunu-qaytar-sirin-dille-deyirem', 'Borcunu qaytar, şirin dillə deyirəm', 923, 1704],
            ['qismetini-uzaqda-axtarma', 'Qismətini uzaqda axtarma', 914, 1721],
            ['sene-hediyye-almaq-da-qismetimizde-varmis', 'Sənə hədiyyə almaq da qismətimizdə varmış', 923, 1704],
            ['secim-zovqun-yaxsidir-meni-sec', 'Seçim zövqün yaxşıdır, məni seç', 914, 1721],
            ['ureyini-ver-sokoladi-gotur', 'Ürəyini ver, şokoladı götür', 914, 1721],
            ['tebrikler-meni-qazandin', 'Təbriklər! Məni qazandın', 914, 1720],
            ['pulsuz-psixoloquma-seans-haqqi', 'Pulsuz psixoloquma seans haqqı', 923, 1704],
            ['normal-dost-tapa-bilmedim-sene-qaldim', 'Normal dost tapa bilmədim, sənə qaldım', 923, 1704],
            ['allah-seni-mene-sebir-imtahani-kimi-gonderib', 'Allah səni mənə səbir imtahanı kimi göndərib', 923, 1704],
            ['seninle-planlarim-var', 'Səninlə planlarım var...', 923, 1704],
            ['tripazol-forte', 'Tripazol Forte', 916, 1717],
            ['bagisla-beynim-mezuniyyetde-idi-sari-koynek', 'Bağışla, beynim məzuniyyətdə idi (sarı köynək)', 923, 1704],
            ['sokolad-sirindir-men-daha-sirin', 'Şokolad şirindir, mən daha şirin', 914, 1721],
            ['bahali-hediyyeni-yuxunda-gorersen', 'Bahalı hədiyyəni yuxunda görərsən', 923, 1704],
            ['allah-ruzimizi-artirsin-zovqumuz-bahalidir', 'Allah ruzimizi artırsın, zövqümüz bahalıdır', 914, 1721],
            ['yavas-yavas-mene-oyres', 'Yavaş-yavaş mənə öyrəş', 914, 1720],
            ['dostlugumuzun-sahidi-olmasin', 'Dostluğumuzun şahidi olmasın', 923, 1704],
            ['konlunu-almaga-gelmisem', 'Könlünü almağa gəlmişəm', 914, 1721],
            ['dost-yox-bas-belasi', 'Dost yox, baş bəlası!', 923, 1704],
            ['kusmek-sene-yarasmir', 'Küsmək sənə yaraşmır', 914, 1721],
            ['anana-menden-danismisan', 'Anana məndən danışmısan?', 923, 1704],
            ['bir-az-aglin-olsaydi-ela-insan-idin', 'Bir az ağlın olsaydı, əla insan idin', 923, 1704],
            ['bir-az-yaxin-gel', 'Bir az yaxın gəl', 923, 1704],
            ['esas-niyyetdir', 'Əsas niyyətdir', 914, 1721],
            ['seninle-agilli-olmaq-mumkun-deyil', 'Səninlə ağıllı olmaq mümkün deyil', 923, 1704],
            ['eseb-sakitlesdirici', 'Əsəb sakitləşdirici', 1004, 1890],
            ['seninle-agilli-olmaq-mumkun-deyil-mentiq-imtahani', 'Səninlə ağıllı olmaq mümkün deyil (məntiq imtahanı)', 923, 1704],
            ['barisiq-protokolu', 'Barışıq protokolu', 923, 1704],
            ['bir-az-yaxin-gel-skamya', 'Bir az yaxın gəl (skamya)', 914, 1721],
            ['sene-goz-qoymusam', 'Sənə göz qoymuşam', 914, 1721],
            ['bir-gun-varlanacagiq', 'Bir gün varlanacağıq!', 923, 1704],
            ['sokoladi-ye-meni-dusun-retro-radio', 'Şokoladı ye, məni düşün (retro radio)', 914, 1721],
            ['stressoff-her-seyi-sondur', 'StressOFF: hər şeyi söndür!', 923, 1704],
            ['sene-qarsi-niyyetim-ciddidir-ozum-yox', 'Sənə qarşı niyyətim ciddidir, özüm yox', 914, 1720],
            ['maddi-destek-paketi', 'Maddi dəstək paketi', 914, 1721],
            ['sebir-vitamini', 'Səbir vitamini', 923, 1704],
            ['sevgi-vitamini', 'Sevgi vitamini', 914, 1721],
        ];
    }
};
