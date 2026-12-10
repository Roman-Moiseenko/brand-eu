@extends('layouts.main')

@section('content')
<div class="auth">
    <div class="auth-card">
        <h1 class="auth-card__title">Сброс пароля</h1>
        <p class="auth-card__subtitle">Укажите Ваш Email — мы отправим на него ссылку для сброса пароля.</p>

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div class="auth-field">
                <label class="auth-field__label" for="email">Email</label>
                <input id="email" type="email"
                       class="auth-field__input @error('email') is-invalid @enderror"
                       name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>

                @error('email')
                    <span class="auth-field__error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="auth-btn">Получить ссылку для сброса пароля</button>
        </form>
    </div>
</div>
@endsection
