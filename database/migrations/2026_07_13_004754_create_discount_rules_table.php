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
        Schema::create('discount_rules', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('kategori')->default('transaction'); // item, tiering, bogo, transaction
            $table->string('tipe'); // persentase, nominal, harga_baru
            $table->decimal('nilai', 15, 2);
            $table->uuid('product_id')->nullable();
            
            // Limit diskon per item / Maksimum produk terdiskon
            $table->integer('max_qty')->nullable(); 
            
            // Tiering & BOGO
            $table->integer('min_qty')->default(0); // Syarat jumlah minimal beli (tiering / buy_qty bogo)
            $table->integer('get_qty')->default(0); // Syarat jumlah get (bogo)
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('discount_rules');
    }
};
