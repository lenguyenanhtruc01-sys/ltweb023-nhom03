@extends('layouts.store')

@section('title', 'Tìm trang phục còn trống')

@section('content')
<section class="availability-page">
    <header class="availability-heading">
        <span class="costume-section-eyebrow">SẴN SÀNG CHO THUÊ</span>
        <h1>Tìm trang phục còn trống</h1>
        <p>Chọn khoảng thời gian thuê để xem các cỡ còn đủ trong kho.</p>
    </header>

    <form id="availability-filter" class="availability-filter">
        <label>
            Ngày thuê
            <input type="date" id="availability-start" name="tu_ngay" required>
        </label>
        <label>
            Ngày trả
            <input type="date" id="availability-end" name="den_ngay" required>
        </label>
        <label>
            Danh mục
            <select id="availability-category" name="danh_muc">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}">{{ $category->ten }}</option>
                @endforeach
            </select>
        </label>
        <label>
            Kích cỡ
            <select id="availability-size" name="co">
                <option value="">Tất cả kích cỡ</option>
                @foreach ($availableSizes as $size)
                    <option value="{{ $size }}">{{ $size }}</option>
                @endforeach
            </select>
        </label>
        <label>
            Số chiếc cần thuê
            <input type="number" id="availability-quantity" name="so_luong" min="1" max="200" step="1" value="1" inputmode="numeric" required>
        </label>
        <button type="submit" id="availability-submit">Tìm trang phục</button>
    </form>

    <p id="availability-feedback" class="availability-feedback" role="status" aria-live="polite"></p>
    <div id="availability-loading" class="availability-loading" role="status" aria-live="polite" hidden>Đang tìm trang phục...</div>
    <div id="availability-results" class="availability-results"></div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('availability-filter');
    const startInput = document.getElementById('availability-start');
    const endInput = document.getElementById('availability-end');
    const categoryInput = document.getElementById('availability-category');
    const sizeInput = document.getElementById('availability-size');
    const quantityInput = document.getElementById('availability-quantity');
    const submitButton = document.getElementById('availability-submit');
    const feedback = document.getElementById('availability-feedback');
    const loading = document.getElementById('availability-loading');
    const results = document.getElementById('availability-results');
    const money = new Intl.NumberFormat('vi-VN');

    function localDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    const today = localDate(new Date());
    startInput.min = today;
    endInput.min = today;

    startInput.addEventListener('change', function () {
        endInput.min = startInput.value || today;
        if (endInput.value && endInput.value < startInput.value) {
            endInput.value = startInput.value;
        }
    });

    function getImageUrl(path) {
        if (!path) return '';
        if (/^https?:\/\//i.test(path)) return path;
        if (/^images\//i.test(path)) return `{{ rtrim(asset('/'), '/') }}/${String(path).replace(/^\/+/, '')}`;
        return `{{ rtrim(asset('/'), '/') }}/storage/${String(path).replace(/^\/+/, '')}`;
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    let activeRequestId = 0;
    let activeController = null;

    async function search() {
        if (!form.reportValidity()) return;
        if (endInput.value < startInput.value) {
            feedback.textContent = 'Ngày trả phải bằng hoặc sau ngày thuê.';
            feedback.className = 'availability-feedback availability-feedback--error';
            feedback.setAttribute('role', 'alert');
            return;
        }

        const requestId = ++activeRequestId;
        if (activeController) {
            activeController.abort();
        }
        const controller = new AbortController();
        activeController = controller;

        const params = new URLSearchParams({
            tu_ngay: startInput.value,
            den_ngay: endInput.value,
        });
        if (categoryInput.value) params.set('danh_muc', categoryInput.value);
        if (sizeInput.value) params.set('co', sizeInput.value);
        params.set('so_luong', String(Math.max(1, parseInt(quantityInput.value, 10) || 1)));

        loading.hidden = false;
        submitButton.disabled = true;
        feedback.textContent = '';
        feedback.className = 'availability-feedback';
        feedback.setAttribute('role', 'status');
        results.innerHTML = '';

        try {
            const response = await fetch(`{{ url('/api/tim-trang-trong') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
                signal: controller.signal,
            });
            if (requestId !== activeRequestId) return;

            let data = null;
            try {
                data = await response.json();
            } catch {
                throw new Error('Máy chủ đang bận, vui lòng thử lại.');
            }
            if (requestId !== activeRequestId) return;

            if (!data || typeof data !== 'object') {
                throw new Error('Máy chủ đang bận, vui lòng thử lại.');
            }

            if (!response.ok) {
                const message = data.message || 'Không thể tìm trang phục. Vui lòng kiểm tra lại ngày thuê.';
                throw new Error(message);
            }

            if (!Array.isArray(data.ket_qua) || data.ket_qua.length === 0) {
                results.innerHTML = `
                    <div class="availability-empty">
                        <strong>Không tìm thấy trang phục phù hợp</strong>
                        <span>Hãy đổi ngày thuê, danh mục hoặc kích cỡ.</span>
                    </div>`;
                feedback.textContent = '0 trang phục còn trống.';
                feedback.className = 'availability-feedback';
                feedback.setAttribute('role', 'status');
                return;
            }

            feedback.textContent = `${data.tong_ket_qua} cỡ trang phục còn trống.`;
            feedback.className = 'availability-feedback';
            feedback.setAttribute('role', 'status');
            results.innerHTML = data.ket_qua.map(function (item) {
                const image = getImageUrl(item.anh);
                const detailParams = new URLSearchParams({
                    tu_ngay: params.get('tu_ngay'),
                    den_ngay: params.get('den_ngay'),
                    co_trang_phuc_id: item.co_trang_phuc_id,
                });
                const detailUrl = `{{ url('/trang-phuc') }}/${encodeURIComponent(item.slug)}?${detailParams}`;
                const categoryName = escapeHtml(item.danh_muc?.ten || '');
                const costumeName = escapeHtml(item.ten_mau);
                const sizeName = escapeHtml(item.co);
                return `
                    <article class="availability-card">
                        ${image ? `<img src="${escapeHtml(image)}" alt="${costumeName}" loading="lazy">` : '<div class="availability-card__placeholder">Không có ảnh</div>'}
                        <div class="availability-card__body">
                            <span class="availability-card__category">${categoryName}</span>
                            <h2>${costumeName}</h2>
                            <p>Cỡ <strong>${sizeName}</strong> · Còn <strong>${item.so_con_trong}</strong> chiếc</p>
                            <div class="availability-card__price">${money.format(item.gia_thue_ngay)} ₫ <small>/ ngày</small></div>
                            <div class="availability-card__actions">
                                <a href="${detailUrl}">Xem chi tiết</a>
                                <a href="${detailUrl}">Đặt thuê</a>
                            </div>
                        </div>
                    </article>`;
            }).join('');
        } catch (error) {
            if (requestId !== activeRequestId || (error && error.name === 'AbortError')) {
                return;
            }
            feedback.textContent = error.message || 'Không thể kết nối máy chủ.';
            feedback.className = 'availability-feedback availability-feedback--error';
            feedback.setAttribute('role', 'alert');
        } finally {
            if (requestId === activeRequestId) {
                loading.hidden = true;
                submitButton.disabled = false;
                activeController = null;
            }
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        search();
    });
});
</script>
@endsection
