<article class="costume-card">
    <div class="image-placeholder">Ảnh trang phục</div>
    <div class="card-content">
        <p class="category">{{ $costume['category'] }}</p>
        <{{ $heading }}><a href="{{ route('costumes.show', $slug) }}">{{ $costume['name'] }}</a></{{ $heading }}>
        <p class="rental-price">{{ number_format($costume['daily_price'], 0, ',', '.') }} ₫ <small>/ bộ / ngày · giá mẫu</small></p>
    </div>
</article>
