<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thanh toán cọc phiếu #{{ $phieu->id }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #f4f6f8; color: #1f2933; }
        .the { max-width: 22rem; margin: 1rem; padding: 2rem 1.5rem; border-radius: 0.8rem; background: #fff; text-align: center; box-shadow: 0 4px 16px rgb(0 0 0 / 8%); }
        .dau { width: 4rem; height: 4rem; margin: 0 auto 1rem; border-radius: 50%; display: grid; place-items: center; font-size: 2rem; color: #fff; }
        .ok { background: #1f9d55; }
        .loi { background: #c0392b; }
        h1 { font-size: 1.25rem; margin: 0 0 0.5rem; }
        p { margin: 0.3rem 0; }
    </style>
</head>
<body>
    <main class="the">
        @if ($phieu->trang_thai === 'cho_coc')
            <div class="dau loi" aria-hidden="true">!</div>
            <h1>Chưa ghi nhận được cọc</h1>
            <p>Phiếu #{{ $phieu->id }} vẫn đang chờ cọc. Vui lòng quét lại mã mới.</p>
        @elseif ($phieu->coc_luc && $phieu->trang_thai !== 'da_huy')
            <div class="dau ok" aria-hidden="true">✓</div>
            <h1>Thanh toán thành công</h1>
            <p>Đã nhận cọc {{ number_format($phieu->tien_coc_da_nhan, 0, ',', '.') }} ₫ cho phiếu #{{ $phieu->id }}.</p>
            <p><small>Thanh toán giả lập để demo, không trừ tiền thật.</small></p>
        @else
            <div class="dau loi" aria-hidden="true">!</div>
            <h1>Phiếu không còn chờ cọc</h1>
            <p>Phiếu #{{ $phieu->id }} đã bị hủy hoặc không cần thanh toán.</p>
        @endif
    </main>
</body>
</html>
