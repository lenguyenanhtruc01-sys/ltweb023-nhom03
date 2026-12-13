
@php
    // Lấy ảnh đầu tiên của mẫu trang phục
    $firstImage = $costume->anh->first();

    // Tìm giá thuê thấp nhất trong tất cả các cỡ
    $minPrice = $costume->cacCo->min('gia_thue_ngay');

    // Giữ đúng cấp heading được truyền từ trang cha
    $headingTag = in_array($heading ?? 'h2', ['h2', 'h3'], true)
        ? $heading
        : 'h2';

    // Đường dẫn đến trang chi tiết
    $detailUrl = route('costumes.show', $costume->slug);
@endphp

<article class="costume-card">

    {{-- Khu vực hình ảnh --}}
    <a href="{{ $detailUrl }}"
       class="costume-card__image-link"
       aria-label="Xem chi tiết {{ $costume->ten }}">

        @if ($firstImage)
            <img
                class="costume-card__image"
                src="{{ str_starts_with($firstImage->duong_dan, 'http')
                    ? $firstImage->duong_dan
                    : (str_starts_with($firstImage->duong_dan, 'images/')
                        ? asset($firstImage->duong_dan)
                        : asset('storage/' . $firstImage->duong_dan)) }}"
                alt="{{ $firstImage->mo_ta_anh ?? $costume->ten }}"
                loading="lazy"
            >
        @else
            <div class="image-placeholder">
                <span>Ảnh trang phục</span>
            </div>
        @endif

        <span class="costume-card__image-label">
            Cho thuê theo ngày
        </span>
    </a>

    {{-- Thông tin sản phẩm --}}
    <div class="card-content">

        <p class="category">
            {{ $costume->danhMuc->ten ?? 'Trang phục' }}
        </p>

        {{-- Tên trang phục --}}
        @if ($headingTag === 'h3')
            <h3 class="costume-card__title">
                <a href="{{ $detailUrl }}">
                    {{ $costume->ten }}
                </a>
            </h3>
        @else
            <h2 class="costume-card__title">
                <a href="{{ $detailUrl }}">
                    {{ $costume->ten }}
                </a>
            </h2>
        @endif

        {{-- Giá thuê và nút xem chi tiết --}}
        <div class="costume-card__bottom">

            <div class="costume-card__price">
                @if ($minPrice !== null)
                    <p class="rental-price">
                        {{ number_format($minPrice, 0, ',', '.') }} ₫
                    </p>
                    <small>Giá thuê / bộ / ngày</small>
                @else
                    <p class="rental-price">
                        Đang cập nhật
                    </p>
                @endif
            </div>

            <a href="{{ $detailUrl }}" class="costume-card__action">
                Xem mẫu
                <span aria-hidden="true">→</span>
            </a>

        </div>
    </div>

</article>
