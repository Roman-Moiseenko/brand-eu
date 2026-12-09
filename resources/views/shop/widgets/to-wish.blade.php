@if(!is_null($client))
    <button class="product-wish-toggle
                {{ $product->isWish ? 'is-wish' : 'to-wish' }}" data-product="{{ $product->id }}"
            type="button" title="В Избранное"><i
                class="{{ $product->isWish ? 'fa-solid' : 'fa-light' }} fa-heart"></i></button>
@else
    <button class="to-wish" data-bs-toggle="modal" data-bs-target="#login-popup" type="button"><i
                class="fa-light fa-heart" type="button" title="В Избранное"></i></button>
@endif
