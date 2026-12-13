@extends('layouts.store')

@section('title', 'Danh mục')

@section('content')
    
<section class="catalog-hero" aria-labelledby="catalog-hero-title">

    {{-- Nội dung giới thiệu --}}
    <div class="catalog-hero__content">

        <p class="catalog-hero__eyebrow">
            <span></span>
            THUÊ TRANG PHỤC THEO NGÀY
        </p>

        <h1 id="catalog-hero-title" class="catalog-hero__title">
            Mặc đẹp cho
            <em>những dịp đáng nhớ.</em>
        </h1>

        <p class="catalog-hero__description">
            Tìm kiếm bộ trang phục phù hợp cho những khoảnh khắc
            đặc biệt. Từ nét duyên dáng của áo dài đến phong cách
            thanh lịch của vest và trang phục biểu diễn.
        </p>

        <div class="catalog-hero__actions">
            <a href="#bo-suu-tap" class="catalog-hero__button">
                Khám phá bộ sưu tập
                <span aria-hidden="true">→</span>
            </a>

            <span class="catalog-hero__note">
                Lựa chọn trang phục theo phong cách của bạn
            </span>
        </div>

        {{-- Các dòng trang phục --}}
        <div class="catalog-hero__categories">
            <span>Áo dài</span>
            <span>Kỷ yếu</span>
            <span>Vest</span>
            <span>Biểu diễn</span>
        </div>

    </div>

    {{-- Hình ảnh trang phục --}}
    <div class="catalog-hero__visual">

        <div class="catalog-hero__photo">
            <img
                src="https://images.unsplash.com/photo-1772443326480-09537b144a91?auto=format&amp;fit=crop&amp;fm=jpg&amp;ixlib=rb-4.1.0&amp;q=85&amp;w=1400"
                alt="Mẫu áo dài truyền thống Việt Nam"
                fetchpriority="high"
            >
        </div>

        <div class="catalog-hero__photo-label">
            <span class="catalog-hero__photo-label-small">
                VẺ ĐẸP TRONG TỪNG KHOẢNH KHẮC
            </span>
            <strong>Nét đẹp riêng của bạn</strong>
        </div>

        <span class="catalog-hero__decoration" aria-hidden="true"></span>

    </div>

</section>


    <form id="bo-suu-tap" method="get" action="{{ route('costumes.index') }}" class="catalog-filter">
        <label class="catalog-filter__field catalog-filter__field--query">
            Từ khóa
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Tìm áo dài, vest, kỷ yếu...">
        </label>
        <label class="catalog-filter__field catalog-filter__field--category">
            Danh mục
            <select name="danh_muc">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected($filters['danh_muc'] === $category->slug)>{{ $category->ten }}</option>
                @endforeach
            </select>
        </label>
        <label class="catalog-filter__field catalog-filter__field--size">
            Cỡ
            <select name="co">
                <option value="">Tất cả cỡ</option>
                @foreach ($availableSizes as $sizeOption)
                    <option value="{{ $sizeOption }}" @selected($filters['co'] === $sizeOption)>{{ $sizeOption }}</option>
                @endforeach
            </select>
        </label>
        <label class="catalog-filter__field">
            Giá từ (₫)
            <input type="number" name="gia_tu" value="{{ $filters['gia_tu'] }}" min="0" step="1" placeholder="50000">
        </label>
        <label class="catalog-filter__field">
            Giá đến (₫)
            <input type="number" name="gia_den" value="{{ $filters['gia_den'] }}" min="0" step="1" placeholder="500000">
        </label>
        <div class="catalog-filter__actions">
            <button type="submit" class="store-btn store-btn--primary">Lọc</button>
            <a href="{{ route('costumes.index') }}" class="store-btn store-btn--secondary">Đặt lại</a>
        </div>
    </form>

    @if ($costumes->isEmpty())
        <div class="store-empty">
            <span class="store-empty__icon" aria-hidden="true">♡</span>
            <p>
                Không tìm thấy mẫu trang phục nào phù hợp với bộ lọc hiện tại.
            </p>
            <a href="{{ route('costumes.index') }}" class="store-btn store-btn--secondary">
                Xem tất cả trang phục
            </a>
        </div>
    @else
        <div class="costume-grid">
            @foreach ($costumes as $costume)
                @include('costumes.card', ['costume' => $costume, 'heading' => 'h2'])
            @endforeach
        </div>

        @if ($costumes->hasPages())
            <nav class="catalog-pagination" aria-label="Phân trang danh mục">
                @if ($costumes->previousPageUrl())
                    <a href="{{ $costumes->previousPageUrl() }}" class="store-btn store-btn--secondary">
                        <span aria-hidden="true">←</span> Trang trước
                    </a>
                @else
                    <span class="catalog-pagination__spacer"></span>
                @endif
                <span class="catalog-pagination__info">Trang {{ $costumes->currentPage() }} / {{ $costumes->lastPage() }}</span>
                @if ($costumes->nextPageUrl())
                    <a href="{{ $costumes->nextPageUrl() }}" class="store-btn store-btn--secondary">
                        Trang sau <span aria-hidden="true">→</span>
                    </a>
                @else
                    <span class="catalog-pagination__spacer"></span>
                @endif
            </nav>
        @endif
    @endif
@endsection
