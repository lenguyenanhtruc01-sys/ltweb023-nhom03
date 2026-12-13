<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * MySQL/MariaDB cũ (explicit_defaults_for_timestamp=OFF, ví dụ MariaDB 10.4 của XAMPP) gắn
 * "ON UPDATE CURRENT_TIMESTAMP" vào cột TIMESTAMP NOT NULL đầu tiên của bảng, nên mỗi lần sửa dòng
 * thì hạn link payOS và giờ nhận trả bị ghi đè bằng giờ hiện tại. Khai báo DEFAULT tường minh để bỏ nó.
 */
return new class extends Migration
{
    private const COT = [
        'thanh_toan_coc' => 'het_han_luc',
        'kiem_tra_tra_do' => 'nhan_tra_luc',
    ];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::COT as $bang => $cot) {
            DB::statement("ALTER TABLE `$bang` MODIFY `$cot` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
        }
    }

    public function down(): void
    {
        // Không khôi phục hành vi tự ghi đè: đó là lỗi.
    }
};
