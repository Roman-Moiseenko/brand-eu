@extends('layouts.main')

@section('content')
<div class="auth">
    <div class="auth-card">
        <h1 class="auth-card__title">Сброс пароля</h1>
        <p class="auth-card__subtitle">Введите новый пароль для вашего аккаунта.</p>

        <form method="POST" action="{{ route('password.update', $token) }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="auth-field">
                <label class="auth-field__label" for="password">Новый пароль</label>
                <input id="password" type="password"
                       class="auth-field__input @error('password') is-invalid @enderror"
                       name="password" required autocomplete="new-password">

                @error('password')
                    <span class="auth-field__error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div class="auth-field">
                <label class="auth-field__label" for="password-confirm">Повторите пароль</label>
                <input id="password-confirm" type="password"
                       class="auth-field__input"
                       name="password_confirmation" required autocomplete="new-password">
            </div>

            <button type="submit" class="auth-btn">Заменить пароль</button>
        </form>
    </div>
</div>
@endsection
