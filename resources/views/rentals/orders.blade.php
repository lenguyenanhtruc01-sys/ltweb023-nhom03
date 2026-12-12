@extends('layouts.store')

@section('title', 'Phiếu thuê của tôi')

@section('content')
    <h1>Phiếu thuê của tôi</h1>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách phiếu thuê">
        <table class="preview-table">
            <thead>
                <tr>
                    <th scope="col">Mã phiếu</th>
                    <th scope="col">Mẫu và cỡ</th>
                    <th scope="col">Ngày thuê</th>
                    <th scope="col">Tiền cọc</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($phieu as $p)
                    <tr>
                        <td>#{{ $p->id }}</td>
                        <td>
                            @foreach ($p->chiTiet as $ct)
                                {{ $ct->coTrangPhuc->mauTrangPhuc->ten }} · cỡ {{ $ct->coTrangPhuc->co }} × {{ $ct->so_luong }}<br>
                            @endforeach
                        </td>
                        <td>{{ $p->tu_ngay->format('d/m/Y') }} – {{ $p->den_ngay->format('d/m/Y') }}</td>
                        <td>{{ number_format($p->tien_coc_da_nhan) }} đ</td>
                        <td>
                            {{ $p->nhanTrangThai() }}
                            @if (in_array($p->trang_thai, ['da_tra', 'tra_tre', 'mat_hong'], true))
                                <br><small>Phí {{ number_format($p->tong_phi) }} đ · hoàn {{ number_format($p->tien_hoan_coc) }} đ · thu thêm {{ number_format($p->tien_thu_them) }} đ</small>
                            @endif
                        </td>
                        <td>
                            @if ($p->trang_thai === 'cho_coc')
                                <form class="inline-form" method="post" action="{{ route('rentals.orders.cancel', $p) }}" onsubmit="return confirm('Hủy phiếu #{{ $p->id }}?')">
                                    @csrf
                                    <button type="submit">Hủy phiếu</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Bạn chưa có phiếu thuê nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
