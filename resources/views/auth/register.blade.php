@extends('layouts.store')

@section('title', 'Đăng ký')

@section('content')
<section class="auth-card" aria-labelledby="register-title">
    <h1 id="register-title">Đăng ký tài khoản</h1>

    <form method="post" action="{{ route('register') }}" class="auth-form">
        @csrf

        <label for="register-name">Họ và tên</label>
        <input id="register-name" type="text" name="name" value="{{ old('name') }}" maxlength="255" required autofocus>

        <label for="register-email">Email</label>
        <input id="register-email" type="email" name="email" value="{{ old('email') }}" maxlength="255" required>

        <label for="register-password">Mật khẩu</label>
        <input id="register-password" type="password" name="password" minlength="8" required>

        <label for="register-password-confirmation">Nhập lại mật khẩu</label>
        <input id="register-password-confirmation" type="password" name="password_confirmation" minlength="8" required>

        <button type="submit">Tạo tài khoản</button>
    </form>

    <p class="auth-switch">
        Đã có tài khoản?
        <a href="{{ route('login') }}">Đăng nhập</a>
    </p>
</section>
@endsection
