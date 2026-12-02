<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money the owner writes down himself, day by day: cash for a box sold over
 * WhatsApp, a transfer to his card, anything that did not come through the
 * site's own checkout. The day's spending goes on to `expenses` as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('incomes')) {
            Schema::create('incomes', function (Blueprint $table) {
                $table->id();
                $table->date('received_on')->index();
                $table->string('category', 60);
                $table->decimal('amount', 10, 2);
                $table->string('note')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
