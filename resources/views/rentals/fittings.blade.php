@extends('layouts.store')

@section('title', 'Đặt lịch thử đồ')

@section('content')
    <h1>Đặt lịch thử đồ tại cửa hàng</h1>
    <form class="stack-form" method="post" action="{{ route('fittings.store') }}">
        @csrf
        <label for="hen_luc">Thời gian hẹn</label>
        <input id="hen_luc" type="datetime-local" name="hen_luc" value="{{ old('hen_luc') }}" required>
        <label for="mau_trang_phuc_id">Mẫu muốn thử (không bắt buộc)</label>
        <select id="mau_trang_phuc_id" name="mau_trang_phuc_id">
            <option value="">Chưa chọn</option>
            @foreach ($mau as $m)
                <option value="{{ $m->id }}" @selected(old('mau_trang_phuc_id') == $m->id)>{{ $m->ten }}</option>
            @endforeach
        </select>
        <label for="ghi_chu">Ghi chú</label>
        <textarea id="ghi_chu" name="ghi_chu" maxlength="500">{{ old('ghi_chu') }}</textarea>
        <button type="submit">Gửi lịch hẹn</button>
    </form>

    <section class="related">
        <h2>Lịch hẹn của tôi</h2>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Lịch hẹn của tôi">
            <table class="preview-table">
                <thead>
                    <tr><th scope="col">Thời gian</th><th scope="col">Mẫu</th><th scope="col">Trạng thái</th></tr>
                </thead>
                <tbody>
                    @forelse ($lichHen as $l)
                        <tr>
                            <td>{{ $l->hen_luc->format('d/m/Y H:i') }}</td>
                            <td>{{ $l->mauTrangPhuc?->ten ?? 'Chưa chọn' }}</td>
                            <td>{{ $l->trang_thai === 'da_xac_nhan' ? 'Đã xác nhận' : 'Chờ xác nhận' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Chưa có lịch hẹn.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
