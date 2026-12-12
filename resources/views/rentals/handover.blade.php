@extends('layouts.operations')

@section('title', 'Giao nhận trang phục')

@section('description', 'Theo dõi lịch giao và nhận trả tại cửa hàng.')

@section('heading-actions')
    <form class="filters" method="get" action="{{ route('rentals.handover') }}">
        <label for="ngay">
            Xem ngày
            <input id="ngay" type="date" name="ngay" value="{{ $ngay->toDateString() }}">
        </label>
        <button type="submit">Xem</button>
    </form>
@endsection

@section('content')
    @php
        $bang = [
            ['tieu_de' => 'Chờ xác nhận cọc', 'ds' => $choCoc, 'route' => 'staff.deposit', 'nut' => 'Xác nhận đã nhận cọc'],
            ['tieu_de' => 'Phiếu cần giao', 'ds' => $canGiao, 'route' => 'staff.deliver', 'nut' => 'Đã giao đồ'],
            ['tieu_de' => 'Phiếu đến hạn trả (gồm phiếu quá hạn)', 'ds' => $canNhan, 'route' => 'staff.return.form', 'nut' => 'Kiểm tra trả đồ'],
        ];
    @endphp

    <div class="handover-panels">
        @if ($cocCanDoiSoat->isNotEmpty())
            <section class="panel">
                <h2>Tiền cọc payOS cần đối soát</h2>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Tiền cọc cần đối soát">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Phiếu</th>
                                <th scope="col">Mã đơn payOS</th>
                                <th scope="col">Mã giao dịch ngân hàng</th>
                                <th scope="col">Đã nhận</th>
                                <th scope="col">Cọc dự kiến</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cocCanDoiSoat as $giaoDich)
                                <tr>
                                    <td>#{{ $giaoDich->phieu_thue_id }}</td>
                                    <td>{{ $giaoDich->order_code }}</td>
                                    <td>{{ $giaoDich->ma_tham_chieu ?? 'Chưa có' }}</td>
                                    <td>{{ number_format($giaoDich->so_tien_da_nhan, 0, ',', '.') }} đ</td>
                                    <td>{{ number_format($giaoDich->so_tien, 0, ',', '.') }} đ</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @foreach ($bang as $b)
            <section class="panel">
                <h2>{{ $b['tieu_de'] }} ({{ $b['ds']->count() }})</h2>
                <div class="table-wrap" tabindex="0" role="region" aria-label="{{ $b['tieu_de'] }}">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Mã phiếu</th>
                                <th scope="col">Khách hàng</th>
                                <th scope="col">Mẫu và cỡ</th>
                                <th scope="col">Ngày thuê</th>
                                <th scope="col">Tiền cọc</th>
                                <th scope="col">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($b['ds'] as $p)
                                <tr>
                                    <td>#{{ $p->id }}</td>
                                    <td>{{ $p->khachHang->name }}</td>
                                    <td>
                                        @foreach ($p->chiTiet as $ct)
                                            {{ $ct->coTrangPhuc->mauTrangPhuc->ten }} · cỡ {{ $ct->coTrangPhuc->co }} × {{ $ct->so_luong }}<br>
                                        @endforeach
                                    </td>
                                    <td>{{ $p->tu_ngay->format('d/m/Y') }} – {{ $p->den_ngay->format('d/m/Y') }}</td>
                                    <td>{{ number_format($p->trang_thai === 'cho_coc' ? $p->tienCocCanThu() : $p->tien_coc_da_nhan) }} đ</td>
                                    <td>
                                        @if ($b['route'] === 'staff.return.form')
                                            <a href="{{ route($b['route'], $p) }}">{{ $b['nut'] }}</a>
                                        @else
                                            <form class="inline-form" method="post" action="{{ route($b['route'], $p) }}">
                                                @csrf
                                                <button type="submit">{{ $b['nut'] }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6">Không có phiếu.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        <section class="panel">
            <h2>Lịch thử đồ ({{ $lichThu->count() }})</h2>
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
                                <td>{{ $l->hen_luc->format('H:i') }}</td>
                                <td>{{ $l->khachHang->name }}</td>
                                <td>{{ $l->mauTrangPhuc?->ten ?? 'Chưa chọn' }}</td>
                                <td>{{ $l->ghi_chu }}</td>
                                <td>
                                    @if ($l->trang_thai === 'cho_xac_nhan')
                                        <form class="inline-form" method="post" action="{{ route('staff.fitting.confirm', $l) }}">
                                            @csrf
                                            <button type="submit">Xác nhận</button>
                                        </form>
                                    @else
                                        Đã xác nhận
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Không có lịch hẹn.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
