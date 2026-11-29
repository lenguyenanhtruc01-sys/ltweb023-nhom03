@extends('layouts.store')

@section('title', 'Giao nhận')

@section('content')
    <h1>Giao nhận trang phục</h1>
    @include('rentals.empty-table', [
        'label' => 'Lịch giao nhận trong ngày',
        'columns' => ['Mã phiếu', 'Khách hàng', 'Ngày giao', 'Hạn trả', 'Tình trạng khi trả', 'Phí phát sinh'],
        'message' => 'Bản xem trước cho nhân viên. Lịch giao và nhận đồ trong ngày sẽ hiển thị tại đây.',
    ])
@endsection
