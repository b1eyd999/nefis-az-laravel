<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * A gift-idea page written for one search: "ad günü hədiyyəsi", "подарок на
 * день рождения"… Azerbaijani pages live at /hediyye/{slug}, their Russian
 * versions at /podarki/{slug}; a Russian page points at its Azerbaijani twin
 * with `alt_of`, which pairs them for search engines and lends it the
 * designs. The owner writes them all in admin → Hədiyyə səhifələri.
 */
class GiftPage extends Model
{
    public const LOCALES = ['az' => 'Azərbaycanca', 'ru' => 'Rusca', 'en' => 'İngiliscə'];

    /** The New Year pages in every language, the one for people before the one for companies. */
    private const NEW_YEAR = [
        'yeni-il', 'na-novyy-god', 'new-year-gift',
        'korporativ-yeni-il', 'korporativnye-na-novyy-god', 'corporate-new-year-gifts',
    ];

    /** From, to (month and day), and the pages that lead between them. */
    private const SEASONS = [
        ['0101', '0214', ['14-fevral', '14-fevralya', 'valentines-day']],
        ['0215', '0308', ['8-mart', '8-marta', 'womens-day-8-march']],
        ['0309', '0321', ['novruz', 'na-novruz', 'novruz-gift']],
        ['0915', '1005', ['muellime', 'uchitelyu', 'teachers-day-gift']],
        ['1115', '1231', self::NEW_YEAR],
    ];

    /** How the slugs of the New Year designs begin. */
    private const NEW_YEAR_DESIGNS = ['kinder-yeni-il', 'alyonka-yn', 'alyonka-qar-qiz'];

    protected $fillable = [
        'slug', 'locale', 'alt_of', 'menu_label', 'link_text', 'emoji', 'title',
        'meta_title', 'meta_description', 'eyebrow', 'intro', 'body', 'faq',
        'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'faq' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /** The Azerbaijani page this one is a translation of. */
    public function alt(): BelongsTo
    {
        return $this->belongsTo(GiftPage::class, 'alt_of');
    }

    /** The translations pointing at this page. */
    public function alternates(): HasMany
    {
        return $this->hasMany(GiftPage::class, 'alt_of');
    }

    public function scopeShown(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeInLocale(Builder $query, string $locale): Builder
    {
        return $query->where('locale', $locale);
    }

    /**
     * The pages of one language as the site lists them: the owner's order,
     * except that the page of the coming holiday leads. The front page and
     * the footer show only the first few, so in his order a season's own page
     * was linked from neither just when people were searching for it.
     *
     * @return Collection<int, GiftPage>
     */
    public static function listed(string $locale): Collection
    {
        $pages = static::shown()->inLocale($locale)->get();
        $season = self::season(now()->format('md'));

        if ($season === []) {
            return $pages;
        }

        $first = array_flip($season);

        return $pages->sortBy(fn (GiftPage $page) => $first[$page->slug] ?? PHP_INT_MAX)->values();
    }

    /**
     * The slugs that lead on a day written «md»; none outside a season.
     *
     * @return array<int, string>
     */
    private static function season(string $day): array
    {
        foreach (self::SEASONS as [$from, $to, $slugs]) {
            if ($day >= $from && $day <= $to) {
                return $slugs;
            }
        }

        return [];
    }

    public function url(): string
    {
        return route(\App\Support\Locale::route('gifts.show', $this->locale), $this->slug);
    }

    public static function hubUrl(string $locale): string
    {
        return route(\App\Support\Locale::route('gifts.index', $locale));
    }

    /**
     * This page in another language. The Azerbaijani row is the original and
     * the translations hang off it, so the walk always goes through it. With
     * no translation written yet the reader lands on that language's hub
     * rather than on the home page, which at least keeps him among the ideas.
     */
    public function localisedUrl(string $locale): string
    {
        if ($this->locale === $locale) {
            return $this->url();
        }

        $root = $this->alt ?: $this;

        if ($root->locale === $locale) {
            return $root->is_active ? $root->url() : self::hubUrl($locale);
        }

        $twin = $root->alternates()->where('locale', $locale)->where('is_active', true)->first();

        return $twin?->url() ?? self::hubUrl($locale);
    }

    public function label(): string
    {
        return trim(($this->emoji ? $this->emoji . ' ' : '') . $this->menu_label);
    }

    /**
     * Link words with the search phrase in them: "Ad günü hədiyyəsi", but
     * "Sevgiliyə hədiyyə" after a label that already says "to whom". The
     * owner can write the words himself instead.
     */
    public function linkText(): string
    {
        if (filled($this->link_text)) {
            return $this->link_text;
        }

        return $this->menu_label . (preg_match('/[aə]$/u', $this->menu_label) ? ' hədiyyə' : ' hədiyyəsi');
    }

    public function metaTitle(): string
    {
        return $this->meta_title ?: $this->title . ' | Nefis';
    }

    public function metaDescription(): string
    {
        return $this->meta_description ?: \App\Support\Seo::snippet($this->intro);
    }

    /**
     * The designs this page offers: its own picks, else the Azerbaijani
     * twin's (so a translation needs no list of its own), else every design.
     * Only ones a customer can open.
     *
     * @return Collection<int, Product>
     */
    public function shownProducts(): Collection
    {
        $picked = $this->pickedProducts();
        if ($picked->isEmpty() && $this->alt) {
            $picked = $this->alt->pickedProducts();
        }

        $products = $picked->isNotEmpty()
            ? $picked
            : Product::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        // On a New Year page the New Year designs come before the all-year ones.
        if (in_array($this->slug, self::NEW_YEAR, true)) {
            $products = $products->sortBy(fn (Product $p) => Str::startsWith($p->slug, self::NEW_YEAR_DESIGNS) ? 0 : 1);
        }

        return $products->filter->isCustomizable()->values();
    }

    /** @return Collection<int, Product> */
    private function pickedProducts(): Collection
    {
        return $this->products()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    /** The article, written in Markdown; any HTML typed into it is dropped. */
    public function bodyHtml(): HtmlString
    {
        return new HtmlString(Str::markdown((string) $this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));
    }

    /** @return array<int, array{q: string, a: string}> */
    public function questions(): array
    {
        return array_values(array_filter((array) $this->faq, fn ($f) => is_array($f) && filled($f['q'] ?? null) && filled($f['a'] ?? null)));
    }

    /** "13 dizayn" / "13 designs" / "13 дизайнов", with the Russian ending the number asks for. */
    public function designCount(int $n): string
    {
        if ($this->locale === 'en') {
            return $n . ($n === 1 ? ' design' : ' designs');
        }

        if ($this->locale !== 'ru') {
            return $n . ' dizayn';
        }

        $last = $n % 10;
        $word = $n % 100 >= 11 && $n % 100 <= 14 ? 'дизайнов'
            : ($last === 1 ? 'дизайн' : ($last >= 2 && $last <= 4 ? 'дизайна' : 'дизайнов'));

        return $n . ' ' . $word;
    }

    /** The page's own words, in the language the page is written in. */
    public function words(): array
    {
        $was = app()->getLocale();
        app()->setLocale($this->locale);

        try {
            return [
                'home' => __('Ana səhifə'),
                'hub' => __('Hədiyyə fikirləri'),
                'designs' => __('Bu münasibətə uyğun dizaynlar'),
                'pick' => __('Dizayn seç'),
                'how' => __('Necə işləyir?'),
                'lede' => __('Birini seçin, şəklinizi yükləyin və sözlərinizi yazın, qutunun necə görünəcəyini dərhal görəcəksiniz.'),
                'fromPrice' => __('Qutu :price-dan'),
                'yours' => __('Öz şəkliniz və sözləriniz'),
                'delivery' => __('Bakıda və bölgələrə çatdırılma'),
                'faq' => __('Suallar'),
                'faqTitle' => __('Tez-tez soruşulan suallar'),
                'others' => __('Başqa hədiyyə fikirləri'),
                'all' => __('Bütün dizaynlara bax'),
            ];
        } finally {
            app()->setLocale($was);
        }
    }
}
