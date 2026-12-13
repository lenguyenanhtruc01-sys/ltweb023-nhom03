<?php

// Chính sách phí khi trả đồ. Mọi khoản đều tính ở máy chủ, xem App\Services\NghiepVuPhieuThue.
return [
    'han_giu_cho_coc_gio' => 24,

    // Phí trễ mỗi ngày mỗi chiếc = hệ số × giá thuê ngày của chiếc đó.
    'he_so_phi_tre_ngay' => 1,

    // Phí theo tình trạng khi trả = tỷ lệ × tiền cọc mỗi chiếc.
    'ty_le_phi_tinh_trang' => [
        'tot' => 0,
        'hong_nhe' => 0.3,
        'hong_nang' => 0.7,
        'mat' => 1,
    ],

    // Nhắc khách khi phiếu đang thuê còn từng này ngày (hoặc ít hơn) đến hạn trả.
    'nhac_han_truoc_ngay' => 1,

    // Chính sách ưu đãi thuê theo lớp (số bộ tối thiểu => phần trăm giảm giá tiền thuê).
    'uu_dai_thue_theo_lop' => [
        10 => 10,
        20 => 15,
        35 => 20,
    ],
];
