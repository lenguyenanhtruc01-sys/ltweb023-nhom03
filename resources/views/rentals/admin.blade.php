@extends('layouts.operations')

@section('title', 'Thống kê cửa hàng')
@section('description', 'Doanh thu thuê và tình hình trả đồ của các phiếu đã hoàn tất.')

@section('heading-actions')
    <form class="filters" method="get" action="{{ route('rentals.admin') }}">
        <label>Tháng báo cáo <input name="thang" type="month" value="{{ $month }}" required></label>
        <label>Gộp theo
            <select name="nhom">
                <option value="ngay" @selected($group === 'ngay')>Ngày trong tháng</option>
                <option value="thang" @selected($group === 'thang')>Tháng trong năm</option>
            </select>
        </label>
        <button type="submit">Xem báo cáo</button>
    </form>
@endsection

@section('content')
    @if ($filterInvalid)
        <p class="notice" role="alert">Bộ lọc không hợp lệ. Đang hiển thị báo cáo tháng hiện tại.</p>
    @endif

    <dl class="metrics">
        <div>
            <dt>Doanh thu tiền thuê</dt>
            <dd>{{ number_format($totalRevenue, 0, ',', '.') }} ₫</dd>
        </div>
        <div>
            <dt>Phiếu hoàn tất</dt>
            <dd>{{ number_format($completedCount, 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt>Tỷ lệ phiếu trả trễ</dt>
            <dd>{{ $lateRate === null ? '—' : number_format($lateRate, 1, ',', '.').'%' }}</dd>
            <small>{{ $lateCount }} / {{ $completedCount }} phiếu</small>
        </div>
    </dl>

    <div class="report-grid">
        <section class="panel" aria-labelledby="revenue-title">
            <h2 id="revenue-title">Doanh thu theo {{ $group === 'thang' ? 'tháng' : 'ngày' }}</h2>
            <p>Báo cáo {{ $group === 'thang' ? substr($month, 0, 4) : substr($month, 5).'/'.substr($month, 0, 4) }}</p>
            @php($maxRevenue = max(1, max($revenue)))
            <ul class="bar-list">
                @foreach ($revenue as $period => $amount)
                    <li>
                        <span>{{ $period }}</span>
                        <span class="bar-track" aria-hidden="true"><span style="width: {{ 100 * $amount / $maxRevenue }}%"></span></span>
                        <strong>{{ number_format($amount, 0, ',', '.') }} ₫</strong>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="panel" aria-labelledby="ranking-title">
            <h2 id="ranking-title">Mẫu được thuê nhiều nhất</h2>
            <p>Xếp hạng theo tổng số chiếc đã thuê.</p>
            @if ($topCostumes)
                @php($maxQuantity = $topCostumes[0]['quantity'])
                <ol class="ranking">
                    @foreach ($topCostumes as $costume)
                        <li>
                            <div><span>{{ $costume['name'] }}</span><strong>{{ $costume['quantity'] }} chiếc</strong></div>
                            <span class="bar-track" aria-hidden="true"><span style="width: {{ 100 * $costume['quantity'] / max(1, $maxQuantity) }}%"></span></span>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="empty">Chưa có phiếu hoàn tất trong kỳ báo cáo.</p>
            @endif
        </section>
    </div>
@endsection
