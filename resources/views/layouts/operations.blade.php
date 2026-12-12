<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/operations.css') }}">
</head>
<body class="operations">
    <a class="skip-link" href="#noi-dung">Đến nội dung</a>
    <aside class="sidebar">
        <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
        <nav aria-label="Điều hướng vận hành">
            @can('view-rental-admin')
                <a href="{{ route('rentals.admin') }}" @if (request()->routeIs('rentals.admin')) aria-current="page" @endif>Thống kê</a>
                <a href="{{ route('rentals.inventory') }}" @if (request()->routeIs('rentals.inventory')) aria-current="page" @endif>Danh mục và kho</a>
            @endcan
            @can('view-rental-staff')
                <a href="{{ route('rentals.handover') }}" @if (request()->routeIs('rentals.handover')) aria-current="page" @endif>Giao nhận</a>
            @endcan
        </nav>
        <a class="store-link" href="{{ route('home') }}">Về cửa hàng</a>
    </aside>
    <main id="noi-dung" class="workspace" tabindex="-1">
        <header class="page-heading">
            <div>
                <h1>@yield('title')</h1>
                <p>@yield('description')</p>
            </div>
            @yield('heading-actions')
        </header>
        @yield('content')
    </main>
</body>
</html>
