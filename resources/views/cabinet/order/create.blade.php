@php
    use App\Modules\Cabinet\Application\DTOs\Pages\CreateOrderData;
    /** @var CreateOrderData $pageData */
    $cartInfo = $pageData->cartInfo;
    $amountCommon = $cartInfo->amountCheck + $cartInfo->delivery + $cartInfo->deliveryParser - $cartInfo->discountCheck;
@endphp
@extends('layouts.main')

@section('body', 'order')
@section('main', 'container-xl order-page-create')
@section('title', 'Оформление товаров на покупку в NORDI HOME')

@section('content')
    <div class="title-page">
        <h1>Оформление заказа</h1>
    </div>
    <div class="screen-action">
        <div class="left-list-block">
            <!-- @ include('shop.order.widget.payment') -->
            @include('cabinet.order.widget.client')

            <div class="order-card">
                <div class="order-card__title">Список товаров в корзине</div>
                <div class="order-card__items">
                    @foreach($cartInfo->items as $item)
                        @if($item->check)
                            @include('cabinet.order.widget.item', ['item' => $item])
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
        <div class="right-action-block">
            <div class="sticky-block">
                <div class="order-summary">
                    <button id="button-to-order" class="cart-btn cart-btn--accent"
                            onclick="document.getElementById('form-order-create').submit();">Оформить
                    </button>

                    <div class="cart-summary__rows">
                        <div class="cart-summary__row">
                            <span>Ваш заказ</span>
                            <span id="order-count-products">{{ $cartInfo->quantityCheck }} товар(а/ов)</span>
                        </div>
                        <div class="cart-summary__row">
                            <span>Полная стоимость</span>
                            <span id="order-full-amount">{{ price($amountCommon) }}</span>
                        </div>
                        <div class="cart-summary__row">
                            <span>Ваша скидка</span>
                            <span id="order-full-discount">{{ price($cartInfo->discountCheck) }}</span>
                        </div>
                        <div class="cart-summary__row">
                            <span>Стоимость доставки *</span>
                            <span id="order-full-delivery">{{ price($cartInfo->delivery + $cartInfo->deliveryParser) }}</span>
                        </div>
                        <div class="cart-summary__note">* рассчитывается отдельно, после оформления заказа</div>
                        <div class="cart-summary__row cart-summary__row--total">
                            <span>Сумма по заказу</span>
                            <span id="order-amount-pay"
                                  data-base-cost="{{ $amountCommon }}">{{ price($amountCommon) }}</span>
                        </div>
                    </div>

                    <form id="form-order-create" method="POST" action="{{ route('cabinet.order.create') }}"
                          class="order-summary__form">
                        @method('PUT')
                        @csrf
                        <textarea class="cabinet-input order-summary__textarea" name="commentClient"
                                  placeholder="Комментарий к заказу"></textarea>
                        <input type="text" class="cabinet-input" name="coupon" autocomplete="off"
                               placeholder="Купон на скидку"/>
                    </form>

                    <div class="coupon-info" style="display:none;">
                        <div>Скидка по купону:</div>
                        <div class="coupon-amount"></div>
                    </div>

                    <a href="{{ route('shop.cart.view') }}" class="cart-btn cart-btn--ghost cart-btn--block">Вернуться в
                        корзину</a>
                </div>
            </div>
        </div>
    </div>
@endsection
