@extends('layouts.store')

@section('title', 'Kiểm tra trả đồ')

@section('content')
<section class="store-page return-page">
    <header class="store-page-heading">
        <span class="costume-section-eyebrow">RETURN INSPECTION</span>
        <h1>Kiểm tra trả đồ phiếu #{{ $phieu->id }}</h1>
        <p>
            Khách {{ $phieu->khachHang->name }} · hạn trả {{ $phieu->den_ngay->format('d/m/Y') }} ·
            đã cọc {{ number_format($phieu->tien_coc_da_nhan) }} đ.
            Nhập số chiếc theo tình trạng; phí trễ, phí hư hỏng và tiền hoàn cọc do hệ thống tính khi lưu.
        </p>
    </header>

    <form method="post" action="{{ route('staff.return', $phieu) }}" class="return-form">
        @csrf
        <div class="table-wrap" tabindex="0" role="region" aria-label="Tình trạng từng dòng">
            <table class="preview-table">
                <thead>
                    <tr>
                        <th scope="col">Mẫu và cỡ</th>
                        <th scope="col">Đã thuê</th>
                        @foreach (['tot' => 'Tốt', 'hong_nhe' => 'Hỏng nhẹ', 'hong_nang' => 'Hỏng nặng', 'mat' => 'Mất'] as $ma => $nhan)
                            <th scope="col">{{ $nhan }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($phieu->chiTiet as $ct)
                        <tr>
                            <td>{{ $ct->coTrangPhuc->mauTrangPhuc->ten }} · cỡ {{ $ct->coTrangPhuc->co }}</td>
                            <td>{{ $ct->so_luong }}</td>
                            @foreach (['tot', 'hong_nhe', 'hong_nang', 'mat'] as $ma)
                                <td>
                                    <input
                                        type="number"
                                        class="return-table__input"
                                        min="0"
                                        max="{{ $ct->so_luong }}"
                                        aria-label="{{ $ma }} dòng {{ $ct->id }}"
                                        name="tinh_trang[{{ $ct->id }}][{{ $ma }}]"
                                        value="{{ old("tinh_trang.{$ct->id}.{$ma}", $ma === 'tot' ? $ct->so_luong : 0) }}"
                                        @error("tinh_trang.{$ct->id}.{$ma}") aria-invalid="true" @enderror
                                    >
                                    @error("tinh_trang.{$ct->id}.{$ma}")
                                        <p class="store-field__error" role="alert">{{ $message }}</p>
                                    @enderror
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="return-form__actions">
            <button type="submit" class="store-btn store-btn--primary">Lưu kiểm tra trả đồ</button>
        </div>
    </form>
</section>
@endsection
