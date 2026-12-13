@extends('layouts.operations')

@section('eyebrow', 'Báo cáo quản trị')
@section('title', 'Thống kê cửa hàng')
@section('description', 'Doanh thu thuê và tình hình trả đồ của các phiếu đã hoàn tất.')

@section('heading-actions')
    <form class="filters" method="get" action="{{ route('rentals.admin') }}">
        <label for="bao-cao-thang">
            Tháng báo cáo
            <input id="bao-cao-thang" name="thang" type="month" value="{{ $month }}" required>
        </label>
        <label for="bao-cao-nhom">
            Gộp theo
            <select id="bao-cao-nhom" name="nhom">
                <option value="ngay" @selected($group === 'ngay')>Ngày trong tháng</option>
                <option value="thang" @selected($group === 'thang')>Tháng trong năm</option>
            </select>
        </label>
        <button type="submit" class="ops-btn ops-btn--primary">Xem báo cáo</button>
    </form>
@endsection

@section('content')
    @if ($filterInvalid)
        <div class="notice notice-warning" role="alert">
            <p>Bộ lọc không hợp lệ. Đang hiển thị báo cáo tháng hiện tại.</p>
        </div>
    @endif

    <dl class="metrics">
        <div class="metric-card--accent">
            <dt>Doanh thu tiền thuê</dt>
            <dd>{{ number_format($totalRevenue, 0, ',', '.') }} ₫</dd>
            <small>Kỳ {{ $group === 'thang' ? substr($month, 0, 4) : substr($month, 5).'/'.substr($month, 0, 4) }}</small>
        </div>
        <div>
            <dt>Phiếu hoàn tất</dt>
            <dd>{{ number_format($completedCount, 0, ',', '.') }}</dd>
            <small>Đã kiểm tra nhận trả</small>
        </div>
        <div>
            <dt>Tỷ lệ phiếu trả trễ</dt>
            <dd>{{ $lateRate === null ? '—' : number_format($lateRate, 1, ',', '.').'%' }}</dd>
            <small>
                <span>{{ $lateCount }} / {{ $completedCount }} phiếu</span>
                @if ($completedCount > 0)
                    @if ($lateCount > 0)
                        <span class="ops-status ops-status--warning">Có phiếu trễ</span>
                    @else
                        <span class="ops-status ops-status--success">Đúng hạn</span>
                    @endif
                @endif
            </small>
        </div>
    </dl>

    <div class="report-grid">
        <section class="panel" aria-labelledby="revenue-title">
            <div class="panel__head">
                <div class="panel__head-text">
                    <h2 id="revenue-title">Doanh thu theo {{ $group === 'thang' ? 'tháng' : 'ngày' }}</h2>
                    <p class="panel__sub">Báo cáo {{ $group === 'thang' ? substr($month, 0, 4) : substr($month, 5).'/'.substr($month, 0, 4) }}</p>
                </div>
            </div>
            @php($maxRevenue = max(1, max($revenue)))
            <ul class="bar-list">
                @foreach ($revenue as $period => $amount)
                    <li>
                        <span class="bar-list__period">{{ $period }}</span>
                        <span class="bar-track" aria-hidden="true"><span style="width: {{ 100 * $amount / $maxRevenue }}%"></span></span>
                        <strong @class(['bar-list__zero' => $amount <= 0])>{{ number_format($amount, 0, ',', '.') }} ₫</strong>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="panel" aria-labelledby="ranking-title">
            <div class="panel__head">
                <div class="panel__head-text">
                    <h2 id="ranking-title">Mẫu được thuê nhiều nhất</h2>
                    <p class="panel__sub">Xếp hạng theo tổng số chiếc đã thuê.</p>
                </div>
            </div>
            @if ($topCostumes)
                @php($maxQuantity = $topCostumes[0]['quantity'])
                <ol class="ranking">
                    @foreach ($topCostumes as $costume)
                        <li>
                            <div class="ranking__row">
                                <span class="ranking__label">
                                    <span class="ranking__index" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <span>{{ $costume['name'] }}</span>
                                </span>
                                <strong>{{ $costume['quantity'] }} chiếc</strong>
                            </div>
                            <span class="bar-track" aria-hidden="true"><span style="width: {{ 100 * $costume['quantity'] / max(1, $maxQuantity) }}%"></span></span>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="ops-empty">Chưa có phiếu hoàn tất trong kỳ báo cáo.</p>
            @endif
        </section>
    </div>
@endsection
