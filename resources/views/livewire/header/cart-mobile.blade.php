<div>
    <a href="{{ route('shop.cart.view') }}" class="menu-mobile__link">
        <span class="menu-mobile__icon">
            <span id="counter-cart" class="counter" @if($count == 0) style="display: none;" @endif>{{ $count }}</span>
            <i class="fa-light fa-cart-shopping"></i>
        </span>
        <span>Корзина</span>
    </a>
</div>
