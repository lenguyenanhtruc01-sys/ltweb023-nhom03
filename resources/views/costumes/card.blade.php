@php
    $firstImage = $costume->anh->first();
    $minPrice = $costume->cacCo->min('gia_thue_ngay');
@endphp

<article class="costume-card">
    @if ($firstImage)
        <img
            src="{{ str_starts_with($firstImage->duong_dan, 'http') ? $firstImage->duong_dan : asset('storage/' . $firstImage->duong_dan) }}"
            alt="{{ $firstImage->mo_ta_anh ?? $costume->ten }}"
            style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block;"
        >
    @else
        <div class="image-placeholder">Ảnh trang phục</div>
    @endif
    <div class="card-content">
        <p class="category">{{ $costume->danhMuc->ten ?? 'Trang phục' }}</p>
        <{{ $heading }}><a href="{{ route('costumes.show', $costume->slug) }}">{{ $costume->ten }}</a></{{ $heading }}>
        @if ($minPrice !== null)
            <p class="rental-price">Từ {{ number_format($minPrice, 0, ',', '.') }} ₫ <small>/ bộ / ngày</small></p>
        @else
            <p class="rental-price"><small>Đang cập nhật giá</small></p>
        @endif
    </div>
</article>
