@extends('layouts.operations')

@section('eyebrow', 'Kiểm tra trả đồ')
@section('title', 'Kiểm tra trả đồ phiếu #' . $phieu->id)
@section('description')
    Khách {{ $phieu->khachHang->name }} · hạn trả {{ $phieu->den_ngay->format('d/m/Y') }} ·
    đã cọc {{ number_format($phieu->tien_coc_da_nhan, 0, ',', '.') }} ₫.
    Nhập số chiếc theo tình trạng; phí trễ, phí hư hỏng và tiền hoàn cọc do hệ thống tính khi lưu.
@endsection

@section('heading-actions')
    <a class="ops-btn ops-btn--secondary" href="{{ route('rentals.handover') }}">← Quay lại Giao nhận</a>
@endsection

@section('content')
    @php
        $nhanTinhTrang = [
            'tot' => 'Tốt',
            'hong_nhe' => 'Hỏng nhẹ',
            'hong_nang' => 'Hỏng nặng',
            'mat' => 'Mất',
        ];
    @endphp

    <section class="panel return-page" aria-labelledby="return-form-title">
        <div class="panel__head">
            <div class="panel__head-text">
                <h2 id="return-form-title">Tình trạng từng dòng trang phục</h2>
                <p class="panel__sub">Tổng số chiếc ở các cột tình trạng của mỗi dòng phải khớp với số lượng đã thuê.</p>
            </div>
        </div>

        <form method="post" action="{{ route('staff.return', $phieu) }}" class="return-form" data-khoa-gui>
            @csrf
            <div class="table-wrap" tabindex="0" role="region" aria-label="Tình trạng từng dòng">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Mẫu và cỡ</th>
                            <th scope="col" class="number">Đã thuê</th>
                            @foreach ($nhanTinhTrang as $ma => $nhan)
                                <th scope="col">{{ $nhan }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($phieu->chiTiet as $ct)
                            @php
                                $tenMau = $ct->coTrangPhuc->mauTrangPhuc->ten;
                                $coMau = $ct->coTrangPhuc->co;
                                $rowErrorId = "tinh-trang-{$ct->id}-error";
                                $hasRowError = $errors->has("tinh_trang.{$ct->id}");
                            @endphp
                            <tr>
                                <td class="ops-cell-wrap">
                                    <div>{{ $tenMau }} · cỡ {{ $coMau }}</div>
                                    @error("tinh_trang.{$ct->id}")
                                        <p id="{{ $rowErrorId }}" class="ops-field__error" role="alert">{{ $message }}</p>
                                    @enderror
                                </td>
                                <td class="number"><strong>{{ $ct->so_luong }}</strong></td>
                                @foreach ($nhanTinhTrang as $ma => $nhan)
                                    @php
                                        $cellErrorId = "tinh-trang-{$ct->id}-{$ma}-error";
                                        $hasCellError = $errors->has("tinh_trang.{$ct->id}.{$ma}");
                                        $describedBy = collect([
                                            $hasRowError ? $rowErrorId : null,
                                            $hasCellError ? $cellErrorId : null,
                                        ])->filter()->implode(' ');
                                    @endphp
                                    <td>
                                        <input
                                            type="number"
                                            class="return-table__input"
                                            min="0"
                                            max="{{ $ct->so_luong }}"
                                            aria-label="{{ $nhan }} – {{ $tenMau }} cỡ {{ $coMau }}"
                                            name="tinh_trang[{{ $ct->id }}][{{ $ma }}]"
                                            value="{{ old("tinh_trang.{$ct->id}.{$ma}", $ma === 'tot' ? $ct->so_luong : 0) }}"
                                            @if ($describedBy !== '') aria-invalid="true" aria-describedby="{{ $describedBy }}" @endif
                                        >
                                        @error("tinh_trang.{$ct->id}.{$ma}")
                                            <p id="{{ $cellErrorId }}" class="ops-field__error" role="alert">{{ $message }}</p>
                                        @enderror
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="ops-form-actions return-form__actions">
                <button type="submit" class="ops-btn ops-btn--primary">Lưu kiểm tra trả đồ</button>
            </div>
        </form>
    </section>
@endsection
