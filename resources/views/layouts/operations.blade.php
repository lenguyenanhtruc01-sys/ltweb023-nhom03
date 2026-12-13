<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/operations.css') }}?v={{ filemtime(public_path('css/operations.css')) }}">
</head>
<body class="operations">
    <a class="skip-link" href="#noi-dung">Đến nội dung</a>

    <header class="site-header ops-header">
        <div class="ops-container ops-header__inner">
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
                            <path d="M50 13c-7-9 5-13 10-8 3 3 1 7-2 9"/>
                            <path d="M58 14l-8 6"/>
                            <path d="M50 20L27 36 37 40 40 33 43 54"/>
                            <path d="M50 20l23 16-10 4-3-7-3 21"/>
                            <path d="M43 54L30 83Q50 91 70 83L57 54"/>
                            <path d="M43 54Q50 58 57 54"/>
                            <path d="M50 57L39 85"/>
                            <path d="M50 57L50 87"/>
                            <path d="M50 57L61 85"/>
                            <path d="M30 83Q50 91 70 83"/>
                            <path d="M50 45c-8-9-16 0 0 5 16-5 8-14 0-5z"/>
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

            <nav class="ops-nav" aria-label="Điều hướng vận hành">
                @can('view-rental-admin')
                    <a
                        href="{{ route('rentals.admin') }}"
                        class="ops-nav__link"
                        @if (request()->routeIs('rentals.admin')) aria-current="page" @endif
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M4 19h16"/>
                            <path d="M7 15v-4M12 15V7M17 15v-6"/>
                        </svg>
                        <span>Thống kê</span>
                    </a>
                    <a
                        href="{{ route('rentals.inventory') }}"
                        class="ops-nav__link"
                        @if (request()->routeIs('rentals.inventory')) aria-current="page" @endif
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 7.5L12 3l9 4.5-9 4.5-9-4.5z"/>
                            <path d="M3 12l9 4.5 9-4.5"/>
                            <path d="M3 16.5L12 21l9-4.5"/>
                        </svg>
                        <span>Danh mục và kho</span>
                    </a>
                @endcan
                @can('view-rental-staff')
                    <a
                        href="{{ route('rentals.handover') }}"
                        class="ops-nav__link"
                        @if (request()->routeIs('rentals.handover')) aria-current="page" @endif
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 3l8 3v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6z"/>
                            <path d="M8 12l2.5 2.5L16 9"/>
                        </svg>
                        <span>Giao nhận</span>
                    </a>
                @endcan
                <a class="ops-nav__link ops-nav__link--store" href="{{ route('home') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 10.5L12 3l9 7.5"/>
                        <path d="M5 9v11h14V9M9 20v-7h6v7"/>
                    </svg>
                    <span>Về cửa hàng</span>
                </a>
            </nav>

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
                        <div class="boutique-account__meta">
                            <span class="boutique-account__name">{{ auth()->user()->name }}</span>
                            <span class="boutique-account__role">
                                @if (auth()->user()->vai_tro === 'quan_tri')
                                    Quản trị viên
                                @elseif (auth()->user()->vai_tro === 'nhan_vien')
                                    Nhân viên vận hành
                                @else
                                    Tài khoản nội bộ
                                @endif
                            </span>
                        </div>
                        <form method="post" action="{{ route('logout') }}" class="boutique-logout-form">
                            @csrf
                            <button type="submit" class="boutique-logout">Đăng xuất</button>
                        </form>
                    </div>
                </details>
            @endauth
        </div>
    </header>

    <main id="noi-dung" class="ops-container ops-main" tabindex="-1">
        <header class="ops-page-heading">
            <div class="ops-page-heading__intro">
                <span class="ops-eyebrow">@yield('eyebrow', 'Quản trị & Vận hành')</span>
                <h1>@yield('title')</h1>
                <p>@yield('description')</p>
            </div>
            @hasSection('heading-actions')
                <div class="ops-page-heading__actions">
                    @yield('heading-actions')
                </div>
            @endif
        </header>

        @if (session('thong_bao'))
            <div class="notice" role="status">
                <p>{{ session('thong_bao') }}</p>
            </div>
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

    <footer class="ops-footer">
        <div class="ops-container ops-footer__inner">
            <span>© {{ date('Y') }} {{ config('app.name') }} · Khu vực vận hành</span>
            <span class="ops-footer__sig">Tiệm Thuê Đồ UED <span aria-hidden="true">✧</span></span>
        </div>
    </footer>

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
