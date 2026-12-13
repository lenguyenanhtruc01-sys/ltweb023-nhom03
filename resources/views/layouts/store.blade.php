
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title') · {{ config('app.name') }}</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}"
    >
</head>

<body>

    <a class="skip-link" href="#noi-dung">Đến nội dung</a>

    {{-- ================= HEADER ================= --}}
    <header @class(['site-header', 'boutique-header', 'boutique-header--nhieu-muc' => Gate::allows('view-rental-staff') || Gate::allows('view-rental-admin')])>

        <div class="container boutique-header__inner">

            {{-- LOGO THƯƠNG HIỆU: HÌNH CHIẾC VÁY --}}
            <a class="boutique-brand" href="{{ route('home') }}">

                <span class="boutique-brand__symbol">
                    <svg viewBox="0 0 100 100"
                         xmlns="http://www.w3.org/2000/svg"
                         role="img"
                         aria-label="Biểu tượng chiếc váy">

                        <g fill="none"
                           stroke="currentColor"
                           stroke-width="2.3"
                           stroke-linecap="round"
                           stroke-linejoin="round">

                            {{-- Móc treo --}}
                            <path d="M50 13c-7-9 5-13 10-8 3 3 1 7-2 9"/>
                            <path d="M58 14l-8 6"/>

                            {{-- Vai áo và thân trên --}}
                            <path d="M50 20L27 36 37 40 40 33 43 54"/>
                            <path d="M50 20l23 16-10 4-3-7-3 21"/>

                            {{-- Thân váy --}}
                            <path d="M43 54L30 83Q50 91 70 83L57 54"/>
                            <path d="M43 54Q50 58 57 54"/>

                            {{-- Nếp váy --}}
                            <path d="M50 57L39 85"/>
                            <path d="M50 57L50 87"/>
                            <path d="M50 57L61 85"/>

                            {{-- Đường viền chân váy --}}
                            <path d="M30 83Q50 91 70 83"/>

                            {{-- Nơ nhỏ --}}
                            <path d="M50 45c-8-9-16 0 0 5 16-5 8-14 0-5z"/>

                            {{-- Ngôi sao trang trí --}}
                            <path d="M15 38v8M11 42h8"/>
                            <path d="M84 62v8M80 66h8"/>

                        </g>
                    </svg>
                </span>

                <span class="boutique-brand__text">
                    <strong>Tiệm Thuê Đồ UED</strong>
                    <small>THUÊ TRANG PHỤC THEO NGÀY</small>
                </span>

                <span class="boutique-brand__sparkle" aria-hidden="true">✧</span>

            </a>


            {{-- MENU ĐIỀU HƯỚNG --}}
            <nav class="boutique-nav" aria-label="Điều hướng chính">

                <a
                    href="{{ route('costumes.index') }}"
                    class="boutique-nav__link"
                    @if (request()->routeIs('home', 'costumes.index')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 10.5L12 3l9 7.5"/>
                        <path d="M5 9v11h14V9M9 20v-7h6v7"/>
                    </svg>
                    <span>Danh mục</span>
                </a>


                <a
                    href="{{ route('cart.index') }}"
                    class="boutique-nav__link"
                    @if (request()->routeIs('cart.index')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 4h2l2.2 11.2a2 2 0 002 1.6h8.5a2 2 0 002-1.6L21 8H6"/>
                        <circle cx="10" cy="20" r="1.3"/>
                        <circle cx="18" cy="20" r="1.3"/>
                    </svg>
                    <span>Giỏ thuê</span>
                    <span id="cart-nav-count" class="boutique-cart-count">0</span>
                </a>


                <a
                    href="{{ route('rentals.calendar') }}"
                    class="boutique-nav__link"
                    @if (request()->routeIs('rentals.calendar')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M7 3v4M17 3v4M3 10h18M8 14h3M8 17h3"/>
                    </svg>
                    <span>Lịch thuê</span>
                </a>


                @auth
                    <a
                        href="{{ route('rentals.orders') }}"
                        class="boutique-nav__link"
                        @if (request()->routeIs('rentals.orders')) aria-current="page" @endif
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M6 3h9l4 4v14H6z"/>
                            <path d="M15 3v5h4M9 12h7M9 16h7"/>
                        </svg>
                        <span>Phiếu thuê</span>
                    </a>

                    <a
                        href="{{ route('fittings.index') }}"
                        class="boutique-nav__link"
                        @if (request()->routeIs('fittings.index')) aria-current="page" @endif
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 3c-1.5 0-2.5 1-2.5 2.3S10.5 8 12 8s2.5-1.3 2.5-2.7S13.5 3 12 3z"/>
                            <path d="M12 8v3l-8 5v3h16v-3l-8-5"/>
                        </svg>
                        <span>Thử đồ</span>
                    </a>
                @endauth


                @can('view-rental-staff')
                    <a
                        href="{{ route('rentals.handover') }}"
                        class="boutique-nav__link"
                        @if (request()->routeIs('rentals.handover')) aria-current="page" @endif
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 3l8 3v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6z"/>
                            <path d="M8 12l2.5 2.5L16 9"/>
                        </svg>
                        <span>Giao nhận</span>
                    </a>
                @endcan


                @can('view-rental-admin')
                    <a
                        href="{{ route('rentals.admin') }}"
                        class="boutique-nav__link"
                        @if (request()->routeIs('rentals.admin')) aria-current="page" @endif
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19 13.5l2 1.5-2 3.5-2.5-1-2 1V21h-5v-2.5l-2-1-2.5 1L3 15l2-1.5v-3L3 9l2-3.5 2.5 1 2-1V3h5v2.5l2 1 2.5-1L21 9l-2 1.5z"/>
                        </svg>
                        <span>Quản trị</span>
                    </a>
                @endcan

                @guest
                    <a
                        href="{{ route('login') }}"
                        class="boutique-nav__link"
                        @if (request()->routeIs('login')) aria-current="page" @endif
                    >
                        <span>Đăng nhập</span>
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="boutique-nav__link"
                        @if (request()->routeIs('register')) aria-current="page" @endif
                    >
                        <span>Đăng ký</span>
                    </a>
                @endguest

            </nav>


            {{-- TÀI KHOẢN KHÁCH HÀNG KHI ĐÃ ĐĂNG NHẬP --}}
            @auth
                <details class="boutique-account">
                    <summary class="boutique-account__trigger">
                        <span class="boutique-account__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21c0-4.2 3.5-7 8-7s8 2.8 8 7"/>
                            </svg>
                        </span>
                        <span class="boutique-account__sr-only">
                            Tài khoản của {{ auth()->user()->name }}
                        </span>
                    </summary>
                    <div class="boutique-account__menu">
                        <span class="boutique-account__name">
                            {{ auth()->user()->name }}
                        </span>
                        <form method="post" action="{{ route('logout') }}" class="boutique-logout-form">
                            @csrf
                            <button type="submit" class="boutique-logout">Đăng xuất</button>
                        </form>
                    </div>
                </details>
            @endauth

        </div>

    </header>


    {{-- ================= MAIN CONTENT ================= --}}
    <main class="container main-content" id="noi-dung" tabindex="-1">

        @foreach ($nhacHanTra as $phieuNhac)
            @php($quaHanTra = $phieuNhac->den_ngay->lt(today()))
            <p class="notice {{ $quaHanTra ? 'notice-error' : 'notice-warning' }}" role="{{ $quaHanTra ? 'alert' : 'status' }}">
                Phiếu #{{ $phieuNhac->id }}
                {{ $quaHanTra ? 'đã quá' : 'sắp đến' }}
                hạn trả ngày
                {{ $phieuNhac->den_ngay->format('d/m/Y') }}.
                <a class="notice__link" href="{{ route('rentals.orders') }}">Xem phiếu thuê</a>
            </p>
        @endforeach

        @if (session('thong_bao'))
            <p class="notice" role="status">
                {{ session('thong_bao') }}
            </p>
        @endif

        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                @foreach ($errors->all() as $loi)
                    <p>{{ $loi }}</p>
                @endforeach
            </div>
        @endif

        @yield('content')

    </main>


    {{-- ================= FOOTER ================= --}}
    <footer class="site-footer boutique-footer">

        <div class="container boutique-footer__inner">

            {{-- CỘT 1: THƯƠNG HIỆU --}}
            <div class="boutique-footer__brand">

                <a href="{{ route('home') }}" class="boutique-footer__logo">

                    <span class="boutique-footer__logo-symbol">
                        <svg viewBox="0 0 100 100" aria-hidden="true">
                            <g fill="none"
                               stroke="currentColor"
                               stroke-width="2.4"
                               stroke-linecap="round"
                               stroke-linejoin="round">
                                <path d="M50 13c-7-9 5-13 10-8 3 3 1 7-2 9"/>
                                <path d="M58 14l-8 6"/>
                                <path d="M50 20L27 36l10 4 6-7 0 21"/>
                                <path d="M50 20l23 16-10 4-6-7-1 21"/>
                                <path d="M43 54L30 83Q50 91 70 83L57 54"/>
                                <path d="M43 54Q50 58 57 54"/>
                                <path d="M50 57L39 85M50 57v30M50 57l11 28"/>
                                <path d="M50 45c-8-9-16 0 0 5 16-5 8-14 0-5z"/>
                            </g>
                        </svg>
                    </span>

                    <span>Tiệm Thuê Đồ UED</span>

                </a>

                <p>
                    Lựa chọn trang phục phù hợp cho những khoảnh khắc
                    đáng nhớ. Khám phá phong cách riêng của bạn
                    cùng Tiệm Thuê Đồ UED.
                </p>

            </div>


            {{-- CỘT 2: KHÁM PHÁ --}}
            <div class="boutique-footer__column">

                <h2>
                    <span aria-hidden="true">✦</span>
                    Khám phá
                </h2>

                <a href="{{ route('costumes.index') }}">
                    Danh mục trang phục
                </a>

                <a href="{{ route('rentals.calendar') }}">
                    Lịch thuê
                </a>

                <a href="{{ route('cart.index') }}">
                    Giỏ thuê
                </a>

            </div>


            {{-- CỘT 3: DỊCH VỤ KHÁCH HÀNG --}}
            <div class="boutique-footer__column">

                <h2>
                    <span aria-hidden="true">♡</span>
                    Dịch vụ khách hàng
                </h2>

                @auth
                    <a href="{{ route('rentals.orders') }}">
                        Phiếu thuê của tôi
                    </a>

                    <a href="{{ route('fittings.index') }}">
                        Lịch thử đồ
                    </a>
                @else
                    <span>
                        Khám phá bộ sưu tập và lựa chọn trang phục yêu thích.
                    </span>
                @endauth

            </div>


            {{-- CỘT 4: THÔNG ĐIỆP --}}
            <div class="boutique-footer__motto">

                <span>Cùng bạn</span>
                <strong>tạo nên những</strong>
                <strong>khoảnh khắc đẹp</strong>

                <span class="boutique-footer__heart" aria-hidden="true">
                    ♡
                </span>

                {{-- Họa tiết chiếc váy --}}
                <svg class="boutique-footer__dress"
                     viewBox="0 0 100 120"
                     aria-hidden="true">

                    <g fill="none"
                       stroke="currentColor"
                       stroke-width="1.5"
                       stroke-linecap="round"
                       stroke-linejoin="round">

                        <path d="M50 8c-5-5 2-9 6-5 2 2 1 4-2 6"/>
                        <path d="M55 10l-5 5"/>
                        <path d="M50 15L26 30l10 5 6-8-1 23"/>
                        <path d="M50 15l24 15-10 5-6-8 1 23"/>
                        <path d="M41 50L24 104Q50 115 76 104L59 50"/>
                        <path d="M41 50Q50 57 59 50"/>
                        <path d="M50 53L35 108M50 53v58M50 53l15 55"/>
                        <path d="M50 40l-9-7 9 4 9-4z"/>
                    </g>

                </svg>

            </div>

        </div>


        {{-- DÒNG BẢN QUYỀN --}}
        <div class="boutique-footer__bottom">

            <div class="container boutique-footer__bottom-inner">

                <span>
                    © {{ date('Y') }} {{ config('app.name') }}
                    · Đồ án LTW23 Nhóm 03
                </span>

                <span class="boutique-footer__signature">
                    Thời trang · Thanh lịch · Đáng nhớ
                    <span aria-hidden="true">✧</span>
                </span>

            </div>

        </div>

    </footer>


    {{-- ĐỒNG BỘ SỐ LƯỢNG GIỎ THUÊ --}}
    <script>
        (function () {
            function syncCartNavCount() {
                const badge = document.getElementById('cart-nav-count');
                if (!badge) return;

                try {
                    const cart = JSON.parse(
                        localStorage.getItem('rental_cart') || '[]'
                    );

                    const total = Array.isArray(cart)
                        ? cart.reduce(function (sum, item) {
                            return sum + (Number(item.quantity) || 0);
                        }, 0)
                        : 0;

                    badge.textContent = total;
                } catch (error) {
                    console.error('Lỗi đọc giỏ thuê:', error);
                    badge.textContent = '0';
                }
            }

            document.addEventListener('DOMContentLoaded', syncCartNavCount);
            window.addEventListener('pageshow', syncCartNavCount);
            window.addEventListener('storage', function (event) {
                if (event.key === null || event.key === 'rental_cart') {
                    syncCartNavCount();
                }
            });
        })();
    </script>

    @auth
        <script>
            (function () {
                const account = document.querySelector('.boutique-account');
                if (!account) return;
                const summary = account.querySelector('summary');

                document.addEventListener('click', function (event) {
                    if (account.open && !account.contains(event.target)) {
                        account.open = false;
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && account.open) {
                        account.open = false;
                        if (summary) summary.focus();
                    }
                });
            })();
        </script>
    @endauth

    <script>
        (function () {
            const noiDungGoc = new WeakMap();

            function layNutGui(form, submitter) {
                const nut = Array.from(
                    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]')
                );
                if (submitter && !nut.includes(submitter)) {
                    nut.push(submitter);
                }
                return nut;
            }

            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-khoa-gui') || event.defaultPrevented) {
                    return;
                }
                if (form.dataset.dangGui === '1') {
                    event.preventDefault();
                    return;
                }
                if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                    return;
                }
                form.dataset.dangGui = '1';
                layNutGui(form, event.submitter).forEach(function (btn) {
                    if (btn.disabled) return;
                    if (btn instanceof HTMLInputElement) {
                        noiDungGoc.set(btn, btn.value);
                        btn.value = 'Đang xử lý…';
                    } else {
                        noiDungGoc.set(btn, Array.from(btn.childNodes));
                        btn.textContent = 'Đang xử lý…';
                    }
                    btn.disabled = true;
                    btn.dataset.khoaGuiNut = '1';
                });
            });

            window.addEventListener('pageshow', function (event) {
                if (!event.persisted) return;
                document.querySelectorAll('form[data-khoa-gui][data-dang-gui="1"]').forEach(function (form) {
                    delete form.dataset.dangGui;
                    layNutGui(form).forEach(function (btn) {
                        if (btn.dataset.khoaGuiNut !== '1') return;
                        delete btn.dataset.khoaGuiNut;
                        btn.disabled = false;
                        if (noiDungGoc.has(btn)) {
                            const goc = noiDungGoc.get(btn);
                            if (btn instanceof HTMLInputElement) {
                                btn.value = goc;
                            } else {
                                btn.replaceChildren.apply(btn, goc);
                            }
                            noiDungGoc.delete(btn);
                        }
                    });
                });
            });
        })();
    </script>

</body>
</html>
