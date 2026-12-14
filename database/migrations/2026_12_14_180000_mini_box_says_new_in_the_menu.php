<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * «Yeni» beside Mini box in the menu. New sites get it from Menu::defaults();
 * this is for a menu the owner has already saved with the line in it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('settings')->where('key', 'menu_items')->first();
        $menu = $row ? json_decode((string) $row->value, true) : null;

        if (! is_array($menu) || ! isset($menu['minibox']) || filled($menu['minibox']['badge'] ?? '')) {
            return;
        }

        $menu['minibox']['badge'] = 'Yeni';
        DB::table('settings')->where('key', 'menu_items')
            ->update(['value' => json_encode($menu, JSON_UNESCAPED_UNICODE)]);
        Cache::forget('setting:menu_items');
    }

    public function down(): void {}
};
