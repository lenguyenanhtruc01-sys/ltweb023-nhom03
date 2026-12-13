@extends('layouts.store')

@section('title', 'Đăng ký')

@section('content')
<section class="auth-card" aria-labelledby="register-title">
    <header class="auth-card__header">
        <span class="costume-section-eyebrow">TẠO TÀI KHOẢN</span>
        <h1 id="register-title">Đăng ký tài khoản</h1>
        <p class="auth-card__subtitle">Tạo tài khoản để đặt thuê trang phục và đặt lịch thử đồ.</p>
    </header>

    <div class="auth-card__body">
        <form method="post" action="{{ route('register') }}" class="auth-form" data-khoa-gui>
            @csrf

            <div class="store-field">
                <label class="store-field__label" for="register-name">Họ và tên</label>
                <input
                    id="register-name"
                    class="store-field__input"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    maxlength="255"
                    autocomplete="name"
                    @error('name') aria-invalid="true" aria-describedby="register-name-error" @enderror
                    required
                    autofocus
                >
                @error('name')
                    <p id="register-name-error" class="store-field__error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="store-field">
                <label class="store-field__label" for="register-email">Email</label>
                <input
                    id="register-email"
                    class="store-field__input"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    maxlength="255"
                    autocomplete="email"
                    @error('email') aria-invalid="true" aria-describedby="register-email-error" @enderror
                    required
                >
                @error('email')
                    <p id="register-email-error" class="store-field__error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="store-field">
                <label class="store-field__label" for="register-password">Mật khẩu</label>
                <input
                    id="register-password"
                    class="store-field__input"
                    type="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    @error('password') aria-invalid="true" aria-describedby="register-password-error" @enderror
                    required
                >
                @error('password')
                    <p id="register-password-error" class="store-field__error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="store-field">
                <label class="store-field__label" for="register-password-confirmation">Nhập lại mật khẩu</label>
                <input
                    id="register-password-confirmation"
                    class="store-field__input"
                    type="password"
                    name="password_confirmation"
                    minlength="8"
                    autocomplete="new-password"
                    @error('password_confirmation') aria-invalid="true" aria-describedby="register-password-confirmation-error" @enderror
                    required
                >
                @error('password_confirmation')
                    <p id="register-password-confirmation-error" class="store-field__error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit">Tạo tài khoản</button>
        </form>

        <p class="auth-switch">
            Đã có tài khoản?
            <a href="{{ route('login') }}">Đăng nhập</a>
        </p>
    </div>
</section>
@endsection
