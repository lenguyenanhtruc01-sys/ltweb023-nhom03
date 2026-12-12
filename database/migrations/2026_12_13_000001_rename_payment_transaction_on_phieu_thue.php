<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cổng thanh toán chuyển từ MoMo sang VNPay: cột mã giao dịch dùng chung cho cổng đang dùng.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phieu_thue', function (Blueprint $table) {
            $table->renameColumn('ma_giao_dich_momo', 'ma_giao_dich_coc');
        });
    }

    public function down(): void
    {
        Schema::table('phieu_thue', function (Blueprint $table) {
            $table->renameColumn('ma_giao_dich_coc', 'ma_giao_dich_momo');
        });
    }
};
