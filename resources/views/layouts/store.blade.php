<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/store.css') }}">
</head>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const badge = document.getElementById('cart-nav-count');

    if (!badge) return;

    try {
        const cart = JSON.parse(
            localStorage.getItem('rental_cart') || '[]'
        );

        const total = Array.isArray(cart)
            ? cart.reduce((sum, item) => sum + Number(item.quantity || 0), 0)
            : 0;

        badge.textContent = total;

    } catch (error) {
        badge.textContent = '0';
    }
});
</script>
</body>

<body>
    <a class="skip-link" href="#noi-dung">Đến nội dung</a>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
            <nav class="site-nav" aria-label="Điều hướng chính">

    <a href="{{ route('costumes.index') }}"
       @if (request()->routeIs('costumes.index')) aria-current="page" @endif>
        Danh mục
    </a>

    {{-- Giỏ thuê hiển thị cho cả khách và thành viên --}}
    <a href="{{ route('cart.index') }}"
       class="cart-nav-link"
       @if (request()->routeIs('cart.index')) aria-current="page" @endif>
        Giỏ thuê
        <span id="cart-nav-count" class="cart-nav-count">0</span>
    </a>

    <a href="{{ route('rentals.calendar') }}"
       @if (request()->routeIs('rentals.calendar')) aria-current="page" @endif>
        Lịch thuê
    </a>@auth
                    <a href="{{ route('rentals.orders') }}" @if (request()->routeIs('rentals.orders')) aria-current="page" @endif>Phiếu thuê</a>
                    <a href="{{ route('fittings.index') }}" @if (request()->routeIs('fittings.index')) aria-current="page" @endif>Thử đồ</a>
                @endauth
                @can('view-rental-staff')
                    <a href="{{ route('rentals.handover') }}" @if (request()->routeIs('rentals.handover')) aria-current="page" @endif>Giao nhận</a>
                @endcan
                @can('view-rental-admin')
                    <a href="{{ route('rentals.admin') }}" @if (request()->routeIs('rentals.admin')) aria-current="page" @endif>Quản trị</a>
                @endcan
            </nav>
        </div>
    </header>
    <main class="container main-content" id="noi-dung" tabindex="-1">
        @foreach ($nhacHanTra as $phieuNhac)
            <p class="notice" role="status">
                Phiếu #{{ $phieuNhac->id }} {{ $phieuNhac->den_ngay->lt(today()) ? 'đã quá' : 'sắp đến' }} hạn trả ngày {{ $phieuNhac->den_ngay->format('d/m/Y') }}.
            </p>
        @endforeach
        @if (session('thong_bao'))
            <p class="notice" role="status">{{ session('thong_bao') }}</p>
        @endif
        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                @foreach ($errors->all() as $loi)<p>{{ $loi }}</p>@endforeach
            </div>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="container">{{ config('app.name') }}</div>
    </footer>
</body>
</html>
