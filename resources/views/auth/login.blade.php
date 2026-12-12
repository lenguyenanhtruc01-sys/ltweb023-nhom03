@extends('layouts.store')

@section('title', 'Đăng nhập')

@section('content')
<section class="auth-card" aria-labelledby="login-title">
    <h1 id="login-title">Đăng nhập</h1>

    <form method="post" action="{{ route('login') }}" class="auth-form">
        @csrf

        <label for="login-email">Email</label>
        <input id="login-email" type="email" name="email" value="{{ old('email') }}" required autofocus>

        <label for="login-password">Mật khẩu</label>
        <input id="login-password" type="password" name="password" required>

        <label class="auth-check">
            <input type="checkbox" name="remember" value="1">
            Ghi nhớ đăng nhập
        </label>

        <button type="submit">Đăng nhập</button>
    </form>

    <p class="auth-switch">
        Chưa có tài khoản?
        <a href="{{ route('register') }}">Đăng ký ngay</a>
    </p>
</section>
@endsection
