<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('merchant');
            $table->string('vat_number', 20)->nullable();
            $table->date('invoice_date');
            $table->decimal('subtotal', 12, 2)->nullable();
            $table->decimal('vat_amount', 12, 2)->nullable();
            $table->decimal('total', 12, 2);
            $table->string('currency', 3)->default('SAR');
            $table->string('category', 30)->index();
            $table->json('items')->nullable();
            $table->string('receipt_path')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->json('review_notes')->nullable();
            $table->timestamps();

            $table->index('invoice_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
