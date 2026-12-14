<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('coupon_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prediction_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('position')->default(1);
            $table->string('match_label', 150);
            $table->string('selection', 150);
            $table->string('status', 10)->default('pending');
            $table->timestamps();

            $table->index(['coupon_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupon_items');
    }
};
