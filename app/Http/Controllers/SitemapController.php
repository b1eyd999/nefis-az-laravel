<?php

namespace App\Http\Controllers;

use App\Models\GiftPage;
use App\Models\Post;
use App\Models\Product;
use App\Models\Review;
use App\Models\Wrapping;
use App\Support\Letter;
use App\Support\Locale;
use App\Support\LiveMaterials;
use App\Support\Media;
use App\Support\Seo;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * /sitemap.xml: every page a search engine should know about, with the
 * designs' pictures so they can turn up in image search too.
 *
 * The file is built entry by entry, each one guarded: one product with
 * something odd in the database is reported and left out instead of taking
 * the whole sitemap down.
 */
class SitemapController extends Controller
{
    /** @var array<int, string> */
    private array $xml = [];

    public function index(): Response
    {
        $products = $this->guard(fn () => Product::onTheShelf()
            ->orderBy('sort_order')->orderBy('name')->get()
            /* A mini box is ordered as it is, with nothing to fill in, yet it
               has its own page and picture worth finding in search. */
            ->filter(fn (Product $p) => $p->isCustomizable() || $p->category === \App\Support\MiniBox::CATEGORY)) ?? collect();
        $allGifts = $this->guard(fn () => GiftPage::shown()->get()) ?? collect();
        $allPosts = $this->guard(fn () => Post::shown()->get()) ?? collect();
        $azGifts = $allGifts->where('locale', 'az');
        $newest = $this->newest($products->concat($azGifts));
        $wraps = (bool) $this->guard(fn () => Wrapping::where('is_active', true)->exists());
        $letters = (bool) $this->guard(fn () => Letter::enabled());
        $live = (bool) $this->guard(fn () => LiveMaterials::enabled());
        $reviews = (bool) $this->guard(fn () => Review::shown()->exists());

        // Every language the shop offers, each page in its own address.
        foreach (Locale::published() as $locale) {
            $name = fn (string $route) => Locale::route($route, $locale);
            $gifts = $allGifts->where('locale', $locale);
            $posts = $allPosts->where('locale', $locale);

            $this->add(fn () => [route($name('home')), $newest]);
            $this->add(fn () => [route($name('designs.index')), $newest]);

            /* The three pages that answer a visitor before he buys. They are
               the ones people search for in words — "how does it work", "do
               you deliver outside Baku", "what is your number" — so they
               belong in the index however little they change. */
            $this->add(fn () => [route($name('info.how'))]);
            $this->add(fn () => [route($name('info.faq'))]);
            $this->add(fn () => [route($name('info.contact'))]);

            /* What the shop promises in writing. Someone deciding whether to
               hand over a card number searches for exactly these words —
               "ödəniş", "qaytarma", "məxfilik" — and until now the three pages
               that answer him were live but absent from the index. */
            $this->add(fn () => [route($name('legal.terms'))]);
            $this->add(fn () => [route($name('legal.privacy'))]);
            $this->add(fn () => [route($name('legal.refund'))]);

            /* Reviews, but only once one has been published: an empty page
               that says "be the first" is not worth a place in the index. */
            if ($reviews) {
                $this->add(fn () => [route($name('reviews.index'))]);
            }

            if ($gifts->isNotEmpty()) {
                $this->add(fn () => [GiftPage::hubUrl($locale), $this->newest($gifts)]);
                foreach ($gifts as $page) {
                    $this->add(fn () => [$page->url(), $this->changed($page)]);
                }
            }
            /* The blog, once there is something in it in this language. An
               article carries its cover into image search the way a design
               carries its photograph. */
            if ($posts->isNotEmpty()) {
                $this->add(fn () => [Post::hubUrl($locale), $this->newest($posts)]);
                foreach ($posts as $post) {
                    $this->add(fn () => [$post->url(), $this->changed($post), Media::url($post->cover)]);
                }
            }
            if ($wraps) {
                $this->add(fn () => [route($name('wrappings.index'))]);
            }
            if ($letters) {
                $this->add(fn () => [route($name('letters.create'))]);
            }
            if ($live) {
                $this->add(fn () => [route($name('live.create'))]);
            }
            if (\App\Support\CorporatePage::enabled()) {
                $this->add(fn () => [route($name('corporate.index'))]);
            }
            /* Only once there is something on it: a page that says "coming
               soon" is worth a menu line, not a place in the index. */
            if (\App\Support\Xonca::ready()) {
                $this->add(fn () => [route($name('xonca.index'))]);
            }
            if (\App\Support\MiniBox::ready()) {
                $this->add(fn () => [route($name('minibox.index'))]);
            }
            foreach ($products as $product) {
                $this->add(fn () => [
                    route($name('products.customize'), $product->slug),
                    $this->changed($product),
                    Media::url($product->catalogImage()),
                ]);
            }
        }

        $body = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n"
            . implode('', $this->xml)
            . '</urlset>' . "\n";

        return response($body)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * One <url>, from a closure giving [address, when it changed, picture].
     * Anything that throws is reported and skipped.
     */
    private function add(callable $entry): void
    {
        $this->guard(function () use ($entry) {
            [$loc, $lastmod, $image] = array_pad((array) $entry(), 3, null);

            $url = '  <url>' . "\n" . '    <loc>' . $this->text(Seo::canonical($loc)) . '</loc>' . "\n";
            if ($lastmod instanceof CarbonInterface) {
                $url .= '    <lastmod>' . $lastmod->toAtomString() . '</lastmod>' . "\n";
            }
            if (filled($image)) {
                $url .= '    <image:image>' . "\n"
                    . '      <image:loc>' . $this->text(Seo::canonical($image)) . '</image:loc>' . "\n"
                    . '    </image:image>' . "\n";
            }
            $this->xml[] = $url . '  </url>' . "\n";
        });
    }

    private function text(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Runs $fn, and on failure reports it and answers null rather than breaking the file. */
    private function guard(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * When a row was last touched, read past the model's date casting: a row
     * whose timestamp was never set (or holds MySQL's zero date) must not
     * bring the whole sitemap down.
     */
    private function changed(object $record): ?CarbonInterface
    {
        try {
            $raw = $record->getRawOriginal('updated_at') ?: $record->getRawOriginal('created_at');
            $date = filled($raw) ? Carbon::parse((string) $raw) : null;
        } catch (Throwable) {
            return null;
        }

        return $date && $date->year > 1971 ? $date : null;
    }

    /** @param Collection<int, object> $records */
    private function newest(Collection $records): ?CarbonInterface
    {
        return $records->map(fn (object $r) => $this->changed($r))->filter()->max();
    }
}
