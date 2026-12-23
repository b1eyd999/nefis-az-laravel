<?php

namespace App\Support;

use App\Models\Product;

/**
 * What a design is called in a search result, which is not always what it is
 * called on the shelf. «ALYONKA Y.N» means something to the owner and nothing
 * to someone typing «alyonka şokolad», and two designs may share one name on
 * the shelf but not one title in Google.
 *
 * Only the title and the description are touched: the name on the page, in
 * the basket and on the order stays the owner's own.
 */
class DesignSeo
{
    /** Slug => the whole title without the shop's name, in each language. */
    private const TITLES = [
        'alyonka-origin' => [
            'az' => 'Alyonka şokolad qutusu, öz şəklinizlə',
            'ru' => 'Шоколад «Алёнка» с вашим фото на коробке',
            'en' => 'Alyonka chocolate box with your own photo',
        ],
        'alyonka-aze-sytle-vol-1' => [
            'az' => 'Alyonka Azərbaycan üslubunda, şəkilli şokolad qutusu',
            'ru' => '«Алёнка» в азербайджанском стиле с вашим фото',
            'en' => 'Alyonka in Azerbaijani style, photo chocolate box',
        ],
        'alyonka-aze-sytle-vol-2' => [
            'az' => 'Alyonka Azərbaycan üslubunda 2, şəkilli şokolad qutusu',
            'ru' => '«Алёнка» в азербайджанском стиле 2, с вашим фото',
            'en' => 'Alyonka in Azerbaijani style 2, photo chocolate box',
        ],
        'alyonka-yn' => [
            'az' => 'Alyonka Yeni il şokolad qutusu, öz şəklinizlə',
            'ru' => 'Новогодняя «Алёнка» с вашим фото',
            'en' => 'Alyonka New Year chocolate box with your photo',
        ],
        'alyonka-yn-2' => [
            'az' => 'Alyonka Yeni il, qarlı gecə, şəkilli şokolad qutusu',
            'ru' => 'Новогодняя «Алёнка», снежная ночь, с вашим фото',
            'en' => 'Alyonka New Year, snowy night, photo chocolate box',
        ],
        'alyonka-qar-qiz' => [
            'az' => 'Alyonka «Qar qız», Yeni il üçün şəkilli şokolad',
            'ru' => '«Алёнка»-Снегурочка, шоколадная коробка с фото',
            'en' => 'Alyonka Snow Maiden, photo chocolate box',
        ],
        'kinder-yeni-il' => [
            'ru' => 'Новогодний Kinder с вашим фото, коробка шоколада',
            'en' => 'Kinder New Year chocolate box with your photo',
        ],
        'kinder-yeni-il-vol-2' => [
            'ru' => 'Новогодний Kinder 2, шоколадная коробка с фото',
            'en' => 'Kinder New Year 2, photo chocolate box',
        ],
        'kinder-yeni-il-vol-3' => [
            'ru' => 'Новогодний Kinder 3, шоколадная коробка с фото',
            'en' => 'Kinder New Year 3, photo chocolate box',
        ],
        'milka' => [
            'az' => 'Milka şokolad qutusu, öz şəklinizlə',
            'ru' => 'Коробка шоколада Milka с вашим фото',
            'en' => 'Milka chocolate box with your own photo',
        ],
        'alpen-gold' => [
            'az' => 'Alpen Gold şokolad qutusu, öz şəklinizlə',
            'ru' => 'Коробка шоколада Alpen Gold с вашим фото',
            'en' => 'Alpen Gold chocolate box with your own photo',
        ],
        // Each of these pairs carried one title between two pages.
        'burc-astronimiya' => [
            'az' => 'Ulduz xəritəsi, seçdiyiniz gecənin səması qutuda',
            'ru' => 'Карта звёздного неба на коробке шоколада',
            'en' => 'Star map chocolate box, the sky of your night',
        ],
        'burc-astronimiya-stars' => [
            'az' => 'Kosmos ulduz xəritəsi, Süd Yolu ilə şokolad qutusu',
            'ru' => 'Карта звёзд с Млечным Путём на коробке шоколада',
            'en' => 'Star map with the Milky Way, chocolate box',
        ],
        'love-is-blue2' => [
            'az' => 'Love is... mavi, skamyada cütlük, şokolad qutusu',
            'ru' => 'Love is... синий, пара на скамейке, коробка шоколада',
            'en' => 'Love is... blue, couple on a bench, chocolate box',
        ],
        'love-is-red3' => [
            'az' => 'Love is... qırmızı, 14 Fevral üçün şokolad qutusu',
            'ru' => 'Love is... красный, коробка шоколада на 14 февраля',
            'en' => 'Love is... red, Valentine’s Day chocolate box',
        ],
        'cici-bebe-sari2' => [
            'az' => 'Cici bebe sarı, üz kəsimi ilə şokolad qutusu',
            'ru' => 'Cici bebe, жёлтая, с вырезанным лицом с фото',
            'en' => 'Cici bebe yellow, chocolate box with your face',
        ],
        'teklif' => [
            'az' => 'Evlilik təklifi üçün şəkilli şokolad qutusu',
            'ru' => 'Предложение руки и сердца, коробка шоколада с фото',
            'en' => 'Marriage proposal chocolate box with your photos',
        ],
    ];

    /** What the thing is: a box with a photo, a mini bar, or a xonça chocolate. */
    public static function kind(Product $product): string
    {
        return match ($product->category) {
            MiniBox::CATEGORY => __('mini şokolad'),
            Xonca::CATEGORY => __('xonça şokoladı'),
            default => __('şəkilli şokolad qutusu'),
        };
    }

    public static function title(Product $product): string
    {
        return self::TITLES[$product->slug][Locale::current()]
            ?? trim($product->tr('name')) . ', ' . self::kind($product);
    }

    /**
     * A mini box is sold with its picture and its words already on it. All of
     * them carried one description, and it asked for the customer's own photo
     * — which there is nowhere to put. Null for every other design.
     */
    public static function miniText(Product $product): ?string
    {
        if ($product->category !== MiniBox::CATEGORY) {
            return null;
        }

        return '«' . trim($product->tr('name')) . '» — ' . __('hazır yazılı mini şokolad')
            . ($product->price ? ', ' . Price::format((float) $product->price) : '')
            . '. ' . __('Zarafatlı kiçik hədiyyə, Bakıda və bölgələrə çatdırılma.');
    }
}
