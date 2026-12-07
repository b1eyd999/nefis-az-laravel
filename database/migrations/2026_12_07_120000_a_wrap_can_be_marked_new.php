<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The owner decides which gift wraps wear the «Yeni» badge. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wrappings', function (Blueprint $table) {
            $table->boolean('is_new')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('wrappings', function (Blueprint $table) {
            $table->dropColumn('is_new');
        });
    }
};
