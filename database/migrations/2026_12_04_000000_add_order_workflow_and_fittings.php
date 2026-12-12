<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phieu_thue', function (Blueprint $table) {
            $table->enum('trang_thai', ['cho_coc', 'da_coc', 'dang_thue', 'da_tra', 'tra_tre', 'mat_hong', 'da_huy'])
                ->default('cho_coc')->change();
            $table->timestamp('huy_luc')->nullable();
            $table->timestamp('tra_luc')->nullable();
            $table->unsignedBigInteger('tong_phi')->default(0);
            $table->unsignedBigInteger('tien_hoan_coc')->default(0);
            $table->unsignedBigInteger('tien_thu_them')->default(0);
        });

        Schema::create('lich_thu_do', function (Blueprint $table) {
            $table->id();
            $table->foreignId('khach_hang_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('mau_trang_phuc_id')->nullable()->constrained('mau_trang_phuc')->nullOnDelete();
            $table->dateTime('hen_luc');
            $table->string('ghi_chu', 500)->nullable();
            $table->enum('trang_thai', ['cho_xac_nhan', 'da_xac_nhan'])->default('cho_xac_nhan');
            $table->timestamps();

            $table->index('hen_luc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_thu_do');

        Schema::table('phieu_thue', function (Blueprint $table) {
            $table->dropColumn(['huy_luc', 'tra_luc', 'tong_phi', 'tien_hoan_coc', 'tien_thu_them']);
            $table->enum('trang_thai', ['cho_coc', 'da_coc', 'dang_thue', 'da_tra', 'tra_tre', 'mat_hong'])
                ->default('cho_coc')->change();
        });
    }
};
