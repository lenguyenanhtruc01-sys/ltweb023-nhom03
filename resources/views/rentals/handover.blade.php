@extends('layouts.operations')

@section('title', 'Giao nhận trang phục')
@section('description', 'Theo dõi lịch giao và nhận trả tại cửa hàng.')

@section('content')
    <div class="staff-grid">
        <section class="panel" aria-labelledby="handover-title">
            <h2 id="handover-title">Phiếu cần giao</h2>
            @section('handover-table')
                @include('rentals.empty-table', [
                    'label' => 'Lịch giao trang phục',
                    'columns' => ['Mã phiếu', 'Khách hàng', 'Ngày giao', 'Trạng thái'],
                    'message' => 'Đang chờ kết nối lịch giao của nhân viên.',
                ])
            @show
        </section>
        <section class="panel" aria-labelledby="return-title">
            <h2 id="return-title">Phiếu đến hạn trả</h2>
            @section('return-table')
                @include('rentals.empty-table', [
                    'label' => 'Lịch nhận trả trang phục',
                    'columns' => ['Mã phiếu', 'Khách hàng', 'Hạn trả', 'Tình trạng', 'Phí phát sinh'],
                    'message' => 'Đang chờ kết nối lịch nhận và kiểm tra đồ trả.',
                ])
            @show
        </section>
    </div>
@endsection
