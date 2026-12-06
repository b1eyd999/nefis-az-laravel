<?php

use App\Models\StockMovement;
use App\Support\Accounting;
use Illuminate\Database\Migrations\Migration;

/**
 * The paper bought on 6 December 2026: four packs of 20 sheets, 20 ₼ for all
 * of it. The form took a pack for 50 sheets and 20 ₼ for the price of one, and
 * wrote down 450 sheets for 180 ₼. Only that very line is touched; if the
 * owner has put it right himself meanwhile, nothing matches.
 */
return new class extends Migration
{
    public function up(): void
    {
        $found = StockMovement::where('type', StockMovement::PURCHASE)
            ->where('quantity', 450)->where('amount', 180)
            ->whereBetween('created_at', ['2026-12-06 19:49:00', '2026-12-06 19:49:59'])
            ->get();

        if ($found->count() === 1) {
            Accounting::correctPurchase($found->first(), 4, 20, 20.00);
            echo "Purchase #{$found->first()->id} corrected: 80 for 20.\n";
        } else {
            echo "Purchase to correct not found: {$found->count()} match.\n";
        }
    }

    public function down(): void
    {
        // The wrong figures are not worth bringing back.
    }
};
