@extends('layouts.store')

@section('title', $costume['name'])

@section('content')
    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('costumes.index') }}">Danh mục</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $costume['name'] }}</span>
    </nav>

    <article class="costume-detail">
        <div class="image-placeholder detail-image">Ảnh trang phục</div>
        <div class="detail-content">
            <p class="category">{{ $costume['category'] }}</p>
            <h1>{{ $costume['name'] }}</h1>
            <p class="rental-price">{{ number_format($costume['daily_price'], 0, ',', '.') }} ₫ <small>/ bộ / ngày · giá mẫu</small></p>
            <p class="description">{{ $costume['description'] }}</p>
            <dl class="specs">
                <div><dt>Bộ trang phục</dt><dd>{{ $costume['includes'] }}</dd></div>
                <div><dt>Kích cỡ</dt><dd>{{ $costume['size'] }}</dd></div>
            </dl>
        </div>
    </article>

    @if ($related !== [])
        <section class="related" aria-labelledby="related-title">
            <h2 id="related-title">Mẫu cùng loại</h2>
            <div class="costume-grid">
                @foreach ($related as $slug => $item)
                    @include('costumes.card', ['costume' => $item, 'heading' => 'h3'])
                @endforeach
            </div>
        </section>
    @endif
@endsection
