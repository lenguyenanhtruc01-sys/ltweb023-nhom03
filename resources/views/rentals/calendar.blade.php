@extends('layouts.store')

@section('title', 'Lịch thuê')

@section('content')
<section class="store-page">
    <header class="store-page-heading">
        <span class="costume-section-eyebrow">LỊCH THUÊ TRANG PHỤC</span>
        <h1>Lịch thuê</h1>
        <p>Theo dõi lịch trang phục theo từng kích cỡ và số lượng còn trống tại cửa hàng.</p>
    </header>

    @include('rentals.empty-table', [
        'label' => 'Lịch trang phục theo cỡ',
        'columns' => ['Mẫu trang phục', 'Cỡ', 'Từ ngày', 'Đến ngày', 'Số chiếc còn trống'],
        'message' => 'Bản xem trước. Lịch và số lượng còn trống sẽ hiển thị khi có dữ liệu thuê.',
    ])
</section>
@endsection
