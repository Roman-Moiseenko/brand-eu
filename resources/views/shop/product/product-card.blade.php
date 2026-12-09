@php
    use App\Modules\Shop\Application\DTOs\Entities\ProductCardData;
    /** @var ProductCardData $product */

    $discountPercent = null;
    if ($product->promotion->has && $product->promotion->showDiscount && $product->price > 0) {
        $discountPercent = (int) ceil(($product->price - $product->promotion->price) / $product->price * 100);
    }
@endphp

<article class="product-card e-impressions" data-product="{{ $product->id }}">
    <div class="product-card__media">
        <a class="product-card__link e-click" data-product="{{ $product->id }}"
           href="{{ route('shop.product.view', $product->slug) }}">
            <img class="product-card__img"
                 src="{{ $product->image->src }}"
                 alt="{{ $product->image->alt }}"
                 {!! (($index ?? 0) < 12) ? 'fetchpriority="high"' : 'loading="lazy"' !!}>

            <img class="product-card__img product-card__img--hover"
                 src="{{ $product->image_next->src }}"
                 alt="{{ $product->image_next->alt }}"
                 loading="lazy">
        </a>

        <div class="product-card__badges">
            @if($product->is_new)
                <span class="product-card__badge product-card__badge--new">NEW</span>
            @endif

            @if($discountPercent !== null && $discountPercent > 0)
                <span class="product-card__badge product-card__badge--discount">−{{ $discountPercent }}%</span>
            @elseif($product->promotion->has && $product->promotion->showTag)
                <span class="product-card__badge product-card__badge--promotion">{{ $product->promotion->text }}</span>
            @endif

            @if($product->only_on_order)
                <span class="product-card__badge product-card__badge--promotion">Только под заказ</span>
            @endif
        </div>

        <div class="product-card__wish">
            @include('shop.widgets.wish-button', [
                'product_id' => $product->id,
                'is_wish' => $product->is_wish,
            ])
        </div>

        <span class="product-card__original">✓ Оригинал</span>
    </div>

    <div class="product-card__sizes product-card__sizes--static">
        @if(!empty($product->sizes))
            @foreach($product->sizes as $size)
                <span>{{ $size }}</span>
            @endforeach
        @else
            <span>One size</span>
        @endif
    </div>

    <div class="product-card__body">
        <div class="product-card__meta">
            @if(!empty($product->brand))
                <span class="product-card__brand">{{ $product->brand }}</span>
            @endif

            @if($product->rating > 0)
                <span class="product-card__rating">
                    <i class="fa-solid fa-star"></i>
                    <span>{{ number_format($product->rating, 1) }}</span>
                    <span class="product-card__reviews">({{ $product->count_reviews }})</span>
                </span>
            @endif
        </div>

        <h3 class="product-card__name">
            <a href="{{ route('shop.product.view', $product->slug) }}">{{ $product->name }}</a>
        </h3>

        <div class="product-card__price">
            @if($product->promotion->has)
                <span class="product-card__price-current">{{ price($product->promotion->price) }}</span>
                <span class="product-card__price-old">{{ price($product->price) }}</span>
            @elseif($product->price_previous > 0 && $product->price_previous > $product->price)
                <span class="product-card__price-current">{{ price($product->price) }}</span>
                <span class="product-card__price-old">{{ price($product->price_previous) }}</span>
            @else
                <span class="product-card__price-current">{{ price($product->price) }}</span>
            @endif
        </div>
    </div>
</article>
