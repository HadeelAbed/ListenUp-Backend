<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')
                ->constrained('teachers')
                ->cascadeOnDelete();
            $table->string('card_last_four', 4);
            $table->string('card_type'); // visa, mastercard, amex
            $table->string('expiry_month', 2);
            $table->string('expiry_year', 4);
            $table->string('cardholder_name');
            $table->string('payment_token')->nullable(); // توكن من بوابة الدفع
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('teacher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
