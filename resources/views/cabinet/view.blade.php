@php
    use App\Modules\Accounting\Domain\ValueObjects\PriceType;use App\Modules\Auth\Application\DTOs\Client\ClientInfoWebData;
    /** @var ClientInfoWebData $client */
@endphp
@extends('cabinet.layout')

@section('h1', 'Мой кабинет')

@section('subcontent')
    <h3 class="cabinet-card__title">Персональные данные</h3>
    <div class="box-card cabinet-card" id="personal-data">

        {{-- Фамилия Имя Отчество --}}
        <div class="cabinet-field">
            <span class="cabinet-field__label">Фамилия Имя Отчество:</span>
            <span class="cabinet-field__value data-view" id="data-view-fullname">{{ $client->fullName->getValue() }}</span>
            <div class="cabinet-field__edit edit-group" style="display:none;">
                <input type="text" class="cabinet-input" name="lastName" id="input-lastname"
                       placeholder="Фамилия" value="{{ $client->fullName->getLastName() }}" autocomplete="off">
                <input type="text" class="cabinet-input" name="firstName" id="input-firstname"
                       placeholder="Имя" value="{{ $client->fullName->getFirstName() }}" autocomplete="off">
                <input type="text" class="cabinet-input" name="middleName" id="input-middlename"
                       placeholder="Отчество" value="{{ $client->fullName->getMiddleName() }}" autocomplete="off">
            </div>
        </div>

        {{-- Email уведомлений --}}
        <div class="cabinet-field">
            <span class="cabinet-field__label">Email уведомлений:</span>
            <span class="cabinet-field__value data-view" id="data-view-email">{{ $client->email }}</span>
            <div class="cabinet-field__edit edit-group" style="display:none;">
                <input type="email" class="cabinet-input" id="input-email-notify" name="email" placeholder="Email"
                       value="{{ $client->email }}" autocomplete="off">
            </div>
        </div>

        {{-- Контактный телефон --}}
        <div class="cabinet-field">
            <span class="cabinet-field__label">Контактный телефон:</span>
            <span class="cabinet-field__value data-view" id="data-view-phone">{{ $client->phone->getValue() }}</span>
            <div class="cabinet-field__edit edit-group" style="display:none;">
                <input type="text" class="cabinet-input" id="input-phone" name="phone" placeholder="Телефон"
                       value="{{ $client->phone->getValue() }}" autocomplete="off">
            </div>
        </div>

        {{-- Адрес доставки --}}
        <div class="cabinet-field">
            <span class="cabinet-field__label">Адрес доставки:</span>
            <span class="cabinet-field__value data-view" id="data-view-address">{{ $client->address->getFullAddress() }}</span>
            <div class="cabinet-field__edit edit-group" style="display:none;">
                <input type="text" class="cabinet-input" name="country" id="input-country"
                       placeholder="Страна" value="{{ $client->address->country }}" autocomplete="off">
                <select class="cabinet-input" name="region" id="input-region">
                    <option value="">-- Выберите регион --</option>
                </select>
                <input type="text" class="cabinet-input" name="regionCode" id="input-region-code"
                       value="{{ $client->address->regionCode }}" readonly style="max-width:100px;"
                       placeholder="Код">
                <input type="text" class="cabinet-input" name="city" id="input-city"
                       placeholder="Город" value="{{ $client->address->city }}" autocomplete="off">
                <input type="text" class="cabinet-input" name="street" id="input-street"
                       placeholder="Улица, дом, квартира" value="{{ $client->address->street }}" autocomplete="off">
                <input type="text" class="cabinet-input" name="postalCode" id="input-postal-code"
                       placeholder="Почтовый индекс" value="{{ $client->address->postalCode }}" autocomplete="off">
            </div>
        </div>

        {{-- Пол --}}
        <div class="cabinet-field">
            <span class="cabinet-field__label">Пол:</span>
            <span class="cabinet-field__value data-view" id="data-view-gender">
                @if($client->gender && $client->gender->getValue() === 'male')
                    Мужской
                @elseif($client->gender && $client->gender->getValue() === 'female')
                    Женский
                @else
                    Не указан
                @endif
            </span>
            <div class="cabinet-field__edit edit-group" style="display:none;">
                <label class="cabinet-radio">
                    <input type="radio" name="gender" id="gender-male" value="male"
                           @if($client->gender && $client->gender->getValue() === 'male') checked @endif>
                    <span>М</span>
                </label>
                <label class="cabinet-radio">
                    <input type="radio" name="gender" id="gender-female" value="female"
                           @if($client->gender && $client->gender->getValue() === 'female') checked @endif>
                    <span>Ж</span>
                </label>
            </div>
        </div>


        {{-- Тип цены (только чтение) --}}
        @if($client->priceType != PriceType::retail())
            <div class="cabinet-field">
                <span class="cabinet-field__label">Тип цены:</span>
                <span class="cabinet-field__value data-view">{{ $client->priceType->value }}</span>
            </div>
        @endif
        {{-- Скидка (только чтение) --}}
        @if($client->discount > 0)
            <div class="cabinet-field">
                <span class="cabinet-field__label">Скидка:</span>
                <span class="cabinet-field__value data-view">{{ $client->discount }}%</span>
            </div>
        @endif

        {{-- Согласие на обработку данных (только чтение) --}}
        <div class="cabinet-field">
            <span class="cabinet-field__label">Согласие на обработку данных:</span>
            <span class="cabinet-field__value data-view">
                @if($client->consent)
                    Дано {{ $client->consent->consentedAt->format('d.m.Y') }},
                    версия {{ $client->consent->policyVersion }}
                    @if(!$client->consent->active)
                        (отозвано)
                    @endif
                @else
                    Не дано
                @endif
            </span>
        </div>

        {{-- Кнопки управления --}}
        <div class="cabinet-card__actions">
            <button id="change-personal" class="cabinet-btn cabinet-btn--outline">Изменить</button>
            <button id="save-personal" class="cabinet-btn cabinet-btn--accent" type="button"
                    data-route="{{ route('client.update-profile') }}" style="display:none;">Сохранить
            </button>
            <button id="cancel-personal" class="cabinet-btn cabinet-btn--ghost" type="button" style="display:none;">Отмена
            </button>
        </div>

    </div>

    <h3 class="cabinet-card__title">Данные для входа</h3>
    <div class="box-card cabinet-card">
        <div class="cabinet-field">
            <span class="cabinet-field__label">Email для входа:</span>
            <span id="data-email" class="cabinet-field__value data">{{ $client->loginEmail }}</span>
            <div id="group-email" class="cabinet-group" style="display: none">
                <input type="text" class="cabinet-input" id="input-email" aria-describedby="Email получателя"
                       placeholder="Email" autocomplete="off">
                <button id="save-email" class="cabinet-btn cabinet-btn--accent" type="button"
                        data-route="{{ route('cabinet.email', $client->id) }}">Сохранить
                </button>
            </div>
            <button id="change-email" class="cabinet-btn cabinet-btn--outline">Изменить</button>
        </div>
        <div class="cabinet-note">* После смены электронной почты кабинет будет недоступен, пока вы не
            подтвердите новую почту
        </div>
        <div class="cabinet-field">
            <button id="change-password" class="cabinet-btn cabinet-btn--outline">Сменить пароль</button>
            <div id="group-password" class="cabinet-group" style="display: none">
                <input type="password" class="cabinet-input" name="password" id="input-password" placeholder="Пароль"
                       minlength="6" required autocomplete="on" aria-describedby="show-hide-password">
                <button id="show-hide-password" class="cabinet-btn cabinet-btn--ghost" type="button"
                        data-target-input="#input-password"><i class="fa-light fa-eye"></i></button>
                <button id="save-password" class="cabinet-btn cabinet-btn--accent" type="button"
                        data-route="{{ route('cabinet.password', $client->id) }}">Сохранить
                </button>
            </div>
        </div>
        <div id="new-password" class="cabinet-note cabinet-note--success" style="display:none;">Пароль был изменен</div>
    </div>
@endsection
