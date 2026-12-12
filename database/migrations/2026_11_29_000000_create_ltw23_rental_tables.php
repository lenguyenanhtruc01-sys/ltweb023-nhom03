<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('vai_tro', ['khach_hang', 'nhan_vien', 'quan_tri'])->default('khach_hang');
        });

        Schema::create('danh_muc', function (Blueprint $table) {
            $table->id();
            $table->string('ten');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('mau_trang_phuc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('danh_muc_id')->constrained('danh_muc')->restrictOnDelete();
            $table->string('ten');
            $table->string('slug')->unique();
            $table->text('mo_ta')->nullable();
            $table->timestamps();
        });

        Schema::create('co_trang_phuc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mau_trang_phuc_id')->constrained('mau_trang_phuc')->restrictOnDelete();
            $table->string('co', 20);
            $table->unsignedInteger('so_chiec');
            $table->unsignedBigInteger('gia_thue_ngay');
            $table->unsignedBigInteger('tien_coc');
            $table->timestamps();

            $table->unique(['mau_trang_phuc_id', 'co']);
        });

        Schema::create('anh_mau', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mau_trang_phuc_id')->constrained('mau_trang_phuc')->cascadeOnDelete();
            $table->string('duong_dan');
            $table->string('mo_ta_anh')->nullable();
            $table->unsignedInteger('thu_tu')->default(0);
            $table->timestamps();
        });

        Schema::create('phieu_thue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('khach_hang_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('nhan_vien_giao_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tu_ngay');
            $table->date('den_ngay');
            $table->timestamp('giao_luc')->nullable();
            $table->unsignedBigInteger('tien_coc_da_nhan')->default(0);
            $table->timestamp('coc_luc')->nullable();
            $table->enum('trang_thai', ['cho_coc', 'da_coc', 'dang_thue', 'da_tra', 'tra_tre', 'mat_hong'])
                ->default('cho_coc');
            $table->timestamps();

            $table->index(['trang_thai', 'tu_ngay', 'den_ngay']);
        });

        Schema::create('chi_tiet_phieu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phieu_thue_id')->constrained('phieu_thue')->cascadeOnDelete();
            $table->foreignId('co_trang_phuc_id')->constrained('co_trang_phuc')->restrictOnDelete();
            $table->unsignedInteger('so_luong');
            $table->unsignedBigInteger('gia_thue_ngay');
            $table->unsignedBigInteger('tien_coc_moi_chiec');
            $table->timestamps();

            $table->unique(['phieu_thue_id', 'co_trang_phuc_id']);
        });

        Schema::create('kiem_tra_tra_do', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chi_tiet_phieu_id')->constrained('chi_tiet_phieu')->restrictOnDelete();
            $table->foreignId('nhan_vien_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('nhan_tra_luc');
            $table->string('tinh_trang', 30);
            $table->unsignedInteger('so_luong');
            $table->unsignedInteger('so_ngay_tre')->default(0);
            $table->unsignedBigInteger('phi_tre')->default(0);
            $table->unsignedBigInteger('phi_hu_hong')->default(0);
            $table->text('ghi_chu')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kiem_tra_tra_do');
        Schema::dropIfExists('chi_tiet_phieu');
        Schema::dropIfExists('phieu_thue');
        Schema::dropIfExists('anh_mau');
        Schema::dropIfExists('co_trang_phuc');
        Schema::dropIfExists('mau_trang_phuc');
        Schema::dropIfExists('danh_muc');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('vai_tro');
        });
    }
};
