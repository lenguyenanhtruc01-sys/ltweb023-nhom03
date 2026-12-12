@extends('layouts.store')

@section('title', 'Đặt cọc thuê trang phục')

@section('content')
    @php
        $thongBao = [
            'cho_thanh_toan' => 'Đang chờ payOS xác nhận chuyển khoản…',
            'da_thanh_toan' => 'Đã đặt cọc thành công!',
            'da_huy' => 'Yêu cầu thanh toán đã hủy.',
            'het_han' => 'Mã thanh toán đã hết hạn.',
            'can_doi_soat' => 'Khoản chuyển cần đối soát. Vui lòng liên hệ cửa hàng trước khi thanh toán lại.',
            'phieu_da_xu_ly' => 'Phiếu đã được xử lý. Hãy xem trạng thái trong danh sách phiếu thuê.',
        ];
        $statusTone = match ($trangThai) {
            'cho_thanh_toan' => 'pending',
            'da_thanh_toan' => 'success',
            'da_huy', 'het_han' => 'muted',
            'can_doi_soat' => 'warning',
            default => 'info',
        };
    @endphp

    <section class="dat-coc-page">
        <article class="dat-coc-card dat-coc-card--{{ $statusTone }}">
            <header class="dat-coc-header">
                <span class="costume-section-eyebrow dat-coc-eyebrow">THANH TOÁN ĐẶT CỌC · PAYOS</span>
                <h1 class="dat-coc-title">Đặt cọc phiếu #{{ $phieu->id }}</h1>

                <p class="dat-coc-amount">
                    <span class="dat-coc-amount__label">Số tiền cọc</span>
                    <strong class="dat-coc-amount__value">{{ number_format($giaoDich->so_tien, 0, ',', '.') }} đ</strong>
                </p>

                <div class="dat-coc-status-wrap">
                    <p id="trang-thai-dat-coc" class="notice dat-coc-status dat-coc-status--{{ $statusTone }}" role="status">{{ $thongBao[$trangThai] }}</p>
                </div>
            </header>

            <div class="dat-coc-body">
                @if ($trangThai === 'cho_thanh_toan' && $giaoDich->checkout_url !== null)
                    <div class="dat-coc-qr-panel">
                        @if ($giaoDich->qr_code !== null)
                            <div class="dat-coc-qr-frame">
                                <div class="rental-order-qr__code dat-coc-qr__code" role="img" aria-label="Mã QR đặt cọc payOS cho phiếu #{{ $phieu->id }}">
                                    {!! \App\Support\MaQr::svg($giaoDich->qr_code, 220) !!}
                                </div>
                            </div>

                            <div class="dat-coc-guide">
                                <h2 class="dat-coc-guide__title">Quét bằng app ngân hàng hoặc MoMo</h2>
                                <ol class="dat-coc-steps">
                                    <li>
                                        <span class="dat-coc-steps__num" aria-hidden="true">1</span>
                                        <span>Mở ứng dụng ngân hàng hoặc MoMo, chọn mục Quét mã QR.</span>
                                    </li>
                                    <li>
                                        <span class="dat-coc-steps__num" aria-hidden="true">2</span>
                                        <span>Quét mã QR trên màn hình — số tiền và nội dung cọc được điền sẵn.</span>
                                    </li>
                                    <li>
                                        <span class="dat-coc-steps__num" aria-hidden="true">3</span>
                                        <span>Hoàn tất chuyển khoản; trang sẽ tự cập nhật khi payOS xác nhận.</span>
                                    </li>
                                </ol>
                            </div>
                        @endif

                        <p class="dat-coc-primary-wrap">
                            <a class="dat-coc-btn dat-coc-btn--primary" href="{{ $giaoDich->checkout_url }}">Mở trang thanh toán payOS <span class="dat-coc-btn__arrow" aria-hidden="true">→</span></a>
                        </p>
                    </div>
                @endif

                <div class="dat-coc-footer">
                    @if ($phieu->trang_thai === 'cho_coc' && in_array($trangThai, ['cho_thanh_toan', 'da_huy', 'het_han'], true))
                        <form class="inline-form dat-coc-retry-form" method="post" action="{{ route('rentals.deposit.store', $phieu) }}">
                            @csrf
                            <button type="submit" class="dat-coc-btn dat-coc-btn--secondary">{{ $trangThai === 'cho_thanh_toan' ? 'Kiểm tra lại với payOS' : 'Tạo mã QR mới' }}</button>
                        </form>
                    @endif

                    <p class="dat-coc-back-wrap">
                        <a class="dat-coc-back" href="{{ route('rentals.orders') }}"><span class="dat-coc-back__arrow" aria-hidden="true">←</span> Về phiếu thuê của tôi</a>
                    </p>
                </div>
            </div>
        </article>
    </section>

    @if ($trangThai === 'cho_thanh_toan')
        <script>
            const trangThaiDatCoc = document.getElementById('trang-thai-dat-coc');
            const kiemTraDatCoc = async () => {
                try {
                    const phanHoi = await fetch(@js(route('rentals.deposit.show', $giaoDich, false)), {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                        signal: AbortSignal.timeout(5000),
                    });
                    if (phanHoi.status === 401 || phanHoi.status === 403) {
                        trangThaiDatCoc.textContent = 'Phiên đăng nhập đã hết. Hãy đăng nhập lại để xem trạng thái cọc.';
                        return;
                    }
                    if (phanHoi.ok) {
                        const ketQua = await phanHoi.json();
                        if (ketQua.trang_thai !== 'cho_thanh_toan') {
                            window.location.reload();
                            return;
                        }
                    }
                } catch {
                    // Kết nối có thể gián đoạn trong khi chờ xác nhận.
                }
                window.setTimeout(kiemTraDatCoc, 3000);
            };
            window.setTimeout(kiemTraDatCoc, 3000);
        </script>
    @endif
@endsection
