
@extends('layouts.store')

@section('title', 'Phiếu thuê của tôi')

@section('content')

<section class="my-rentals-page">

    {{-- Tiêu đề trang --}}
    <header class="my-rentals-heading">
        <span class="costume-section-eyebrow">MY RENTAL HISTORY</span>
        <h1>Phiếu thuê của tôi</h1>
        <p>
            Theo dõi các trang phục bạn đã đặt thuê,
            thời gian thuê và tình trạng đơn hàng.
        </p>
    </header>

    {{-- Thống kê nhanh --}}
    <div class="my-rentals-overview">

        <div class="my-rentals-stat">
            <span class="my-rentals-stat__label">Tổng số phiếu</span>
            <strong>{{ $phieu->count() }}</strong>
        </div>

        <div class="my-rentals-stat">
            <span class="my-rentals-stat__label">Đang thuê</span>
            <strong>
                {{ $phieu->whereIn('trang_thai', ['da_coc', 'dang_thue'])->count() }}
            </strong>
        </div>

        <div class="my-rentals-stat">
            <span class="my-rentals-stat__label">Đã hoàn thành</span>
            <strong>{{ $phieu->where('trang_thai', 'da_tra')->count() }}</strong>
        </div>

    </div>

    {{-- Danh sách phiếu thuê --}}
    <div class="my-rentals-list">

        <div class="my-rentals-list__heading">
            <div>
                <span class="costume-section-eyebrow">YOUR ORDERS</span>
                <h2>Lịch sử thuê trang phục</h2>
            </div>

            <a href="{{ route('costumes.index') }}"
               class="my-rentals-explore">
                Thuê thêm trang phục →
            </a>
        </div>

        @forelse ($phieu as $p)

            @php
                // Màu trạng thái theo nghiệp vụ của nhóm
                $statusClass = match ($p->trang_thai) {
                    'cho_coc' => 'pending',
                    'da_coc' => 'deposited',
                    'dang_thue' => 'renting',
                    'da_tra' => 'returned',
                    'tra_tre' => 'late',
                    'mat_hong' => 'damaged',
                    'da_huy' => 'cancelled',
                    default => 'default',
                };

                // Tổng số lượng trong phiếu
                $totalQuantity = $p->chiTiet->sum('so_luong');
            @endphp

            <article class="rental-order-card">

                {{-- Đầu phiếu --}}
                <div class="rental-order-card__header">

                    <div class="rental-order-code">
                        <span>MÃ PHIẾU THUÊ</span>
                        <strong>#{{ $p->id }}</strong>

                        @if ($p->created_at)
                            <small>
                                Ngày tạo: {{ $p->created_at->format('d/m/Y') }}
                            </small>
                        @endif
                    </div>

                    <span class="rental-status rental-status--{{ $statusClass }}">
                        {{ $p->nhanTrangThai() }}
                    </span>

                </div>

                {{-- Danh sách trang phục --}}
                <div class="rental-order-products">

                    @foreach ($p->chiTiet as $ct)

                        <div class="rental-order-product">

                            <div class="rental-order-product__icon">
                                <span aria-hidden="true">✦</span>
                            </div>

                            <div class="rental-order-product__info">

                                <h3>
                                    {{ $ct->coTrangPhuc->mauTrangPhuc->ten
                                        ?? 'Trang phục không còn khả dụng' }}
                                </h3>

                                <p>
                                    Cỡ {{ $ct->coTrangPhuc->co ?? 'N/A' }}
                                    <span>·</span>
                                    Số lượng: {{ $ct->so_luong }}
                                </p>

                                <small>
                                    Giá thuê:
                                    {{ number_format($ct->gia_thue_ngay, 0, ',', '.') }} ₫/ngày
                                </small>

                            </div>

                        </div>

                    @endforeach

                </div>

                {{-- Thời gian thuê --}}
                <div class="rental-order-period">

                    <div>
                        <span>NGÀY BẮT ĐẦU</span>
                        <strong>{{ $p->tu_ngay->format('d/m/Y') }}</strong>
                    </div>

                    <span class="rental-order-period__arrow" aria-hidden="true">→</span>

                    <div>
                        <span>NGÀY KẾT THÚC</span>
                        <strong>{{ $p->den_ngay->format('d/m/Y') }}</strong>
                    </div>

                    <div class="rental-order-quantity">
                        <span>TỔNG SỐ LƯỢNG</span>
                        <strong>{{ $totalQuantity }} chiếc</strong>
                    </div>

                </div>

                {{-- Thông tin tiền --}}
                <div class="rental-order-payment">

                    <div>
                        <span>Tiền cọc đã nhận</span>
                        <strong>
                            {{ number_format($p->tien_coc_da_nhan, 0, ',', '.') }} ₫
                        </strong>
                    </div>

                    @if (in_array($p->trang_thai, ['da_tra', 'tra_tre', 'mat_hong'], true))

                        <div>
                            <span>Tổng phí phát sinh</span>
                            <strong>
                                {{ number_format($p->tong_phi, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                        <div>
                            <span>Tiền hoàn cọc</span>
                            <strong class="rental-order-money-positive">
                                {{ number_format($p->tien_hoan_coc, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                        <div>
                            <span>Tiền thu thêm</span>
                            <strong class="rental-order-money-warning">
                                {{ number_format($p->tien_thu_them, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                    @endif

                </div>

                {{-- Thao tác --}}
                <div class="rental-order-card__footer">

                    <span class="rental-order-footer-note">
                        {{ $p->nhanTrangThai() }}
                    </span>

                    @if ($p->trang_thai === 'cho_coc')

                        @if (($coc = $p->tienCocCanThu()) >= \App\Services\ThanhToanVNPay::TIEN_TOI_THIEU)
                            <form method="post" action="{{ route('rentals.orders.vnpay', $p) }}">
                                @csrf

                                <button type="submit" class="rental-order-pay">
                                    Đặt cọc qua VNPay ({{ number_format($coc, 0, ',', '.') }} ₫)
                                </button>
                            </form>

                            <form method="post" action="{{ route('rentals.orders.vnpay', $p) }}">
                                @csrf
                                <input type="hidden" name="cach" value="qr">

                                <button type="submit" class="rental-order-pay">
                                    Quét mã VNPAY-QR
                                </button>
                            </form>

                            @php
                                $linkDienThoai = URL::temporarySignedRoute('vnpay.mo', now()->addMinutes(15), ['phieu' => $p]);
                            @endphp
                            <details class="rental-order-qr">
                                <summary>Thanh toán trên điện thoại</summary>
                                <div class="rental-order-qr__code" role="img" aria-label="Mã QR mở trang thanh toán VNPay cho phiếu #{{ $p->id }}">
                                    {!! \App\Support\MaQr::svg($linkDienThoai) !!}
                                </div>
                                <p>Quét bằng camera điện thoại để mở trang thanh toán VNPay. Mã hết hạn sau 15 phút, tải lại trang để lấy mã mới.</p>
                                <p><a href="{{ $linkDienThoai }}">Hoặc mở link thanh toán</a></p>
                            </details>
                        @endif

                        <form
                            method="post"
                            action="{{ route('rentals.orders.cancel', $p) }}"
                            onsubmit="return confirm('Bạn có chắc chắn muốn hủy phiếu #{{ $p->id }} không?')"
                        >
                            @csrf

                            <button type="submit" class="rental-order-cancel">
                                Hủy phiếu thuê
                            </button>
                        </form>

                    @endif

                </div>

            </article>

        @empty

            <div class="my-rentals-empty">

                <span class="my-rentals-empty__icon" aria-hidden="true">
                    ♡
                </span>

                <h2>Bạn chưa có phiếu thuê nào</h2>

                <p>
                    Hãy khám phá bộ sưu tập và chọn những trang phục
                    phù hợp với dịp đặc biệt của bạn.
                </p>

                <a href="{{ route('costumes.index') }}">
                    Khám phá trang phục →
                </a>

            </div>

        @endforelse

    </div>

</section>

@endsection
