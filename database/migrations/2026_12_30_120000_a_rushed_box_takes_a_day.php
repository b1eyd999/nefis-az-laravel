<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A rushed order is ready within a day, not within a few hours. The gift
 * pages promised hours in their text and in their questions; only those
 * words change, the rest of each page stays as the owner has it.
 */
return new class extends Migration
{
    private const WORDS = [
        'bir neçə saat ərzində' => '1 gün ərzində',
        'в течение нескольких часов' => 'в течение 1 дня',
        'за несколько часов' => 'за 1 день',
        'within a few hours' => 'within 1 day',
    ];

    public function up(): void
    {
        foreach (DB::table('gift_pages')->get(['id', 'intro', 'body', 'meta_description', 'faq']) as $page) {
            $new = [];
            foreach (['intro', 'body', 'meta_description'] as $column) {
                $new[$column] = $page->{$column} === null ? null : strtr($page->{$column}, self::WORDS);
            }

            // Kept as JSON, where the letters may be written as codes.
            $faq = json_decode((string) $page->faq, true);
            $new['faq'] = $page->faq;
            if (is_array($faq)) {
                $said = $faq;
                array_walk_recursive($said, function (&$text) {
                    $text = is_string($text) ? strtr($text, self::WORDS) : $text;
                });
                if ($said !== $faq) {
                    $new['faq'] = json_encode($said, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }

            $changed = array_filter($new, fn ($value, $column) => $value !== $page->{$column}, ARRAY_FILTER_USE_BOTH);
            if ($changed) {
                DB::table('gift_pages')->where('id', $page->id)->update($changed + ['updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Words only; nothing to take back.
    }
};
