<?php

use App\Models\Chocolate;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «From 9 ₼» instead of «from 8.52 ₼»: the ordinary box was 6.90 and the
 * cheapest bar 1.62. The box takes the difference, so 9 ₼ is what is charged
 * and not only what is written. Only boxes at the ordinary 6.90 move: the
 * xonça sweets (no bar inside) and the one dearer design keep their prices.
 */
return new class extends Migration
{
    public function up(): void
    {
        $bar = (float) Chocolate::shown()->get()->map(fn (Chocolate $c) => $c->price())->filter(fn ($p) => $p > 0)->min();
        $box = round(9 - $bar, 2);

        // Far from what was measured: leave the prices for the owner.
        if ($bar <= 0 || $box < 6.90 || $box > 8) {
            echo "Box prices left alone: cheapest bar is {$bar}.\n";

            return;
        }

        $ids = Product::query()->whereBetween('price', [6.895, 6.905])->get()
            ->filter(fn (Product $p) => $p->needsChocolate())->modelKeys();

        $n = DB::table('products')->whereIn('id', $ids)->update(['price' => $box, 'updated_at' => now()]);
        echo "{$n} boxes: 6.90 -> {$box} (cheapest bar {$bar}).\n";
    }

    public function down(): void
    {
        // A price is the owner's to change back, in the admin.
    }
};
