@php
    use App\Modules\Auth\Application\DTOs\Client\ClientInfoWebData;
    /** @var ClientInfoWebData $client */

$noAddress = is_null($client->address->regionCode);
@endphp
<div class="box-card cabinet-card order-client-card">
    <div class="cabinet-card__title">Доставка</div>

    {{-- Тип получения: самовывоз или доставка --}}
    <div class="cabinet-field" id="pickup-block">
        <span class="cabinet-field__label">Способ получения:</span>
        <span class="cabinet-field__value data-view" id="data-view-is-pickup">{{ $client->isPickup ? 'Самовывоз' : 'Доставка' }}</span>
        <div class="cabinet-field__edit edit-group" style="display:none;">
            <select class="cabinet-input" name="isPickup" id="input-is-pickup" style="max-width:200px;">
                <option value="1" {{ $client->isPickup ? 'selected' : '' }}>Самовывоз</option>
                <option value="0" {{ !$client->isPickup ? 'selected' : '' }}>Доставка</option>
            </select>
        </div>
    </div>

    <div class="block-delivery">

        {{-- Адрес доставки (local + region) --}}
        <div class="delivery-local cabinet-field"
             id="delivery-address" {!! !$client->isPickup ? '' : ' style="display: none"' !!}>
            <span class="cabinet-field__label">Адрес доставки:</span>
            <span class="cabinet-field__value data-view"
                  id="data-view-address">{{ $client->address->getFullAddress() ?: 'Не указан' }}</span>
            <div class="cabinet-field__edit edit-group" style="display:none;">
                <input type="text" class="cabinet-input" name="country" id="input-country"
                       placeholder="Страна" value="{{ $client->address->country }}" autocomplete="off">
                <div class="cabinet-group">
                    <select class="cabinet-input" name="region" id="input-region">
                        <option value="">-- Выберите регион --</option>
                    </select>
                    <input type="text" class="cabinet-input" name="regionCode" id="input-region-code"
                           value="{{ $client->address->regionCode }}" readonly style="max-width:100px;"
                           placeholder="Код">
                </div>
                <input type="text" class="cabinet-input" name="city" id="input-city"
                       placeholder="Город" value="{{ $client->address->city }}" autocomplete="off">
                <input type="text" class="cabinet-input" name="street" id="input-street"
                       placeholder="Улица, дом, квартира" value="{{ $client->address->street }}" autocomplete="off">
                <input type="text" class="cabinet-input" name="postalCode" id="input-postal-code"
                       placeholder="Почтовый индекс" value="{{ $client->address->postalCode }}" autocomplete="off">
            </div>

            <input type="hidden" name="address" id="input-address-hidden"
                   value="{{ $client->address->getFullAddress() }}">
        </div>
    </div>

    {{-- Контактные данные --}}
    <div class="mt-3" id="personal-order">
        <div class="cabinet-card__title">Контактные данные</div>

        {{-- ФИО --}}
        <div class="fullname-block cabinet-field">
            <span class="cabinet-field__label">Получатель:</span>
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

        {{-- Телефон --}}
        <div class="phone-block cabinet-field">
            <span class="cabinet-field__label">Телефон:</span>
            <span class="cabinet-field__value data-view" id="data-view-phone">{{ $client->phone->getValue() }}</span>
            <div class="cabinet-field__edit edit-group" style="display:none;">
                <input type="text" class="cabinet-input mask-phone" id="input-phone" name="phone"
                       placeholder="Телефон" value="{{ $client->phone->getValue() }}" autocomplete="off">
            </div>
        </div>

        {{-- Email --}}
        <div class="cabinet-field">
            <span class="cabinet-field__label">Email:</span>
            <span class="cabinet-field__value data-view" id="data-view-email">{{ $client->email }}</span>
            <div class="cabinet-field__edit edit-group" style="display:none;">
                <input type="email" class="cabinet-input" id="input-email-notify" name="email"
                       placeholder="Email" value="{{ $client->email }}" autocomplete="off">
            </div>
        </div>

        {{-- Скрытые поля для формы заказа --}}
        <input type="hidden" name="fullname" id="input-fullname-hidden" value="{{ $client->fullName->getValue() }}">
        <input type="hidden" name="phone" id="input-phone-hidden" value="{{ $client->phone->getValue() }}">
    </div>

    {{-- Кнопки (единые для всего блока) --}}
    <div class="cabinet-card__actions">
        <button id="change-personal" class="cabinet-btn cabinet-btn--outline">Изменить</button>
        <button id="save-personal" class="cabinet-btn cabinet-btn--accent" type="button"
                data-route="{{ route('client.update-profile') }}" style="display:none;">Сохранить
        </button>
        <button id="cancel-personal" class="cabinet-btn cabinet-btn--ghost" type="button" style="display:none;">Отмена</button>
    </div>

    <div class="cabinet-note">* Персональные данные необходимы для уточнения заказа и при получении товара для
        идентификации покупателя
    </div>
</div>
