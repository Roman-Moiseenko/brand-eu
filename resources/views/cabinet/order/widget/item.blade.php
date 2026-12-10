<div class="order-list-item">
    <div class="order-list-item__thumb">
        <img src="{{ $item->image }}"
             title="{{ $item->name }}@if(!is_null($item->size)) — Размер {{ $item->size }}@if(!is_null($item->width)) ({{ $item->width }})@endif @endif"
             alt="{{ $item->name }}">
        @if($item->quantity > 1)
            <span class="order-list-item__qty">{{ $item->quantity }} шт.</span>
        @endif
    </div>
    <div class="order-list-item__price">{{ price($item->price) }}/шт.</div>
</div>
