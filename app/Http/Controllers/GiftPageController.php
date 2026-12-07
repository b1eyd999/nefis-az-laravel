<?php

namespace App\Http\Controllers;

use App\Models\GiftPage;
use App\Models\Wrapping;
use App\Support\Letter;
use App\Support\LiveMaterials;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Gift ideas: the list of occasions, and one page per occasion with the
 * designs that suit it. Written for the searches people make — /hediyye in
 * Azerbaijani, /ru/podarki in Russian, /en/gifts in English — and each page
 * belongs to one language only.
 */
class GiftPageController extends Controller
{
    public function index(): View
    {
        $locale = Locale::current();
        $pages = GiftPage::listed($locale);

        // The hub exists in all three languages at a fixed address each, so the
        // layout's own hreflang loop is right for this page and it keeps none.
        return view('gifts.index', compact('pages', 'locale'));
    }

    public function show(GiftPage $giftPage): View|RedirectResponse
    {
        $locale = Locale::current();
        abort_unless($giftPage->is_active, 404);

        /* A gift page's slug is a translated word — /hediyye/sevgiliye,
           /ru/podarki/lyubimomu, /en/gifts/for-your-love — but the route
           finds a page by slug whatever language the address is in. So
           /en/gifts/sevgiliye resolves to the Azerbaijani page and used to
           be refused with a 404.
           Sixty-six such addresses were sitting in Search Console: links
           from before the slugs were translated, and anywhere a prefix was
           swapped without the word after it. Each of them names a page that
           does exist, so the answer is where it lives, not a dead end. The
           model already works out the right address, falling back to the
           hub when that language has no twin. */
        if ($giftPage->locale !== $locale) {
            return redirect($giftPage->localisedUrl($locale), 301);
        }

        // The database matches a slug whatever its case, so /hediyye/AD-GUNU
        // answers as well as the real address. One of them is the page.
        if ((string) request()->route()->originalParameter('giftPage') !== $giftPage->slug) {
            return redirect($giftPage->url(), 301);
        }

        $products = $giftPage->shownProducts();
        // The same figure the cards under it show: the box with its cheapest bar.
        $from = $products->map(fn ($p) => $p->priceFrom())->filter(fn ($p) => $p > 0)->min();
        $others = GiftPage::shown()->inLocale($locale)->whereKeyNot($giftPage->id)->get();

        // The same page in the other language, for readers and for search engines.
        $alternate = $giftPage->alt ?? $giftPage->alternates()->where('is_active', true)->first();
        if ($alternate && ! $alternate->is_active) {
            $alternate = null;
        }

        // What else can go with the box, only what is on sale now.
        $extras = array_values(array_filter([
            Wrapping::where('is_active', true)->exists()
                ? ['🎁', ...$this->extra($locale, 'wrap'), lroute('wrappings.index')] : null,
            Letter::enabled()
                ? ['💌', ...$this->extra($locale, 'letter'), lroute('letters.create')] : null,
            LiveMaterials::enabled()
                ? ['🎬', ...$this->extra($locale, 'live'), lroute('live.create')] : null,
        ]));

        return view('gifts.show', ['page' => $giftPage] + compact('products', 'from', 'others', 'extras', 'alternate'));
    }

    /** @return array{0: string, 1: string} the name and the line under it */
    private function extra(string $locale, string $key): array
    {
        $words = [
            'az' => [
                'wrap' => ['Hədiyyə qablaşdırması', 'Qutunu naxışlı kağıza büküb lentlə bağlayırıq.'],
                'letter' => [Letter::text('menu'), 'Qutunun içinə şəkil və sözlərinizlə polaroid məktub.'],
                'live' => ['Canlı şəkil', 'Telefonu qutudakı şəklə tutanda sizin videonuz oynayır.'],
            ],
            'ru' => [
                'wrap' => ['Подарочная упаковка', 'Заворачиваем коробку в узорную бумагу и перевязываем лентой.'],
                'letter' => ['Полароид-письмо', 'Письмо с вашим фото и словами, внутрь коробки.'],
                'live' => ['Живое фото', 'Наводите телефон на фото, и поверх играет ваше видео.'],
            ],
            'en' => [
                'wrap' => ['Gift wrapping', 'We wrap the box in patterned paper and tie it with a ribbon.'],
                'letter' => ['Polaroid letter', 'A letter with your photo and your words, inside the box.'],
                'live' => ['Live photo', 'Hold a phone over the photo and your video plays on top.'],
            ],
        ];

        return $words[$locale][$key];
    }
}
