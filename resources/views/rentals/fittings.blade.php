@extends('layouts.store')

@section('title', 'Đặt lịch thử đồ')

@section('content')
<section class="store-page fittings-page">
    <header class="store-page-heading">
        <span class="costume-section-eyebrow">LỊCH HẸN THỬ ĐỒ</span>
        <h1>Đặt lịch thử đồ tại cửa hàng</h1>
        <p>Chọn khung giờ thuận tiện để ghé tiệm thử trang phục và được tư vấn kích cỡ phù hợp.</p>
    </header>

    <div class="fittings-layout">
        <div class="store-card">
            <div class="store-card__heading">
                <span class="costume-section-eyebrow">MẪU ĐẶT LỊCH</span>
                <h2>Thông tin lịch hẹn</h2>
            </div>

            <form class="stack-form" method="post" action="{{ route('fittings.store') }}">
                @csrf

                <div class="store-field">
                    <label class="store-field__label" for="hen_luc">Thời gian hẹn</label>
                    <input
                        id="hen_luc"
                        class="store-field__input"
                        type="datetime-local"
                        name="hen_luc"
                        min="{{ now()->format('Y-m-d\TH:i') }}"
                        value="{{ old('hen_luc') }}"
                        @error('hen_luc') aria-invalid="true" aria-describedby="hen-luc-error" @enderror
                        required
                    >
                    @error('hen_luc')
                        <p id="hen-luc-error" class="store-field__error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="store-field">
                    <label class="store-field__label" for="mau_trang_phuc_id">Mẫu muốn thử (không bắt buộc)</label>
                    <select
                        id="mau_trang_phuc_id"
                        class="store-field__input"
                        name="mau_trang_phuc_id"
                        @error('mau_trang_phuc_id') aria-invalid="true" aria-describedby="mau-trang-phuc-error" @enderror
                    >
                        <option value="">Chưa chọn</option>
                        @foreach ($mau as $m)
                            <option value="{{ $m->id }}" @selected(old('mau_trang_phuc_id') == $m->id)>{{ $m->ten }}</option>
                        @endforeach
                    </select>
                    @error('mau_trang_phuc_id')
                        <p id="mau-trang-phuc-error" class="store-field__error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="store-field">
                    <label class="store-field__label" for="ghi_chu">Ghi chú</label>
                    <textarea
                        id="ghi_chu"
                        class="store-field__input"
                        name="ghi_chu"
                        maxlength="500"
                        @error('ghi_chu') aria-invalid="true" aria-describedby="ghi-chu-error" @enderror
                    >{{ old('ghi_chu') }}</textarea>
                    @error('ghi_chu')
                        <p id="ghi-chu-error" class="store-field__error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <button type="submit" class="store-btn store-btn--primary">Gửi lịch hẹn</button>
                </div>
            </form>
        </div>

        <section class="related">
            <div class="store-card__heading">
                <span class="costume-section-eyebrow">LỊCH HẸN CỦA BẠN</span>
                <h2>Lịch hẹn của tôi</h2>
            </div>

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
                                <td>
                                    <span class="fittings-status {{ $l->trang_thai === 'da_xac_nhan' ? 'fittings-status--confirmed' : 'fittings-status--pending' }}">
                                        {{ $l->trang_thai === 'da_xac_nhan' ? 'Đã xác nhận' : 'Chờ xác nhận' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Chưa có lịch hẹn.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.fittings-page form.stack-form');
    if (!form) return;

    const submitButton = form.querySelector('button[type="submit"]');
    const originalLabel = submitButton ? submitButton.textContent : '';

    form.addEventListener('submit', function (event) {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }
        form.dataset.submitting = 'true';
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Đang gửi lịch hẹn…';
        }
    });

    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) return;
        delete form.dataset.submitting;
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = originalLabel;
        }
    });
});
</script>
@endsection
