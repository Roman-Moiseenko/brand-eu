<div class="col-lg-2 col-md-4 col-6 p-3">
    <div class="order-item-block">
        <img src="{{ $item->image }}"
             title="{{ $item->name }}@if(!is_null($item->size)) — Размер {{ $item->size }}@if(!is_null($item->width)) ({{ $item->width }})@endif @endif"
             class="b-radius_12">
        @if($item->quantity > 1)
            <span class="order-item-container"><span class="fs-8 order-item-quantity">{{ $item->quantity}}шт.</span></span>
        @endif
    </div>
    <div class="fs-7 text-center" style="color: var(--bs-gray-600);">{{ price($item->price) }}/шт.</div>
</div>
