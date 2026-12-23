<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** «whatsapp_link» for an order from the short page the shop sends in WhatsApp. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'source')) {
            Schema::table('orders', fn (Blueprint $table) => $table->string('source', 30)->nullable()->index());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'source')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex(['source']);
                $table->dropColumn('source');
            });
        }
    }
};
