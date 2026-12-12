<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thanh_toan_coc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phieu_thue_id')->constrained('phieu_thue')->restrictOnDelete();
            $table->unsignedBigInteger('order_code')->unique();
            $table->unsignedBigInteger('so_tien');
            $table->string('trang_thai', 24)->index();
            $table->string('payment_link_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->unsignedBigInteger('so_tien_da_nhan')->nullable();
            $table->string('ma_tham_chieu')->nullable();
            $table->timestamp('het_han_luc');
            $table->timestamp('nhan_luc')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thanh_toan_coc');
    }
};
