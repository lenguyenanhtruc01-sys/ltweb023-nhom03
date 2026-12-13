
@extends('layouts.store')

@section('title', $costume->ten)

@section('content')

@php
    // Ảnh đại diện của trang phục
    $mainImage = $costume->anh->first();

    // Giá thuê thấp nhất trong các cỡ
    $minPrice = $costume->cacCo->min('gia_thue_ngay');
@endphp

{{-- Đường dẫn điều hướng --}}
<nav class="breadcrumb costume-breadcrumb" aria-label="Đường dẫn">
    <a href="{{ route('costumes.index') }}">Danh mục</a>
    <span>/</span>
    <a href="{{ route('costumes.index', ['danh_muc' => $costume->danhMuc->slug]) }}">
        {{ $costume->danhMuc->ten }}
    </a>
    <span>/</span>
    <span aria-current="page">{{ $costume->ten }}</span>
</nav>

<article class="costume-detail-page">

    {{-- CỘT TRÁI: HÌNH ẢNH --}}
    <section class="costume-detail__gallery" aria-label="Hình ảnh trang phục">

        <div class="costume-detail__main-photo">

            @if ($mainImage)
                <img
                    id="costume-main-image"
                    src="{{ str_starts_with($mainImage->duong_dan, 'http')
                        ? $mainImage->duong_dan
                        : (str_starts_with($mainImage->duong_dan, 'images/')
                            ? asset($mainImage->duong_dan)
                            : asset('storage/' . $mainImage->duong_dan)) }}"
                    alt="{{ $mainImage->mo_ta_anh ?? $costume->ten }}"
                >
            @else
                <div class="costume-detail__placeholder">
                    <span>Ảnh trang phục</span>
                    <small>Hình ảnh đang được cập nhật</small>
                </div>
            @endif

            <span class="costume-detail__photo-tag">
                THUÊ TRANG PHỤC THEO NGÀY
            </span>

        </div>

        {{-- Các ảnh nhỏ bên dưới --}}
        @if ($costume->anh->count() > 1)
            <div class="costume-gallery__thumbnails">

                @foreach ($costume->anh as $index => $image)

                    <button
                        type="button"
                        class="costume-gallery__thumb {{ $index === 0 ? 'is-active' : '' }}"
                        data-image-src="{{ str_starts_with($image->duong_dan, 'http')
                            ? $image->duong_dan
                            : (str_starts_with($image->duong_dan, 'images/')
                                ? asset($image->duong_dan)
                                : asset('storage/' . $image->duong_dan)) }}"
                        data-image-alt="{{ $image->mo_ta_anh ?? $costume->ten }}"
                        aria-label="Xem ảnh {{ $index + 1 }}"
                        aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                    >
                        <img
                            src="{{ str_starts_with($image->duong_dan, 'http')
                                ? $image->duong_dan
                                : (str_starts_with($image->duong_dan, 'images/')
                                    ? asset($image->duong_dan)
                                    : asset('storage/' . $image->duong_dan)) }}"
                            alt=""
                        >
                    </button>

                @endforeach

            </div>
        @endif

        <div class="costume-gallery__note">
            <span aria-hidden="true">✦</span>
            Lựa chọn trang phục phù hợp với khoảnh khắc của bạn.
        </div>

    </section>


    {{-- CỘT PHẢI: THÔNG TIN TRANG PHỤC --}}
    <section class="costume-detail__information">

        <p class="costume-detail__category">
            {{ $costume->danhMuc->ten }}
        </p>

        <h1 class="costume-detail__title">
            {{ $costume->ten }}
        </h1>

        <div class="costume-detail__divider"></div>

        {{-- Giá thuê --}}
        <div class="costume-detail__price-area">

            <span class="costume-detail__price-label">
                GIÁ THUÊ TỪ
            </span>

            @if ($minPrice !== null)
                <p class="costume-detail__price">
                    {{ number_format($minPrice, 0, ',', '.') }} ₫
                    <small>/ bộ / ngày</small>
                </p>
            @else
                <p class="costume-detail__price">
                    Đang cập nhật giá
                </p>
            @endif

            <p class="costume-detail__price-note">
                Giá thuê cụ thể phụ thuộc vào kích cỡ trang phục.
            </p>

        </div>

{{-- CHỌN TRANG PHỤC ĐỂ THÊM VÀO GIỎ --}}
<section class="costume-add-cart">

    <h2>Chọn trang phục thuê</h2>

    <p>Vui lòng chọn kích cỡ và số lượng muốn thuê.</p>

    <form id="add-to-cart-form"
          data-costume-id="{{ $costume->id }}"
          data-costume-name="{{ $costume->ten }}"
          data-costume-slug="{{ $costume->slug }}"
          data-image="{{ $mainImage
              ? (str_starts_with($mainImage->duong_dan, 'http')
                  ? $mainImage->duong_dan
                  : (str_starts_with($mainImage->duong_dan, 'images/')
                      ? asset($mainImage->duong_dan)
                      : asset('storage/' . $mainImage->duong_dan)))
              : '' }}">

        <label for="cart-size-select">Kích cỡ</label>

        <select id="cart-size-select" required>
            <option value="">-- Chọn kích cỡ --</option>

            @foreach ($costume->cacCo as $size)
                <option
                    value="{{ $size->id }}"
                    data-size="{{ $size->co }}"
                    data-price="{{ $size->gia_thue_ngay }}"
                    data-deposit="{{ $size->tien_coc }}"
                    data-stock="{{ $size->so_chiec }}"
                    @disabled($size->so_chiec < 1)
                >
                    Cỡ {{ $size->co }}
                    – {{ number_format($size->gia_thue_ngay, 0, ',', '.') }} ₫/ngày
                    – Còn {{ $size->so_chiec }} chiếc
                </option>
            @endforeach
        </select>

        <label for="cart-quantity">Số lượng</label>

        <input
            type="number"
            id="cart-quantity"
            min="1"
            value="1"
            required
        >

        <div id="cart-search-dates" hidden>
            <label for="cart-search-start">Ngày thuê</label>
            <input type="date" id="cart-search-start" min="{{ today()->toDateString() }}"
                   max="{{ today()->addDays(\App\Services\DatThueTrangPhuc::DAT_TRUOC_TOI_DA_NGAY)->toDateString() }}">
            <label for="cart-search-end">Ngày trả</label>
            <input type="date" id="cart-search-end">
        </div>

        <button type="submit" class="costume-add-cart__button">
            Thêm vào giỏ thuê
            <span aria-hidden="true">→</span>
        </button>

        <p id="add-cart-feedback"
           class="costume-add-cart__feedback"
           role="status"
           aria-live="polite"></p>

    </form>

</section>

        {{-- Mô tả --}}
        @if ($costume->mo_ta)
            <div class="costume-detail__description">
                <h2>Giới thiệu sản phẩm</h2>
                <p>{{ $costume->mo_ta }}</p>
            </div>
        @endif

        {{-- Bảng kích cỡ --}}
        <section class="costume-size-section"
                 aria-labelledby="costume-size-title">

            <div class="costume-section-heading">
                <div>
                    <span class="costume-section-eyebrow">HƯỚNG DẪN CHỌN CỠ</span>
                    <h2 id="costume-size-title">Bảng kích cỡ</h2>
                </div>
                <span class="costume-section-icon">01</span>
            </div>

            <p class="costume-section-description">
                Tham khảo số lượng và mức giá thuê của từng kích cỡ.
            </p>

            <div class="costume-size-table-wrap" role="region" tabindex="0" aria-label="Bảng kích cỡ và giá thuê">
                <table class="costume-size-table">
                    <thead>
                        <tr>
                            <th>Cỡ</th>
                            <th>Số chiếc</th>
                            <th>Giá/ngày</th>
                            <th>Tiền cọc/chiếc</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($costume->cacCo as $size)
                            <tr>
                                <td>
                                    <span class="costume-size-badge">
                                        {{ $size->co }}
                                    </span>
                                </td>

                                <td>{{ $size->so_chiec }}</td>

                                <td class="costume-size-price">
                                    {{ number_format($size->gia_thue_ngay, 0, ',', '.') }} ₫
                                </td>

                                <td>
                                    {{ number_format($size->tien_coc, 0, ',', '.') }} ₫
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="costume-size-empty">
                                    Chưa cập nhật kích cỡ cho mẫu này.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </section>

{{-- LỊCH KIỂM TRA NGÀY KÍN --}}
<section class="costume-calendar-card"
         aria-labelledby="rental-calendar-title">

    <div class="costume-section-heading">
        <div>
            <span class="costume-section-eyebrow">
                LỊCH CÒN TRỐNG
            </span>
            <h2 id="rental-calendar-title">
                Lịch thuê trang phục
            </h2>
        </div>
        <span class="costume-section-icon">02</span>
    </div>

    <p class="costume-section-description">
        Kiểm tra ngày còn trống theo từng kích cỡ trước khi thuê.
    </p>

    {{-- Chọn cỡ --}}
    <div class="rental-calendar__filters">

        <label for="rental-calendar-size">
            Chọn kích cỡ
        </label>

        <select id="rental-calendar-size">
            <option value="">Tất cả kích cỡ</option>

            @foreach ($costume->cacCo as $size)
                <option value="{{ $size->id }}">
                    Cỡ {{ $size->co }}
                </option>
            @endforeach
        </select>

    </div>

    {{-- Điều khiển tháng --}}
    <div class="rental-calendar__navigation">

        <button type="button"
                id="rental-calendar-prev"
                aria-label="Tháng trước">
            ‹
        </button>

        <h3 id="rental-calendar-month">
            Đang tải...
        </h3>

        <button type="button"
                id="rental-calendar-next"
                aria-label="Tháng sau">
            ›
        </button>

    </div>

    {{-- Chú thích màu --}}
    <div class="rental-calendar__legend">

        <span>
            <i class="calendar-dot calendar-dot--available"></i>
            Có thể thuê
        </span>

        <span>
            <i class="calendar-dot calendar-dot--closed"></i>
            Đã kín
        </span>

        <span>
            <i class="calendar-dot calendar-dot--past"></i>
            Đã qua
        </span>

    </div>

    {{-- Tên các ngày --}}
    <div class="rental-calendar__weekdays">
        <span>T2</span>
        <span>T3</span>
        <span>T4</span>
        <span>T5</span>
        <span>T6</span>
        <span>T7</span>
        <span>CN</span>
    </div>

    {{-- Các ngày trong tháng sẽ được JavaScript tạo --}}
    <div id="rental-calendar-grid"
         class="rental-calendar__grid"
         aria-label="Các ngày trong tháng">
    </div>

    <p id="rental-calendar-message"
       class="rental-calendar__message"
       role="status"
       aria-live="polite">
        Đang tải lịch thuê...
    </p>

    <p class="rental-calendar__note">
        Lịch thể hiện tình trạng ngày bắt đầu cho lượt thuê một ngày,
        có tính đến ngày giặt. Với lượt thuê nhiều ngày hoặc nhiều chiếc,
        hệ thống cần kiểm tra lại toàn bộ khoảng thuê khi đặt phiếu.
    </p>

</section>


        {{-- Gợi ý cỡ theo số đo --}}
        <section class="costume-helper-card"
                 aria-labelledby="size-helper-title">

            <div class="costume-section-heading">
                <div>
                    <span class="costume-section-eyebrow">TRỢ LÝ CHỌN CỠ</span>
                    <h2 id="size-helper-title">Tìm cỡ phù hợp</h2>
                </div>
                <span class="costume-section-icon">03</span>
            </div>

            <p class="costume-section-description">
                Nhập số đo để hệ thống gợi ý kích cỡ trang phục phù hợp.
            </p>

            <form id="size-helper-form" class="costume-helper-form">

                <label>
                    Chiều cao (cm)
                    <input
                        type="number"
                        name="chieu_cao"
                        min="100"
                        max="230"
                        required
                        placeholder="Ví dụ: 162"
                    >
                </label>

                <label>
                    Cân nặng (kg)
                    <input
                        type="number"
                        name="can_nang"
                        min="25"
                        max="180"
                        required
                        placeholder="Ví dụ: 50"
                    >
                </label>

                <div class="costume-helper-measurements">

                    <span class="costume-helper-label">
                        Số đo vòng (không bắt buộc)
                    </span>

                    <div class="costume-helper-measurement-inputs">

                        <label class="costume-helper-measurement-field">
                            <span>Vòng 1 (cm)</span>
                            <input
                                type="number"
                                name="vong_1"
                                min="50"
                                max="160"
                                placeholder="VD: 84"
                            >
                        </label>

                        <label class="costume-helper-measurement-field">
                            <span>Vòng 2 (cm)</span>
                            <input
                                type="number"
                                name="vong_2"
                                min="40"
                                max="150"
                                placeholder="VD: 64"
                            >
                        </label>

                        <label class="costume-helper-measurement-field">
                            <span>Vòng 3 (cm)</span>
                            <input
                                type="number"
                                name="vong_3"
                                min="55"
                                max="170"
                                placeholder="VD: 90"
                            >
                        </label>

                    </div>
                </div>

                <button type="submit" class="costume-helper-button">
                    Gợi ý kích cỡ
                    <span aria-hidden="true">→</span>
                </button>

            </form>

            <p id="size-helper-result"
               class="costume-helper-result"
               role="status"
               aria-live="polite"></p>

        </section>


        {{-- Ưu đãi thuê theo lớp --}}
        @if ($classTiers !== [])
            <section class="costume-discount-card"
                     aria-labelledby="class-discount-title">

                <div class="costume-section-heading">
                    <div>
                        <span class="costume-section-eyebrow">ƯU ĐÃI ĐẶC BIỆT</span>
                        <h2 id="class-discount-title">Ưu đãi thuê theo lớp</h2>
                    </div>
                    <span class="costume-section-icon">04</span>
                </div>

                <p class="costume-section-description">
                    Dành cho các nhóm thuê trang phục kỷ yếu và biểu diễn.
                </p>

                <ul>
                    @foreach ($classTiers as $minQty => $percent)
                        <li>
                            Từ <strong>{{ $minQty }} bộ</strong> trở lên
                            <span>Giảm {{ $percent }}%</span>
                        </li>
                    @endforeach
                </ul>

            </section>
        @endif

    </section>

</article>


{{-- CÁC MẪU CÙNG LOẠI --}}
@if ($related->isNotEmpty())

    <section class="related costume-related"
             aria-labelledby="related-title">

        <div class="costume-related__heading">
            <div>
                <span class="costume-section-eyebrow">CÓ THỂ BẠN SẼ THÍCH</span>
                <h2 id="related-title">Mẫu trang phục tương tự</h2>
            </div>

            <a href="{{ route('costumes.index', [
                'danh_muc' => $costume->danhMuc->slug
            ]) }}">
                Xem tất cả
                <span aria-hidden="true">→</span>
            </a>
        </div>

        <div class="costume-grid">
            @foreach ($related as $item)
                @include('costumes.card', [
                    'costume' => $item,
                    'heading' => 'h3'
                ])
            @endforeach
        </div>

    </section>

@endif


{{-- JAVASCRIPT --}}
<script>
    // 1. Chuyển đổi ảnh chính khi nhấn ảnh thu nhỏ
    document.querySelectorAll('.costume-gallery__thumb')
        .forEach(function (button) {

            button.addEventListener('click', function () {

                const mainImage = document.getElementById('costume-main-image');

                if (!mainImage) return;

                mainImage.src = this.dataset.imageSrc;
                mainImage.alt = this.dataset.imageAlt;

                // Cập nhật trạng thái ảnh đang được chọn
                document.querySelectorAll('.costume-gallery__thumb')
                    .forEach(function (item) {
                        item.classList.remove('is-active');
                        item.setAttribute('aria-pressed', 'false');
                    });

                this.classList.add('is-active');
                this.setAttribute('aria-pressed', 'true');

            });

        });


    // 2. Gửi số đo đến API gợi ý kích cỡ
    document.getElementById('size-helper-form')
        ?.addEventListener('submit', async function (event) {

            event.preventDefault();

            const form = event.currentTarget;
            const output = document.getElementById('size-helper-result');
            const button = form.querySelector('button[type="submit"]');

            const params = new URLSearchParams(new FormData(form));

            params.set('mau_slug', @json($costume->slug));

            output.className = 'costume-helper-result';
            output.setAttribute('role', 'status');
            output.textContent = 'Đang kiểm tra số đo...';
            button.disabled = true;

            try {

                const response = await fetch(
                    @json(route('api.sizes.recommend')) + '?' + params.toString(),
                    {
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                );

                const data = await response.json();

                if (!response.ok) {
                    output.className = 'costume-helper-result costume-helper-result--error';
                    output.setAttribute('role', 'alert');
                    output.textContent =
                        data.message || 'Không thể tính kích cỡ. Vui lòng kiểm tra số đo.';
                    return;
                }

                output.className = 'costume-helper-result';
                output.setAttribute('role', 'status');
                output.textContent =
                    `Gợi ý cỡ ${data.co_goi_y} ` +
                    `(${data.diem_phu_hop}% phù hợp) — ${data.ly_do}`;

            } catch (error) {

                output.className = 'costume-helper-result costume-helper-result--error';
                output.setAttribute('role', 'alert');
                output.textContent =
                    'Không thể kết nối đến máy chủ. Vui lòng thử lại.';

            } finally {

                button.disabled = false;

            }

        });

</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const calendarGrid = document.getElementById('rental-calendar-grid');
    const monthLabel = document.getElementById('rental-calendar-month');
    const sizeSelect = document.getElementById('rental-calendar-size');
    const message = document.getElementById('rental-calendar-message');

    const previousButton = document.getElementById('rental-calendar-prev');
    const nextButton = document.getElementById('rental-calendar-next');

    if (!calendarGrid) return;

    // Đường dẫn API lấy lịch kín của mẫu trang phục
    const apiUrl = @json(
        route('api.costumes.calendar', ['mau' => $costume->slug])
    );

    // Xác định tháng đang xem
    const now = new Date();
    let currentMonth = new Date(now.getFullYear(), now.getMonth(), 1);

    // Chuyển ngày thành YYYY-MM-DD theo giờ địa phương
    function toDateString(year, month, day) {
        return `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    // Vẽ lịch
    function renderCalendar(closedDates) {

        const year = currentMonth.getFullYear();
        const month = currentMonth.getMonth();

        monthLabel.textContent = currentMonth.toLocaleDateString(
            'vi-VN',
            {
                month: 'long',
                year: 'numeric'
            }
        );

        calendarGrid.innerHTML = '';

        const firstDay = new Date(year, month, 1);

        // JavaScript mặc định Chủ nhật = 0.
        // Chuyển thành Thứ hai = 0.
        const offset = (firstDay.getDay() + 6) % 7;

        const daysInMonth = new Date(year, month + 1, 0).getDate();

        // Các ô trống trước ngày đầu tiên
        for (let i = 0; i < offset; i++) {
            const empty = document.createElement('span');
            empty.className = 'rental-calendar__empty';
            empty.setAttribute('aria-hidden', 'true');
            calendarGrid.appendChild(empty);
        }

        const today = new Date();
        const todayString = toDateString(
            today.getFullYear(),
            today.getMonth(),
            today.getDate()
        );

        let closedCount = 0;

        // Tạo từng ngày trong tháng
        for (let day = 1; day <= daysInMonth; day++) {

            const dateString = toDateString(year, month, day);
            const date = new Date(year, month, day);
            const isClosed = closedDates.has(dateString);
            const isPast = dateString < todayString;
            const isToday = dateString === todayString;

            const cell = document.createElement('div');

            cell.className = 'rental-calendar__day';

            if (isPast) {
                cell.classList.add('rental-calendar__day--past');
            } else if (isClosed) {
                cell.classList.add('rental-calendar__day--closed');
                closedCount++;
            }

            if (isToday) {
                cell.classList.add('rental-calendar__day--today');
            }

            const number = document.createElement('span');
            number.className = 'rental-calendar__day-number';
            number.textContent = day;

            const status = document.createElement('small');

            if (isPast) {
                status.textContent = 'Qua';
                cell.title = `Ngày ${day}: Đã qua`;
            } else if (isClosed) {
                status.textContent = 'Kín';
                cell.title = `Ngày ${day}: Đã kín`;
            } else {
                status.textContent = 'Còn';
                cell.title = `Ngày ${day}: Có thể thuê`;
            }

            cell.append(number, status);
            calendarGrid.appendChild(cell);
        }

        const selectedSize = sizeSelect.value;

        if (closedCount === 0) {
            message.textContent = selectedSize
                ? 'Không có ngày nào bị kín theo kích cỡ đã chọn trong tháng này.'
                : 'Không có ngày nào kín tất cả các cỡ trong tháng này.';
        } else {
            message.textContent =
                `Có ${closedCount} ngày kín trong tháng đang xem.`;
        }
    }

    let calendarRequestId = 0;

    // Tải dữ liệu từ Laravel API
    async function loadCalendar() {
        const requestId = ++calendarRequestId;

        const year = currentMonth.getFullYear();
        const month = String(currentMonth.getMonth() + 1).padStart(2, '0');

        const monthParam = `${year}-${month}`;

        calendarGrid.innerHTML = '';
        monthLabel.textContent = 'Đang tải...';
        message.textContent = 'Đang kết nối đến lịch thuê...';

        previousButton.disabled = currentMonth <= new Date(
            now.getFullYear(),
            now.getMonth(),
            1
        );

        try {

            const response = await fetch(
                `${apiUrl}?thang=${monthParam}`,
                {
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            if (requestId !== calendarRequestId) {
                return;
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (requestId !== calendarRequestId) {
                return;
            }

            let closedDates;

            if (sizeSelect.value) {

                // Lấy danh sách ngày kín riêng của kích cỡ đã chọn
                const selectedSize = data.theo_co.find(function (item) {
                    return String(item.co_trang_phuc_id) === String(sizeSelect.value);
                });

                closedDates = new Set(selectedSize?.ngay_kin || []);

            } else {

                // Không chọn cỡ: chỉ đánh dấu khi mọi cỡ đều kín
                closedDates = new Set(data.ngay_kin || []);

            }

            renderCalendar(closedDates);

        } catch (error) {

            if (requestId !== calendarRequestId) {
                return;
            }

            monthLabel.textContent = 'Không tải được lịch';

            calendarGrid.innerHTML = '';

            message.textContent =
                'Không thể tải lịch thuê. Vui lòng thử lại sau.';

            console.error('Lỗi tải lịch thuê:', error);

        }
    }

    // Chuyển tháng trước
    previousButton.addEventListener('click', function () {

        currentMonth = new Date(
            currentMonth.getFullYear(),
            currentMonth.getMonth() - 1,
            1
        );

        loadCalendar();

    });

    // Chuyển tháng sau
    nextButton.addEventListener('click', function () {

        currentMonth = new Date(
            currentMonth.getFullYear(),
            currentMonth.getMonth() + 1,
            1
        );

        loadCalendar();

    });

    // Khi đổi cỡ thì lấy lại dữ liệu để cập nhật ngày kín
    sizeSelect.addEventListener('change', loadCalendar);

    // Tải lịch ngay khi mở trang
    loadCalendar();

});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('add-to-cart-form');

    if (!form) return;

    const sizeSelect = document.getElementById('cart-size-select');
    const quantityInput = document.getElementById('cart-quantity');
    const feedback = document.getElementById('add-cart-feedback');
    const cartCount = document.getElementById('cart-nav-count');

    const STORAGE_KEY = 'rental_cart';

    // Đọc giỏ hàng hiện tại
    function getCart() {
        try {
            const data = JSON.parse(
                localStorage.getItem(STORAGE_KEY) || '[]'
            );

            return Array.isArray(data) ? data : [];
        } catch (error) {
            return [];
        }
    }

    // Cập nhật số lượng trên thanh điều hướng
    function updateCartCount() {
        const cart = getCart();

        const total = cart.reduce(function (sum, item) {
            return sum + Number(item.quantity || 0);
        }, 0);

        if (cartCount) {
            cartCount.textContent = total;
        }
    }

    // Giới hạn số lượng theo dữ liệu kho đang hiển thị
    sizeSelect.addEventListener('change', function () {
        const option = this.selectedOptions[0];

        if (!option.value) {
            quantityInput.removeAttribute('max');
            return;
        }

        quantityInput.max = option.dataset.stock;
        quantityInput.value = 1;
    });

    const query = new URLSearchParams(window.location.search);
    const requestedSize = Array.from(sizeSelect.options).find(option =>
        option.value && !option.disabled && option.value === query.get('co_trang_phuc_id')
    );
    if (requestedSize) {
        sizeSelect.value = requestedSize.value;
        sizeSelect.dispatchEvent(new Event('change'));
    }

    const dateFields = document.getElementById('cart-search-dates');
    const startInput = document.getElementById('cart-search-start');
    const endInput = document.getElementById('cart-search-end');
    const maxRentalDays = @js(\App\Services\DatThueTrangPhuc::THUE_TOI_DA_NGAY);
    function validRentalDates() {
        return startInput.value && endInput.value && startInput.validity.valid
            && endInput.value >= startInput.value
            && (endInput.valueAsNumber - startInput.valueAsNumber) / 86400000 < maxRentalDays;
    }

    startInput.value = query.get('tu_ngay') || '';
    endInput.value = query.get('den_ngay') || '';
    if (validRentalDates()) {
        dateFields.hidden = false;
        startInput.required = endInput.required = true;
    } else {
        startInput.value = endInput.value = '';
    }

    function setAddCartFeedback(text, isError) {
        feedback.textContent = text;
        feedback.className = 'costume-add-cart__feedback ' + (
            isError
                ? 'costume-add-cart__feedback--error'
                : 'costume-add-cart__feedback--success'
        );
        feedback.setAttribute('role', isError ? 'alert' : 'status');
    }

    // Thêm sản phẩm vào localStorage
    form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!dateFields.hidden && !validRentalDates()) {
            setAddCartFeedback(`Ngày trả phải bằng hoặc sau ngày thuê. Mỗi phiếu thuê tối đa ${maxRentalDays} ngày.`, true);
            return;
        }

        const option = sizeSelect.selectedOptions[0];

        if (!option || !option.value) {
            setAddCartFeedback('Vui lòng chọn kích cỡ.', true);
            return;
        }

        const quantity = Number(quantityInput.value);
        const stock = Number(option.dataset.stock);

        if (
            !Number.isInteger(quantity) ||
            quantity < 1 ||
            quantity > stock
        ) {
            setAddCartFeedback(
                'Số lượng không hợp lệ hoặc vượt quá số lượng đang có.',
                true
            );
            return;
        }

        const costumeId = form.dataset.costumeId;
        const sizeId = option.value;

        const cart = getCart();

        const existing = cart.find(function (item) {
            return String(item.costume_id) === String(costumeId)
                && String(item.size_id) === String(sizeId);
        });

        // Kiểm tra số lượng nếu sản phẩm đã có trong giỏ
        const currentQuantity = existing
            ? Number(existing.quantity)
            : 0;

        if (currentQuantity + quantity > stock) {
            setAddCartFeedback(
                'Tổng số lượng trong giỏ vượt quá số lượng hiện có.',
                true
            );
            return;
        }

        const product = {
            key: `${costumeId}-${sizeId}`,
            costume_id: costumeId,
            costume_name: form.dataset.costumeName,
            slug: form.dataset.costumeSlug,
            image: form.dataset.image,
            size_id: sizeId,
            size: option.dataset.size,
            price_per_day: Number(option.dataset.price),
            deposit_per_item: Number(option.dataset.deposit),
            quantity: quantity,
            stock: stock
        };

        if (existing) {
            existing.quantity += quantity;
            existing.stock = stock;
        } else {
            cart.push(product);
        }

        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
            if (!dateFields.hidden) {
                localStorage.setItem('rental_dates', JSON.stringify({ start: startInput.value, end: endInput.value }));
            }

            updateCartCount();

            setAddCartFeedback(
                'Đã thêm trang phục vào giỏ thuê thành công!',
                false
            );

            quantityInput.value = 1;

        } catch (error) {
            setAddCartFeedback(
                'Không thể lưu giỏ thuê trên trình duyệt này.',
                true
            );
        }
    });

    updateCartCount();

});
</script>

@endsection
