<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * One order line's finished box cover, drawn at the design's full size.
 *
 * Nothing is stored as a picture. The order keeps what the customer gave: the
 * photos (already cut out where the design asked for it, because the cutting
 * happens in the customer's browser before the upload), how each one was
 * zoomed, turned and moved, the captions, and the night or the place. The
 * design keeps its artwork. This page puts the two together in the browser,
 * the same way the customer's preview did, and hands over a PNG.
 *
 * Its photos come from the full files on disk, not the 1600 px copy the
 * preview held in memory. The framing is kept as a share of the window, so
 * the bigger picture lands in exactly the same place.
 */
class CoverPrintController extends Controller
{
    public function show(OrderItem $item, ProductController $designs): View
    {
        $product = $item->product;
        abort_if($product === null, 404);

        $view = $designs->flatView($product);

        /* The photos and their framing are stored only for windows that
           asked for an upload. A sky or a map window took no file, so the
           k-th stored photo belongs to the k-th window that did. */
        $disk = Storage::disk('public');
        $stored = array_values($item->customer_photos ?? []);
        $frames = array_values($item->photo_frames ?? []);
        $photos = [];
        $missing = 0;
        $k = 0;
        foreach ($product->photoSlots->values() as $i => $slot) {
            if (! $slot->needsUpload()) {
                $photos[$i] = null;

                continue;
            }
            $path = $stored[$k] ?? null;
            $has = filled($path) && $disk->exists($path);
            $missing += $has ? 0 : 1;
            $photos[$i] = $has
                ? ['url' => route('order.file', ['item' => $item, 'which' => $k + 1]), 'frame' => $frames[$k] ?? null]
                : null;
            $k++;
        }

        return view('admin.cover-print', [
            'item' => $item,
            'view' => $view,
            'photos' => $photos,
            'texts' => array_values($item->custom_texts ?? []),
            'sky' => $item->star_map,
            'spot' => $item->street_map,
            'missing' => $missing,
            // The constellation names in the language the order was placed in.
            'lang' => in_array($item->order?->locale, ['ru', 'en'], true) ? $item->order->locale : 'la',
        ]);
    }
}
