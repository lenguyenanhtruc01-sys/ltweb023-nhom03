@extends('layouts.store')

@section('title', 'Đăng nhập')

@section('content')
<section class="auth-card" aria-labelledby="login-title">
    <header class="auth-card__header">
        <span class="costume-section-eyebrow">TÀI KHOẢN THÀNH VIÊN</span>
        <h1 id="login-title">Đăng nhập</h1>
        <p class="auth-card__subtitle">Theo dõi phiếu thuê và lịch hẹn thử đồ của bạn.</p>
    </header>

    <div class="auth-card__body">
        <form method="post" action="{{ route('login') }}" class="auth-form" data-khoa-gui>
            @csrf

            <div class="store-field">
                <label class="store-field__label" for="login-email">Email</label>
                <input
                    id="login-email"
                    class="store-field__input"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror
                    required
                    autofocus
                >
                @error('email')
                    <p id="login-email-error" class="store-field__error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="store-field">
                <label class="store-field__label" for="login-password">Mật khẩu</label>
                <input
                    id="login-password"
                    class="store-field__input"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror
                    required
                >
                @error('password')
                    <p id="login-password-error" class="store-field__error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <label class="auth-check">
                <input type="checkbox" name="remember" value="1">
                <span>Ghi nhớ đăng nhập</span>
            </label>

            <button type="submit">Đăng nhập</button>
        </form>

        <p class="auth-switch">
            Chưa có tài khoản?
            <a href="{{ route('register') }}">Đăng ký ngay</a>
        </p>
    </div>
</section>
@endsection
