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
    @endphp

    <h1>Đặt cọc phiếu #{{ $phieu->id }}</h1>
    <p>Số tiền cọc <strong>{{ number_format($giaoDich->so_tien, 0, ',', '.') }} đ</strong></p>
    <p id="trang-thai-dat-coc" class="notice" role="status">{{ $thongBao[$trangThai] }}</p>

    @if ($trangThai === 'cho_thanh_toan' && $giaoDich->checkout_url !== null)
        @if ($giaoDich->qr_code !== null)
            <div class="rental-order-qr__code" role="img" aria-label="Mã QR đặt cọc payOS cho phiếu #{{ $phieu->id }}">
                {!! \App\Support\MaQr::svg($giaoDich->qr_code, 220) !!}
            </div>
        @endif
        <p><a href="{{ $giaoDich->checkout_url }}">Mở trang thanh toán payOS</a></p>
    @endif

    @if ($phieu->trang_thai === 'cho_coc' && in_array($trangThai, ['cho_thanh_toan', 'da_huy', 'het_han'], true))
        <form class="inline-form" method="post" action="{{ route('rentals.deposit.store', $phieu) }}">
            @csrf
            <button type="submit">{{ $trangThai === 'cho_thanh_toan' ? 'Kiểm tra lại với payOS' : 'Tạo mã QR mới' }}</button>
        </form>
    @endif
    <p><a href="{{ route('rentals.orders') }}">Về phiếu thuê của tôi</a></p>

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
