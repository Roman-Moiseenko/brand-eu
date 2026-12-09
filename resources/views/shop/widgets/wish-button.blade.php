{{-- Кнопка «В избранное» (общая для карточки и страницы товара) --}}
@php
    $wishId = $product_id ?? null;
    $wishState = !empty($is_wish);
@endphp

@if(!is_null($client))
    <button class="{{ $wishState ? 'is-wish' : 'to-wish' }}" type="button"
            title="В Избранное" data-product="{{ $wishId }}">
        <i class="{{ $wishState ? 'fa-solid' : 'fa-light' }} fa-heart"></i>
    </button>
@else
    <button class="to-wish" type="button" title="В Избранное"
            data-bs-toggle="modal" data-bs-target="#login-popup">
        <i class="fa-light fa-heart"></i>
    </button>
@endif
