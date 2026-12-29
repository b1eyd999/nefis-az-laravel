<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A fourth way to get the box: the customer comes for it. Switched off until
 * the owner has written the address, the point on the map and the number.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('delivery_methods')->where('type', 'pickup')->exists()) {
            return;
        }

        DB::table('delivery_methods')->insert([
            'type' => 'pickup',
            'name' => 'Təhvil məntəqəsi',
            'description' => 'Hazır olanda özünüz götürürsünüz',
            'i18n' => json_encode([
                'ru' => ['name' => 'Точка выдачи', 'description' => 'Заберёте сами, когда заказ будет готов'],
                'en' => ['name' => 'Pickup point', 'description' => 'You collect it yourself when it is ready'],
            ], JSON_UNESCAPED_UNICODE),
            'price' => 0,
            'is_active' => false,
            'sort_order' => (int) DB::table('delivery_methods')->max('sort_order') + 1,
            'options' => json_encode((object) []),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Orders may already point at it; switched off in the admin instead.
    }
};
