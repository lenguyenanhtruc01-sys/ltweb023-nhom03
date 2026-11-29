@extends('layouts.store')

@section('title', 'Quản trị')

@section('content')
    <h1>Quản trị cửa hàng</h1>
    @include('rentals.empty-table', [
        'label' => 'Danh mục và tồn kho theo cỡ',
        'columns' => ['Danh mục', 'Mẫu trang phục', 'Cỡ', 'Số chiếc', 'Giá theo ngày', 'Tiền cọc'],
        'message' => 'Bản xem trước cho quản trị viên. Danh mục và tồn kho sẽ hiển thị tại đây.',
    ])
    <section class="related" aria-labelledby="report-title">
        <h2 id="report-title">Thống kê thuê</h2>
        @include('rentals.empty-table', [
            'label' => 'Thống kê thuê theo mẫu',
            'columns' => ['Mẫu trang phục', 'Lượt thuê', 'Doanh thu', 'Tỷ lệ trả trễ'],
            'message' => 'Số liệu sẽ hiển thị khi có phiếu thuê đã xử lý.',
        ])
    </section>
@endsection
