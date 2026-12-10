<div>
    <div class="cart-item" id="full-cart-item-{{ $item['id'] }}">
        <div class="cart-item__check">
            <input type="checkbox" class="checked-item" wire:model="check" wire:change="check_item">
        </div>

        <div class="cart-item__image">
            <a href="{{ $item['url'] }}"><img src="{{ $item['image'] }}" alt="{{ $item['name'] }}"/></a>
        </div>

        <div class="cart-item__info">
            <div class="cart-item__name">
                <a href="{{ $item['url'] }}">{{ $item['name'] }}</a>
            </div>

            <div class="cart-item__badge"
                 @if(is_null($item['discountPrice'])) style="display: none" @endif>
                <span class="badge text-bg-danger">{{ $item['discountName'] }}</span>
            </div>

            <div class="cart-item__note"
                 @if(!$item['isParser']) style="display: none" @endif>
                Товар на доставку из Икеа@if(!is_null($item['discountPrice'])) (акции не распространяются)@endif
            </div>

            <div class="cart-item__cost">
                <div class="cart-item__cost-current"
                     @if($item['discountPrice'] != 0) style="display: none" @endif>
                    {{ price($item['cost']) }}
                </div>
                <div class="cart-item__cost-combined"
                     @if($item['discountPrice'] == 0) style="display: none" @endif>
                    <span class="cart-item__cost-discount">{{ price($item['discountPrice']) }}</span>
                    <span class="cart-item__cost-old">{{ price($item['cost']) }}</span>
                </div>
            </div>

            @if(!is_null($item['size']))
                <div class="cart-item__size">Размер: {{ $item['size'] }}@if(!is_null($item['width'])) ({{ $item['width'] }})@endif</div>
            @endif
        </div>

        <div class="cart-item__control">
            <div class="cart-qty">
                <button class="cart-qty__btn cartitem-sub"
                        @if($item['quantity'] == 1) disabled @endif
                        wire:click="sub_item" wire:loading.attr="disabled">
                    <i class="fa-light fa-minus"></i>
                </button>
                <input type="text" class="cart-qty__input" autocomplete="off"
                       data-item="{{ $item['id'] }}" value="{{ $item['quantity'] }}"
                       wire:change="set_item" wire:model="quantity" wire:loading.attr="disabled"/>
                <button class="cart-qty__btn"
                        wire:click="plus_item" wire:loading.attr="disabled">
                    <i class="fa-light fa-plus"></i>
                </button>
            </div>

            <div class="cart-item__unit-price">{{ price($item['price']) }}/шт.</div>

            <div class="cart-item__actions">
                <button class="cart-btn cart-btn--icon {{ ($wish) ? 'is-active' : '' }}" wire:click="toggle_wish">
                    <i class="fa-light fa-heart"></i>
                </button>
                <button class="cart-btn cart-btn--icon" wire:click="del_item">
                    <i class="fa-light fa-trash-can"></i>
                </button>
            </div>
        </div>
    </div>
</div>
