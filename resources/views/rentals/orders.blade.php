@extends('layouts.store')

@section('title', 'Phiếu thuê')

@section('content')
    <h1>Phiếu thuê</h1>
    @include('rentals.empty-table', [
        'label' => 'Danh sách phiếu thuê',
        'columns' => ['Mã phiếu', 'Mẫu và cỡ', 'Số lượng', 'Ngày thuê', 'Tiền cọc', 'Trạng thái'],
        'message' => 'Bản xem trước. Phiếu thuê của khách hàng sẽ hiển thị tại đây.',
    ])
@endsection
