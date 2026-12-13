@extends('layouts.operations')

@section('eyebrow', 'Vận hành quầy giao nhận')
@section('title', 'Giao nhận trang phục')
@section('description', 'Theo dõi lịch giao và nhận trả tại cửa hàng.')

@section('heading-actions')
    <form class="filters" method="get" action="{{ route('rentals.handover') }}">
        <label for="ngay">
            Xem ngày
            <input id="ngay" type="date" name="ngay" value="{{ $ngay->toDateString() }}">
        </label>
        <button type="submit" class="ops-btn ops-btn--primary">Xem</button>
    </form>
@endsection

@section('content')
    @php
        $bang = [
            ['id' => 'sec-cho-coc', 'tieu_de' => 'Chờ xác nhận cọc', 'ds' => $choCoc, 'route' => 'staff.deposit', 'nut' => 'Xác nhận đã nhận cọc'],
            ['id' => 'sec-can-giao', 'tieu_de' => 'Phiếu cần giao', 'ds' => $canGiao, 'route' => 'staff.deliver', 'nut' => 'Đã giao đồ'],
            ['id' => 'sec-can-nhan', 'tieu_de' => 'Phiếu đang thuê', 'ds' => $canNhan, 'route' => 'staff.return.form', 'nut' => 'Kiểm tra trả đồ'],
        ];
    @endphp

    <nav class="ops-summary-strip" aria-label="Tổng quan nhanh ngày {{ $ngay->format('d/m/Y') }}">
        @if ($cocCanDoiSoat->isNotEmpty())
            <a class="ops-summary-card ops-summary-card--alert" href="#sec-doi-soat">
                <span class="ops-summary-card__label">Cần đối soát payOS</span>
                <span class="ops-summary-card__value">{{ $cocCanDoiSoat->count() }}</span>
            </a>
        @endif
        <a class="ops-summary-card" href="#sec-cho-coc">
            <span class="ops-summary-card__label">Chờ xác nhận cọc</span>
            <span class="ops-summary-card__value">{{ $choCoc->count() }}</span>
        </a>
        <a class="ops-summary-card" href="#sec-can-giao">
            <span class="ops-summary-card__label">Phiếu cần giao</span>
            <span class="ops-summary-card__value">{{ $canGiao->count() }}</span>
        </a>
        <a class="ops-summary-card" href="#sec-can-nhan">
            <span class="ops-summary-card__label">Phiếu đến hạn trả</span>
            <span class="ops-summary-card__value">{{ $canNhan->where('den_ngay', '<=', $ngay)->count() }}</span>
        </a>
        <a class="ops-summary-card" href="#sec-lich-thu">
            <span class="ops-summary-card__label">Lịch thử đồ ({{ $ngay->format('d/m') }})</span>
            <span class="ops-summary-card__value">{{ $lichThu->count() }}</span>
        </a>
    </nav>

    <div class="handover-panels">
        @if ($cocCanDoiSoat->isNotEmpty())
            <section id="sec-doi-soat" class="panel panel--alert" aria-labelledby="payos-reconcile-title">
                <div class="panel__head">
                    <div class="panel__head-text">
                        <h2 id="payos-reconcile-title">Tiền cọc payOS cần đối soát</h2>
                        <p class="panel__sub">Các giao dịch lệch số tiền hoặc phiếu đã hủy cần kiểm tra lại trước khi xử lý.</p>
                    </div>
                    <span class="ops-status ops-status--warning">Cần đối soát · {{ $cocCanDoiSoat->count() }}</span>
                </div>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Tiền cọc cần đối soát">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Phiếu</th>
                                <th scope="col">Mã đơn payOS</th>
                                <th scope="col">Mã giao dịch ngân hàng</th>
                                <th scope="col" class="number">Đã nhận</th>
                                <th scope="col" class="number">Cọc dự kiến</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cocCanDoiSoat as $giaoDich)
                                <tr>
                                    <td><span class="ops-order-id">#{{ $giaoDich->phieu_thue_id }}</span></td>
                                    <td><span class="ops-mono">{{ $giaoDich->order_code }}</span></td>
                                    <td>
                                        @if ($giaoDich->ma_tham_chieu)
                                            <span class="ops-mono">{{ $giaoDich->ma_tham_chieu }}</span>
                                        @else
                                            <span class="ops-status ops-status--neutral">Chưa có</span>
                                        @endif
                                    </td>
                                    <td class="number">{{ number_format($giaoDich->so_tien_da_nhan, 0, ',', '.') }} ₫</td>
                                    <td class="number">{{ number_format($giaoDich->so_tien, 0, ',', '.') }} ₫</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @foreach ($bang as $b)
            <section id="{{ $b['id'] }}" class="panel" aria-labelledby="{{ $b['id'] }}-title">
                <div class="panel__head">
                    <div class="panel__head-text">
                        <h2 id="{{ $b['id'] }}-title">{{ $b['tieu_de'] }}</h2>
                    </div>
                    <span class="ops-count-pill">({{ $b['ds']->count() }})</span>
                </div>
                <div class="table-wrap" tabindex="0" role="region" aria-label="{{ $b['tieu_de'] }}">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Mã phiếu</th>
                                <th scope="col">Khách hàng</th>
                                <th scope="col">Mẫu và cỡ</th>
                                <th scope="col">Ngày thuê</th>
                                <th scope="col" class="number">Tiền cọc</th>
                                <th scope="col">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($b['ds'] as $p)
                                <tr>
                                    <td><span class="ops-order-id">#{{ $p->id }}</span></td>
                                    <td class="ops-cell-wrap">{{ $p->khachHang->name }}</td>
                                    <td>
                                        <ul class="ops-item-list">
                                            @foreach ($p->chiTiet as $ct)
                                                <li>{{ $ct->coTrangPhuc->mauTrangPhuc->ten }} · cỡ {{ $ct->coTrangPhuc->co }} × {{ $ct->so_luong }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>
                                        <div class="ops-cell-date">
                                            <span>{{ $p->tu_ngay->format('d/m/Y') }} – {{ $p->den_ngay->format('d/m/Y') }}</span>
                                            @if ($b['route'] === 'staff.return.form')
                                                @if ($p->den_ngay->lt($ngay))
                                                    <span class="ops-status ops-status--error">Quá hạn</span>
                                                @elseif ($p->den_ngay->eq($ngay))
                                                    <span class="ops-status ops-status--warning">Đến hạn</span>
                                                @else
                                                    <span class="ops-status ops-status--neutral">Đang thuê</span>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                    <td class="number">{{ number_format($p->trang_thai === 'cho_coc' ? $p->tienCocCanThu() : $p->tien_coc_da_nhan, 0, ',', '.') }} ₫</td>
                                    <td>
                                        @if ($b['route'] === 'staff.return.form')
                                            <a
                                                class="ops-btn ops-btn--primary ops-btn--sm"
                                                href="{{ route($b['route'], $p) }}"
                                                aria-label="{{ $b['nut'] }} phiếu #{{ $p->id }} – {{ $p->khachHang->name }}"
                                            >{{ $b['nut'] }}</a>
                                        @else
                                            <form class="inline-form" method="post" action="{{ route($b['route'], $p) }}" data-khoa-gui>
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="ops-btn ops-btn--primary ops-btn--sm"
                                                    aria-label="{{ $b['nut'] }} cho phiếu #{{ $p->id }} – {{ $p->khachHang->name }}"
                                                >{{ $b['nut'] }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr class="ops-empty-row"><td colspan="6">Không có phiếu.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        <section id="sec-lich-thu" class="panel" aria-labelledby="sec-lich-thu-title">
            <div class="panel__head">
                <div class="panel__head-text">
                    <h2 id="sec-lich-thu-title">Lịch thử đồ</h2>
                    <p class="panel__sub">Danh sách khách đặt hẹn thử trang phục ngày {{ $ngay->format('d/m/Y') }}.</p>
                </div>
                <span class="ops-count-pill">({{ $lichThu->count() }})</span>
            </div>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Lịch thử đồ">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Giờ hẹn</th>
                            <th scope="col">Khách hàng</th>
                            <th scope="col">Mẫu muốn thử</th>
                            <th scope="col">Ghi chú</th>
                            <th scope="col">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lichThu as $l)
                            <tr>
                                <td><span class="ops-time-badge">{{ $l->hen_luc->format('H:i') }}</span></td>
                                <td class="ops-cell-wrap">{{ $l->khachHang->name }}</td>
                                <td class="ops-cell-wrap">{{ $l->mauTrangPhuc?->ten ?? 'Chưa chọn' }}</td>
                                <td class="ops-cell-wrap">{{ $l->ghi_chu ?: '—' }}</td>
                                <td>
                                    @if ($l->trang_thai === 'cho_xac_nhan')
                                        <form class="inline-form" method="post" action="{{ route('staff.fitting.confirm', $l) }}" data-khoa-gui>
                                            @csrf
                                            <button
                                                type="submit"
                                                class="ops-btn ops-btn--primary ops-btn--sm"
                                                aria-label="Xác nhận lịch thử đồ lúc {{ $l->hen_luc->format('H:i') }} của {{ $l->khachHang->name }}"
                                            >Xác nhận</button>
                                        </form>
                                    @else
                                        <span class="ops-status ops-status--success">Đã xác nhận</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="ops-empty-row"><td colspan="5">Không có lịch hẹn.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
