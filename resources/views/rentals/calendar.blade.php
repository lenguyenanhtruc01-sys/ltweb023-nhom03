@extends('layouts.store')

@section('title', 'Lịch thuê')

@section('content')
    <h1>Lịch thuê</h1>
    @include('rentals.empty-table', [
        'label' => 'Lịch trang phục theo cỡ',
        'columns' => ['Mẫu trang phục', 'Cỡ', 'Từ ngày', 'Đến ngày', 'Số chiếc còn trống'],
        'message' => 'Bản xem trước. Lịch và số lượng còn trống sẽ hiển thị khi có dữ liệu thuê.',
    ])
@endsection
