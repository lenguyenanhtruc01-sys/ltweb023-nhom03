
@extends('layouts.store')

@section('title', 'Phiếu thuê của tôi')

@section('content')

<section class="my-rentals-page">

    {{-- Tiêu đề trang --}}
    <header class="my-rentals-heading">
        <span class="costume-section-eyebrow">LỊCH SỬ THUÊ ĐỒ</span>
        <h1>Phiếu thuê của tôi</h1>
        <p>
            Theo dõi các trang phục bạn đã đặt thuê,
            thời gian thuê và tình trạng đơn hàng.
        </p>
    </header>

    {{-- Thống kê nhanh --}}
    <div class="my-rentals-overview">

        <div class="my-rentals-stat my-rentals-stat--total">
            <div class="my-rentals-stat__head">
                <span class="my-rentals-stat__label">Tổng số phiếu</span>
                <span class="my-rentals-stat__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M6 3h9l4 4v14H6z"/>
                        <path d="M15 3v5h4M9 12h6M9 16h6"/>
                    </svg>
                </span>
            </div>
            <strong>{{ $phieu->count() }}</strong>
        </div>

        <div class="my-rentals-stat my-rentals-stat--deposited">
            <div class="my-rentals-stat__head">
                <span class="my-rentals-stat__label">Đã cọc – chờ nhận</span>
                <span class="my-rentals-stat__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>
            <strong>
                {{ $phieu->where('trang_thai', 'da_coc')->count() }}
            </strong>
        </div>

        <div class="my-rentals-stat my-rentals-stat--active">
            <div class="my-rentals-stat__head">
                <span class="my-rentals-stat__label">Đang thuê</span>
                <span class="my-rentals-stat__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M7 3v4M17 3v4M3 10h18"/>
                    </svg>
                </span>
            </div>
            <strong>
                {{ $phieu->where('trang_thai', 'dang_thue')->count() }}
            </strong>
        </div>

        <div class="my-rentals-stat my-rentals-stat--completed">
            <div class="my-rentals-stat__head">
                <span class="my-rentals-stat__label">Đã hoàn thành</span>
                <span class="my-rentals-stat__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M8.5 12.5l2.5 2.5 4.8-5.2"/>
                    </svg>
                </span>
            </div>
            <strong>{{ $phieu->whereIn('trang_thai', ['da_tra', 'tra_tre', 'mat_hong'])->count() }}</strong>
        </div>

    </div>

    {{-- Danh sách phiếu thuê --}}
    <div class="my-rentals-list">

        <div class="my-rentals-list__heading">
            <div>
                <span class="costume-section-eyebrow">ĐƠN THUÊ CỦA BẠN</span>
                <h2>Lịch sử thuê trang phục</h2>
            </div>

            <a href="{{ route('costumes.index') }}"
               class="my-rentals-explore">
                <span>Thuê thêm trang phục</span>
                <span aria-hidden="true">→</span>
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
                $isClosed = in_array($p->trang_thai, ['da_tra', 'tra_tre', 'mat_hong'], true);
                $coc = $p->trang_thai === 'cho_coc' ? $p->tienCocCanThu() : 0;
                $soNgayThue = max(1, (int) $p->tu_ngay->diffInDays($p->den_ngay) + 1);
                $tongTienThue = (int) $p->chiTiet->sum(
                    fn ($ct) => (int) $ct->so_luong * (int) $ct->gia_thue_ngay * $soNgayThue
                );
                $kiemTra = $isClosed
                    ? $p->chiTiet->flatMap(fn ($ct) => $ct->kiemTraTraDo ?? collect())
                    : collect();
                $tongPhiTre = (int) $kiemTra->sum('phi_tre');
                $tongPhiHuHong = (int) $kiemTra->sum('phi_hu_hong');
                $soNgayTre = (int) ($kiemTra->max('so_ngay_tre') ?? 0);
            @endphp

            <article class="rental-order-card rental-order-card--{{ $statusClass }}">

                {{-- Đầu phiếu --}}
                <div class="rental-order-card__header">

                    <div class="rental-order-code">
                        <span>MÃ PHIẾU THUÊ</span>
                        <div class="rental-order-code__row">
                            <strong>#{{ $p->id }}</strong>

                            @if ($p->created_at)
                                <small>
                                    Ngày tạo: {{ $p->created_at->format('d/m/Y') }}
                                </small>
                            @endif
                        </div>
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

                                <p class="rental-order-product__meta">
                                    <span class="rental-order-chip">Cỡ {{ $ct->coTrangPhuc->co ?? 'Không rõ' }}</span>
                                    <span class="rental-order-chip">Số lượng: {{ $ct->so_luong }}</span>
                                </p>

                            </div>

                            <small class="rental-order-product__price">
                                <span>Giá thuê:</span>
                                <strong>{{ number_format($ct->gia_thue_ngay, 0, ',', '.') }} ₫/ngày</strong>
                            </small>

                        </div>

                    @endforeach

                </div>

                {{-- Thời gian thuê --}}
                <div class="rental-order-period">

                    <div class="rental-order-period__item">
                        <span>NGÀY BẮT ĐẦU</span>
                        <strong>{{ $p->tu_ngay->format('d/m/Y') }}</strong>
                    </div>

                    <span class="rental-order-period__arrow" aria-hidden="true">→</span>

                    <div class="rental-order-period__item">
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

                    @if ($p->trang_thai === 'cho_coc')
                        <div class="rental-order-payment__item">
                            <span>Tổng tiền thuê ({{ $soNgayThue }} ngày)</span>
                            <strong>
                                {{ number_format($tongTienThue, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                        <div class="rental-order-payment__item">
                            <span>Tiền cọc cần đóng</span>
                            <strong>
                                {{ number_format($coc, 0, ',', '.') }} ₫
                            </strong>
                        </div>
                    @endif

                    <div class="rental-order-payment__item">
                        <span>Tiền cọc đã nhận</span>
                        <strong>
                            {{ number_format($p->tien_coc_da_nhan, 0, ',', '.') }} ₫
                        </strong>
                    </div>

                    @if ($isClosed)

                        <div class="rental-order-payment__item">
                            <span>Phí trễ{{ $soNgayTre > 0 ? " ({$soNgayTre} ngày)" : '' }}</span>
                            <strong>
                                {{ number_format($tongPhiTre, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                        <div class="rental-order-payment__item">
                            <span>Phí hư hỏng</span>
                            <strong>
                                {{ number_format($tongPhiHuHong, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                        <div class="rental-order-payment__item">
                            <span>Tổng phí phát sinh</span>
                            <strong>
                                {{ number_format($p->tong_phi, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                        <div class="rental-order-payment__item">
                            <span>Tiền hoàn cọc</span>
                            <strong class="rental-order-money-positive">
                                {{ number_format($p->tien_hoan_coc, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                        <div class="rental-order-payment__item">
                            <span>Tiền thu thêm</span>
                            <strong class="rental-order-money-warning">
                                {{ number_format($p->tien_thu_them, 0, ',', '.') }} ₫
                            </strong>
                        </div>

                    @endif

                </div>

                {{-- Thao tác --}}
                @if ($p->trang_thai === 'cho_coc')
                    <div class="rental-order-card__footer">

                        <div class="rental-order-actions">
                            @if ($coPayOS && $coc > 0)
                                <form class="rental-order-action-form" method="post" action="{{ route('rentals.deposit.store', $p) }}" data-khoa-gui>
                                    @csrf
                                    <button type="submit" class="rental-order-pay">
                                        <svg class="rental-order-pay__icon" viewBox="0 0 24 24" aria-hidden="true">
                                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                                            <path d="M14 14h3v3h-3zM18 18h3v3h-3zM21 14v2M14 20h2"/>
                                        </svg>
                                        <span>Đặt cọc qua QR payOS ({{ number_format($coc, 0, ',', '.') }} ₫)</span>
                                    </button>
                                </form>
                            @elseif ($coc > 0)
                                <p class="rental-order-footer-note rental-order-store-note">Vui lòng đặt cọc tại cửa hàng.</p>
                            @endif

                            <form
                                class="rental-order-action-form"
                                method="post"
                                action="{{ route('rentals.orders.cancel', $p) }}"
                                onsubmit="return confirm('Bạn có chắc chắn muốn hủy phiếu #{{ $p->id }} không?')"
                                data-khoa-gui
                            >
                                @csrf

                                <button type="submit" class="rental-order-cancel" aria-label="Hủy phiếu thuê #{{ $p->id }}">
                                    Hủy phiếu thuê
                                </button>
                            </form>
                        </div>

                    </div>
                @endif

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
