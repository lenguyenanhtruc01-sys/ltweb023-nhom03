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
                BEAUTY IN EVERY MOMENT
            </span>
            <strong>Nét đẹp riêng của bạn</strong>
        </div>

        <span class="catalog-hero__decoration" aria-hidden="true"></span>

    </div>

</section>


    <form id="bo-suu-tap" method="get" action="{{ route('costumes.index') }}" style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: end; padding: 1rem; margin-bottom: 1.5rem; background: var(--surface); border: 1px solid var(--line); border-radius: 0.75rem;">
        <label style="display: grid; gap: 0.25rem; font-size: 0.875rem; flex: 1; min-width: 12rem;">
            Từ khóa
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Tìm áo dài, vest, kỷ yếu..." style="padding: 0.45rem 0.65rem; border: 1px solid var(--line); border-radius: 0.4rem; font: inherit;">
        </label>
        <label style="display: grid; gap: 0.25rem; font-size: 0.875rem;">
            Danh mục
            <select name="danh_muc" style="padding: 0.45rem 0.65rem; border: 1px solid var(--line); border-radius: 0.4rem; font: inherit; background: #fff;">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected($filters['danh_muc'] === $category->slug)>{{ $category->ten }}</option>
                @endforeach
            </select>
        </label>
        <label style="display: grid; gap: 0.25rem; font-size: 0.875rem;">
            Cỡ
            <select name="co" style="padding: 0.45rem 0.65rem; border: 1px solid var(--line); border-radius: 0.4rem; font: inherit; background: #fff;">
                <option value="">Tất cả cỡ</option>
                @foreach ($availableSizes as $sizeOption)
                    <option value="{{ $sizeOption }}" @selected($filters['co'] === $sizeOption)>{{ $sizeOption }}</option>
                @endforeach
            </select>
        </label>
        <label style="display: grid; gap: 0.25rem; font-size: 0.875rem; width: 8.5rem;">
            Giá từ (₫)
            <input type="number" name="gia_tu" value="{{ $filters['gia_tu'] }}" min="0" step="10000" placeholder="50000" style="padding: 0.45rem 0.65rem; border: 1px solid var(--line); border-radius: 0.4rem; font: inherit;">
        </label>
        <label style="display: grid; gap: 0.25rem; font-size: 0.875rem; width: 8.5rem;">
            Giá đến (₫)
            <input type="number" name="gia_den" value="{{ $filters['gia_den'] }}" min="0" step="10000" placeholder="500000" style="padding: 0.45rem 0.65rem; border: 1px solid var(--line); border-radius: 0.4rem; font: inherit;">
        </label>
        <div style="display: flex; gap: 0.5rem;">
            <button type="submit" style="padding: 0.5rem 1rem; background: var(--accent); color: #fff; border: 1px solid var(--accent); border-radius: 0.4rem; font: inherit; cursor: pointer;">Lọc</button>
            <a href="{{ route('costumes.index') }}" style="padding: 0.5rem 0.8rem; border: 1px solid var(--line); border-radius: 0.4rem; text-decoration: none;">Đặt lại</a>
        </div>
    </form>

    @if ($costumes->isEmpty())
        <p style="padding: 2rem; background: var(--surface); border: 1px solid var(--line); border-radius: 0.75rem; color: var(--muted);">
            Không tìm thấy mẫu trang phục nào phù hợp với bộ lọc hiện tại.
        </p>
    @else
        <div class="costume-grid">
            @foreach ($costumes as $costume)
                @include('costumes.card', ['costume' => $costume, 'heading' => 'h2'])
            @endforeach
        </div>

        @if ($costumes->hasPages())
            <nav style="display: flex; justify-content: space-between; margin-top: 1.5rem;" aria-label="Phân trang danh mục">
                @if ($costumes->previousPageUrl())
                    <a href="{{ $costumes->previousPageUrl() }}">Trang trước</a>
                @else
                    <span></span>
                @endif
                <span>Trang {{ $costumes->currentPage() }} / {{ $costumes->lastPage() }}</span>
                @if ($costumes->nextPageUrl())
                    <a href="{{ $costumes->nextPageUrl() }}">Trang sau</a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    @endif
@endsection
