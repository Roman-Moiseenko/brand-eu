<div class="cart-page-widget">

    <div class="title-page">
        <h1>@if(!empty($items))Моя корзина @else Ваша корзина пуста @endif</h1>
    </div>

    <div class="cart-page-widget__layout">
        <div class="cart-page-widget__list">
            <div class="cart-manage">
                <label class="cart-check">
                    <input type="checkbox" value="" id="checked-all"
                           wire:change="check_items" wire:model="check_all" wire:loading.attr="disabled">
                    <span>Выбрать все</span>
                </label>
                @if($button_trash)
                    <button id="cart-trash" class="cart-btn cart-btn--ghost" wire:click="del_select">Удалить выбранные</button>
                @endif
            </div>

            @foreach($items as $item)
                <livewire:cabinet.cart.cart-item :item="$item" :key="$item['id'] . '-' . $renderKey" :client-id="$clientId"/>
            @endforeach
        </div>

        @if(!empty($items))
            <div class="cart-page-widget__aside">
                <div class="cart-summary">
                    <form id="to-order" method="POST" action="{{ route('cabinet.order.create') }}">
                        @csrf
                        <input type="hidden" name="preorder" value="false">
                        <button id="button-to-order" class="cart-btn cart-btn--accent"
                                @client
                                type="submit"
                                @else
                                data-bs-toggle="modal" data-bs-target="#login-popup" type="button"
                                @endclient
                        >Перейти к оформлению
                        </button>
                    </form>

                    <div class="cart-summary__rows">
                        <div class="cart-summary__row">
                            <span>Товаров в корзине</span>
                            <span id="cart-count-products">{{ $quantityCheck }}</span>
                        </div>
                        <div class="cart-summary__row">
                            <span>Полная стоимость корзины</span>
                            <span id="cart-full-amount">{{ price($amountCheck) }}</span>
                        </div>
                        <div class="cart-summary__row">
                            <span>Ваша скидка</span>
                            <span id="cart-full-discount">{{ price($discountCheck) }}</span>
                        </div>
                        @if($deliveryParser > 0)
                            <div class="cart-summary__row">
                                <span>Доставка до г.Калининград</span>
                                <span id="cart-full-amount">{{ price($deliveryParser) }}</span>
                            </div>
                        @endif
                        <div class="cart-summary__row cart-summary__row--total">
                            <span>Сумма к оплате</span>
                            <span id="cart-amount-pay">{{ price($amountCheck - $discountCheck + $delivery + $deliveryParser) }}</span>
                        </div>
                    </div>
                </div>

                <div id="cart-preorder" class="cart-preorder" @if(!$preorder) style="display: none" @endif>
                    <div class="cart-preorder__title">В корзине имеется товар, которого нет в наличии.</div>
                    <div class="cart-preorder__text">Вы можете выбрать убрать товар которого нет на складе, и заказать только по наличию.<br>
                        Либо, сделать предзаказ на товар которого нет в наличии.
                    </div>
                    <label class="cart-check">
                        <input id="preorder-false" type="radio" name="pre-order"
                               data-state="change" autocomplete="off">
                        <span>Отгрузить по наличию на складе</span>
                    </label>
                    <label class="cart-check">
                        <input id="preorder-true" type="radio" name="pre-order"
                               data-state="change" autocomplete="off" checked="checked">
                        <span>Оформить с предзаказом</span>
                    </label>
                </div>
            </div>
        @endif
    </div>
</div>
