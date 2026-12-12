@extends('layouts.operations')

@section('title', 'Danh mục và kho')
@section('description', 'Theo dõi số lượng, giá thuê và tiền cọc theo từng cỡ.')

@section('content')
    <section class="panel" aria-labelledby="stock-title">
        <h2 id="stock-title">Tồn kho theo cỡ</h2>
        @section('inventory-table')
        <div class="table-wrap" role="region" aria-labelledby="stock-title" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Danh mục</th>
                        <th scope="col">Mẫu trang phục</th>
                        <th scope="col">Cỡ</th>
                        <th scope="col" class="number">Số chiếc</th>
                        <th scope="col" class="number">Giá thuê/ngày</th>
                        <th scope="col" class="number">Cọc/chiếc</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sizes as $size)
                        <tr>
                            <td>{{ $size->mauTrangPhuc->danhMuc->ten }}</td>
                            <td>{{ $size->mauTrangPhuc->ten }}</td>
                            <td>{{ $size->co }}</td>
                            <td class="number">{{ $size->so_chiec }}</td>
                            <td class="number">{{ number_format($size->gia_thue_ngay, 0, ',', '.') }} ₫</td>
                            <td class="number">{{ number_format($size->tien_coc, 0, ',', '.') }} ₫</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Chưa có cỡ trang phục ở trang này.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sizes->hasPages())
            <nav class="pagination" aria-label="Trang tồn kho">
                @if ($sizes->previousPageUrl())
                    <a rel="prev" href="{{ $sizes->previousPageUrl() }}">Trang trước</a>
                @endif
                <span>Trang {{ $sizes->currentPage() }} / {{ $sizes->lastPage() }}</span>
                @if ($sizes->nextPageUrl())
                    <a rel="next" href="{{ $sizes->nextPageUrl() }}">Trang sau</a>
                @endif
            </nav>
        @endif
        @show
    </section>
@endsection
