<?php

namespace App\Support;

use App\Models\Product;

/**
 * The mini box: a small printed chocolate with a ready-made picture and a
 * line on it — «Bir öpüş borclusan!», «Telefonu qoy, görüşək!» — bought as
 * it is, one at a time, for 1.50 ₼.
 *
 * Nothing is typed onto it and no bar is chosen for it; the customer picks a
 * picture and a quantity. Which designs stand on the page is decided by the
 * category they are filed under, so the owner adds one in the admin by
 * choosing «Mini box» on it.
 */
class MiniBox
{
    /** The shelf these designs are filed under. */
    public const CATEGORY = 'mini-box';

    /** The designs on the shelf, in the owner's order. */
    public static function designs()
    {
        return Product::onTheShelf()
            ->where('category', self::CATEGORY)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    }

    /** There is a page worth showing only once a design is on it. */
    public static function ready(): bool
    {
        return Product::onTheShelf()->where('category', self::CATEGORY)->exists();
    }
}
