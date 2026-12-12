<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phieu_thue', function (Blueprint $table) {
            // Mã giao dịch MoMo đã thu cọc; null khi nhân viên xác nhận cọc thủ công.
            $table->string('ma_giao_dich_momo', 32)->nullable()->after('coc_luc');
        });
    }

    public function down(): void
    {
        Schema::table('phieu_thue', function (Blueprint $table) {
            $table->dropColumn('ma_giao_dich_momo');
        });
    }
};
