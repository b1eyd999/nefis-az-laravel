<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Twelve new articles in all three languages, each with a cover made from the
 * shop's own designs.
 *
 * An article whose slug is already there is left exactly as it is, so a
 * second run, or the owner editing one in the admin meanwhile, changes
 * nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        $products = DB::table('products')->pluck('id', 'slug');

        foreach (require database_path('data/blog-2027-01.php') as $article) {
            if (DB::table('posts')->where('slug', $article['slug'])->exists()) {
                continue;
            }

            $cover = $this->cover($article['cover']);
            $id = $this->insert($article, 'az', null, $article['date'], $article['topic'], $article['emoji'], $cover);

            // Slug prefixes, not slugs; at most three designs from each.
            $rows = collect($article['designs'] ?? [])
                ->flatMap(fn (string $prefix) => $products
                    ->filter(fn (int $productId, string $slug) => str_starts_with($slug, $prefix))
                    ->take(3)->values())
                ->unique()
                ->map(fn (int $productId) => ['post_id' => $id, 'product_id' => $productId]);

            if ($rows->isNotEmpty()) {
                DB::table('post_product')->insert($rows->values()->all());
            }

            foreach (['ru', 'en'] as $locale) {
                if (empty($article[$locale])
                    || DB::table('posts')->where('slug', $article[$locale]['slug'])->exists()) {
                    continue;
                }

                // A translation shows its twin's designs, so it needs no list.
                $this->insert($article[$locale], $locale, $id, $article['date'],
                    $article[$locale]['topic'] ?? $article['topic'], $article['emoji'], $cover);
            }
        }
    }

    /** Onto the public disk under blog/, where the admin keeps its own uploads. */
    private function cover(string $file): ?string
    {
        $source = database_path('data/blog-covers/' . $file);

        if (! is_file($source)) {
            return null;
        }

        $path = 'blog/cover-' . $file;

        if (! Storage::disk('public')->put($path, file_get_contents($source))) {
            throw new RuntimeException("Could not write $path");
        }

        return $path;
    }

    private function insert(array $article, string $locale, ?int $twin, string $date, ?string $topic, ?string $emoji, ?string $cover): int
    {
        return DB::table('posts')->insertGetId([
            'slug' => $article['slug'],
            'locale' => $locale,
            'alt_of' => $twin,
            'topic' => $topic,
            'emoji' => $emoji,
            'cover' => $cover,
            'title' => $article['title'],
            'meta_title' => $article['meta_title'],
            'meta_description' => $article['meta_description'],
            'excerpt' => $article['excerpt'],
            'body' => $article['body'],
            'faq' => json_encode($article['faq'], JSON_UNESCAPED_UNICODE),
            'published_at' => $date,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $slugs = [];

        foreach (require database_path('data/blog-2027-01.php') as $article) {
            $slugs[] = $article['slug'];
            foreach (['ru', 'en'] as $locale) {
                if (! empty($article[$locale])) {
                    $slugs[] = $article[$locale]['slug'];
                }
            }
        }

        DB::table('posts')->whereIn('slug', $slugs)->delete();
    }
};
